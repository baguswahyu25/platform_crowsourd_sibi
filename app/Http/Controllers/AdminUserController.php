<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users'),
                function ($attribute, $value, $fail) {
                    if (User::whereRaw('LOWER(email) = ?', [$value])->exists()) {
                        $fail('Email sudah digunakan.');
                    }
                },
            ],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'string', 'confirmed', 'max:72', Password::min(12)->mixedCase()->numbers()->symbols(),
                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Kata sandi tidak sesuai dengan batas penyimpanan.');
                    }
                },
            ],
        ]);
        try {
            DB::transaction(function () use ($request, $data) {
                $this->lockAdministrators($request);
                User::create($data + ['is_active' => true]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email sudah digunakan.']);
        }

        return back()->with('success', 'Pengguna dibuat. Pengguna dapat meminta OTP setelah masuk.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required_without:is_active', Rule::enum(UserRole::class)],
            'is_active' => ['required_without:role', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $user, $data) {
            $admins = $this->lockAdministrators($request);
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            $role = $data['role'] ?? $target->role->value;
            $active = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $target->is_active;

            if ($target->is($request->user()) && !$active) {
                throw ValidationException::withMessages(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
            }

            if ($target->is_active && $target->role === UserRole::ADMIN
                && (!$active || $role !== UserRole::ADMIN->value) && $admins->where('is_active', true)->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'Administrator aktif terakhir harus dipertahankan.']);
            }

            if ($role !== $target->role->value || $active !== $target->is_active) {
                $target->forceFill([
                    'role' => $role,
                    'is_active' => $active,
                    'account_access_version' => $target->account_access_version + 1,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        });

        return back()->with('success', 'Pengguna diperbarui.');
    }

    private function lockAdministrators(Request $request)
    {
        $admins = User::where('role', UserRole::ADMIN->value)->orderBy('id')->lockForUpdate()->get();
        abort_unless($admins->firstWhere('id', $request->user()->id)?->is_active, 403);

        return $admins;
    }
}

<x-app-layout title="Kelola Pengguna - Administrator" role="admin">
    <div class="space-y-6">
        <x-breadcrumb :items="['Panel Admin' => route('admin.dashboard'), 'Kelola Pengguna' => '']" />

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Pengguna Platform</h1>
                <p class="text-xs text-slate-500 mt-1">Kelola data dan hak akses Kontributor, Validator SIBI, serta Administrator.</p>
            </div>

        </div>

        @if($errors->any())
            <ul class="rounded-xl bg-rose-50 p-4 text-sm text-rose-800">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        <details class="rounded-xl border border-slate-200 bg-white p-4" @if($errors->hasAny(['name', 'email', 'password'])) open @endif>
            <summary class="cursor-pointer font-bold text-blue-700">Tambah Pengguna Baru</summary>
            <form method="POST" action="{{ route('admin.pengguna.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <label>Nama <input class="w-full rounded-lg" name="name" required maxlength="255" value="{{ old('name') }}"></label>
                <label>Email <input class="w-full rounded-lg" name="email" type="email" required value="{{ old('email') }}"></label>
                <label>Role
                    <select class="w-full rounded-lg" name="role">
                        @foreach(\App\Enums\UserRole::cases() as $role)
                            <option value="{{ $role->value }}" @selected(old('role', 'contributor') === $role->value)>{{ $role->value }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Kata sandi awal <input class="w-full rounded-lg" type="password" name="password" autocomplete="new-password" minlength="12" required></label>
                <label>Konfirmasi kata sandi <input class="w-full rounded-lg" type="password" name="password_confirmation" autocomplete="new-password" required></label>
                <p class="text-xs text-slate-600 sm:col-span-2">Gunakan minimal 12 karakter dengan huruf besar dan kecil, angka, serta simbol. Pengguna dapat meminta OTP setelah masuk.</p>
                <x-button variant="primary" type="submit">Simpan Pengguna</x-button>
            </form>
        </details>
        <x-table>
            <thead class="bg-slate-50 text-slate-500 text-xs font-bold uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3.5">Nama & Email</th>
                    <th class="px-5 py-3.5">Role Pengguna</th>
                    <th class="px-5 py-3.5">Institusi</th>
                    <th class="px-5 py-3.5">Status Akun</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                @forelse($users as $user)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="px-5 py-4 font-bold text-slate-900">
                            <div>{{ $user->name }}</div>
                            <div class="text-[11px] font-normal text-slate-600">{{ $user->email }}</div>
                        </td>
                        <td class="px-5 py-4">{{ $user->role->value }}</td>
                        <td class="px-5 py-4">{{ $user->institution ?? '—' }}</td>
                        <td class="px-5 py-4"><x-badge :type="$user->is_active ? 'active' : 'inactive'" :label="$user->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                        <td class="space-y-2 px-5 py-4 text-right">
                            <form method="POST" action="{{ route('admin.pengguna.update', $user) }}">
                                @csrf @method('PATCH')
                                <select name="role" aria-label="Role {{ $user->name }}" class="rounded-lg text-xs">
                                    @foreach(\App\Enums\UserRole::cases() as $role)
                                        <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->value }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="text-blue-700 font-bold">Simpan Role</button>
                            </form>
                            @unless($user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.pengguna.update', $user) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                    <button type="submit" class="font-bold {{ $user->is_active ? 'text-rose-700' : 'text-emerald-700' }}">
                                        {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-4 text-center">Belum ada pengguna.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </div>
</x-app-layout>

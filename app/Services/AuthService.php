<?php

namespace App\Services;

use App\Mail\OtpVerificationMail;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {}

    public function login(string $email, string $password): bool
    {
        if (Auth::attempt(['email' => $email, 'password' => $password, 'is_active' => true])) {
            session()->regenerate();
            session()->put("account_access_version", (int) Auth::user()->account_access_version);
            return true;
        }

        throw ValidationException::withMessages([
            'email' => ['Alamat email atau kata sandi yang Anda masukkan salah / tidak terdaftar.'],
        ]);
    }

    public function register(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        
        // Generasi Kode OTP 6 Digit & Waktu Kedaluwarsa (10 Menit)
        $otpCode = sprintf("%06d", random_int(100000, 999999));
        $data['otp_code'] = $otpCode;
        $data['otp_expires_at'] = now()->addMinutes(10);

        $user = $this->userRepository->create($data);
        
        // Simpan info sesi verifikasi (tanpa login otomatis)
        session([
            'verify_user_id' => $user->id,
            'verify_email' => $user->email,
        ]);

        // Pengiriman Email Asli ke Gmail User
        try {
            Mail::to($user->email)->send(new OtpVerificationMail($otpCode, $user->name));
            Log::info("Email OTP berhasil dikirimkan ke {$user->email}");
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim email OTP ke {$user->email}: " . $e->getMessage());
        }

        return $user;
    }

    public function verifyOtp(User $user, string $otp): array
    {
        $submittedOtp = trim($otp);

        if (!$user->otp_code || !$user->otp_expires_at) {
            return [
                'success' => false,
                'message' => 'Kode OTP tidak ditemukan atau telah kedaluwarsa. Silakan minta kode OTP baru.',
            ];
        }

        // Periksa apakah waktu OTP sudah kedaluwarsa
        if (now()->greaterThan($user->otp_expires_at)) {
            // Invalidasi / bersihkan OTP yang sudah expired secara langsung di database
            $user->forceFill([
                'otp_code' => null,
                'otp_expires_at' => null,
            ])->save();

            return [
                'success' => false,
                'message' => 'Kode OTP telah kedaluwarsa. Silakan minta kode OTP baru.',
            ];
        }

        // Periksa kesesuaian kode OTP
        if ($user->otp_code !== $submittedOtp) {
            return [
                'success' => false,
                'message' => 'Kode OTP yang Anda masukkan salah. Silakan periksa kembali.',
            ];
        }

        // Verifikasi OTP Berhasil
        $user->forceFill([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ])->save();

        // Pastikan user tidak terautentikasi dan hapus sesi verifikasi
        Auth::logout();
        session()->forget(['verify_user_id', 'verify_email']);

        return [
            'success' => true,
            'message' => 'Verifikasi email berhasil! Silakan masuk (login) terlebih dahulu menggunakan email dan kata sandi Anda.',
        ];
    }

    public function resendOtp(User $user): string
    {
        $otpCode = sprintf("%06d", random_int(100000, 999999));

        $user->forceFill([
            'otp_code' => $otpCode,
            'otp_expires_at' => now()->addMinutes(10),
        ])->save();

        // Pengiriman Ulang Email OTP Asli ke Gmail User
        try {
            Mail::to($user->email)->send(new OtpVerificationMail($otpCode, $user->name));
            Log::info("Email OTP baru berhasil dikirimkan ulang ke {$user->email}");
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim ulang email OTP ke {$user->email}: " . $e->getMessage());
        }

        return $otpCode;
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}

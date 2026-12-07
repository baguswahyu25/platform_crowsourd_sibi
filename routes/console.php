<?php

use App\Models\DatasetNeed;
use App\Models\User;
use Database\Seeders\SibiMasterTaxonomySeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sibi:taxonomy-dry-run', function () {
    $plan = app(SibiMasterTaxonomySeeder::class)->plan(DatasetNeed::query()->orderBy('id')->get());

    $this->line(json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
})->purpose('Laporkan penambahan, konflik, dan calon penonaktifan taksonomi tanpa menulis database');

Artisan::command('sibi:create-staff {role : admin atau validator}', function () {
    $role = $this->argument('role');
    if (!in_array($role, ['admin', 'validator'], true) || !$this->input->isInteractive()) {
        $this->error('Pilih admin atau validator dan jalankan dari terminal interaktif.');

        return 1;
    }

    $name = trim((string) $this->ask('Nama'));
    $email = mb_strtolower(trim((string) $this->ask('Alamat email petugas yang sudah dikonfirmasi')));
    $password = $this->secret('Kata sandi unik (minimal 16 karakter)', false);
    $confirmed = $this->secret('Ulangi kata sandi', false);
    $validator = Validator::make([
        'name' => $name, 'email' => $email, 'password' => $password,
        'password_confirmation' => $confirmed,
    ], [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', Rule::unique('users')],
        'password' => ['required', 'string', 'min:16', 'confirmed'],
    ]);
    if ($validator->fails() || strlen((string) $password) > 72 || str_contains((string) $password, "\0")) {
        $this->error('Nama, email, atau kata sandi tidak valid, atau email sudah terdaftar.');

        return 1;
    }

    $user = new User([
        'name' => $name, 'email' => $email, 'password' => $password,
        'role' => $role, 'is_active' => true,
    ]);
    $user->email_verified_at = now();
    $user->save();
    $this->info('Akun petugas berhasil dibuat.');

    return 0;
})->purpose('Buat akun petugas awal tanpa kata sandi bawaan');

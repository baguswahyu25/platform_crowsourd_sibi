<?php

namespace Tests\Feature;

use App\Enums\DatasetNeedStatus;
use App\Enums\DatasetStatus;
use App\Enums\PriorityLevel;
use App\Enums\UserRole;
use App\Models\Dataset;
use App\Models\DatasetNeed;
use App\Models\User;
use App\Services\SibiTaxonomyService;
use App\Services\ValidationService;
use Database\Seeders\SibiMasterTaxonomySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Guard the disposable database before the migration trait runs.
 */
class SibiTaxonomyStructureTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as private refreshIsolatedDatabase;
    }

    public function refreshDatabase(): void
    {
        // The trait migrates during setup, so verify the connection before calling it.
        $this->assertSame('testing', app()->environment());
        $this->assertFalse(app()->configurationIsCached());
        $driver = config('database.default');
        $this->assertContains($driver, ['sqlite', 'pgsql']);
        $connection = config('database.connections.' . $driver);
        $this->assertSame($driver, $connection['driver']);
        $this->assertEmpty($connection['url'] ?? null);
        if ($driver === 'pgsql') {
            $this->assertContains($connection['host'], ['127.0.0.1', '::1']);
            $this->assertMatchesRegularExpression('/^(?:sibi_regression_test|sibi_test_[a-z0-9_]+)$/D', $connection['database']);
            $this->assertSame(getenv('SIBI_DISPOSABLE_PG_DATABASE'), $connection['database']);
            $this->assertArrayNotHasKey('read', $connection);
            $this->assertArrayNotHasKey('write', $connection);
        } else {
            $this->assertSame(':memory:', $connection['database']);
        }

        config(['filesystems.disks.r2.key' => null]);

        $this->refreshIsolatedDatabase();
    }

    public function test_password_reset_enforces_configured_expiry_and_single_use(): void
    {
        $this->freezeTime(function () {
            $broker = config('auth.defaults.passwords');
            $this->assertSame(60, config("auth.passwords.{$broker}.expire"));

            foreach ([0, 59, 60, 61, 120] as $minutes) {
                $user = User::factory()->create();
                $token = \Illuminate\Support\Str::random(64);
                $oldHash = $user->password;
                $password = 'Fixture!Updated98';
                $payload = [
                    'email' => $user->email, 'token' => $token,
                    'password' => $password, 'password_confirmation' => $password,
                ];
                \Illuminate\Support\Facades\DB::table('password_reset_tokens')->insert([
                    'email' => $user->email, 'token' => Hash::make($token),
                    'created_at' => now()->subMinutes($minutes),
                ]);

                $this->from(route('auth.forgot-password'))->post(route('auth.reset-password.store'),
                    array_replace($payload, ['token' => 'incorrect']))->assertSessionHasErrors('email');
                $other = User::factory()->create();
                $otherHash = $other->password;
                $this->post(route('auth.reset-password.store'), array_replace($payload, ['email' => $other->email]))
                    ->assertSessionHasErrors('email');
                $this->assertSame($otherHash, $other->fresh()->password);

                $response = $this->post(route('auth.reset-password.store'), $payload);
                if ($minutes < 60) {
                    $response->assertRedirect(route('auth.login'));
                    $this->assertTrue(Hash::check($password, $user->fresh()->password));
                } else {
                    $response->assertRedirect(route('auth.forgot-password'))->assertSessionHasErrors('email');
                    $this->assertSame($oldHash, $user->fresh()->password);
                    $this->assertTrue(Hash::check('password', $user->fresh()->password));
                }

                $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
                $hash = $user->fresh()->password;
                $this->post(route('auth.reset-password.store'), $payload)->assertSessionHasErrors('email');
                $this->assertSame($hash, $user->fresh()->password);
            }
        });
    }

    public function test_admin_accounts_enforce_role_and_preserve_relations_on_deactivation(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $contributor = User::factory()->create(['role' => UserRole::CONTRIBUTOR]);
        $payload = ['name' => 'Pengguna uji', 'email' => 'Fixture@Example.test', 'role' => 'validator',
            'password' => 'Example!Fixture2026', 'password_confirmation' => 'Example!Fixture2026'];
        $this->actingAs($contributor)->post(route('admin.pengguna.store'), $payload)->assertForbidden();
        $this->actingAs($admin)->post(route('admin.pengguna.store'), $payload)->assertSessionHas('success');
        $created = User::where('email', 'fixture@example.test')->firstOrFail();
        $this->assertNull($created->email_verified_at);
        $this->assertTrue(Hash::check($payload['password'], $created->password));
        $this->post(route('admin.pengguna.store'), $payload)->assertSessionHasErrors('email');
        $this->patch(route('admin.pengguna.update', $admin), ['is_active' => 0])->assertSessionHasErrors('is_active');
        $this->patch(route('admin.pengguna.update', $admin), ['role' => 'contributor'])->assertSessionHasErrors('role');
        $this->patch(route('admin.pengguna.update', $created), ['role' => 'contributor'])->assertSessionHas('success');
        $this->assertSame(UserRole::CONTRIBUTOR, $created->fresh()->role);

        $video = Dataset::create(['user_id' => $contributor->id, 'title' => 'QA', 'category' => 'Alfabet',
            'sign_label' => 'A', 'file_path' => 'datasets/fixture.mp4']);
        $this->patch(route('admin.pengguna.update', $contributor), ['is_active' => 0])->assertSessionHas('success');
        $this->assertFalse($contributor->fresh()->is_active);
        $this->assertDatabaseHas('datasets', ['id' => $video->id, 'user_id' => $contributor->id]);
        Http::fake(['https://challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        config(['services.turnstile.site_key' => 'site-mock', 'services.turnstile.secret_key' => 'secret-mock']);
        $this->actingAs($contributor->fresh())->get(route('profile.index'))->assertRedirect(route('auth.login'));
        $this->assertGuest();
        $this->post(route('auth.login.store'), [
            'email' => $contributor->email, 'password' => 'password', 'cf-turnstile-response' => 'inactive-login',
        ])->assertSessionHasErrors('email');
        $this->actingAs($admin)->patch(route('admin.pengguna.update', $contributor), ['is_active' => 1])
            ->assertSessionHas('success');
        $this->assertTrue($contributor->fresh()->is_active);
        $this->actingAs($contributor->fresh())->withSession(['account_access_version' => 0])
            ->get(route('profile.index'))->assertRedirect(route('auth.login'));
        $this->post(route('auth.login.store'), [
            'email' => $contributor->email, 'password' => 'password', 'cf-turnstile-response' => 'reactivated-login',
        ])->assertRedirect(route('contributor.dashboard'));
        $this->get(route('profile.index'))->assertOk();
    }

    public function test_rejection_retains_metadata_feedback_and_private_repository_state(): void
    {
        Storage::fake('public')->put('datasets/candidate.mp4', 'fixture');
        $this->seed(DatabaseSeeder::class);
        $contributor = User::factory()->create(['role' => UserRole::CONTRIBUTOR]);
        $validator = User::factory()->create(['role' => UserRole::VALIDATOR]);
        $need = DatasetNeed::where('title', 'A')->firstOrFail();
        $need->update(['current_count' => 1]);
        $row = Dataset::create([
            'user_id' => $contributor->id, 'dataset_need_id' => $need->id, 'category' => 'Alfabet',
            'title' => 'Kandidat QA', 'sign_label' => 'A', 'file_path' => 'datasets/candidate.mp4',
            'status' => DatasetStatus::WAITING_EXPERT_VALIDATION, 'auto_validation_status' => 'passed',
            'requires_layered_validation' => true,
        ]);
        $this->actingAs($validator)->post(route('validator.process', $row), [
            'status' => 'rejected', 'notes' => 'Komentar sintetis penolakan',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('validations', [
            'dataset_id' => $row->id, 'validator_id' => $validator->id, 'status' => 'rejected',
            'feedback' => 'Komentar sintetis penolakan',
        ]);
        $this->assertNotNull($row->validation->created_at);
        $this->assertDatabaseHas('datasets', ['id' => $row->id, 'status' => 'rejected', 'dataset_need_id' => $need->id]);
        $this->post(route('validator.process', $row), ['status' => 'rejected'])->assertSessionHas('error');
        $this->assertSame(0, $need->fresh()->current_count);
        $this->assertDatabaseCount('validations', 1);
        $this->get(route('validator.riwayat'))->assertOk()->assertSee('Komentar sintetis penolakan');
        $this->actingAs($contributor)->get(route('contributor.dataset.index'))->assertOk()->assertSee('Komentar sintetis penolakan');
        $this->get(route('repository.show', $row))->assertNotFound();
        $this->get(route('repository.download', $row))->assertNotFound();
        Storage::disk('public')->assertExists('datasets/candidate.mp4');
    }

    public function test_only_new_layered_approvals_are_public_and_report_preserves_legacy_distinction(): void
    {
        $user = User::factory()->create(['role' => UserRole::ADMIN]);
        $common = ['user_id' => $user->id, 'category' => 'Alfabet', 'sign_label' => 'A',
            'file_path' => 'datasets/legacy.mp4', 'status' => 'validated', 'auto_validation_status' => 'passed'];
        $legacy = Dataset::create(['title' => 'Legacy QA', 'requires_layered_validation' => false] + $common);
        $new = Dataset::create(['title' => 'Baru belum disetujui QA', 'requires_layered_validation' => true] + $common);
        $this->get(route('repository.index'))->assertOk()->assertSee('Legacy QA')->assertDontSee('Baru belum disetujui QA');
        $this->get(route('repository.show', $legacy))->assertOk()->assertSee('Catatan validator tidak tersedia');
        $this->get(route('repository.show', $new))->assertNotFound();
        $this->get(route('repository.download', $new))->assertNotFound();
        $this->assertSame(0, Dataset::layeredValidated()->count());

        \App\Models\InitialValidationAttempt::create([
            'user_id' => $user->id, 'category_id' => 'word', 'sign_label' => 'Aku', 'status' => 'quality_failed',
        ]);
        $report = $this->actingAs($user)->get(route('admin.laporan.index', ['category' => 'alphabet']));
        $report->assertOk()->assertSee('id="sibi-report-print"', false)->assertSee('window.print()', false)
            ->assertViewHas('approvedCount', 0)
            ->assertViewHas('attempts', fn ($a) => $a->sum() === 0);
        $this->assertSame(1, preg_match('/<section id="sibi-report-print".*?<\/section>/s', $report->getContent(), $printed));
        $this->assertStringNotContainsString($user->email, $printed[0]);
    }

    public function test_quality_failure_and_system_failure_are_persisted_without_candidate(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create(['role' => UserRole::CONTRIBUTOR]);
        $this->actingAs($user);
        $payload = ['category_id' => 'alphabet', 'subcategory' => 'Huruf', 'sign_label' => 'A'];
        Process::fake(['*' => Process::sequence()
            ->push(Process::result(output: json_encode(['success' => true, 'validation_status' => 'failed',
                'brightness' => ['score' => 32], 'failure_reasons' => ['Fixture gelap']])))
            ->push(Process::result(output: '', exitCode: 1))]);
        $this->post(route('contributor.dataset.store'), $payload + [
            'dataset_file' => UploadedFile::fake()->createWithContent('gelap.mp4', 'fixture'),
        ])->assertRedirect();
        $this->post(route('contributor.dataset.store'), $payload + [
            'dataset_file' => UploadedFile::fake()->createWithContent('sistem.mp4', 'fixture'),
        ])->assertSessionHasErrors('dataset_file');
        $this->assertDatabaseCount('datasets', 0);
        $attempts = \App\Models\InitialValidationAttempt::orderBy('id')->get();
        $this->assertSame(['quality_failed', 'system_error'], $attempts->pluck('status')->all());
        $this->assertSame(['Fixture gelap'], $attempts->first()->failure_reasons);
        $this->assertSame(32, $attempts->first()->indicators['brightness']['score']);
        $this->assertSame([], Storage::disk('public')->allFiles('datasets'));
        $this->get(route('contributor.dataset.index'))->assertOk()->assertSee('Fixture gelap');
    }

    public function test_master_taxonomy_counts_and_structure_match_specification(): void
    {
        $categories = SibiTaxonomyService::categories();
        $this->assertSame(['alphabet', 'word', 'idiom_expression', 'sentence', 'short_story'], array_keys($categories));

        // 1 & 2 & 3. Alfabet -> Huruf (26) & Angka (10)
        $this->assertSame(['Huruf', 'Angka'], SibiTaxonomyService::subcategoriesFor('alphabet'));
        $huruf = SibiTaxonomyService::labelsFor('alphabet', 'Huruf');
        $angka = SibiTaxonomyService::labelsFor('alphabet', 'Angka');
        $this->assertCount(26, $huruf);
        $this->assertSame('A', $huruf[0]);
        $this->assertSame('Z', $huruf[25]);
        $this->assertCount(10, $angka);
        $this->assertSame(['1', '2', '3', '4', '5', '6', '7', '8', '9', '10'], $angka);

        // 4. Kata Ganti Diri (6)
        $gantiDiri = SibiTaxonomyService::labelsFor('word', 'Kata Ganti Diri');
        $this->assertSame(['Aku', 'Saya', 'Kamu', 'Dia', 'Kami', 'Mereka'], $gantiDiri);

        // 5. Kata Kerja (32 termasuk 2 versi Bangun)
        $kataKerja = SibiTaxonomyService::labelsFor('word', 'Kata Kerja');
        $this->assertCount(32, $kataKerja);
        $this->assertContains('Bangun (Versi 1)', $kataKerja);
        $this->assertContains('Bangun (Versi 2)', $kataKerja);

        // 6. Kata Benda (4 kelompok, total 31)
        $groups = SibiTaxonomyService::groupsFor('word', 'Kata Benda');
        $this->assertSame(['Anggota Tubuh', 'Pakaian', 'Alat Tulis', 'Alat Makan'], $groups);
        $this->assertCount(17, SibiTaxonomyService::labelsFor('word', 'Kata Benda', 'Anggota Tubuh'));
        $this->assertCount(6, SibiTaxonomyService::labelsFor('word', 'Kata Benda', 'Pakaian'));
        $this->assertCount(3, SibiTaxonomyService::labelsFor('word', 'Kata Benda', 'Alat Tulis'));
        $this->assertCount(5, SibiTaxonomyService::labelsFor('word', 'Kata Benda', 'Alat Makan'));
        $this->assertCount(31, SibiTaxonomyService::labelsFor('word', 'Kata Benda'));

        // 7. Kata Sifat (32)
        $kataSifat = SibiTaxonomyService::labelsFor('word', 'Kata Sifat');
        $this->assertCount(32, $kataSifat);

        // 8. Idiom/Ungkapan/Kata Majemuk (7, tanpa subkategori)
        $this->assertFalse(SibiTaxonomyService::hasSubcategories('idiom_expression'));
        $this->assertSame([], SibiTaxonomyService::subcategoriesFor('idiom_expression'));
        $idioms = SibiTaxonomyService::labelsFor('idiom_expression');
        $this->assertCount(7, $idioms);
        $this->assertSame([
            'Selamat pagi',
            'Selamat siang',
            'Selamat malam',
            'Selamat datang',
            'Selamat tinggal',
            'Selamat ulang tahun',
            'Terima kasih',
        ], $idioms);

        // Total keseluruhan = 144 pilihan isyarat (143 kata dasar + 2 versi Bangun)
        $this->assertCount(144, SibiTaxonomyService::allCanonicalItems());
    }

    public function test_clean_bootstrap_seeds_only_the_canonical_master(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('dataset_needs', 144);
        $this->assertSame(144, DatasetNeed::where('status', 'active')->where('current_count', 0)->count());
        $plan = app(SibiMasterTaxonomySeeder::class)->plan(DatasetNeed::all());
        $this->assertCount(144, $plan['canonical']);
        foreach (['legacy', 'dynamic', 'add', 'conflicts'] as $key) {
            $this->assertSame([], $plan[$key]);
        }
        foreach (['users', 'datasets', 'validations', 'sessions', 'password_reset_tokens', 'jobs', 'failed_jobs'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $need = DatasetNeed::firstOrFail();
        $need->update(['current_count' => 31]);
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('dataset_needs', 144);
        $this->assertSame(31, $need->fresh()->current_count);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_role_login_and_dashboard_access(): void
    {
        Http::fake(['https://challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        config(['services.turnstile.site_key' => 'site-mock', 'services.turnstile.secret_key' => 'test-only']);
        foreach ([UserRole::ADMIN, UserRole::CONTRIBUTOR, UserRole::VALIDATOR] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->post(route('auth.login.store'), [
                'email' => $user->email, 'password' => 'password', 'cf-turnstile-response' => 'local-test-response-'.$role->value,
            ])->assertSessionDoesntHaveErrors()->assertRedirect(route($role->value.'.dashboard'));
            $this->get(route($role->value.'.dashboard'))->assertOk();
            $this->get(route($role === UserRole::ADMIN ? 'validator.dashboard' : 'admin.dashboard'))->assertForbidden();
            $this->post(route('auth.logout'));
        }
    }

    public function test_staff_provisioning_uses_a_new_secret_and_rejects_duplicates(): void
    {
        $password = str_repeat('qa-', 7);
        foreach ([UserRole::ADMIN, UserRole::VALIDATOR] as $role) {
            $email = $role->value.'@example.test';
            $this->artisan('sibi:create-staff', ['role' => $role->value])
                ->expectsQuestion('Nama', 'Petugas uji')
                ->expectsQuestion('Alamat email petugas yang sudah dikonfirmasi', $email)
                ->expectsQuestion('Kata sandi unik (minimal 16 karakter)', $password)
                ->expectsQuestion('Ulangi kata sandi', $password)
                ->assertSuccessful();
            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->assertNotNull($user->email_verified_at);
            $this->assertTrue(Hash::check($password, $user->password));
        }
        $this->artisan('sibi:create-staff', ['role' => 'admin'])
            ->expectsQuestion('Nama', 'Petugas uji')
            ->expectsQuestion('Alamat email petugas yang sudah dikonfirmasi', 'admin@example.test')
            ->expectsQuestion('Kata sandi unik (minimal 16 karakter)', $password)
            ->expectsQuestion('Ulangi kata sandi', $password)
            ->assertFailed();
        $this->assertDatabaseCount('users', 2);
    }

    public function test_turnstile_protects_login_and_register_in_production(): void
    {
        app()->instance('env', 'production');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        Mail::fake();
        config(['services.turnstile.site_key' => 'mock-site', 'services.turnstile.secret_key' => 'mock-secret']);
        $user = User::factory()->create();
        $login = ['email' => $user->email, 'password' => 'wrong-password'];
        $registration = [
            'name' => 'Kontributor QA', 'email' => 'turnstile@example.test',
            'password' => 'Example!2026', 'password_confirmation' => 'Example!2026',
        ];
        $endpoint = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
        Http::preventStrayRequests();
        $reply = Http::response(['success' => true]);
        Http::fake([$endpoint => function () use (&$reply) {
            return $reply;
        }]);

        foreach (['auth.login.store' => $login, 'auth.register.store' => $registration] as $route => $data) {
            $this->post(route($route), $data)->assertSessionHasErrors('cf-turnstile-response');
            foreach (['XXXX.DUMMY.TOKEN.XXXX', '1x'.str_repeat('0', 20).'AA', ['not-a-string'], str_repeat('a', 2049)] as $token) {
                $this->post(route($route), $data + ['cf-turnstile-response' => $token])
                    ->assertSessionHasErrors('turnstile')->assertSessionMissing('_old_input.cf-turnstile-response');
            }
        }
        Http::assertNothingSent();

        foreach ([
            'site_key' => ['', '2x'.str_repeat('0', 20).'AB'],
            'secret_key' => ['', '3x'.str_repeat('0', 31).'AA'],
        ] as $key => $invalidValues) {
            $original = config('services.turnstile.'.$key);
            foreach ($invalidValues as $value) {
                config(['services.turnstile.'.$key => $value]);
                $this->post(route('auth.login.store'), $login + ['cf-turnstile-response' => 'mock-token'])
                    ->assertSessionHasErrors('turnstile');
            }
            config(['services.turnstile.'.$key => $original]);
        }
        Http::assertNothingSent();

        foreach ([
            Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]),
            Http::response(['success' => false, 'error-codes' => ['timeout-or-duplicate']]),
            Http::response('malformed JSON'),
            Http::response(['success' => 'true']),
            Http::response(['success' => true], 503),
            Http::failedConnection(),
            Http::failedConnection('cURL error 28: Operation timed out'),
        ] as $failure) {
            $reply = $failure;
            foreach (['auth.login.store' => $login, 'auth.register.store' => $registration] as $route => $data) {
                $this->post(route($route), $data + ['cf-turnstile-response' => 'mock-invalid'])
                    ->assertSessionHasErrors('turnstile');
            }
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();

        $reply = Http::response(['success' => true]);
        $this->post(route('auth.login.store'), $login + ['cf-turnstile-response' => 'verified-login'])
            ->assertSessionHasErrors('email')->assertSessionMissing('_old_input.cf-turnstile-response');
        $this->assertGuest();
        $this->post(route('auth.login.store'), ['password' => 'password'] + $login + ['cf-turnstile-response' => 'verified-login'])
            ->assertSessionHasErrors('turnstile');
        $this->post(route('auth.register.store'), $registration + ['cf-turnstile-response' => 'verified-register'])
            ->assertRedirect(route('auth.verify-email'));
        $this->assertDatabaseHas('users', ['email' => $registration['email'], 'role' => 'contributor']);
        $this->assertGuest();
        Http::assertSent(fn ($request) => $request->url() === $endpoint
            && $request->method() === 'POST'
            && $request['secret'] === 'mock-secret'
            && $request['response'] === 'verified-register');
    }

    public function test_r2_publication_uses_confirmed_object_before_marking_validated(): void
    {
        Storage::fake('public')->put('datasets/a.mp4', 'video fixture');
        $r2 = Storage::fake('r2');
        config([
            'filesystems.disks.r2.key' => 'test', 'filesystems.disks.r2.secret' => 'test',
            'filesystems.disks.r2.bucket' => 'test', 'filesystems.disks.r2.url' => 'https://example.test',
        ]);
        $validator = User::factory()->create(['role' => UserRole::VALIDATOR]);
        $dataset = Dataset::create([
            'user_id' => User::factory()->create()->id, 'title' => 'A', 'category' => 'Alfabet',
            'sign_label' => 'A', 'file_path' => 'datasets/a.mp4', 'auto_validation_status' => 'passed',
            'status' => DatasetStatus::WAITING_EXPERT_VALIDATION,
        ]);
        $this->actingAs($validator)->post(route('validator.process', $dataset), ['status' => 'validated'])
            ->assertSessionHas('success');
        $r2->assertExists('repository/a.mp4');
        $this->assertSame('video fixture', $r2->get('repository/a.mp4'));
        $this->assertSame(DatasetStatus::VALIDATED, $dataset->fresh()->status);
        $this->assertSame('https://example.test/repository/a.mp4', $dataset->fresh()->file_path);
        $this->assertDatabaseCount('validations', 1);
    }

    public function test_missing_source_and_failed_publication_leave_dataset_in_queue(): void
    {
        $disk = Storage::fake('public');
        $validator = User::factory()->create(['role' => UserRole::VALIDATOR]);
        $dataset = Dataset::create([
            'user_id' => User::factory()->create()->id, 'title' => 'A', 'category' => 'Alfabet',
            'sign_label' => 'A', 'file_path' => 'datasets/a.mp4', 'auto_validation_status' => 'passed',
            'status' => DatasetStatus::WAITING_EXPERT_VALIDATION,
        ]);
        $this->actingAs($validator)->from(route('validator.detail', $dataset))->post(route('validator.process', $dataset), [
            'status' => 'validated',
        ])->assertRedirect(route('validator.detail', $dataset))->assertSessionHas('error');

        $disk->put($dataset->file_path, 'video fixture');
        $failingDisk = \Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('exists')->with($dataset->file_path)->andReturnTrue();
        $failingDisk->shouldReceive('size')->with($dataset->file_path)->andReturn(13);
        $failingDisk->shouldReceive('copy')->with($dataset->file_path, 'repository/a.mp4')->once()->andReturnFalse();
        Storage::set('public', $failingDisk);
        $this->post(route('validator.process', $dataset), ['status' => 'validated'])->assertSessionHas('error');

        $this->assertSame(DatasetStatus::WAITING_EXPERT_VALIDATION, $dataset->fresh()->status);
        $this->assertSame('datasets/a.mp4', $dataset->fresh()->file_path);
        $this->assertDatabaseCount('validations', 0);
        $disk->assertExists('datasets/a.mp4');
        $this->get(route('repository.show', $dataset))->assertNotFound();
    }

    public function test_real_opencv_and_expert_flow_on_disposable_database(): void
    {
        $passed = getenv('SIBI_TEST_VIDEO_PASS');
        $failed = getenv('SIBI_TEST_VIDEO_FAIL');
        if (!$passed || !$failed) {
            $this->markTestSkipped('Sediakan dua berkas sintetis dalam lingkungan disposable.');
        }

        $this->seed(DatabaseSeeder::class);
        $contributor = User::factory()->create(['role' => UserRole::CONTRIBUTOR]);
        $validator = User::factory()->create(['role' => UserRole::VALIDATOR]);
        $need = DatasetNeed::where('title', 'A')->firstOrFail();
        $fixed = ['category_id' => 'alphabet', 'subcategory' => 'Huruf', 'sign_label' => 'A'];
        $payloads = [
            $fixed,
            ['category_id' => 'sentence', 'sentence_content' => 'Kalimat pengujian'],
            ['category_id' => 'short_story', 'title' => 'Cerpen pengujian', 'sign_label' => 'Cerita', 'story_content' => 'Naskah pengujian'],
        ];
        $this->actingAs($contributor);
        foreach ($payloads as $payload) {
            $this->post(route('contributor.dataset.store'), $payload + [
                'dataset_file' => new UploadedFile($passed, 'sintetis.mp4', 'video/mp4', null, true),
            ])->assertSessionDoesntHaveErrors()->assertRedirect();
        }
        $this->post(route('contributor.dataset.store'), $fixed + [
            'dataset_file' => new UploadedFile($failed, 'gelap.mp4', 'video/mp4', null, true),
        ])->assertRedirect(route('contributor.dataset.ai_check_failed', ['need_id' => $need->id]));
        $this->assertDatabaseCount('datasets', 3);
        $this->assertSame(3, Dataset::where('auto_validation_status', 'passed')->count());
        $alphabet = Dataset::where('category', 'Alfabet')->firstOrFail();
        $sentence = Dataset::where('category', 'Kalimat')->firstOrFail();

        $this->assertStringStartsWith('candidates/', $alphabet->file_path);
        Storage::disk('public')->assertMissing($alphabet->file_path);
        $this->assertNotNull($alphabet->privateMediaPath());
        $this->get(route('dataset.media', $alphabet), ['Range' => 'bytes=0-31'])
            ->assertStatus(206)->assertHeader('Content-Length', '32');
        $other = User::factory()->create(['role' => UserRole::CONTRIBUTOR]);
        $this->actingAs($other)->get(route('dataset.media', $alphabet))->assertForbidden();
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $this->actingAs($admin)->get(route('dataset.media', $alphabet))->assertOk();
        $this->actingAs($validator)->get(route('dataset.media', $alphabet))->assertOk();
        $this->get(route('repository.media', $alphabet))->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get(route('dataset.media', $alphabet))->assertRedirect(route('auth.login'));
        $this->get(route('repository.media', $alphabet))->assertNotFound();

        $this->actingAs($validator)->get(route('validator.antrean'))->assertOk();
        $this->post(route('validator.process', $alphabet), ['status' => 'validated'])->assertSessionHas('success');
        $this->post(route('validator.process', $sentence), ['status' => 'rejected'])->assertSessionHas('success');
        $this->assertDatabaseHas('datasets', ['id' => $sentence->id, 'status' => 'rejected']);
        $this->assertDatabaseHas('validations', ['dataset_id' => $sentence->id, 'validator_id' => $validator->id, 'status' => 'rejected']);
        $this->assertDatabaseHas('validations', ['dataset_id' => $alphabet->id, 'validator_id' => $validator->id, 'status' => 'validated']);
        $this->get(route('repository.index', ['category' => 'alphabet']))->assertOk()->assertSee($alphabet->title);
        $this->get(route('repository.index', ['category' => 'short_story']))->assertOk()->assertDontSee($alphabet->title);
        $this->get(route('repository.download', $alphabet))->assertOk()->assertDownload();
        $this->get(route('repository.media', $alphabet), ['Range' => 'bytes=0-31'])->assertStatus(206);
        $this->get(route('repository.media', $sentence))->assertNotFound();
        Storage::disk('dataset_candidates')->delete($alphabet->fresh()->file_path);
        $this->get(route('repository.download', $alphabet))->assertNotFound();
    }

    public function test_seeder_is_idempotent_preserves_legacy_data_and_preserves_counts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $contributor = User::factory()->create(['role' => UserRole::CONTRIBUTOR, 'is_active' => true]);

        // Simulasikan data lama sebelum pembaruan
        $legacyHurufA = DatasetNeed::create([
            'title' => 'Huruf A',
            'category' => 'Abjad',
            'category_id' => 'alphabet',
            'subcategory' => 'letters',
            'description' => 'Data lama huruf A',
            'current_count' => 2,
            'priority' => PriorityLevel::HIGH,
            'status' => DatasetNeedStatus::ACTIVE,
            'created_by' => $admin->id,
        ]);

        $legacyUnused = DatasetNeed::create([
            'title' => 'BERDIRI',
            'category' => 'Kata',
            'category_id' => 'word',
            'subcategory' => 'Kata kerja (kata dasar)',
            'description' => 'Data lama tidak ada di daftar baru',
            'current_count' => 0,
            'priority' => PriorityLevel::HIGH,
            'status' => DatasetNeedStatus::ACTIVE,
            'created_by' => $admin->id,
        ]);

        $legacyDataset = Dataset::create([
            'user_id' => $contributor->id,
            'dataset_need_id' => $legacyHurufA->id,
            'title' => 'Peragaan Huruf A',
            'category' => 'Abjad',
            'subcategory' => 'letters',
            'sign_label' => 'Huruf A',
            'file_path' => 'datasets/legacy_sample.mp4',
            'file_type' => 'mp4',
            'file_size' => 1024,
            'auto_validation_status' => 'passed',
            'status' => DatasetStatus::WAITING_EXPERT_VALIDATION,
        ]);

        // Jalankan seeder kali pertama
        $this->seed(SibiMasterTaxonomySeeder::class);

        $this->assertSame(146, DatasetNeed::where('status', DatasetNeedStatus::ACTIVE->value)->count());
        $this->assertSame(0, DatasetNeed::where('status', DatasetNeedStatus::INACTIVE->value)->count());

        // Ubah current_count pada salah satu label baru dan jalankan seeder lagi (uji idempotensi)
        $needMakan = DatasetNeed::where('title', 'Makan')->where('category', 'Kata')->firstOrFail();
        $needMakan->increment('current_count', 5);

        $needMakan->update(['description' => 'Catatan penelitian yang sudah ada']);
        $this->seed(SibiMasterTaxonomySeeder::class);

        // Tidak boleh ada duplikasi dan current_count tidak boleh ter-reset
        $this->assertSame(146, DatasetNeed::where('status', DatasetNeedStatus::ACTIVE->value)->count());
        $this->assertSame(146, DatasetNeed::count());
        $this->assertSame(5, $needMakan->fresh()->current_count);
        $this->assertSame('Catatan penelitian yang sudah ada', $needMakan->fresh()->description);

        // Data lama dan video lama tetap utuh & tidak diubah labelnya
        $legacyHurufA->refresh();
        $legacyDataset->refresh();
        $this->assertSame(DatasetNeedStatus::ACTIVE, $legacyHurufA->status);
        $this->assertSame(2, $legacyHurufA->current_count);
        $this->assertSame('Abjad', $legacyDataset->category);
        $this->assertSame('Huruf A', $legacyDataset->sign_label);
        $this->assertSame($legacyHurufA->id, $legacyDataset->dataset_need_id);
        $this->assertSame(DatasetNeedStatus::ACTIVE, $legacyUnused->fresh()->status);
    }

    public function test_seeder_preserves_existing_dynamic_needs_and_reports_historical_identity_conflicts(): void
    {
        $dynamic = DatasetNeed::create([
            'title' => 'Naskah lama',
            'category' => 'Cerita Pendek',
            'category_id' => 'short_story',
            'subcategory' => 'short_story',
            'description' => 'Metadata historis',
            'current_count' => 4,
            'priority' => PriorityLevel::HIGH,
            'status' => DatasetNeedStatus::FULFILLED,
        ]);
        $conflict = DatasetNeed::create([
            'title' => 'MAKAN',
            'category' => 'Kata',
            'category_id' => 'word',
            'subcategory' => 'Kata Kerja (Kata Dasar)',
            'priority' => PriorityLevel::MEDIUM,
            'status' => DatasetNeedStatus::ACTIVE,
        ]);

        $dynamic->refresh();
        $conflict->refresh();
        $seeder = app(SibiMasterTaxonomySeeder::class);
        $plan = $seeder->plan(DatasetNeed::query()->get());
        $this->assertCount(143, $plan['add']);
        $this->assertSame([$dynamic->id], array_column($plan['historical_aliases'], 'id'));
        $this->assertSame([$conflict->id], $plan['conflicts'][0]['need_ids']);
        $this->assertDatabaseCount('dataset_needs', 2);

        $this->seed(SibiMasterTaxonomySeeder::class);
        $this->seed(SibiMasterTaxonomySeeder::class);

        $this->assertDatabaseCount('dataset_needs', 145);
        $this->assertSame($dynamic->getAttributes(), $dynamic->fresh()->getAttributes());
        $this->assertSame($conflict->getAttributes(), $conflict->fresh()->getAttributes());
    }

    public function test_admin_can_view_create_edit_and_reject_invalid_or_duplicate_needs(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $this->actingAs($admin);

        // Buat 1 need resmi terlebih dahulu
        $resCreate = $this->post(route('admin.kebutuhan.store'), [
            'category_id' => 'word',
            'subcategory' => 'Kata Benda',
            'word_group' => 'Anggota Tubuh',
            'title' => 'Rambut',
            'priority' => 'high',
        ]);
        $resCreate->assertRedirect(route('admin.kebutuhan.index'));
        $resCreate->assertSessionHas('success');

        $rambut = DatasetNeed::where('title', 'Rambut')->firstOrFail();
        $this->assertSame('Kata', $rambut->category);
        $this->assertSame('Kata Benda', $rambut->subcategory);
        $this->assertSame('Anggota Tubuh', $rambut->group_name);

        // Tolak duplikasi
        $resDup = $this->post(route('admin.kebutuhan.store'), [
            'category_id' => 'word',
            'subcategory' => 'Kata Benda',
            'word_group' => 'Anggota Tubuh',
            'title' => 'Rambut',
            'priority' => 'medium',
        ]);
        $resDup->assertSessionHasErrors('title');
        $this->assertSame(1, DatasetNeed::where('title', 'Rambut')->count());

        // Tolak kombinasi kategori-kelompok-label yang salah (Rambut bukan Pakaian)
        $resWrongGroup = $this->post(route('admin.kebutuhan.store'), [
            'category_id' => 'word',
            'subcategory' => 'Kata Benda',
            'word_group' => 'Pakaian',
            'title' => 'Rambut',
            'priority' => 'high',
        ]);
        $resWrongGroup->assertSessionHasErrors('title');

        // Tolak label bebas yang tidak ada di struktur resmi
        $resFreeText = $this->post(route('admin.kebutuhan.store'), [
            'category_id' => 'idiom_expression',
            'title' => 'Label Asal Buatan Sendiri',
            'priority' => 'low',
        ]);
        $resFreeText->assertSessionHasErrors('title');

        // Edit ke label & kategori resmi lainnya
        $resUpdate = $this->put(route('admin.kebutuhan.update', $rambut->id), [
            'category_id' => 'word',
            'subcategory' => 'Kata Kerja',
            'title' => 'Bangun (Versi 2)',
            'priority' => 'medium',
            'status' => 'active',
        ]);
        $resUpdate->assertRedirect(route('admin.kebutuhan.index'));
        $resUpdate->assertSessionHas('success');

        $rambut->refresh();
        $this->assertSame('Bangun (Versi 2)', $rambut->title);
        $this->assertSame('Kata Kerja', $rambut->subcategory);

        // Halaman admin kebutuhan dapat diakses tanpa error
        $page = $this->get(route('admin.kebutuhan.index'));
        $page->assertOk();
        $page->assertSee('Bangun (Versi 2)');
    }

    public function test_admin_cannot_relabel_a_need_with_existing_video(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $this->actingAs($admin);

        $need = DatasetNeed::create([
            'title' => 'Bangun',
            'category' => 'Kata',
            'category_id' => 'word',
            'subcategory' => 'verbs',
            'description' => 'Metadata lama',
            'current_count' => 1,
            'priority' => PriorityLevel::HIGH,
            'status' => DatasetNeedStatus::ACTIVE,
        ]);
        $video = Dataset::create([
            'title' => 'Bangun',
            'category' => 'Kata',
            'subcategory' => 'verbs',
            'sign_label' => 'Bangun',
            'file_path' => 'datasets/legacy-bangun.mp4',
            'dataset_need_id' => $need->id,
            'user_id' => $admin->id,
        ]);

        $this->put(route('admin.kebutuhan.update', $need), [
            'category_id' => 'word',
            'subcategory' => 'Kata Kerja',
            'title' => 'Bangun (Versi 1)',
            'priority' => 'low',
            'status' => 'inactive',
        ])->assertSessionHasErrors('title');

        $this->put(route('admin.kebutuhan.update', $need), [
            'priority' => 'low',
            'status' => 'inactive',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('dataset_needs', [
            'id' => $need->id,
            'title' => 'Bangun',
            'subcategory' => 'verbs',
            'description' => 'Metadata lama',
            'current_count' => 1,
            'priority' => 'low',
            'status' => 'inactive',
        ]);
        $this->assertDatabaseHas('datasets', [
            'id' => $video->id,
            'dataset_need_id' => $need->id,
            'sign_label' => 'Bangun',
        ]);
    }

    public function test_submission_requires_the_correct_group_and_an_active_need(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $contributor = User::factory()->create(['role' => UserRole::CONTRIBUTOR]);
        $this->actingAs($admin)->post(route('admin.kebutuhan.store'), [
            'category_id' => 'word',
            'subcategory' => 'Kata Benda',
            'title' => 'Mata',
            'priority' => 'high',
        ])->assertSessionHasErrors('title');

        $this->actingAs($contributor)->post(route('contributor.dataset.store'), [
            'category_id' => 'word',
            'subcategory' => 'Kata Benda',
            'word_group' => 'Anggota Tubuh',
            'sign_label' => 'Mata',
        ])->assertSessionHasErrors('sign_label');

        $this->post(route('contributor.dataset.store'), [
            'category_id' => 'idiom_expression',
            'subcategory' => 'Huruf',
            'sign_label' => 'Terima kasih',
        ])->assertSessionHasErrors('sign_label');

        $this->assertDatabaseCount('dataset_needs', 0);
        $this->assertDatabaseCount('datasets', 0);
    }

    public function test_contributor_kebutuhan_and_upload_flow_enforce_taxonomy_and_support_unlimited_uploads(): void
    {
        Storage::fake('public');
        Process::fake([
            '*' => Process::result(output: json_encode([
                'success' => true,
                'validation_status' => 'passed',
                'video' => [
                    'width' => 1280,
                    'height' => 720,
                    'fps' => 30.0,
                    'fps_status' => 'Sesuai Standar',
                    'resolution_status' => 'Sesuai Standar',
                ],
                'brightness' => ['score' => 140.0, 'status' => 'Normal'],
                'blur' => ['score' => 150.0, 'status' => 'Tajam'],
                'freeze' => ['percentage' => 0.0, 'status' => 'Lancar'],
                'failure_reasons' => [],
            ])),
        ]);

        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $contributor = User::factory()->create(['role' => UserRole::CONTRIBUTOR, 'is_active' => true]);
        $validator = User::factory()->create(['role' => UserRole::VALIDATOR, 'is_active' => true]);

        $this->seed(SibiMasterTaxonomySeeder::class);

        $this->actingAs($contributor);

        // Halaman Kebutuhan Dataset Kontributor sinkron menampilkan 144 label aktif + kelompok Kata Benda
        $kebutuhanPage = $this->get(route('contributor.kebutuhan.index'));
        $kebutuhanPage->assertOk();
        $kebutuhanPage->assertSee('Bangun (Versi 1)');
        $kebutuhanPage->assertSee('Bangun (Versi 2)');
        $kebutuhanPage->assertSee('Anggota Tubuh');
        $kebutuhanPage->assertSee('Alat Makan');
        $kebutuhanPage->assertSee('Selamat ulang tahun');
        $kebutuhanPage->assertSee('D. Kalimat');
        $kebutuhanPage->assertSee('E. Cerpen');

        // Kedua kategori dinamis tersedia pada formulir unggah.
        $uploadPage = $this->get(route('contributor.dataset.upload'));
        $uploadPage->assertOk();
        $uploadPage->assertSee('Idiom/Ungkapan/Kata Majemuk');
        $uploadPage->assertSee('name="sentence_content"', false);
        $uploadPage->assertSee('name="story_content"', false);

        // Upload valid: Kata -> Kata Benda -> Anggota Tubuh -> Mata
        $needMata = DatasetNeed::where('title', 'Mata')->where('subcategory', 'Kata Benda')->firstOrFail();
        for ($i = 1; $i <= 30; $i++) {
            Dataset::create([
                'user_id' => $contributor->id, 'dataset_need_id' => $needMata->id,
                'title' => 'Kontribusi uji '.$i, 'category' => 'Kata', 'subcategory' => 'Kata Benda',
                'sign_label' => 'Mata', 'file_path' => 'datasets/mata-fixture-'.$i.'.mp4',
            ]);
        }
        $needMata->update(['current_count' => 30]);

        $videoFile = UploadedFile::fake()->createWithContent('mata.mp4', 'fixture for mocked OpenCV');
        $respValid = $this->post(route('contributor.dataset.store'), [
            'upload_flow' => 'locked',
            'dataset_need_id' => $needMata->id,
            'category_id' => 'word',
            'category' => 'Kata',
            'subcategory' => 'Kata Benda',
            'word_group' => 'Anggota Tubuh',
            'sign_label' => 'Mata',
            'title' => 'Peragaan Mata',
            'dataset_file' => $videoFile,
        ]);

        $created = Dataset::where('sign_label', 'Mata')->latest('id')->first();
        $this->assertNotNull($created);
        $this->assertSame('Kata', $created->category);
        $this->assertSame('Kata Benda', $created->subcategory);
        $this->assertSame('Anggota Tubuh', $created->group_name);
        $this->assertSame(DatasetStatus::WAITING_EXPERT_VALIDATION, $created->status);
        $this->assertSame(31, $needMata->fresh()->current_count);
        $this->assertSame(31, Dataset::where('dataset_need_id', $needMata->id)->count());
        $respValid->assertRedirect(route('contributor.dataset.ai_check', ['id' => $created->id, 'need_id' => $needMata->id]));

        // Uji validasi pakar tetap berjalan untuk dataset tersebut
        app(ValidationService::class)->validateDataset($created->id, $validator->id, 'validated', 'Sesuai SIBI');
        $this->assertSame(DatasetStatus::VALIDATED, $created->fresh()->status);

        $this->post(route('contributor.dataset.store'), [
            'category_id' => 'sentence',
            'sentence_content' => 'Saya makan nasi',
            'dataset_file' => UploadedFile::fake()->create('kalimat.mp4', 300, 'video/mp4'),
        ])->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('datasets', [
            'category' => 'Kalimat', 'sign_label' => 'Saya makan nasi',
            'story_content' => 'Saya makan nasi', 'subcategory' => null, 'dataset_need_id' => null,
        ]);

        $story = [
            'category_id' => 'short_story', 'title' => 'Cerita QA',
            'sign_label' => 'perjalanan', 'story_content' => 'Isi naskah cerita QA.',
        ];
        $pendingNeed = DatasetNeed::create([
            'title' => 'Tema perjalanan', 'category' => 'Short Story', 'category_id' => 'short_story',
            'subcategory' => 'short_story', 'priority' => PriorityLevel::MEDIUM,
            'status' => DatasetNeedStatus::ACTIVE,
        ]);
        $this->post(route('contributor.dataset.store'), $story + [
            'dataset_file' => UploadedFile::fake()->create('cerpen.mp4', 300, 'video/mp4'),
        ])->assertSessionDoesntHaveErrors();
        $this->post(route('contributor.dataset.store'), $story + [
            'dataset_need_id' => $pendingNeed->id,
            'dataset_file' => UploadedFile::fake()->create('cerpen.mp4', 300, 'video/mp4'),
        ])->assertSessionDoesntHaveErrors();
        foreach ([null, $pendingNeed->id] as $needId) {
            $this->assertDatabaseHas('datasets', [
                'category' => 'Cerpen', 'title' => 'Cerita QA', 'sign_label' => 'perjalanan',
                'story_content' => 'Isi naskah cerita QA.', 'subcategory' => null, 'dataset_need_id' => $needId,
            ]);
        }
        $this->post(route('contributor.dataset.store'), $story + [
            'dataset_need_id' => $needMata->id,
        ])->assertSessionHasErrors('dataset_need_id')->assertSessionHasInput('story_content', $story['story_content']);
        $this->post(route('contributor.dataset.store'), [
            'category_id' => 'sentence', 'sentence_content' => str_repeat('a', 256),
        ])->assertSessionHasErrors('sign_label');

        // Backend harus menolak kombinasi kategori + label yang salah
        $respInvalidCombo = $this->post(route('contributor.dataset.store'), [
            'category_id' => 'alphabet',
            'subcategory' => 'Huruf',
            'sign_label' => '1', // 1 milik Angka, bukan Huruf
            'dataset_file' => UploadedFile::fake()->create('wrong.mp4', 300, 'video/mp4'),
        ]);
        $respInvalidCombo->assertSessionHasErrors('sign_label');

        // Backend harus menolak ketidakcocokan dataset_need_id vs sign_label
        $needSendok = DatasetNeed::where('title', 'Sendok')->firstOrFail();
        $respMismatchNeed = $this->post(route('contributor.dataset.store'), [
            'dataset_need_id' => $needSendok->id,
            'category_id' => 'word',
            'subcategory' => 'Kata Benda',
            'word_group' => 'Alat Makan',
            'sign_label' => 'Garpu',
            'dataset_file' => UploadedFile::fake()->create('mismatch.mp4', 300, 'video/mp4'),
        ]);
        $respMismatchNeed->assertSessionHasErrors('sign_label');

        // Backend harus menolak upload ke need legacy inactive
        $legacyNeed = DatasetNeed::create([
            'title' => 'Huruf A',
            'category' => 'Abjad',
            'category_id' => 'alphabet',
            'subcategory' => 'letters',
            'current_count' => 2,
            'priority' => PriorityLevel::HIGH,
            'status' => DatasetNeedStatus::INACTIVE,
            'created_by' => $admin->id,
        ]);
        $respInactive = $this->post(route('contributor.dataset.store'), [
            'dataset_need_id' => $legacyNeed->id,
            'category_id' => 'alphabet',
            'subcategory' => 'Huruf',
            'sign_label' => 'A',
            'dataset_file' => UploadedFile::fake()->create('inactive.mp4', 300, 'video/mp4'),
        ]);
        $respInactive->assertSessionHasErrors('sign_label');
    }
}

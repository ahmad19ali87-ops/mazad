<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AdminSeedingSafetyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    public function test_demo_accounts_are_not_seeded_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true]);

        $this->assertDatabaseMissing('users', ['email' => 'admin@mazad.sy']);
        $this->assertSame(0, User::count());
        // البيانات المرجعية (الأقسام) تبقى مزروعة
        $this->assertGreaterThan(0, \App\Models\Category::count());
    }

    public function test_demo_seeder_refuses_to_run_directly_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\UserAndListingSeeder', '--force' => true]);

        $this->assertSame(0, User::count());
    }

    public function test_admin_create_command_makes_an_admin_with_hashed_password(): void
    {
        $this->artisan('admin:create', ['email' => 'Owner@Example.com', '--name' => 'المالك'])
            ->expectsQuestion('كلمة المرور', 'a-Strong-Passphrase-2026')
            ->expectsQuestion('تأكيد كلمة المرور', 'a-Strong-Passphrase-2026')
            ->assertExitCode(0);

        $admin = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_verified);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('a-Strong-Passphrase-2026', $admin->password));
    }

    public function test_admin_create_command_rejects_short_or_mismatched_passwords(): void
    {
        $this->artisan('admin:create', ['email' => 'owner@example.com'])
            ->expectsQuestion('كلمة المرور', 'short')
            ->expectsQuestion('تأكيد كلمة المرور', 'short')
            ->assertExitCode(1);

        $this->artisan('admin:create', ['email' => 'owner@example.com'])
            ->expectsQuestion('كلمة المرور', 'a-Strong-Passphrase-2026')
            ->expectsQuestion('تأكيد كلمة المرور', 'another-Passphrase-2026')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_admin_create_command_promotes_existing_user_and_resets_password(): void
    {
        $user = User::create(['name' => 'فلان', 'email' => 'owner@example.com', 'password' => 'old-password-123', 'role' => 'user']);

        $this->artisan('admin:create', ['email' => 'owner@example.com'])
            ->expectsQuestion('كلمة المرور', 'a-Strong-Passphrase-2026')
            ->expectsQuestion('تأكيد كلمة المرور', 'a-Strong-Passphrase-2026')
            ->assertExitCode(0);

        $user->refresh();
        $this->assertSame('admin', $user->role);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('a-Strong-Passphrase-2026', $user->password));
    }
}

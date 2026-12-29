<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('User Model', function () {
    beforeEach(function () {
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    });

    describe('findForPassport', function () {
        it('finds user by username', function () {
            $user      = User::factory()->create(['username' => 'testuser']);

            $foundUser = (new User())->findForPassport('testuser');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($user->id)
                ->and($foundUser->username)->toBe('testuser');
        });

        it('finds user by email', function () {
            $user      = User::factory()->create(['email' => 'test@example.com']);

            $foundUser = (new User())->findForPassport('test@example.com');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($user->id)
                ->and($foundUser->email)->toBe('test@example.com');
        });

        it('finds user by username when both username and email match', function () {
            $user      = User::factory()->create([
                'username' => 'testuser',
                'email'    => 'testuser@example.com',
            ]);

            $foundUser = (new User())->findForPassport('testuser');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($user->id)
                ->and($foundUser->username)->toBe('testuser');
        });

        it('finds user by email when both username and email match', function () {
            $user      = User::factory()->create([
                'username' => 'testuser',
                'email'    => 'testuser@example.com',
            ]);

            $foundUser = (new User())->findForPassport('testuser@example.com');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($user->id)
                ->and($foundUser->email)->toBe('testuser@example.com');
        });

        it('returns null when user not found by username', function () {
            $foundUser = (new User())->findForPassport('nonexistentuser');

            expect($foundUser)->toBeNull();
        });

        it('returns null when user not found by email', function () {
            $foundUser = (new User())->findForPassport('nonexistent@example.com');

            expect($foundUser)->toBeNull();
        });

        it('handles case sensitive search', function () {
            $user      = User::factory()->create(['username' => 'TestUser']);

            $foundUser = (new User())->findForPassport('TestUser');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($user->id);
        });

        it('handles email case sensitivity', function () {
            $user      = User::factory()->create(['email' => 'Test@Example.com']);

            $foundUser = (new User())->findForPassport('Test@Example.com');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($user->id);
        });

        it('handles empty string input', function () {
            $foundUser = (new User())->findForPassport('');

            expect($foundUser)->toBeNull();
        });

        it('handles whitespace-only input', function () {
            $foundUser = (new User())->findForPassport('   ');

            expect($foundUser)->toBeNull();
        });

        it('handles special characters in email', function () {
            $user      = User::factory()->create(['email' => 'test+tag@example.com']);

            $foundUser = (new User())->findForPassport('test+tag@example.com');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($user->id);
        });
    });

    describe('admin access', function () {
        it('allows admin users to access the dashboard', function () {
            $admin = User::where('username', 'admin')->sole();

            $this->actingAs($admin)->get('/admin')->assertOk();
        });

        it('denies normal users access to the dashboard', function () {
            $normalUser = User::factory()->create()->assignRole('user');

            $this->actingAs($normalUser)->get('/admin')->assertForbidden();
        });

        it('denies users without roles access to the dashboard', function () {
            $userWithoutRole = User::factory()->create();

            $this->actingAs($userWithoutRole)->get('/admin')->assertForbidden();
        });

        it('allows admins to open the user editor', function () {
            $admin = User::where('username', 'admin')->sole();

            $this->actingAs($admin)->get(route('admin.users.edit', $admin))->assertOk();
        });

        it('allows admins to navigate between protected pages', function () {
            $admin = User::where('username', 'admin')->sole();

            $this->actingAs($admin)->get('/admin')->assertOk();
            $this->get('/admin/users')->assertOk();
            $this->get('/admin/users/create')->assertOk();
        });

        it('denies non-admin users access across the panel even when editing themselves', function () {
            $normalUser = User::factory()->create()->assignRole('user');

            $this->actingAs($normalUser)->get('/admin/users/create')->assertForbidden();
            $this->get(route('admin.users.edit', $normalUser))->assertForbidden();
        });
    });

    describe('isAdmin', function () {
        it('returns true for admin users', function () {
            $admin   = User::where('username', 'admin')->first();

            $isAdmin = $admin->isAdmin();

            expect($isAdmin)->toBeTrue();
        });

        it('returns false for normal users', function () {
            $normalUser = User::factory()->create();
            $normalUser->assignRole('user');

            $isAdmin    = $normalUser->isAdmin();

            expect($isAdmin)->toBeFalse();
        });

        it('returns false for users without roles', function () {
            $userWithoutRole = User::factory()->create();

            $isAdmin         = $userWithoutRole->isAdmin();

            expect($isAdmin)->toBeFalse();
        });

        it('returns false for users with multiple roles but not admin', function () {
            $userWithMultipleRoles = User::factory()->create();
            $userWithMultipleRoles->assignRole('user');

            $isAdmin               = $userWithMultipleRoles->isAdmin();

            expect($isAdmin)->toBeFalse();
        });

        it('returns true for users with admin role among multiple roles', function () {
            $userWithMultipleRoles = User::factory()->create();
            $userWithMultipleRoles->assignRole('user');
            $userWithMultipleRoles->assignRole('admin');

            $isAdmin               = $userWithMultipleRoles->isAdmin();

            expect($isAdmin)->toBeTrue();
        });
    });

    describe('admin display name', function () {
        it('shows the exact username in the admin navigation', function (string $username) {
            $user = User::factory()->create(['username' => $username])->assignRole('admin');

            $this->actingAs($user)->get('/admin/users/create')->assertSee($username);
        })->with([
            'username'   => 'testuser',
            'numbers'    => 'user123',
            'mixed case' => 'TestUser',
        ]);

        it('returns the seeded admin username', function () {
            $admin = User::where('username', 'admin')->sole();

            expect($admin->username)->toBe('admin');
        });
    });

    describe('Model Attributes and Casting', function () {
        it('has correct hidden attributes', function () {
            $user = new User();

            expect($user->getHidden())->toBe([
                'password',
                'remember_token',
            ]);
        });

        it('casts email_verified_at to datetime', function () {
            $user = User::factory()->create(['email_verified_at' => '2023-01-01 12:00:00']);

            expect($user->email_verified_at)->toBeInstanceOf(CarbonImmutable::class);
        });

        it('hashes password automatically', function () {
            $user = User::factory()->create(['password' => 'plaintext']);

            expect($user->password)->not->toBe('plaintext');
            expect(Hash::check('plaintext', $user->password))->toBeTrue();
        });
    });

    describe('Traits and Interfaces', function () {
        it('implements the Laravel session authentication contract', function () {
            expect(new User())->toBeInstanceOf(Authenticatable::class);
        });

        it('serializes the account name without the password or remember token', function () {
            $user = User::factory()->make(['username' => 'testuser']);

            expect($user->toArray())->toHaveKey('username', 'testuser')
                ->not->toHaveKeys(['password', 'remember_token']);
        });

        it('implements OAuthenticatable interface', function () {
            $user = new User();

            expect($user)->toBeInstanceOf(OAuthenticatable::class);
        });

        it('uses HasApiTokens trait', function () {
            $user = new User();

            expect(method_exists($user, 'tokens'))->toBeTrue();
        });

        it('uses HasRoles trait', function () {
            $user = new User();

            expect(method_exists($user, 'hasRole'))->toBeTrue();
        });

        it('uses HasFactory trait', function () {
            $user = new User();

            expect(method_exists($user, 'factory'))->toBeTrue();
        });

        it('uses Notifiable trait', function () {
            $user = new User();

            expect(method_exists($user, 'notify'))->toBeTrue();
        });
    });

    describe('Integration', function () {
        it('findForPassport works with admin user from seeder', function () {
            $foundUser = (new User())->findForPassport('admin');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->username)->toBe('admin')
                ->and($foundUser->isAdmin())->toBeTrue();
        });

        it('admin user can access the panel', function () {
            $admin = (new User())->findForPassport('admin');

            $this->actingAs($admin)->get('/admin')->assertViewHas('page', 'dashboard');
        });

        it('findForPassport with admin email', function () {
            $foundUser = (new User())->findForPassport('admin@admin.com');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->email)->toBe('admin@admin.com')
                ->and($foundUser->isAdmin())->toBeTrue();
        });

        it('complete user workflow', function () {
            // Create a user
            $user             = User::factory()->create([
                'username' => 'testuser',
                'email'    => 'test@example.com',
            ]);
            $user->assignRole('user');

            // Test findForPassport
            $foundUser        = (new User())->findForPassport('testuser');
            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($user->id);

            // Test findForPassport with email
            $foundUserByEmail = (new User())->findForPassport('test@example.com');
            expect($foundUserByEmail)->toBeInstanceOf(User::class)
                ->and($foundUserByEmail->id)->toBe($user->id);

            // Test isAdmin
            expect($user->isAdmin())->toBeFalse();

            $this->actingAs($user)->get('/admin')->assertForbidden();

            // Promote to admin
            $user->assignRole('admin');

            // Test isAdmin after promotion
            expect($user->isAdmin())->toBeTrue();

            $this->get('/admin')->assertOk();
        });

        it('admin user has all required capabilities', function () {
            $admin            = User::where('username', 'admin')->first();

            // Test all admin capabilities
            expect($admin->isAdmin())->toBeTrue();
            $this->actingAs($admin)->get('/admin')->assertOk();
            $this->get('/admin/users')->assertOk();
            expect($admin->username)->toBe('admin');

            // Test findForPassport works
            $foundUser        = (new User())->findForPassport('admin');
            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($admin->id);

            $foundUserByEmail = (new User())->findForPassport('admin@admin.com');
            expect($foundUserByEmail)->toBeInstanceOf(User::class)
                ->and($foundUserByEmail->id)->toBe($admin->id);
        });
    });

    describe('Edge Cases and Error Handling', function () {
        it('handles very long usernames', function () {
            $longUsername = str_repeat('a', 40);
            $user         = User::factory()->create(['username' => $longUsername]);

            expect($user->username)->toBe($longUsername);
        });

        it('handles email with unicode characters', function () {
            $user      = User::factory()->create(['email' => 'tëst@exämple.com']);

            $foundUser = (new User())->findForPassport('tëst@exämple.com');

            expect($foundUser)->toBeInstanceOf(User::class)
                ->and($foundUser->id)->toBe($user->id);
        });
    });
});

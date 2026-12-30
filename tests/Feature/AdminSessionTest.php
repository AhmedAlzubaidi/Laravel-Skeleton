<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
});

describe('home page', function () {
    it('welcomes guests and links to the shared login', function () {
        $this->get('/')->assertOk()
            ->assertSeeText('Welcome to Laravel Skeleton')
            ->assertSeeText('Ahmed Alzubaidi')
            ->assertSee(route('login'))
            ->assertDontSeeText('Sign out')
            ->assertDontSeeText('Admin panel');
    });

    it('links admins to their dashboard', function () {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->get('/')->assertOk()
            ->assertSeeText('Admin panel')
            ->assertSee(route('admin.dashboard'));
    });
});

describe('shared sign in', function () {
    it('presents the sign in page to guests', function () {
        $this->get('/login')
            ->assertViewIs('admin')
            ->assertViewHas('page', 'login');
    });

    it('redirects an authenticated admin away from sign in', function () {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->get('/admin/login')->assertRedirectToRoute('admin.dashboard');
    });

    it('signs in an admin by username or email and remembers the session when requested', function (string $field, bool $remember) {
        $admin    = User::factory()->create()->assignRole('admin');

        $response = $this->post('/login', [
            'login'    => $admin->{$field},
            'password' => 'password',
            ...($remember ? ['remember' => '1'] : []),
        ]);

        $response->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($admin, 'web');
        if ($remember) {
            $response->assertCookie(Auth::guard('web')->getRecallerName());
        } else {
            $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
        }
    })->with([
        'username' => ['username', false],
        'email'    => ['email', true],
    ]);

    it('keeps a regular user on the home page without granting admin access', function (string $start) {
        $user = User::factory()->create()->assignRole('user');

        $this->get($start);
        $this->post('/login', ['login' => $user->email, 'password' => 'password'])
            ->assertRedirectToRoute('home')
            ->assertSessionMissing('url.intended');

        $this->assertAuthenticatedAs($user, 'web');
        $this->get('/login')->assertRedirectToRoute('home');
        $this->get('/')->assertOk()
            ->assertSeeText($user->username)
            ->assertSeeText('Sign out')
            ->assertDontSeeText('Sign in')
            ->assertDontSeeText('Admin panel');
        $this->get('/admin')->assertForbidden();
    })->with(['/', '/admin/users']);

    it('returns to the requested page after login', function () {
        $admin = User::factory()->create()->assignRole('admin');

        $this->withSession(['url.intended' => route('admin.users.create')])
            ->post('/admin/login', ['login' => $admin->email, 'password' => 'password'])
            ->assertRedirectToRoute('admin.users.create');
    });

    it('requires both credentials', function () {
        $this->post('/login')->assertSessionHasErrors(['login', 'password']);
        $this->assertGuest();
    });

    it('uses the same login error for invalid credentials regardless of role', function (string $role) {
        $user = User::factory()->create()->assignRole($role);

        $this->from('/login')->post('/login', [
            'login'    => $user->username,
            'password' => 'incorrect',
            'remember' => '1',
        ])->assertRedirectToRoute('login')
            ->assertSessionHasErrors(['login' => __('auth.failed')])
            ->assertSessionMissing('_old_input.password')
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertGuest();
    })->with(['admin', 'user']);

    it('temporarily blocks login after five failed attempts', function () {
        $this->freezeTime();
        $admin       = User::factory()->create()->assignRole('admin');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/login', ['login' => $admin->username, 'password' => 'wrong'])
                ->assertSessionHasErrors(['login' => __('auth.failed')]);
        }

        $credentials = ['login' => $admin->email, 'password' => 'password'];
        $this->post('/login', $credentials)
            ->assertSessionHasErrors(['login' => __('auth.throttle', ['seconds' => 60])]);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', $credentials)->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($admin);
    });
});

it('signs out and clears the web session', function () {
    $admin = User::factory()->create()->assignRole('admin');

    $this->actingAs($admin)->withSession(['private' => 'sensitive'])->post('/logout')
        ->assertRedirectToRoute('login')
        ->assertSessionMissing('private');

    $this->assertGuest('web');
});

it('shows account totals and the five newest users on the dashboard', function () {
    $admin    = User::factory()->create()->assignRole('admin', 'user');
    User::factory()->count(5)->create();
    $newest   = User::factory()->create()->assignRole('user');

    $response = $this->actingAs($admin)->get('/admin');

    $response->assertViewHas('page', 'dashboard')
        ->assertViewHas('props.total', 7)
        ->assertViewHas('props.admins', 1)
        ->assertViewHas('props.unassigned', 5)
        ->assertViewHas('props.recentUsers.0.username', $newest->username)
        ->assertDontSee($admin->password)
        ->assertDontSee($admin->remember_token);

    expect($response['props']['recentUsers'])->toHaveCount(5);
});

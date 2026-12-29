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

describe('admin sign in', function () {
    it('presents the sign in page to guests', function () {
        $this->get('/admin/login')
            ->assertViewIs('admin')
            ->assertViewHas('page', 'login');
    });

    it('redirects an authenticated admin away from sign in', function () {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->get('/admin/login')->assertRedirectToRoute('admin.dashboard');
    });

    it('signs in an admin by username or email and remembers the session when requested', function (string $field, bool $remember) {
        $admin    = User::factory()->create()->assignRole('admin');

        $response = $this->post('/admin/login', [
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

    it('returns to the requested page after login', function () {
        $admin = User::factory()->create()->assignRole('admin');

        $this->withSession(['url.intended' => route('admin.users.create')])
            ->post('/admin/login', ['login' => $admin->email, 'password' => 'password'])
            ->assertRedirectToRoute('admin.users.create');
    });

    it('requires both credentials', function () {
        $this->post('/admin/login')->assertSessionHasErrors(['login', 'password']);
        $this->assertGuest();
    });

    it('uses the same login error for an invalid password or an account without admin access', function (string $role, string $password) {
        $user = User::factory()->create()->assignRole($role);

        $this->from('/admin/login')->post('/admin/login', [
            'login'    => $user->username,
            'password' => $password,
            'remember' => '1',
        ])->assertRedirectToRoute('admin.login')
            ->assertSessionHasErrors(['login' => __('auth.failed')])
            ->assertSessionMissing('_old_input.password')
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertGuest();
    })->with([
        'incorrect password' => ['admin', 'incorrect'],
        'non-admin'          => ['user', 'password'],
    ]);

    it('temporarily blocks login after five failed attempts', function () {
        $this->freezeTime();
        $admin       = User::factory()->create()->assignRole('admin');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/login', ['login' => $admin->username, 'password' => 'wrong'])
                ->assertSessionHasErrors(['login' => __('auth.failed')]);
        }

        $credentials = ['login' => $admin->email, 'password' => 'password'];
        $this->post('/admin/login', $credentials)
            ->assertSessionHasErrors(['login' => __('auth.throttle', ['seconds' => 60])]);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/admin/login', $credentials)->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($admin);
    });
});

it('signs out and clears the web session', function () {
    $admin = User::factory()->create()->assignRole('admin');

    $this->actingAs($admin)->withSession(['private' => 'sensitive'])->post('/admin/logout')
        ->assertRedirectToRoute('admin.login')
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

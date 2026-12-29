<?php

declare(strict_types=1);

use App\Models\User;
use App\Validation\Username;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
    Http::preventStrayRequests();
});

describe('admin authorization', function () {
    it('redirects guests to sign in and remembers the target', function () {
        $this->get('/admin/users')
            ->assertRedirectToRoute('admin.login')
            ->assertSessionHas('url.intended', route('admin.users.index'));
    });

    it('forbids non-admins from viewing or changing users', function (string $method, string $path) {
        $user = User::factory()->create()->assignRole('user');
        $url  = str_replace('{user}', (string) $user->id, $path);

        $this->actingAs($user)->call($method, $url, ['ids' => [$user->id]])
            ->assertForbidden();

        $this->assertModelExists($user);
        expect($user->refresh()->isAdmin())->toBeFalse();
    })->with([
        'list'        => ['GET', '/admin/users'],
        'create'      => ['GET', '/admin/users/create'],
        'store'       => ['POST', '/admin/users'],
        'edit self'   => ['GET', '/admin/users/{user}/edit'],
        'update self' => ['PUT', '/admin/users/{user}'],
        'delete'      => ['DELETE', '/admin/users/{user}'],
        'bulk delete' => ['DELETE', '/admin/users'],
    ]);
});

describe('admin user management', function () {
    beforeEach(function () {
        $this->admin     = User::factory()->create()->assignRole('admin');
        $this->actingAs($this->admin);
        $this->userRole  = Role::findByName('user')->id;
        $this->adminRole = Role::findByName('admin')->id;
    });

    describe('list page', function () {
        it('shows users newest first with roles and timestamps', function () {
            $user     = User::factory()->create(['username' => 'listed_user'])->assignRole('user');

            $response = $this->get('/admin/users');

            $response->assertViewHas('page', 'users')
                ->assertSee('listed_user')
                ->assertSee($user->email)
                ->assertDontSee($user->password)
                ->assertDontSee($user->remember_token);

            $first    = $response['props']['users']->items()[0];
            expect($first)->toMatchArray([
                'username'  => 'listed_user',
                'email'     => $user->email,
                'createdAt' => $user->created_at->toIso8601String(),
                'updatedAt' => $user->updated_at->toIso8601String(),
                'editUrl'   => route('admin.users.edit', $user),
            ]);
            expect($first['roles']->all())->toBe(['user']);
        });

        it('paginates matches by username or email within the selected role', function () {
            User::factory()->count(5)->create()->each->assignRole('user');
            $first    = User::factory()->create(['email' => 'needle@example.org'])->assignRole('user');
            User::factory()->count(5)->sequence(fn ($sequence) => ['username' => 'needle_'.$sequence->index])
                ->create()->each->assignRole('user');
            User::factory()->create(['username' => 'needle_admin'])->assignRole('admin');

            $response = $this->get(route('admin.users.index', [
                'search' => 'NEEDLE', 'role' => $this->userRole, 'per_page' => 5, 'page' => 2,
            ]));

            $response->assertViewIs('admin');
            $users    = $response['props']['users'];
            expect($users->total())->toBe(6);
            expect($users->items())->toHaveCount(1);
            expect($users->items()[0]['id'])->toBe($first->id);
            expect($users->previousPageUrl())->toContain('search=NEEDLE', 'role='.$this->userRole);
        });

        it('matches literal characters in usernames and email addresses', function (string $search) {
            $match    = User::factory()->create(['username' => 'ops_team', 'email' => 'ops!%team@example.org']);
            User::factory()->create(['username' => 'opsXteam', 'email' => 'ops!Xteam@example.org']);

            $response = $this->get(route('admin.users.index', ['search' => $search]));

            expect($response['props']['users']->pluck('id')->all())->toBe([$match->id]);
        })->with(['OPS_team', 'ops!%team']);

        it('filters accounts without roles and escapes user content', function () {
            $user     = User::factory()->create(['username' => '<b>Example</b>']);

            $response = $this->get('/admin/users?role=0');

            $response->assertDontSee($user->username, false);
            expect($response['props']['users']->total())->toBe(1);
            expect($response['props']['users']->items()[0]['username'])->toBe($user->username);
        });

        it('rejects invalid filters and page sizes', function () {
            $this->get('/admin/users?per_page=10000&page=-1&role=unknown')
                ->assertSessionHasErrors(['per_page', 'page', 'role']);
        });
    });

    describe('create page', function () {
        it('offers only roles for web accounts', function () {
            Role::create(['name' => 'api_only', 'guard_name' => 'api']);

            $response = $this->get('/admin/users/create');

            $response->assertViewHas('page', 'form')
                ->assertViewHas('props.user', null)
                ->assertDontSee('api_only');
            expect($response['props']['roles']->pluck('name')->all())->toBe(['admin', 'user']);
        });

        it('creates a user with multiple roles, hashes the password and ignores unexpected fields', function (bool $another, string $destination) {
            Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response('')]);

            $response = $this->post('/admin/users', [
                'username'              => 'created_user',
                'email'                 => 'created@example.com',
                'password'              => 'MySecurePass123!@#',
                'password_confirmation' => 'MySecurePass123!@#',
                'roles'                 => [(string) $this->userRole, (string) $this->adminRole],
                'email_verified_at'     => now(),
                'another'               => $another,
            ]);

            $response->assertRedirectToRoute($destination)->assertSessionHas('status', 'User created.');
            $created  = User::where('username', 'created_user')->sole();
            expect($created->email)->toBe('created@example.com');
            expect($created->email_verified_at)->toBeNull();
            expect($created->hasAllRoles(['user', 'admin']))->toBeTrue();
            expect(Hash::check('MySecurePass123!@#', $created->password))->toBeTrue();
            Http::assertSentCount(1);
        })->with([
            'return to list' => [false, 'admin.users.index'],
            'create another' => [true, 'admin.users.create'],
        ]);

        it('requires identity and password but allows roles to be omitted', function () {
            $this->post('/admin/users')->assertSessionHasErrors([
                'username', 'email', 'password',
            ])->assertSessionDoesntHaveErrors('roles');

            $this->assertDatabaseCount('users', 1);
        });

        it('creates an account without assigned roles', function () {
            Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response('')]);

            $this->post('/admin/users', [
                'username'              => 'no_roles',
                'email'                 => 'no-roles@example.org',
                'password'              => 'MySecurePass123!@#',
                'password_confirmation' => 'MySecurePass123!@#',
            ])->assertRedirectToRoute('admin.users.index');

            expect(User::where('username', 'no_roles')->sole()->getRoleNames())->toBeEmpty();
            Http::assertSentCount(1);
        });

        it('rejects invalid account details', function (array $invalid, string $field) {
            $this->post('/admin/users', [
                'username' => 'new_user',
                'email'    => 'new@example.com',
                'roles'    => [$this->userRole],
                ...$invalid,
            ])->assertSessionHasErrors($field);

            $this->assertDatabaseCount('users', 1);
        })->with([
            'invalid username'  => [['username' => 'invalid user'], 'username'],
            'long username'     => [['username' => str_repeat('a', Username::MAX_LENGTH + 1)], 'username'],
            'invalid email'     => [['email' => 'invalid'], 'email'],
            'weak password'     => [['password' => 'password', 'password_confirmation' => 'password'], 'password'],
            'unknown role'      => [['roles' => [99999]], 'roles.0'],
            'roles as a string' => [['roles' => 'user'], 'roles'],
        ]);

        it('reports duplicate usernames and emails', function () {
            $this->post('/admin/users', $this->admin->only('username', 'email'))
                ->assertSessionHasErrors(['username', 'email']);

            $this->assertDatabaseCount('users', 1);
        });
    });

    describe('edit page', function () {
        it('loads the account and assigned roles without credentials', function () {
            $user = User::factory()->create(['username' => 'before_edit'])->assignRole('user');

            $this->get(route('admin.users.edit', $user))
                ->assertViewHas('props.user', [
                    'id'       => $user->id,
                    'username' => 'before_edit',
                    'email'    => $user->email,
                    'roles'    => [$this->userRole],
                ])
                ->assertDontSee($user->password)
                ->assertDontSee($user->remember_token);
        });

        it('updates username and roles without requiring a new password', function (array $password) {
            $user     = User::factory()->create()->assignRole('user');
            $original = $user->password;

            $this->put(route('admin.users.update', $user), [
                'username' => 'after_edit', 'email' => $user->email, 'roles' => [$this->adminRole],
                ...$password,
            ])->assertRedirectToRoute('admin.users.index');

            expect($user->refresh())->username->toBe('after_edit')->password->toBe($original);
            expect($user->getRoleNames()->all())->toBe(['admin']);
        })->with([
            'password omitted'      => [[]],
            'blank password fields' => [['password' => '', 'password_confirmation' => '']],
        ]);

        it('preserves roles on a profile edit when roles are omitted', function () {
            $user = User::factory()->create()->assignRole('user');

            $this->patch(route('admin.users.update', $user), [
                'username' => 'new_name', 'email' => $user->email,
            ])->assertRedirectToRoute('admin.users.index');

            expect($user->refresh()->username)->toBe('new_name');
            expect($user->getRoleNames()->all())->toBe(['user']);
        });

        it('removes all roles when an admin clears the role checkboxes', function () {
            $user = User::factory()->create()->assignRole('user');

            $this->put(route('admin.users.update', $user), [
                ...$user->only('username', 'email'), 'roles' => '',
            ])->assertRedirectToRoute('admin.users.index');

            expect($user->refresh()->getRoleNames())->toBeEmpty();
        });

        it('changes the administrator password without ending the current session', function () {
            Http::fake(['https://api.pwnedpasswords.com/range/*' => Http::response('')]);

            $this->patch(route('admin.users.update', $this->admin), [
                ...$this->admin->only('username', 'email'),
                'roles'                 => [$this->adminRole],
                'password'              => 'MyNewPassword456!',
                'password_confirmation' => 'MyNewPassword456!',
            ])->assertRedirectToRoute('admin.users.index');

            expect(Hash::check('MyNewPassword456!', $this->admin->fresh()->password))->toBeTrue();
            $this->get('/admin')->assertOk();
            Http::assertSentCount(1);
        });

        it('rejects an invalid username on update', function () {
            $user = User::factory()->create(['username' => 'before_edit'])->assignRole('user');

            $this->put(route('admin.users.update', $user), [
                'username' => 'after edit', 'email' => $user->email, 'roles' => [$this->adminRole],
            ])->assertSessionHasErrors(['username' => 'The username may only contain letters, numbers and underscores.']);

            expect($user->refresh()->username)->toBe('before_edit');
            expect($user->isAdmin())->toBeFalse();
        });

        it('requires password confirmation when changing a password', function () {
            $user     = User::factory()->create();
            $original = $user->password;

            $this->patch(route('admin.users.update', $user), [
                ...$user->only('username', 'email'),
                'roles'                 => [$this->userRole],
                'password'              => 'Unconfirmed123!',
                'password_confirmation' => 'different',
            ])->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);

            expect($user->refresh()->password)->toBe($original);
        });

        it('does not silently discard a confirmation entered without a password', function () {
            $user     = User::factory()->create();
            $original = $user->password;

            $this->patch(route('admin.users.update', $user), [
                ...$user->only('username', 'email'),
                'roles'                 => [$this->userRole],
                'password'              => '',
                'password_confirmation' => 'Unconfirmed123!',
            ])->assertSessionHasErrors('password_confirmation');

            expect($user->refresh()->password)->toBe($original);
        });

        it('rejects roles from another guard', function () {
            $user      = User::factory()->create()->assignRole('user');
            $otherRole = Role::create(['name' => 'api_only', 'guard_name' => 'api']);

            $this->put(route('admin.users.update', $user), [
                ...$user->only('username', 'email'), 'roles' => [$otherRole->id],
            ])->assertSessionHasErrors(['roles.0' => 'Choose a role from the list.']);

            expect($user->refresh()->getRoleNames()->all())->toBe(['user']);
        });

        it('prevents an administrator from removing their own access', function () {
            $this->put(route('admin.users.update', $this->admin), [
                ...$this->admin->only('username', 'email'), 'roles' => [$this->userRole],
            ])->assertSessionHasErrors(['roles' => 'Keep the admin role on your own account.']);

            expect($this->admin->refresh()->isAdmin())->toBeTrue();
        });

        it('returns not found for a missing or invalid record', function (string $id) {
            $this->get("/admin/users/{$id}/edit")->assertNotFound();
        })->with(['9999', 'invalid']);
    });

    describe('deletion', function () {
        it('deletes one account from the edit page', function () {
            $user = User::factory()->create()->assignRole('user');

            $this->delete(route('admin.users.destroy', $user))->assertRedirectToRoute('admin.users.index');

            $this->assertModelMissing($user);
            $this->assertDatabaseMissing('model_has_roles', ['model_id' => $user->id]);
        });

        it('deletes selected accounts and their role assignments', function () {
            $users = User::factory()->count(2)->create()->each->assignRole('user');
            $other = User::factory()->create();

            $this->delete('/admin/users', ['ids' => $users->modelKeys()])
                ->assertRedirectToRoute('admin.users.index')
                ->assertSessionHas('status', '2 users deleted.');

            foreach ($users as $user) {
                $this->assertModelMissing($user);
                $this->assertDatabaseMissing('model_has_roles', ['model_id' => $user->id]);
            }

            $this->assertModelExists($other);
        });

        it('refuses to delete the current admin account', function () {
            $this->delete(route('admin.users.destroy', $this->admin))->assertSessionHasErrors('user');

            $this->assertModelExists($this->admin);
        });

        it('keeps all accounts when a bulk selection is invalid', function (string $invalid) {
            $user = User::factory()->create();
            $ids  = match ($invalid) {
                'self'      => [$user->id, $this->admin->id],
                'missing'   => [$user->id, 99999],
                'duplicate' => [$user->id, $user->id],
                'empty'     => [],
            };

            $this->delete('/admin/users', ['ids' => $ids])
                ->assertSessionHasErrors($invalid === 'duplicate' ? 'ids.0' : 'ids');

            $this->assertModelExists($this->admin);
            $this->assertModelExists($user);
        })->with(['self', 'missing', 'duplicate', 'empty']);
    });
});

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\View\View;
use App\Validation\Username;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Queries\GetAdminUsersQuery;
use Illuminate\Http\RedirectResponse;
use App\Commands\SaveAdminUserCommand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

final readonly class UserController
{
    public function index(GetAdminUsersQuery $query): View
    {
        $users = User::query()->with('roles:id,name');

        if ($query->search !== null) {
            $pattern = '%'.strtr($query->search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $users->where(fn (Builder $users): Builder => $users
                ->whereRaw("LOWER(username) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(email) LIKE LOWER(?) ESCAPE '!'", [$pattern]));
        }

        if ($query->role === 0) {
            $users->doesntHave('roles');
        } elseif ($query->role !== null) {
            $users->whereRelation('roles', 'roles.id', $query->role);
        }

        $page  = $users->latest()->orderByDesc('id')
            ->paginate($query->perPage, ['id', 'username', 'email', 'created_at', 'updated_at'], 'page', $query->page)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id'        => $user->id,
                'username'  => $user->username,
                'email'     => $user->email,
                'roles'     => $user->roles->pluck('name'),
                'createdAt' => $user->created_at?->toIso8601String(),
                'updatedAt' => $user->updated_at?->toIso8601String(),
                'editUrl'   => route('admin.users.edit', $user),
            ]);

        return view('admin', [
            'page'  => 'users',
            'title' => 'Users',
            'props' => [
                'users'     => $page,
                'roles'     => $this->roles(),
                'search'    => $query->search,
                'role'      => $query->role,
                'deleteUrl' => route('admin.users.bulk-destroy'),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form();
    }

    public function store(SaveAdminUserCommand $command, Request $request): RedirectResponse
    {
        $this->save(new User, $command);

        return to_route($request->boolean('another') ? 'admin.users.create' : 'admin.users.index')
            ->with('status', 'User created.');
    }

    public function edit(User $user): View
    {
        return $this->form($user);
    }

    public function update(SaveAdminUserCommand $command, User $user): RedirectResponse
    {
        $this->save($user, $command);

        return to_route('admin.users.index')->with('status', 'Changes saved.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            throw ValidationException::withMessages(['user' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return to_route('admin.users.index')->with('status', 'User deleted.');
    }

    private function form(?User $user = null): View
    {
        $editing = $user instanceof User;

        return view('admin', [
            'page'  => 'form',
            'title' => $editing ? 'Edit user' : 'Create user',
            'props' => [
                'user'        => $editing ? [
                    'id'       => $user->id,
                    'username' => $user->username,
                    'email'    => $user->email,
                    'roles'    => $user->roles->modelKeys(),
                ] : null,
                'roles'       => $this->roles(),
                'usernameMax' => Username::MAX_LENGTH,
                'saveUrl'     => $editing ? route('admin.users.update', $user) : route('admin.users.store'),
                'deleteUrl'   => $editing ? route('admin.users.destroy', $user) : null,
            ],
        ]);
    }

    /**
     * @return Collection<int, Role>
     */
    private function roles(): Collection
    {
        return Role::query()->where('guard_name', 'web')->orderBy('name')->get(['id', 'name']);
    }

    private function save(User $user, SaveAdminUserCommand $command): void
    {
        $account = auth()->user();
        $roleIds = array_map(intval(...), $command->roles);

        if ($user->is($account) && ! in_array(Role::findByName('admin', 'web')->id, $roleIds, true)) {
            throw ValidationException::withMessages(['roles' => 'Keep the admin role on your own account.']);
        }

        DB::transaction(function () use ($user, $command, $roleIds): void {
            $attributes = $command->validated();
            unset($attributes['roles']);

            $user->fill($attributes)->save();
            $user->syncRoles($roleIds);
        });

        if ($account && $user->is($account)) {
            $account->refresh();
        }
    }
}

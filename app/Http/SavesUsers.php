<?php

declare(strict_types=1);

namespace App\Http;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Commands\CreateUserCommand;
use App\Commands\UpdateUserCommand;
use Illuminate\Validation\ValidationException;

trait SavesUsers
{
    private function saveUser(User $user, CreateUserCommand|UpdateUserCommand $command): void
    {
        $attributes = $command->validated();
        unset($attributes['roles']);
        $user->fill($attributes);

        $roleIds    = $command->roles;
        if ($roleIds === null) {
            $user->save();

            return;
        }

        DB::transaction(function () use ($user, $roleIds): void {
            $roles = Role::query()->where('guard_name', 'web')->findMany($roleIds);
            if ($roles->count() !== count($roleIds)) {
                throw ValidationException::withMessages(['roles' => 'Choose a role from the list.']);
            }

            if ($user->is(auth()->user()) && ! $roles->contains('name', 'admin')) {
                throw ValidationException::withMessages(['roles' => 'Keep the admin role on your own account.']);
            }

            $user->save();
            $user->syncRoles($roles);
        });
    }
}

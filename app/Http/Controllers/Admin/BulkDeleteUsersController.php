<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Commands\DeleteUsersCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

final readonly class BulkDeleteUsersController
{
    public function __invoke(DeleteUsersCommand $command): RedirectResponse
    {
        $ids   = array_map(intval(...), $command->ids);

        if (in_array(auth()->id(), $ids, true)) {
            throw ValidationException::withMessages(['ids' => 'You cannot delete your own account.']);
        }

        DB::transaction(function () use ($ids): void {
            $users = User::whereKey($ids)->lockForUpdate()->get();

            if ($users->count() !== count($ids)) {
                throw ValidationException::withMessages(['ids' => 'The selection has changed. Select the users again.']);
            }

            $users->each->delete();
        });

        $count = count($ids);

        return to_route('admin.users.index')->with('status', $count === 1 ? 'User deleted.' : "{$count} users deleted.");
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\View\View;

final readonly class DashboardController
{
    public function __invoke(): View
    {
        $recentUsers = User::query()
            ->latest()
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'username', 'email', 'created_at'])
            ->map(fn (User $user): array => [
                'username'  => $user->username,
                'email'     => $user->email,
                'createdAt' => $user->created_at?->toIso8601String(),
                'editUrl'   => route('admin.users.edit', $user),
            ]);

        return view('admin', [
            'page'  => 'dashboard',
            'title' => 'Dashboard',
            'props' => [
                'total'       => User::count(),
                'admins'      => User::role('admin', 'web')->count(),
                'unassigned'  => User::doesntHave('roles')->count(),
                'recentUsers' => $recentUsers,
            ],
        ]);
    }
}

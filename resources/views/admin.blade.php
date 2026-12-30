<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ $title }} · {{ config('app.name') }}</title>
        @vite('resources/js/admin.js')
    </head>
    <body>
        @php
            $account = auth('web')->user();
            $admin = [
                'name' => config('app.name'),
                'page' => $page,
                'props' => $props ?? (object) [],
                'account' => $account?->only(['id', 'username', 'email']),
                'csrf' => csrf_token(),
                'status' => session('status'),
                'errors' => $errors->getMessages(),
                'old' => Arr::only(session()->getOldInput(), ['login', 'remember', 'username', 'email', 'roles']),
                'links' => [
                    'login' => route('login.store'),
                    'logout' => route('logout'),
                    ...($account?->isAdmin() ? [
                        'dashboard' => route('admin.dashboard'),
                        'users' => route('admin.users.index'),
                        'create' => route('admin.users.create'),
                        'profile' => route('admin.users.edit', $account),
                    ] : []),
                ],
            ];
        @endphp
        <div id="admin" data-admin="{{ Js::encode($admin) }}"></div>
        <noscript>Enable JavaScript to continue.</noscript>
    </body>
</html>

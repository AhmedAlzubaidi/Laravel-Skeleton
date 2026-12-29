<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ $title }} · {{ config('app.name') }} Admin</title>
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
                    'login' => route('admin.login.store'),
                    'logout' => route('admin.logout'),
                    'dashboard' => route('admin.dashboard'),
                    'users' => route('admin.users.index'),
                    'create' => route('admin.users.create'),
                    'profile' => $account ? route('admin.users.edit', $account) : null,
                ],
            ];
        @endphp
        <div id="admin" data-admin="{{ Js::encode($admin) }}"></div>
        <noscript>Enable JavaScript to use the admin panel.</noscript>
    </body>
</html>

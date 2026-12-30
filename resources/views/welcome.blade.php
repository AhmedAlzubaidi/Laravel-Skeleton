<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Welcome to Laravel Skeleton</title>
        @vite('resources/css/app.css')
    </head>
    <body class="bg-[#f4f8f7] text-[#14332f] antialiased dark:bg-[#0e1a1c] dark:text-[#ecf5f2]">
        <main class="mx-auto grid min-h-dvh max-w-6xl content-center items-center gap-6 px-6 py-10 text-center sm:px-10 md:grid-cols-[1.12fr_1fr] md:text-left">
            <img class="mx-auto w-full max-w-64 sm:max-w-xs md:order-last md:max-w-none" src="{{ asset('skeleton.svg') }}" alt="" width="480" height="440">
            <section class="min-w-0">
                <h1 class="text-[clamp(2rem,5.5vw,4rem)] leading-[1.08] font-bold tracking-tight">
                    <span class="mb-2 block text-[0.55em] font-medium tracking-normal text-teal-800 dark:text-teal-300">Welcome to</span> Laravel Skeleton
                </h1>
                <p class="mt-5 text-slate-600 sm:text-lg dark:text-slate-300">
                    Created by <strong class="font-semibold">Ahmed Alzubaidi</strong>
                </p>
                <div class="mt-9 flex flex-wrap items-center justify-center gap-4 md:justify-start">
                    @guest('web')
                        <a class="welcome-action" href="{{ route('login') }}">Sign in</a>
                    @else
                        @php($user = auth('web')->user())
                        @if ($user->isAdmin())
                            <a class="welcome-action" href="{{ route('admin.dashboard') }}">Admin panel</a>
                        @else
                            <p class="min-w-0 wrap-anywhere">Signed in as <strong>{{ $user->username }}</strong></p>
                        @endif
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="cursor-pointer rounded-lg px-2 py-3 font-semibold text-teal-800 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 dark:text-teal-300">Sign out</button>
                        </form>
                    @endguest
                </div>
            </section>
        </main>
    </body>
</html>

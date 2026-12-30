<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use App\Policies\UserPolicy;
use Illuminate\Http\Response;
use Laravel\Passport\Passport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->configureCommands();
        $this->configureModels();
        $this->configureDates();
        $this->configureGates();
        $this->configurePassport();
    }

    private function configurePassport(): void
    {
        Passport::authorizationView(fn (array $parameters): Response => response()->view(
            'authorize',
            $parameters,
            headers: [
                'Cache-Control'   => 'no-store',
                'Referrer-Policy' => 'no-referrer',
                'X-Frame-Options' => 'DENY',
            ],
        ));
    }

    private function configureCommands(): void
    {
        DB::prohibitDestructiveCommands(
            app()->isProduction()
        );
    }

    private function configureDates(): void
    {
        Date::use(CarbonImmutable::class);
    }

    private function configureModels(): void
    {
        Model::unguard();
        Model::shouldBeStrict(! app()->isProduction());
    }

    private function configureGates(): void
    {
        Gate::define('assignRoles', [UserPolicy::class, 'assignRoles']);

        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->isAdmin()) {
                return true;
            }

            return null;
        });
    }
}

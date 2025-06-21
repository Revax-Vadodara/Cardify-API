<?php

namespace App\Providers;

use App\Models\Template;
use App\Policies\TemplatePolicy;
use Laravel\Passport\Passport;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot()
    {
        $this->registerPolicies();

        Passport::routes(); // Register Passport routes

        Passport::tokensExpireIn(now()->addDays(15)); // Token Expiration
        Passport::refreshTokensExpireIn(now()->addDays(30)); // Refresh Token Expiration
        Passport::personalAccessTokensExpireIn(now()->addMonths(6)); // Personal Token Expiration
    }
}

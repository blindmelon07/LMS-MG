<?php

namespace App\Providers;

use App\Contracts\SmsGateway;
use App\Models\Assessment;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\LearningResource;
use App\Models\Section;
use App\Models\User;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\UniSmsGateway;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, fn (): SmsGateway => match (config('sms.driver')) {
            'unisms' => new UniSmsGateway(
                (string) config('services.unisms.secret_key'),
                config('services.unisms.sender_id'),
                (string) config('services.unisms.base_url'),
            ),
            default => new LogSmsGateway,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Relation::morphMap([
            'user' => User::class,
            'learner' => Learner::class,
            'guardian' => Guardian::class,
            'section' => Section::class,
            'assessment' => Assessment::class,
            'learning_resource' => LearningResource::class,
        ]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

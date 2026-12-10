<?php

namespace App\Providers;

use App\Contracts\Akses\AksesRepositoryInterface;
use App\Contracts\Kepegawaian\KepegawaianRepositoryInterface;
use App\Contracts\Pengguna\PenggunaRepositoryInterface;
use App\Contracts\Penugasan\RolePenugasanRepositoryInterface;
use App\Contracts\Wilayah\WilayahRepositoryInterface;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratLampiran;
use App\Policies\SuratLampiranPolicy;
use App\Policies\SuratPolicy;
use App\Repositories\Akses\EloquentAksesRepository;
use App\Repositories\Kepegawaian\EloquentKepegawaianRepository;
use App\Repositories\Pengguna\EloquentPenggunaRepository;
use App\Repositories\Penugasan\EloquentRolePenugasanRepository;
use App\Repositories\Wilayah\EloquentWilayahRepository;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PenggunaRepositoryInterface::class, EloquentPenggunaRepository::class);
        $this->app->bind(AksesRepositoryInterface::class, EloquentAksesRepository::class);
        $this->app->bind(WilayahRepositoryInterface::class, EloquentWilayahRepository::class);
        $this->app->bind(KepegawaianRepositoryInterface::class, EloquentKepegawaianRepository::class);
        $this->app->bind(RolePenugasanRepositoryInterface::class, EloquentRolePenugasanRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());
        Gate::policy(Surat::class, SuratPolicy::class);
        Gate::policy(SuratLampiran::class, SuratLampiranPolicy::class);

        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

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

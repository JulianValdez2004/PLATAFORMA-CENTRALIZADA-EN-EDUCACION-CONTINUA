<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Tiempo máximo de inactividad en minutos por perfil.
     */
    public const INACTIVIDAD_STAFF_MINUTOS = 240; // 4 horas (administradores y monitores)
    public const INACTIVIDAD_ASPIRANTE_MINUTOS = 30; // 30 minutos (aspirantes)

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $driver = env('FILESYSTEM_REPOSITORIO_DRIVER', 'local');
        if ($driver === 'local') {
            $this->app->bind(\App\Services\GoogleDriveService::class, \App\Services\LocalStorageService::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Expiración deslizante por inactividad diferenciada por rol
        Sanctum::authenticateAccessTokensUsing(function (PersonalAccessToken $accessToken, bool $isValid): bool {
            if (!$isValid) {
                return false;
            }

            $usuario = $accessToken->tokenable;
            if (!$usuario) {
                return false;
            }

            $abilities = is_array($accessToken->abilities) ? $accessToken->abilities : [];
            $esStaff = in_array('administrador', $abilities, true)
                || in_array('monitor', $abilities, true);

            if (!$esStaff) {
                $usuario->loadMissing('rol');
                $rolNombre = strtolower((string) ($usuario->rol?->nombre ?? ''));
                $esStaff = in_array($rolNombre, [
                    'superadmin',
                    'coordinador_educacion_continua',
                    'analista_financiero',
                    'monitor',
                    'revisor_documental',
                    'docente',
                ], true);
            }

            $limiteMinutos = $esStaff
                ? self::INACTIVIDAD_STAFF_MINUTOS
                : self::INACTIVIDAD_ASPIRANTE_MINUTOS;

            $ultimaActividad = $accessToken->last_used_at ?? $accessToken->created_at;
            if ($ultimaActividad && $ultimaActividad->diffInMinutes(now()) >= $limiteMinutos) {
                $accessToken->delete();
                return false;
            }

            return true;
        });
    }
}

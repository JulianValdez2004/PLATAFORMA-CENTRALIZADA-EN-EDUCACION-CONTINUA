<?php

namespace App\Console\Commands;

use Google\Client;
use Google\Service\Drive;
use Illuminate\Console\Command;

class RenovarTokenGoogleDrive extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'drive:renovar-token
                            {--code= : Código de autorización o URL completa de redirección devuelta por Google}
                            {--redirect-uri=http://localhost : URI de redirección autorizada en Google Cloud Console}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Genera la URL OAuth2 de Google Drive y renueva GOOGLE_DRIVE_REFRESH_TOKEN en el archivo .env';

    public function handle(): int
    {
        $clientId = config('services.google_drive.client_id');
        $clientSecret = config('services.google_drive.client_secret');

        if (empty($clientId) || empty($clientSecret)) {
            $this->error('Faltan GOOGLE_DRIVE_CLIENT_ID o GOOGLE_DRIVE_CLIENT_SECRET en .env.');
            return self::FAILURE;
        }

        $redirectUri = trim((string) $this->option('redirect-uri')) ?: 'http://localhost';

        $client = new Client();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri($redirectUri);
        $client->addScope([Drive::DRIVE, Drive::DRIVE_FILE]);
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        $codeInput = $this->option('code');

        if (empty($codeInput)) {
            $authUrl = $client->createAuthUrl();
            $this->info('=== Renovación de Token OAuth2 de Google Drive ===');
            $this->line('');
            $this->comment('1. Abre la siguiente URL en tu navegador e inicia sesión con la cuenta dueña de la carpeta de Drive:');
            $this->line($authUrl);
            $this->line('');
            $this->comment('2. Al autorizar, el navegador redirigirá a http://localhost/?code=... (puede decir que no se puede conectar, es normal).');
            $this->comment('3. Copia el parámetro "code" (o la URL completa) y ejecuta:');
            $this->line('   php artisan drive:renovar-token --code="PEGA_AQUI_EL_CODIGO_O_URL"');
            return self::SUCCESS;
        }

        // Permitir pegar tanto el código directo como la URL completa http://localhost/?code=...
        $code = trim($codeInput);
        if (str_contains($code, 'code=')) {
            $parsed = parse_url($code);
            parse_str($parsed['query'] ?? '', $queryParams);
            $code = $queryParams['code'] ?? $code;
        }

        try {
            $token = $client->fetchAccessTokenWithAuthCode($code);
            if (isset($token['error'])) {
                $this->error('Error de Google OAuth2: ' . ($token['error_description'] ?? $token['error']));
                return self::FAILURE;
            }

            $refreshToken = $token['refresh_token'] ?? null;
            if (empty($refreshToken)) {
                $this->error('Google no devolvió un refresh_token. Asegúrate de usar la URL generada por este comando (incluye prompt=consent).');
                return self::FAILURE;
            }

            $envPath = base_path('.env');
            if (file_exists($envPath)) {
                $envContent = file_get_contents($envPath);
                if (preg_match('/^GOOGLE_DRIVE_REFRESH_TOKEN=.*$/m', $envContent)) {
                    $envContent = preg_replace(
                        '/^GOOGLE_DRIVE_REFRESH_TOKEN=.*$/m',
                        'GOOGLE_DRIVE_REFRESH_TOKEN="' . $refreshToken . '"',
                        $envContent
                    );
                } else {
                    $envContent .= PHP_EOL . 'GOOGLE_DRIVE_REFRESH_TOKEN="' . $refreshToken . '"' . PHP_EOL;
                }
                file_put_contents($envPath, $envContent);
                $this->info('✔ GOOGLE_DRIVE_REFRESH_TOKEN actualizado exitosamente en .env.');
            } else {
                $this->info('Nuevo GOOGLE_DRIVE_REFRESH_TOKEN:');
                $this->line($refreshToken);
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Error al intercambiar el código: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * Crée la paire de clés VAPID des notifications push et l'écrit dans .env.
 */
class GeneratePushKeys extends Command
{
    protected $signature = 'push:keys {--show : Affiche les clés sans modifier .env} {--force : Remplace des clés existantes}';

    protected $description = 'Génère les clés VAPID des notifications push';

    public function handle(): int
    {
        $keys = VAPID::createVapidKeys();

        if ($this->option('show')) {
            $this->line('WEBPUSH_PUBLIC_KEY='.$keys['publicKey']);
            $this->line('WEBPUSH_PRIVATE_KEY='.$keys['privateKey']);

            return self::SUCCESS;
        }

        $path = $this->laravel->environmentFilePath();
        if (! is_file($path)) {
            $this->error('Fichier .env introuvable.');

            return self::FAILURE;
        }

        $env = file_get_contents($path);
        if (preg_match('/^WEBPUSH_PUBLIC_KEY=\S+/m', $env) && ! $this->option('force')) {
            $this->warn('Des clés existent déjà. Les remplacer coupe les notifications déjà activées : relancez avec --force.');

            return self::FAILURE;
        }

        foreach (['WEBPUSH_PUBLIC_KEY' => $keys['publicKey'], 'WEBPUSH_PRIVATE_KEY' => $keys['privateKey']] as $name => $value) {
            $env = preg_match("/^{$name}=.*$/m", $env)
                ? preg_replace("/^{$name}=.*$/m", "{$name}={$value}", $env)
                : rtrim($env).PHP_EOL."{$name}={$value}".PHP_EOL;
        }
        file_put_contents($path, $env);

        $this->info('Clés VAPID écrites dans .env. Videz le cache de configuration s\'il est actif (php artisan config:clear).');

        return self::SUCCESS;
    }
}

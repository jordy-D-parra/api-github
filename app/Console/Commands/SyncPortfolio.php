<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class SyncPortfolio extends Command
{
    protected $signature = 'portfolio:sync
                            {--no-push : Genera el JSON pero no hace push}
                            {--message= : Mensaje de commit personalizado}';

    protected $description = 'Sincroniza GitHub, exporta JSON y hace push al portafolio';

    public function handle(): int
    {
        $apiPath        = base_path();
        $portafolioPath = base_path('../portafolio');
        $jsonDestino    = $portafolioPath . '/data/repos.json';

        if (!File::isDirectory($portafolioPath)) {
            $this->error("No existe la carpeta del portafolio: {$portafolioPath}");
            return self::FAILURE;
        }

        // 1) Sincronizar desde GitHub
        $this->info('→ [1/4] Sincronizando repositorios desde GitHub...');
        $sync = Process::path($apiPath)->run('php artisan github:repositorio');
        $this->line($sync->output());
        if ($sync->failed()) {
            $this->error('Falló la sincronización con GitHub.');
            return self::FAILURE;
        }

        // 2) Exportar JSON
        $this->info('→ [2/4] Exportando JSON...');
        $export = Process::path($apiPath)->run('php artisan export:portfolio-json');
        $this->line($export->output());
        if ($export->failed() || !File::exists($jsonDestino)) {
            $this->error('Falló la exportación del JSON.');
            return self::FAILURE;
        }

        // 3) ¿Hay cambios reales?
        $status = Process::path($portafolioPath)->run('git status --porcelain data/repos.json');
        if (trim($status->output()) === '') {
            $this->info('✓ [3/4] Sin cambios en el JSON. Nada que subir.');
            return self::SUCCESS;
        }

        // 4) Commit
        $mensaje = $this->option('message')
            ?? 'chore: actualizar repos desde API (' . now()->format('Y-m-d H:i') . ')';

        Process::path($portafolioPath)->run('git add data/repos.json');
        $commit = Process::path($portafolioPath)->run(
            'git commit -m ' . escapeshellarg($mensaje)
        );
        $this->line($commit->output());
        if ($commit->failed()) {
            $this->error('Falló el commit.');
            return self::FAILURE;
        }
        $this->info("✓ [3/4] Commit creado: {$mensaje}");

        // 5) Push
        if ($this->option('no-push')) {
            $this->warn('⚠ [4/4] Push omitido (--no-push). Recuerda subirlo manualmente.');
            return self::SUCCESS;
        }

        $this->info('→ [4/4] Haciendo push a GitHub Pages...');
        $push = Process::path($portafolioPath)->run('git push');
        $this->line($push->output());
        if ($push->failed()) {
            $this->error('Falló el push. Revisa tu conexión o credenciales.');
            return self::FAILURE;
        }

        $this->info('✓ [4/4] Push completado. GitHub Pages se actualizará en ~1 min.');
        return self::SUCCESS;
    }
}
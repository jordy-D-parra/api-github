<?php

namespace App\Console\Commands;

use App\Models\Repositorio;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportPortfolioJson extends Command
{
    protected $signature = 'export:portfolio-json';

    protected $description = 'Exporta los repositorios a un JSON estático para GitHub Pages';

    public function handle(): int
    {
        $repos = Repositorio::with('lenguajes')->get();

        if ($repos->isEmpty()) {
            $this->warn('No hay repositorios en la base de datos. Corre primero: php artisan github:repositorio');
            return self::FAILURE;
        }

        $usuario = config('services.github.username', 'jordy-D-parra');

        $data = $repos->map(function (Repositorio $repo) use ($usuario) {
            // Preview: si existe preview.png en la raíz del repo, usar raw.githubusercontent
            $preview = $repo->preview_image;
            if (!$preview) {
                $preview = "https://raw.githubusercontent.com/{$usuario}/{$repo->nombre}/main/preview.png";
            }

            return [
                'nombre'             => $repo->nombre,
                'descripcion'        => $repo->descripcion,
                'estrellas'          => (int) $repo->estrellas,
                'forks'              => (int) ($repo->forks ?? 0),
                'lenguaje_principal' => $repo->lenguaje_principal,
                'url'                => $repo->url,
                'homepage'           => $repo->homepage,
                'preview_image'      => $preview,
                'actualizado'        => optional($repo->updated_at)->toIso8601String(),
                'lenguajes'          => $repo->lenguajes->map(fn ($l) => [
                    'nombre'     => $l->nombre,
                    'porcentaje' => (float) $l->porcentaje,
                ])->values(),
            ];
        })->values();

        $payload = [
            'data' => $data,
            'meta' => [
                'total'    => $data->count(),
                'generado' => now()->toIso8601String(),
                'fuente'   => 'API Laravel + GitHub API',
            ],
        ];

        $json = json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $path = base_path('../portafolio/data/repos.json');

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $json);

        $this->info("✓ JSON exportado ({$data->count()} repos) → {$path}");
        return self::SUCCESS;
    }
}
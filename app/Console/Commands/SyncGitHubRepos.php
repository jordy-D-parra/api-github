<?php

namespace App\Console\Commands;

use App\Models\LenguajeRepositorio;
use App\Models\Repositorio;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncGitHubRepos extends Command
{
    protected $signature = 'github:repositorio';
    protected $description = 'Sincroniza los repositorios de GitHub con la base de datos';

    public function handle()
    {
        $usuario = config('services.github.username');
        $token = config('services.github.token');

        if (!$usuario) {
            $this->error('Falta GITHUB_USERNAME en el .env');
            return 1;
        }

        // Excluyo a portafolio porque no lo quiero mostrar como un proyecto xd
        $excluidos = ['mi-portafolio'];

        $this->info("Sincronizando repositorios de: {$usuario}...");

        $respuesta = Http::withToken($token)
            ->get("https://api.github.com/users/{$usuario}/repos", [
                'per_page' => 100,
            ]);

        if ($respuesta->failed()) {
            $this->error('Error al conectar con GitHub: ' . $respuesta->status());
            return 1;
        }

        $repos = $respuesta->json();
        $this->info('Repositorios encontrados: ' . count($repos));

        $sincronizados = 0;
        $omitidos = 0;

        foreach ($repos as $repo) {
            // 1. Saltar repos excluidos (portafolio, etc.)
            if (in_array($repo['name'], $excluidos, true)) {
                $this->line("  ⏭  Omitido (excluido): {$repo['name']}");
                $omitidos++;
                continue;
            }

            // 2. Guardar o actualizar el repositorio
            $repositorio = Repositorio::updateOrCreate(
                ['github_id' => $repo['id']],
                [
                    'nombre'             => $repo['name'],
                    'url'                => $repo['html_url'],
                    'homepage'           => $repo['homepage'] ?? null,
                    'descripcion'        => $repo['description'],
                    'estrellas'          => $repo['stargazers_count'],
                    'lenguaje_principal' => $repo['language'],
                ]
            );

            // 3. Traer lenguajes
            $respuestaLenguajes = Http::withToken($token)->get($repo['languages_url']);

            if ($respuestaLenguajes->failed()) {
                $this->warn("  No se pudieron obtener lenguajes de: {$repo['name']}");
                continue;
            }

            $lenguajes = $respuestaLenguajes->json();

            $repositorio->lenguajes()->delete();

            if (!empty($lenguajes)) {
                $totalBytes = array_sum($lenguajes);

                foreach ($lenguajes as $nombre => $bytes) {
                    $porcentaje = round(($bytes / $totalBytes) * 100, 2);

                    LenguajeRepositorio::create([
                        'repositorio_id' => $repositorio->id,
                        'nombre'         => $nombre,
                        'porcentaje'     => $porcentaje,
                    ]);
                }
            }

            $this->line("  ✓ {$repo['name']}");
            $sincronizados++;
        }

        // 4. Limpiar de la BD los repos que ya no están en GitHub
        $nombresSincronizados = collect($repos)
            ->reject(fn($r) => in_array($r['name'], $excluidos, true))
            ->pluck('nombre')
            ->all();

        $eliminados = Repositorio::whereNotIn('nombre', $nombresSincronizados)->delete();

        $this->newLine();
        $this->info('¡Sincronización completada!');
        $this->line("   • Sincronizados: {$sincronizados}");
        $this->line("   • Omitidos (excluidos): {$omitidos}");
        if ($eliminados > 0) {
            $this->line("   • Eliminados de la BD (ya no en GitHub): {$eliminados}");
        }

        return 0;
    }
}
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

        $this->info("Sincronizando repositorios de: {$usuario}...");

        // 1. Traer todos los repositorios (hasta 100 por página)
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

        foreach ($repos as $repo) {
            // 2. Guardar o actualizar el repositorio
            $repositorio = Repositorio::updateOrCreate(
                ['github_id' => $repo['id']],
                [
                    'nombre'             => $repo['name'],
                    'url'                => $repo['html_url'],
                    'descripcion'        => $repo['description'],
                    'estrellas'          => $repo['stargazers_count'],
                    'lenguaje_principal' => $repo['language'],
                ]
            );

            // 3. Traer los lenguajes de este repo
            $respuestaLenguajes = Http::withToken($token)->get($repo['languages_url']);

            if ($respuestaLenguajes->failed()) {
                $this->warn("  No se pudieron obtener lenguajes de: {$repo['name']}");
                continue;
            }

            $lenguajes = $respuestaLenguajes->json();

            if (empty($lenguajes)) {
                // Si no hay lenguajes, borramos los anteriores y seguimos
                $repositorio->lenguajes()->delete();
                continue;
            }

            // 4. Calcular porcentajes
            $totalBytes = array_sum($lenguajes);

            // 5. Borrar lenguajes viejos de este repo para no duplicar
            $repositorio->lenguajes()->delete();

            foreach ($lenguajes as $nombre => $bytes) {
                $porcentaje = round(($bytes / $totalBytes) * 100, 2);

                LenguajeRepositorio::create([
                    'repositorio_id' => $repositorio->id,
                    'nombre'         => $nombre,
                    'porcentaje'     => $porcentaje,
                ]);
            }

            $this->line("  ✓ {$repo['name']}");
        }

        $this->info('¡Sincronización completada!');
        return 0;
    }
}
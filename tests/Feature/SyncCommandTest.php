<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SyncCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_comando_guarda_repositorios(): void
    {
        // Evita que peticiones no fakeadas salgan a internet
        Http::preventStrayRequests();

        // Simulamos la respuesta de GitHub con URLs exactas
        Http::fake([
            'api.github.com/users/usuario-de-test/repos*' => Http::response([
                [
                    'id' => 999,
                    'name' => 'repo-fake',
                    'html_url' => 'https://github.com/fake/repo-fake',
                    'description' => 'Un repo de prueba',
                    'stargazers_count' => 3,
                    'language' => 'PHP',
                    'languages_url' => 'https://api.github.com/fake/languages',
                ],
            ], 200),

            'api.github.com/fake/languages' => Http::response([
                'PHP' => 100,
                'Blade' => 50,
            ], 200),
        ]);

        $this->artisan('github:repositorio')->assertSuccessful();

        $this->assertDatabaseHas('repositorios', [
            'github_id' => 999,
            'nombre' => 'repo-fake',
        ]);
    }
}
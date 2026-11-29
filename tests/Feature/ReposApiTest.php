<?php

namespace Tests\Feature;

use App\Models\Repositorio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReposApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_endpoint_devuelve_repositorios(): void
    {
        // Creamos un repo de mentira en la base de datos de test
        Repositorio::create([
            'github_id' => 123,
            'nombre' => 'repo-test',
            'url' => 'https://github.com/test/repo-test',
            'estrellas' => 5,
            'lenguaje_principal' => 'PHP',
        ]);

        $response = $this->getJson('/api/repos');

        $response->assertStatus(200)
                 ->assertJsonPath('0.nombre', 'repo-test');
    }
}
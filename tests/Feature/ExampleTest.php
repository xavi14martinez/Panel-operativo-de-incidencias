<?php

namespace Tests\Feature;

use App\Enums\IncidentPriority;
use App\Services\IncidentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Panel operativo de incidencias');
        $response->assertSee('Nueva incidencia');
    }

    public function test_the_list_shows_status_and_priority(): void
    {
        app(IncidentService::class)->create(
            'Puerta de prueba',
            'No abre.',
            IncidentPriority::Alta,
            'Ana Ruiz',
            null,
            'Ana Ruiz',
        );

        $this->get('/')
            ->assertOk()
            ->assertSee('Puerta de prueba')
            ->assertSee('Abierta')
            ->assertSee('Alta');
    }
}

<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_pruebas/error/{code}', function (int $code) {
            abort($code, request('mensaje', ''));
        });
    }

    public function test_403_page_is_in_spanish_and_shows_the_abort_message()
    {
        $this->get('/_pruebas/error/403?mensaje='.urlencode('No perteneces a este centro.'))
            ->assertForbidden()
            ->assertSee('No tienes acceso a esta sección')
            ->assertSee('No perteneces a este centro.');
    }

    public function test_404_page_is_in_spanish()
    {
        $this->get('/no-existe-esta-pagina')
            ->assertNotFound()
            ->assertSee('No encontramos esta página')
            ->assertDontSee('could not be found');
    }

    public function test_404_page_shows_custom_abort_message()
    {
        $this->get('/_pruebas/error/404?mensaje='.urlencode('Centro no encontrado.'))
            ->assertNotFound()
            ->assertSee('Centro no encontrado.');
    }

    public function test_419_500_and_503_pages_are_in_spanish()
    {
        $this->get('/_pruebas/error/419')->assertStatus(419)->assertSee('Tu sesión expiró');
        $this->get('/_pruebas/error/500')->assertStatus(500)->assertSee('Algo salió mal');
        $this->get('/_pruebas/error/503')->assertStatus(503)->assertSee('Estamos en mantenimiento');
    }
}

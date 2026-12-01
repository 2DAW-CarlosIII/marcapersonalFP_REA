<?php

namespace Tests\Feature;

use App\Http\Controllers\ProyectoController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RA5_6_FormulariosTest extends TestCase
{
    // Desde 6.2, los datos están en la base de datos: cada test la crea (RefreshDatabase) y la rellena con los seeders.
    use RefreshDatabase;

    private const CONTROLADOR = 'App\\Http\\Controllers\\ProyectoController';

    // Un proyecto válido. Durante los tests, Laravel no exige el token CSRF.
    private const VALIDO = [
        'docente_id' => 2,
        'nombre' => 'Robótica',
        'dominio' => 'Robotica',
        'fecha_inicio' => '2024-09-15',
        'fecha_fin' => '2025-06-20',
        'calificacion' => 8.5,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // Desde 5.7, el alta y la edición exigen sesión: estos tests entran como Ana López (4.2).
        $this->actingAs(new User(['name' => 'Ana López', 'email' => 'ana.lopez@marcapersonalfp.test']));
        $this->withoutVite();
    }

    /**
     * El id del proyecto que ocupa esa posición en array_proyectos.php. Mientras ProyectoController
     * tenga su array (Bloque 5), es la propia posición, desde 0. Desde 6.2, el controlador lee de la
     * base de datos, y es su id: el seeder inserta los proyectos en ese mismo orden.
     */
    private function idEn(int $posicion): int
    {
        if (property_exists(ProyectoController::class, 'arrayProyectos') || ! Schema::hasTable('proyectos')) {
            return $posicion;
        }
        $primero = DB::table('proyectos')->min('id');

        return $primero === null ? $posicion : (int) $primero + $posicion;
    }

    public function test_rutas_de_alta_y_edicion(): void
    {
        $update = Route::getRoutes()->getByName('proyectos.update');

        $this->assertSame(self::CONTROLADOR . '@store', (string) Route::getRoutes()->getByName('proyectos.store')?->getActionName());
        $this->assertSame(self::CONTROLADOR . '@update', (string) $update?->getActionName());
        $this->assertContains('PUT', $update?->methods() ?? [], 'La ruta proyectos.update debe responder a PUT.');
    }

    public function test_formulario_de_alta(): void
    {
        $this->get('/proyectos/create')
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="docente_id"', false)
            ->assertSee('name="nombre"', false)
            ->assertSee('name="dominio"', false)
            ->assertSee('name="fecha_inicio"', false);
    }

    public function test_formulario_de_edicion_con_los_datos_del_proyecto(): void
    {
        $this->get('/proyectos/edit/' . $this->idEn(3))
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Ingeniería Civil"', false)
            ->assertSee('value="IngenieriaCivil"', false);
    }

    public function test_alta_valida_redirige_al_listado_con_su_mensaje(): void
    {
        $this->post('/proyectos', self::VALIDO)
            ->assertRedirect(route('proyectos.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('mensaje');

        // Siguiendo la redirección, el mensaje aparece en el listado. Con otro dominio: desde 6.4, el
        // primer alta se guarda, y el dominio no se puede repetir.
        $this->followingRedirects()
            ->post('/proyectos', [...self::VALIDO, 'dominio' => 'Robotica2'])
            ->assertOk()
            ->assertSeeText('Proyecto «Robótica» creado.');
    }

    public function test_alta_no_valida_vuelve_con_errores_y_lo_escrito(): void
    {
        $this->from('/proyectos/create')
            ->post('/proyectos', [
                'docente_id' => 'abc',
                'nombre' => '',
                'dominio' => 'con espacios',
                'fecha_inicio' => '2024-05-01',
                'fecha_fin' => '2024-01-01',
                'calificacion' => 11,
            ])
            ->assertRedirect('/proyectos/create')
            ->assertSessionHasErrors(['docente_id', 'nombre', 'dominio', 'fecha_fin', 'calificacion'])
            ->assertSessionHasInput('dominio', 'con espacios');
    }

    public function test_mensajes_en_espanol(): void
    {
        $this->assertTrue(class_exists('App\\Http\\Requests\\ProyectoRequest'), 'Falta el Form Request ProyectoRequest.');

        $this->from('/proyectos/create')->post('/proyectos', [])
        ->assertSessionHasErrors([
            'nombre' => 'El nombre del proyecto es obligatorio.',
        ]);
    }

    public function test_edicion_valida_redirige_al_detalle(): void
    {
        $this->put('/proyectos/edit/3', self::VALIDO)
            ->assertRedirect(route('proyectos.show', 3))
            ->assertSessionHas('mensaje', 'Proyecto «Robótica» actualizado.');

        $this->put('/proyectos/edit/99', self::VALIDO)->assertNotFound();
    }
}

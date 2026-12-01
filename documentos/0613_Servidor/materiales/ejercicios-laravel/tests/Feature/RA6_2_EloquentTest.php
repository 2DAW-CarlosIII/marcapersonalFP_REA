<?php

namespace Tests\Feature;

use App\Http\Controllers\ProyectoController;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 6.2. El modelo Proyecto, los seeders y el controlador que lee de la base de datos.
 *
 * Los tests usan la base SQLite en memoria de phpunit.xml: antes de cada test, RefreshDatabase
 * ejecuta las migraciones y seed() ejecuta DatabaseSeeder. Los id empiezan siempre en 1.
 */
class RA6_2_EloquentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    public function test_el_modelo_proyecto(): void
    {
        $this->assertTrue(class_exists(Proyecto::class), 'Crea el modelo: php artisan make:model Proyecto.');

        $proyecto = new Proyecto();
        $this->assertSame('proyectos', $proyecto->getTable());
        $this->assertEqualsCanonicalizing(
            ['docente_id', 'nombre', 'dominio', 'metadatos'],
            $proyecto->getFillable(),
            '$fillable debe tener docente_id, nombre, dominio y metadatos.'
        );
        $this->assertSame('array', $proyecto->getCasts()['metadatos'] ?? null, 'metadatos necesita el cast array.');
    }

    public function test_el_seeder_crea_los_diez_proyectos_en_orden(): void
    {
        $this->assertDatabaseCount('proyectos', 10);
        $this->assertSame('Tecnologías de la Información', Proyecto::find(1)?->nombre, 'El primer proyecto del array debe tener el id 1.');
        $this->assertSame('Turismo', Proyecto::find(10)?->nombre, 'El último proyecto del array debe tener el id 10.');
        $this->assertSame(4.0, (float) (Proyecto::find(2)?->metadatos['calificacion'] ?? -1), 'Con el cast, metadatos es un array.');
    }

    public function test_los_usuarios_de_prueba(): void
    {
        $elena = User::where('email', 'elena.ruiz@marcapersonalfp.test')->first();
        $ana = User::where('email', 'ana.lopez@marcapersonalfp.test')->first();

        $this->assertNotNull($elena, 'UserSeeder debe crear a Elena Ruiz.');
        $this->assertNotNull($ana, 'UserSeeder debe crear a Ana López.');
        $this->assertSame(1, $elena->id, 'Elena Ruiz es la primera docente: id 1.');
        $this->assertSame(['Ana', 'López'], [$ana->nombre, $ana->apellidos], 'Ana López tiene su nombre y sus apellidos.');
        $this->assertTrue(Hash::check('docente-secreta', $elena->password), 'La contraseña de Elena Ruiz es docente-secreta.');
        $this->assertTrue(Hash::check('ana-secreta', $ana->password), 'La contraseña de Ana López es ana-secreta.');
        $this->assertTrue(User::count() >= 10, 'Faltan usuarios: cuatro docentes, Ana López y cinco alumnos más.');
    }

    public function test_el_listado_sale_de_la_base_de_datos(): void
    {
        Proyecto::create([
            'docente_id' => 2,
            'nombre' => 'Robótica',
            'dominio' => 'Robotica',
            'metadatos' => ['fecha_inicio' => '2024-09-15', 'fecha_fin' => '2025-06-20', 'calificacion' => 8.5],
        ]);

        $this->get('/proyectos')
            ->assertOk()
            ->assertViewHas('proyectos', fn ($proyectos) => count($proyectos) === 11)
            ->assertSeeText('Robótica');
        $this->assertFalse(property_exists(ProyectoController::class, 'arrayProyectos'), 'Borra el array del controlador: los datos están en el seeder.');
    }

    public function test_el_listado_por_orden_alfabetico(): void
    {
        $this->get('/proyectos')->assertSeeTextInOrder(['Arquitectura', 'Automoción', 'Diseño Gráfico', 'Turismo']);
    }

    public function test_el_detalle_usa_el_id_de_la_base_de_datos(): void
    {
        $this->get('/proyectos/show/2')
            ->assertOk()
            ->assertSeeText('Diseño Gráfico')
            ->assertSeeText('Proyecto suspenso');

        Proyecto::find(2)->delete();
        $this->get('/proyectos/show/2')->assertNotFound();
    }

    public function test_el_filtro_por_docente(): void
    {
        $this->get('/proyectos?docente=2')
            ->assertOk()
            ->assertViewHas('proyectos', fn ($proyectos) => count($proyectos) === 2)
            ->assertSeeText('Electrónica')
            ->assertSeeText('Ingeniería Civil')
            ->assertDontSeeText('Tecnologías de la Información');
    }
}

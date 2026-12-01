<?php

namespace Tests\Feature;

use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Issues "Los modelos y los datos del ePortfolio" (6.2): el principal y sus cuatro sub-issues.
 *
 * Cada issue ejecuta solo sus tests, con su grupo:
 *   php artisan test --filter=RA6_2_DatosTest --group=principal
 *   php artisan test --filter=RA6_2_DatosTest --group=evidencias
 *   php artisan test --filter=RA6_2_DatosTest --group=familias-profesionales
 *   php artisan test --filter=RA6_2_DatosTest --group=ciclos-formativos
 *   php artisan test --filter=RA6_2_DatosTest --group=modulos-formativos
 *
 * Con todo fusionado en main, el test completo: php artisan test --filter=RA6_2_DatosTest
 *
 * Antes de cada test, RefreshDatabase crea las tablas en la base SQLite en memoria de phpunit.xml,
 * y seed() ejecuta DatabaseSeeder. Los id empiezan siempre en 1.
 */
class RA6_2_DatosTest extends TestCase
{
    use RefreshDatabase;

    private const MODELOS = 'App\\Models\\';

    private const CONTROLADORES = 'App\\Http\\Controllers\\';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    /** El nombre completo de un modelo. */
    private function modelo(string $nombre): string
    {
        return self::MODELOS . $nombre;
    }

    /** El controlador ya no tiene su array: lee de la base de datos. */
    private function comprobarSinArray(string $controlador, string $propiedad): void
    {
        $this->assertFalse(
            property_exists(self::CONTROLADORES . $controlador, $propiedad),
            "Borra el array \${$propiedad} de {$controlador}: los datos están en la base de datos."
        );
    }

    /** Un elemento nuevo, creado con el modelo, aparece en el listado y en su detalle; borrado, da 404. */
    private function comprobarDesdeLaBaseDeDatos(string $recurso, string $modelo, array $datos, string $texto): void
    {
        $clase = $this->modelo($modelo);
        $elemento = $clase::create($datos);

        $this->get("/{$recurso}")->assertOk()->assertSeeText($texto);
        $this->get("/{$recurso}/show/{$elemento->id}")->assertOk()->assertSeeText($texto);

        $elemento->delete();
        $this->get("/{$recurso}/show/{$elemento->id}")->assertNotFound();
    }

    // ---------------------------------------------------------------------------------------------
    // Issue principal: los modelos y los seeders
    // ---------------------------------------------------------------------------------------------

    #[Group('principal')]
    public function test_los_modelos_y_sus_tablas(): void
    {
        $tablas = [
            'Tarea' => 'tareas',
            'Evidencia' => 'evidencias',
            'FamiliaProfesional' => 'familias_profesionales',
            'CicloFormativo' => 'ciclos_formativos',
            'ModuloFormativo' => 'modulos_formativos',
        ];

        foreach ($tablas as $nombre => $tabla) {
            $this->assertTrue(class_exists($this->modelo($nombre)), "Crea el modelo {$nombre}: php artisan make:model {$nombre}.");
            $clase = $this->modelo($nombre);
            $this->assertSame($tabla, (new $clase())->getTable(), "El modelo {$nombre} usa la tabla {$tabla}.");
        }
    }

    #[Group('principal')]
    public function test_los_seeders_llenan_las_tablas(): void
    {
        $filas = [
            'users' => 4,
            'tareas' => 3,
            'evidencias' => 8,
            'familias_profesionales' => 26,
            'ciclos_formativos' => 202,
            'modulos_formativos' => 82,
        ];

        foreach ($filas as $tabla => $cuantas) {
            $this->assertDatabaseCount($tabla, $cuantas);
        }
    }

    #[Group('principal')]
    public function test_cada_ciclo_apunta_a_la_familia_de_su_codigo(): void
    {
        $informatica = DB::table('familias_profesionales')->where('codigo', 'IFC')->value('id');
        $daw = DB::table('ciclos_formativos')->where('codigo', 'DAPW3')->first();

        $this->assertNotNull($daw, 'Falta el ciclo DAPW3: copia CicloFormativoSeeder de producción.');
        $this->assertSame((int) $informatica, (int) $daw->familia_profesional_id, 'DAPW3 es de la familia IFC: el seeder convierte el código en su id.');
    }

    #[Group('principal')]
    public function test_las_tareas_convierten_sus_columnas(): void
    {
        $clase = $this->modelo('Tarea');
        $tarea = $clase::find(3);

        $this->assertNotNull($tarea, 'TareaSeeder debe crear tres tareas.');
        $this->assertTrue($tarea->activo, 'La tercera tarea está activa, y activo es boolean: añade el cast.');
        $this->assertInstanceOf(CarbonInterface::class, $tarea->fecha_cierre, 'fecha_cierre necesita el cast datetime.');
        $this->assertSame('16/11/2026', $tarea->fecha_cierre->format('d/m/Y'));
    }

    #[Group('principal')]
    public function test_ana_lopez_es_la_primera_usuaria(): void
    {
        $ana = DB::table('users')->where('email', 'ana.lopez@eportfolio.test')->first();

        $this->assertNotNull($ana, 'UserSeeder debe crear a Ana López.');
        $this->assertSame(1, (int) $ana->id, 'Ana López es la primera usuaria: id 1.');
        $this->assertTrue(Hash::check('ana-secreta', $ana->password), 'La contraseña de Ana López es ana-secreta.');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 1: las evidencias, desde la base de datos
    // ---------------------------------------------------------------------------------------------

    #[Group('evidencias')]
    public function test_evidencias_sin_array(): void
    {
        $this->comprobarSinArray('EvidenciaController', 'evidencias');
    }

    #[Group('evidencias')]
    public function test_evidencias_desde_la_base_de_datos(): void
    {
        $this->comprobarDesdeLaBaseDeDatos('evidencias', 'Evidencia', [
            'estudiante_id' => 1,
            'tarea_id' => 3,
            'url' => 'https://example.com/evidencias/9',
            'descripcion' => 'Modelos y seeders del ePortfolio',
            'estado_validacion' => 'pendiente',
        ], 'Modelos y seeders del ePortfolio');
    }

    #[Group('evidencias')]
    public function test_evidencias_filtro_por_estado(): void
    {
        $this->get('/evidencias?estado=validada')
            ->assertOk()
            ->assertSeeText('Instalación de Laravel y desarrollo colaborativo con GitHub')
            ->assertSeeText('Layout con la plantilla del grupo')
            ->assertDontSeeText('Fichero de configuración propio');
    }

    #[Group('evidencias')]
    public function test_evidencias_sin_filtro_estan_todas(): void
    {
        $this->get('/evidencias?estado=')
            ->assertOk()
            ->assertSeeText('Fichero de configuración propio')
            ->assertSeeText('Respuesta en JSON con la configuración');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 2: las familias profesionales, desde la base de datos
    // ---------------------------------------------------------------------------------------------

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_sin_array(): void
    {
        $this->comprobarSinArray('FamiliaProfesionalController', 'familiasProfesionales');
    }

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_desde_la_base_de_datos(): void
    {
        $this->comprobarDesdeLaBaseDeDatos('familias-profesionales', 'FamiliaProfesional', [
            'codigo' => 'DYO',
            'nombre' => 'DEPORTES Y OCIO',
            'descripcion' => 'Una familia de prueba',
        ], 'DEPORTES Y OCIO');
    }

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_buscador(): void
    {
        $this->get('/familias-profesionales?buscar=INFORM')
            ->assertOk()
            ->assertSeeText('INFORMÁTICA Y COMUNICACIONES')
            ->assertDontSeeText('ADMINISTRACIÓN Y GESTIÓN');
    }

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_por_orden_alfabetico(): void
    {
        $nombres = DB::table('familias_profesionales')->orderBy('nombre')->pluck('nombre');

        $this->get('/familias-profesionales')
            ->assertSeeTextInOrder([...$nombres->take(3), $nombres->last()]);
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 3: los ciclos formativos, desde la base de datos
    // ---------------------------------------------------------------------------------------------

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_sin_array(): void
    {
        $this->comprobarSinArray('CicloFormativoController', 'ciclosFormativos');
    }

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_desde_la_base_de_datos(): void
    {
        $this->comprobarDesdeLaBaseDeDatos('ciclos-formativos', 'CicloFormativo', [
            'familia_profesional_id' => DB::table('familias_profesionales')->where('codigo', 'IFC')->value('id'),
            'codigo' => 'LARA3',
            'nombre' => 'Técnico Superior en Desarrollo con Laravel',
            'grado' => 'superior',
        ], 'Técnico Superior en Desarrollo con Laravel');
    }

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_filtro_por_grado(): void
    {
        $basico = DB::table('ciclos_formativos')->where('grado', 'basico')->value('nombre');

        $this->get('/ciclos-formativos?grado=basico')
            ->assertOk()
            ->assertSeeText($basico)
            ->assertDontSeeText('Técnico Superior en Desarrollo de Aplicaciones Web');
    }

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_el_detalle_busca_el_codigo_de_la_familia(): void
    {
        $id = DB::table('ciclos_formativos')->where('codigo', 'DAPW3')->value('id');

        $this->get("/ciclos-formativos/show/{$id}")
            ->assertOk()
            ->assertSeeText('Técnico Superior en Desarrollo de Aplicaciones Web')
            ->assertSeeText('IFC');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 4: los módulos formativos, desde la base de datos
    // ---------------------------------------------------------------------------------------------

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_sin_array(): void
    {
        $this->comprobarSinArray('ModuloFormativoController', 'modulosFormativos');
    }

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_desde_la_base_de_datos(): void
    {
        $this->comprobarDesdeLaBaseDeDatos('modulos-formativos', 'ModuloFormativo', [
            'ciclo_formativo_id' => DB::table('ciclos_formativos')->where('codigo', 'DAPW3')->value('id'),
            'codigo' => '9999',
            'nombre' => 'Acceso a datos con Eloquent',
            'horas_totales' => 60,
            'curso_escolar' => 'SEGUNDO',
        ], 'Acceso a datos con Eloquent');
    }

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_filtro_por_curso(): void
    {
        $segundo = DB::table('modulos_formativos')->where('curso_escolar', 'SEGUNDO')->pluck('nombre');
        // Un módulo de primero cuyo nombre no aparece en ninguno de segundo.
        $soloPrimero = DB::table('modulos_formativos')->where('curso_escolar', 'PRIMERO')->pluck('nombre')
            ->first(fn ($nombre) => $segundo->every(fn ($otro) => ! str_contains($otro, $nombre)));

        $this->get('/modulos-formativos?curso=SEGUNDO')
            ->assertOk()
            ->assertSeeText($segundo->first())
            ->assertDontSeeText($soloPrimero);
    }

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_suma_de_horas(): void
    {
        $horas = DB::table('modulos_formativos')->where('curso_escolar', 'SEGUNDO')->sum('horas_totales');

        $this->get('/modulos-formativos?curso=SEGUNDO')->assertOk()->assertSeeText((string) $horas);
    }
}

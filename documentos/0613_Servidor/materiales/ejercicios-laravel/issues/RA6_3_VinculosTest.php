<?php

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Issues "Las relaciones del ePortfolio" (6.3): el principal y sus cuatro sub-issues.
 *
 * Cada issue ejecuta solo sus tests, con su grupo:
 *   php artisan test --filter=RA6_3_VinculosTest --group=principal
 *   php artisan test --filter=RA6_3_VinculosTest --group=evidencias
 *   php artisan test --filter=RA6_3_VinculosTest --group=familias-profesionales
 *   php artisan test --filter=RA6_3_VinculosTest --group=ciclos-formativos
 *   php artisan test --filter=RA6_3_VinculosTest --group=modulos-formativos
 *
 * Con todo fusionado en main, el test completo: php artisan test --filter=RA6_3_VinculosTest
 *
 * Antes de cada test, RefreshDatabase crea las tablas en la base SQLite en memoria de phpunit.xml,
 * y seed() ejecuta DatabaseSeeder. Los id empiezan siempre en 1: Ana López es el usuario 1.
 */
class RA6_3_VinculosTest extends TestCase
{
    use RefreshDatabase;

    private const MODELOS = 'App\\Models\\';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    /** Un modelo, por su nombre corto. */
    private function modelo(string $nombre, int $id): object
    {
        $clase = self::MODELOS . $nombre;

        return $clase::findOrFail($id);
    }

    /** Cuántas consultas a esa tabla hace la petición. */
    private function consultasA(string $tabla, string $direccion): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($direccion)->assertOk();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->filter(fn ($consulta) => str_contains($consulta['query'], "from \"{$tabla}\""))->count();
    }

    /** El id de un ciclo o de un módulo, por su código (el primero, si se repite). */
    private function idPorCodigo(string $tabla, string $codigo): int
    {
        return (int) DB::table($tabla)->where('codigo', $codigo)->orderBy('id')->value('id');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue principal: las matrículas y el perfil
    // ---------------------------------------------------------------------------------------------

    #[Group('principal')]
    public function test_la_tabla_de_matriculas(): void
    {
        $this->assertTrue(Schema::hasTable('matriculas'), 'Falta la tabla matriculas: crea su migración.');
        $this->assertTrue(
            Schema::hasColumns('matriculas', ['id', 'estudiante_id', 'modulo_formativo_id', 'created_at', 'updated_at']),
            'La tabla matriculas debe tener id, estudiante_id, modulo_formativo_id y los timestamps.'
        );
    }

    #[Group('principal')]
    public function test_las_matriculas_relacionan_usuarios_y_modulos(): void
    {
        $ana = $this->modelo('User', 1);
        $segundoDaw = DB::table('modulos_formativos')
            ->where('ciclo_formativo_id', $this->idPorCodigo('ciclos_formativos', 'DAPW3'))
            ->where('curso_escolar', 'SEGUNDO')
            ->count();

        $this->assertInstanceOf(BelongsToMany::class, $ana->modulosMatriculados(), 'User::modulosMatriculados() devuelve belongsToMany().');
        $this->assertInstanceOf(BelongsToMany::class, $this->modelo('ModuloFormativo', 1)->estudiantes(), 'ModuloFormativo::estudiantes() devuelve belongsToMany().');
        $this->assertSame($segundoDaw, $ana->modulosMatriculados()->count(), 'Ana López está matriculada en todos los módulos de segundo de DAPW3.');
    }

    #[Group('principal')]
    public function test_una_matricula_no_se_repite(): void
    {
        $modulo = $this->modelo('User', 1)->modulosMatriculados()->first();

        $this->expectException(QueryException::class);
        $this->modelo('User', 1)->modulosMatriculados()->attach($modulo->id);
    }

    #[Group('principal')]
    public function test_la_clave_ajena_de_las_matriculas(): void
    {
        $this->expectException(QueryException::class);

        DB::table('matriculas')->insert(['estudiante_id' => 999, 'modulo_formativo_id' => 1]);
    }

    #[Group('principal')]
    public function test_el_perfil_muestra_los_modulos(): void
    {
        $modulo = $this->modelo('User', 1)->modulosMatriculados()->first();

        $this->get('/perfil/1')
            ->assertOk()
            ->assertSeeText('Perfil del usuario 1')
            ->assertSeeText('Ana López')
            ->assertSeeText($modulo->nombre);
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 1: las relaciones de las evidencias
    // ---------------------------------------------------------------------------------------------

    #[Group('evidencias')]
    public function test_evidencias_claves_ajenas(): void
    {
        $this->expectException(QueryException::class);

        DB::table('evidencias')->insert([
            'estudiante_id' => 1, 'tarea_id' => 99, 'url' => 'https://example.com/evidencias/9',
            'descripcion' => 'Una tarea que no existe', 'estado_validacion' => 'pendiente',
        ]);
    }

    #[Group('evidencias')]
    public function test_evidencias_relaciones(): void
    {
        $evidencia = $this->modelo('Evidencia', 1);

        $this->assertInstanceOf(BelongsTo::class, $evidencia->estudiante(), 'Evidencia::estudiante() devuelve belongsTo().');
        $this->assertInstanceOf(BelongsTo::class, $evidencia->tarea(), 'Evidencia::tarea() devuelve belongsTo().');
        $this->assertSame(3, $this->modelo('User', 1)->evidencias()->count(), 'User::evidencias(): Ana López tiene tres evidencias.');
        $this->assertSame(3, $this->modelo('Tarea', 1)->evidencias()->count(), 'Tarea::evidencias(): la tarea 1 tiene tres evidencias.');
    }

    #[Group('evidencias')]
    public function test_evidencias_listado_con_una_consulta_de_usuarios(): void
    {
        $this->assertSame(1, $this->consultasA('users', '/evidencias'), "El listado muestra el estudiante: cárgalo con with('estudiante'), en una sola consulta.");
        $this->get('/evidencias')->assertSeeText('Ana López');
    }

    #[Group('evidencias')]
    public function test_evidencias_detalle_con_estudiante_y_tarea(): void
    {
        // La evidencia 5 es del usuario 2 y de la tarea 2, y su descripción no repite las observaciones de la tarea.
        $estudiante = DB::table('users')->where('id', 2)->value('name');

        $this->get('/evidencias/show/5')
            ->assertOk()
            ->assertSeeText($estudiante)
            ->assertSeeText('Configuración del proyecto');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 2: las familias profesionales y sus ciclos
    // ---------------------------------------------------------------------------------------------

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_relacion_con_los_ciclos(): void
    {
        $id = DB::table('familias_profesionales')->where('codigo', 'IFC')->value('id');
        $familia = $this->modelo('FamiliaProfesional', $id);

        $this->assertInstanceOf(HasMany::class, $familia->ciclos(), 'FamiliaProfesional::ciclos() devuelve hasMany().');
        $this->assertSame(DB::table('ciclos_formativos')->where('familia_profesional_id', $id)->count(), $familia->ciclos()->count());
    }

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_detalle_con_sus_ciclos(): void
    {
        $id = DB::table('familias_profesionales')->where('codigo', 'IFC')->value('id');

        $this->get("/familias-profesionales/show/{$id}")
            ->assertOk()
            ->assertSeeText('DAPW3')
            ->assertSeeText('Técnico Superior en Desarrollo de Aplicaciones Web');
    }

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_sin_ciclos(): void
    {
        $id = DB::table('familias_profesionales')->insertGetId(['codigo' => 'DYO', 'nombre' => 'DEPORTES Y OCIO']);

        $this->get("/familias-profesionales/show/{$id}")->assertOk()->assertSeeText('Esta familia no tiene ciclos.');
    }

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_listado_cuenta_sin_n_mas_uno(): void
    {
        $consultas = $this->consultasA('ciclos_formativos', '/familias-profesionales');

        $this->assertTrue($consultas <= 1, "El listado cuenta los ciclos de cada familia con withCount('ciclos'): {$consultas} consultas a ciclos_formativos, una por familia.");
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 3: los ciclos formativos, su familia y sus módulos
    // ---------------------------------------------------------------------------------------------

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_clave_ajena(): void
    {
        $this->expectException(QueryException::class);

        DB::table('ciclos_formativos')->insert([
            'familia_profesional_id' => 999, 'codigo' => 'LARA3', 'nombre' => 'Técnico Superior en Desarrollo con Laravel', 'grado' => 'superior',
        ]);
    }

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_relaciones(): void
    {
        $ciclo = $this->modelo('CicloFormativo', $this->idPorCodigo('ciclos_formativos', 'DAPW3'));

        $this->assertInstanceOf(BelongsTo::class, $ciclo->familia(), 'CicloFormativo::familia() devuelve belongsTo().');
        $this->assertInstanceOf(HasMany::class, $ciclo->modulos(), 'CicloFormativo::modulos() devuelve hasMany().');
        $this->assertSame('IFC', $ciclo->familia?->codigo, 'La familia de DAPW3 es IFC.');
        $this->assertSame(12, $ciclo->modulos()->count(), 'DAPW3 tiene doce módulos.');
    }

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_detalle_con_familia_y_modulos(): void
    {
        $id = $this->idPorCodigo('ciclos_formativos', 'DAPW3');

        $this->get("/ciclos-formativos/show/{$id}")
            ->assertOk()
            ->assertSeeText('IFC')
            ->assertSeeText('INFORMÁTICA Y COMUNICACIONES')
            ->assertSeeText('Desarrollo Web en Entorno Servidor');
    }

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_listado_con_una_consulta_de_familias(): void
    {
        $this->assertSame(1, $this->consultasA('familias_profesionales', '/ciclos-formativos'), "El listado muestra la familia: cárgala con with('familia'), en una sola consulta.");
        $this->get('/ciclos-formativos')->assertSeeText('INFORMÁTICA Y COMUNICACIONES');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 4: los módulos formativos, su ciclo y su docente
    // ---------------------------------------------------------------------------------------------

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_clave_ajena(): void
    {
        $this->expectException(QueryException::class);

        DB::table('modulos_formativos')->insert([
            'ciclo_formativo_id' => 9999, 'codigo' => '9999', 'nombre' => 'Acceso a datos con Eloquent', 'horas_totales' => 60,
        ]);
    }

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_relaciones(): void
    {
        $modulo = $this->modelo('ModuloFormativo', $this->idPorCodigo('modulos_formativos', '0483'));

        $this->assertInstanceOf(BelongsTo::class, $modulo->ciclo(), 'ModuloFormativo::ciclo() devuelve belongsTo().');
        $this->assertInstanceOf(BelongsTo::class, $modulo->docente(), 'ModuloFormativo::docente() devuelve belongsTo().');
        $this->assertSame('DAPW3', $modulo->ciclo?->codigo, 'El primer módulo 0483 es de DAPW3.');
    }

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_detalle_con_ciclo_y_docente(): void
    {
        $id = $this->idPorCodigo('modulos_formativos', '0483');

        $this->get("/modulos-formativos/show/{$id}")
            ->assertOk()
            ->assertSeeText('DAPW3')
            ->assertSeeText('Técnico Superior en Desarrollo de Aplicaciones Web')
            ->assertSeeText('Sin docente asignado');

        DB::table('modulos_formativos')->where('id', $id)->update(['docente_id' => 1]);
        $this->get("/modulos-formativos/show/{$id}")->assertSeeText('Ana López');
    }

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_listado_con_una_consulta_de_ciclos(): void
    {
        $this->assertSame(1, $this->consultasA('ciclos_formativos', '/modulos-formativos'), "El listado muestra el ciclo: cárgalo con with('ciclo'), en una sola consulta.");
        $this->get('/modulos-formativos')->assertSeeText('DAPW3');
    }
}

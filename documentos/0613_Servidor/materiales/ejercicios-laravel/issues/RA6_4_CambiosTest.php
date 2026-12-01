<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Issues "Guardar en el ePortfolio" (6.4): el principal y sus cuatro sub-issues.
 *
 * Cada issue ejecuta solo sus tests, con su grupo:
 *   php artisan test --filter=RA6_4_CambiosTest --group=principal
 *   php artisan test --filter=RA6_4_CambiosTest --group=evidencias
 *   php artisan test --filter=RA6_4_CambiosTest --group=familias-profesionales
 *   php artisan test --filter=RA6_4_CambiosTest --group=ciclos-formativos
 *   php artisan test --filter=RA6_4_CambiosTest --group=modulos-formativos
 *
 * Con todo fusionado en main, el test completo: php artisan test --filter=RA6_4_CambiosTest
 *
 * Antes de cada test, RefreshDatabase crea las tablas en la base SQLite en memoria de phpunit.xml,
 * y seed() ejecuta DatabaseSeeder. Ana López es el usuario 1, y la tarea 1 existe.
 */
class RA6_4_CambiosTest extends TestCase
{
    use RefreshDatabase;

    // Datos válidos de cada tabla. Durante los tests, Laravel no exige el token CSRF.

    private const EVIDENCIA = [
        'estudiante_id' => 1,
        'tarea_id' => 1,
        'url' => 'https://example.com/evidencias/9',
        'descripcion' => 'Altas, cambios y bajas en el ePortfolio',
        'estado_validacion' => 'pendiente',
    ];

    private const FAMILIA = [
        'codigo' => 'DYO',
        'nombre' => 'DEPORTES Y OCIO',
        'descripcion' => 'Familia profesional de prueba',
    ];

    private const CICLO = [
        'codigo_familia' => 'IFC',
        'grado' => 'superior',
        'codigo' => 'LARA3',
        'nombre' => 'Técnico Superior en Desarrollo con Laravel',
        'descripcion' => 'Ciclo formativo de prueba',
    ];

    private const MODULO = [
        'codigo_ciclo' => 'DAPW3',
        'nombre' => 'Acceso a datos con Eloquent',
        'codigo' => '9999',
        'horas_totales' => 60,
        'curso_escolar' => 'SEGUNDO',
        'centro' => 'CIFP Carlos III',
        'descripcion' => 'Módulo formativo de prueba',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    private function ana(): User
    {
        return User::findOrFail(1);
    }

    /** El id de una fila, por el valor de una columna. */
    private function id(string $tabla, string $columna, string $valor): int
    {
        return (int) DB::table($tabla)->where($columna, $valor)->orderBy('id')->value('id');
    }

    /** Borrar exige sesión; con ella, borra la fila y redirige al listado con su mensaje. */
    private function comprobarBorrado(string $recurso, string $tabla, int $id, string $mensaje): void
    {
        $this->delete("/{$recurso}/{$id}")->assertRedirect(route('login'));
        $this->assertDatabaseHas($tabla, ['id' => $id]);

        $this->actingAs($this->ana())
            ->delete("/{$recurso}/{$id}")
            ->assertRedirect(route("{$recurso}.index"))
            ->assertSessionHas('mensaje', $mensaje);
        $this->assertDatabaseMissing($tabla, ['id' => $id]);
    }

    // ---------------------------------------------------------------------------------------------
    // Issue principal: las matrículas, con plazas limitadas
    // ---------------------------------------------------------------------------------------------

    /** El primer módulo de segundo de DAPW3, en el que ya está matriculada Ana López (6.3). */
    private function moduloDeSegundo(): int
    {
        return (int) DB::table('modulos_formativos')
            ->where('ciclo_formativo_id', $this->id('ciclos_formativos', 'codigo', 'DAPW3'))
            ->where('curso_escolar', 'SEGUNDO')
            ->orderBy('id')
            ->value('id');
    }

    private function matriculados(int $modulo): int
    {
        return DB::table('matriculas')->where('modulo_formativo_id', $modulo)->count();
    }

    #[Group('principal')]
    public function test_matricularse_exige_sesion(): void
    {
        $this->post("/modulos-formativos/{$this->moduloDeSegundo()}/matricula")->assertRedirect(route('login'));
    }

    #[Group('principal')]
    public function test_matricularse_en_un_modulo(): void
    {
        $modulo = $this->moduloDeSegundo();
        $antes = $this->matriculados($modulo);

        $this->actingAs(User::findOrFail(2))
            ->post("/modulos-formativos/{$modulo}/matricula")
            ->assertRedirect(route('modulos-formativos.show', $modulo))
            ->assertSessionHas('mensaje');

        $this->assertSame($antes + 1, $this->matriculados($modulo));
    }

    #[Group('principal')]
    public function test_una_matricula_no_se_duplica(): void
    {
        $modulo = $this->moduloDeSegundo();
        $antes = $this->matriculados($modulo);

        $this->actingAs($this->ana())->post("/modulos-formativos/{$modulo}/matricula");

        $this->assertSame($antes, $this->matriculados($modulo), 'Ana López ya estaba matriculada: no se duplica.');
    }

    #[Group('principal')]
    public function test_no_mas_de_treinta_plazas(): void
    {
        $modulo = $this->moduloDeSegundo();
        $faltan = 30 - $this->matriculados($modulo);
        foreach (User::factory($faltan)->create() as $usuario) {
            DB::table('matriculas')->insert(['estudiante_id' => $usuario->id, 'modulo_formativo_id' => $modulo]);
        }

        $this->actingAs(User::factory()->create())
            ->post("/modulos-formativos/{$modulo}/matricula")
            ->assertSessionHasErrors(['matricula']);

        $this->assertSame(30, $this->matriculados($modulo), 'Con 30 matriculados, no se admite ninguno más.');
    }

    #[Group('principal')]
    public function test_la_matricula_usa_una_transaccion_y_un_bloqueo(): void
    {
        // SQLite no bloquea filas: el test comprueba el código. La espera se prueba en MariaDB.
        $codigo = (string) @file_get_contents(app_path('Http/Controllers/MatriculaController.php'));

        $this->assertStringContainsString('DB::transaction', $codigo, 'La matrícula va dentro de DB::transaction().');
        $this->assertStringContainsString('lockForUpdate', $codigo, 'El módulo se lee con lockForUpdate() mientras se comprueban las plazas.');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 1: guardar las evidencias
    // ---------------------------------------------------------------------------------------------

    #[Group('evidencias')]
    public function test_evidencias_el_alta_guarda(): void
    {
        $this->actingAs($this->ana())->post('/evidencias', self::EVIDENCIA)->assertRedirect(route('evidencias.index'));

        $this->assertDatabaseHas('evidencias', ['descripcion' => self::EVIDENCIA['descripcion'], 'estudiante_id' => 1, 'tarea_id' => 1]);
    }

    #[Group('evidencias')]
    public function test_evidencias_la_edicion_guarda(): void
    {
        $this->actingAs($this->ana())->put('/evidencias/edit/2', [...self::EVIDENCIA, 'estado_validacion' => 'validada']);

        $this->assertDatabaseHas('evidencias', ['id' => 2, 'descripcion' => self::EVIDENCIA['descripcion'], 'estado_validacion' => 'validada']);
    }

    #[Group('evidencias')]
    public function test_evidencias_el_estudiante_y_la_tarea_existen(): void
    {
        $this->actingAs($this->ana())
            ->post('/evidencias', [...self::EVIDENCIA, 'estudiante_id' => 999, 'tarea_id' => 999])
            ->assertSessionHasErrors(['estudiante_id', 'tarea_id']);
    }

    #[Group('evidencias')]
    public function test_evidencias_borrar(): void
    {
        $this->comprobarBorrado('evidencias', 'evidencias', 1, 'Evidencia «Instalación de Laravel y desarrollo colaborativo con GitHub» eliminada.');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 2: guardar las familias profesionales
    // ---------------------------------------------------------------------------------------------

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_el_alta_y_la_edicion_guardan(): void
    {
        $this->actingAs($this->ana())->post('/familias-profesionales', self::FAMILIA)->assertRedirect(route('familias-profesionales.index'));
        $this->assertDatabaseHas('familias_profesionales', ['codigo' => 'DYO', 'nombre' => 'DEPORTES Y OCIO']);

        $id = $this->id('familias_profesionales', 'codigo', 'DYO');
        $this->actingAs($this->ana())->put("/familias-profesionales/edit/{$id}", [...self::FAMILIA, 'nombre' => 'DEPORTES, OCIO Y TIEMPO LIBRE']);
        $this->assertDatabaseHas('familias_profesionales', ['id' => $id, 'nombre' => 'DEPORTES, OCIO Y TIEMPO LIBRE']);
    }

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_el_codigo_no_se_repite(): void
    {
        $this->actingAs($this->ana())
            ->post('/familias-profesionales', [...self::FAMILIA, 'codigo' => 'IFC'])
            ->assertSessionHasErrors(['codigo']);

        // Al editar IFC sin cambiar su código, no es una repetición.
        $id = $this->id('familias_profesionales', 'codigo', 'IFC');
        $this->actingAs($this->ana())
            ->put("/familias-profesionales/edit/{$id}", [...self::FAMILIA, 'codigo' => 'IFC', 'nombre' => 'INFORMÁTICA Y COMUNICACIONES'])
            ->assertSessionHasNoErrors();
    }

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_borrar_una_familia_sin_ciclos(): void
    {
        $id = DB::table('familias_profesionales')->insertGetId(self::FAMILIA);

        $this->comprobarBorrado('familias-profesionales', 'familias_profesionales', $id, 'Familia profesional «DEPORTES Y OCIO» eliminada.');
    }

    #[Group('familias-profesionales')]
    public function test_familias_profesionales_una_familia_con_ciclos_no_se_borra(): void
    {
        $id = $this->id('familias_profesionales', 'codigo', 'IFC');

        $this->actingAs($this->ana())
            ->delete("/familias-profesionales/{$id}")
            ->assertSessionHasErrors(['familia']);

        $this->assertDatabaseHas('familias_profesionales', ['id' => $id]);
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 3: guardar los ciclos formativos
    // ---------------------------------------------------------------------------------------------

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_el_alta_convierte_el_codigo_de_la_familia(): void
    {
        $this->actingAs($this->ana())->post('/ciclos-formativos', self::CICLO)->assertRedirect(route('ciclos-formativos.index'));

        $this->assertDatabaseHas('ciclos_formativos', [
            'codigo' => 'LARA3',
            'familia_profesional_id' => $this->id('familias_profesionales', 'codigo', 'IFC'),
        ]);
    }

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_la_edicion_cambia_de_familia(): void
    {
        $id = $this->id('ciclos_formativos', 'codigo', 'DAPW3');

        $this->actingAs($this->ana())->put("/ciclos-formativos/edit/{$id}", [...self::CICLO, 'codigo' => 'DAPW3', 'codigo_familia' => 'ADG']);

        $this->assertDatabaseHas('ciclos_formativos', ['id' => $id, 'familia_profesional_id' => $this->id('familias_profesionales', 'codigo', 'ADG')]);
    }

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_la_familia_tiene_que_existir(): void
    {
        $this->actingAs($this->ana())
            ->post('/ciclos-formativos', [...self::CICLO, 'codigo_familia' => 'ZZZ'])
            ->assertSessionHasErrors(['codigo_familia']);
    }

    #[Group('ciclos-formativos')]
    public function test_ciclos_formativos_borrar(): void
    {
        $id = $this->id('ciclos_formativos', 'codigo', 'DAPW3');

        $this->comprobarBorrado('ciclos-formativos', 'ciclos_formativos', $id, 'Ciclo formativo «Técnico Superior en Desarrollo de Aplicaciones Web» eliminado.');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 4: guardar los módulos formativos
    // ---------------------------------------------------------------------------------------------

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_el_alta_convierte_el_codigo_del_ciclo(): void
    {
        $this->actingAs($this->ana())->post('/modulos-formativos', self::MODULO)->assertRedirect(route('modulos-formativos.index'));

        $this->assertDatabaseHas('modulos_formativos', [
            'codigo' => '9999',
            'ciclo_formativo_id' => $this->id('ciclos_formativos', 'codigo', 'DAPW3'),
            'docente_id' => null,
        ]);
    }

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_la_edicion_asigna_un_docente(): void
    {
        $id = $this->id('modulos_formativos', 'codigo', '0483');

        $this->actingAs($this->ana())->put("/modulos-formativos/edit/{$id}", [
            ...self::MODULO, 'codigo' => '0483', 'nombre' => 'Sistemas Informáticos', 'docente_id' => 2,
        ]);

        $this->assertDatabaseHas('modulos_formativos', ['id' => $id, 'nombre' => 'Sistemas Informáticos', 'docente_id' => 2]);
    }

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_el_ciclo_y_el_docente_tienen_que_existir(): void
    {
        $this->actingAs($this->ana())
            ->post('/modulos-formativos', [...self::MODULO, 'codigo_ciclo' => 'ZZZZ', 'docente_id' => 999])
            ->assertSessionHasErrors(['codigo_ciclo', 'docente_id']);
    }

    #[Group('modulos-formativos')]
    public function test_modulos_formativos_borrar(): void
    {
        $id = $this->id('modulos_formativos', 'codigo', '0483');

        $this->comprobarBorrado('modulos-formativos', 'modulos_formativos', $id, 'Módulo formativo «Sistemas Informáticos» eliminado.');
    }
}

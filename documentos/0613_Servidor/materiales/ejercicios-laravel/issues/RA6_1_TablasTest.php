<?php

namespace Tests\Feature;

use Dotenv\Dotenv;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Issues "Las tablas del ePortfolio" (6.1): el principal y sus cuatro sub-issues.
 *
 * Cada issue ejecuta solo sus tests, con su grupo:
 *   php artisan test --filter=RA6_1_TablasTest --group=principal
 *   php artisan test --filter=RA6_1_TablasTest --group=evidencias
 *   php artisan test --filter=RA6_1_TablasTest --group=familias-profesionales
 *   php artisan test --filter=RA6_1_TablasTest --group=ciclos-formativos
 *   php artisan test --filter=RA6_1_TablasTest --group=modulos-formativos
 *
 * Con todo fusionado en main, el test completo: php artisan test --filter=RA6_1_TablasTest
 *
 * Los tests usan la base SQLite en memoria de phpunit.xml: RefreshDatabase ejecuta las migraciones
 * antes de cada test. Solo el del grupo entorno se conecta a tu MariaDB.
 */
class RA6_1_TablasTest extends TestCase
{
    use RefreshDatabase;

    /** La tabla existe, y cada columna existe y es opcional (true) u obligatoria (false). */
    private function comprobarColumnas(string $tabla, array $opcionales): void
    {
        $this->assertTrue(Schema::hasTable($tabla), "Falta la tabla {$tabla}: crea su migración.");

        $columnas = collect(Schema::getColumns($tabla))->keyBy('name');
        foreach ($opcionales as $columna => $opcional) {
            $this->assertTrue($columnas->has($columna), "Falta la columna {$columna} en {$tabla}.");
            $this->assertSame(
                $opcional,
                $columnas[$columna]['nullable'],
                $opcional ? "{$tabla}.{$columna} es opcional: usa nullable()." : "{$tabla}.{$columna} es obligatoria: quita nullable()."
            );
        }
    }

    /** La migración create_<tabla>_table existe, es única y su down() borra la tabla. */
    private function comprobarDown(string $tabla): void
    {
        $ficheros = glob(database_path("migrations/*_create_{$tabla}_table.php"));
        $this->assertCount(1, $ficheros, "Debe haber una única migración *_create_{$tabla}_table.php.");

        (require $ficheros[0])->down();

        $this->assertFalse(Schema::hasTable($tabla), "El down() de la migración debe borrar la tabla {$tabla}.");
    }

    // Desde 6.3, las claves ajenas tienen restricción: las filas a las que apuntan tienen que existir.
    // Estos métodos las crean, si su tabla existe (en 6.1, cada sub-issue puede ir antes que otro).

    /** El usuario 1 y la tarea 1, a los que apuntan las evidencias. */
    private function crearUsuarioYTarea(): void
    {
        DB::table('users')->insert(['name' => 'Ana López', 'email' => 'ana.lopez@eportfolio.test', 'password' => bcrypt('ana-secreta')]);
        if (Schema::hasTable('tareas')) {
            DB::table('tareas')->insert(['fecha_apertura' => '2026-12-01 08:00:00', 'fecha_cierre' => '2026-12-11 23:59:00']);
        }
    }

    /** Las familias 1 y 2, a las que apuntan los ciclos. */
    private function crearFamilias(): void
    {
        if (Schema::hasTable('familias_profesionales')) {
            DB::table('familias_profesionales')->insert([
                ['codigo' => 'IFC', 'nombre' => 'INFORMÁTICA Y COMUNICACIONES'],
                ['codigo' => 'ADG', 'nombre' => 'ADMINISTRACIÓN Y GESTIÓN'],
            ]);
        }
    }

    /** El ciclo 1, al que apuntan los módulos. */
    private function crearCiclo(): void
    {
        $this->crearFamilias();
        if (Schema::hasTable('ciclos_formativos')) {
            DB::table('ciclos_formativos')->insert([
                'familia_profesional_id' => 1, 'codigo' => 'DAPW3', 'nombre' => 'Técnico Superior en Desarrollo de Aplicaciones Web', 'grado' => 'superior',
            ]);
        }
    }

    /** Las variables de un fichero .env del proyecto. */
    private function variables(string $fichero): array
    {
        return Dotenv::parse((string) @file_get_contents(base_path($fichero)));
    }

    // ---------------------------------------------------------------------------------------------
    // Issue principal: la conexión y la tabla de tareas
    // ---------------------------------------------------------------------------------------------

    #[Group('principal')]
    public function test_la_tabla_de_tareas(): void
    {
        $this->comprobarColumnas('tareas', [
            'id' => false,
            'fecha_apertura' => false,
            'fecha_cierre' => false,
            'activo' => false,
            'observaciones' => true,
            'created_at' => true,
            'updated_at' => true,
        ]);
    }

    #[Group('principal')]
    public function test_una_tarea_nueva_no_esta_activa(): void
    {
        DB::table('tareas')->insert(['fecha_apertura' => '2026-12-01 08:00:00', 'fecha_cierre' => '2026-12-11 23:59:00']);

        $this->assertFalse((bool) DB::table('tareas')->value('activo'), 'activo vale false por defecto.');
    }

    #[Group('principal')]
    public function test_el_down_de_tareas(): void
    {
        $this->comprobarDown('tareas');
    }

    #[Group('principal')]
    public function test_el_env_example_documenta_mariadb_sin_contrasena(): void
    {
        $ejemplo = $this->variables('.env.example');

        $this->assertSame('mariadb', $ejemplo['DB_CONNECTION'] ?? null, 'En .env.example, DB_CONNECTION debe ser mariadb.');
        $this->assertSame('eportfolio', $ejemplo['DB_DATABASE'] ?? null, 'En .env.example, DB_DATABASE debe ser eportfolio.');
        $this->assertSame('eportfolio', $ejemplo['DB_USERNAME'] ?? null, 'En .env.example, DB_USERNAME debe ser eportfolio.');
        $this->assertSame('', $ejemplo['DB_PASSWORD'] ?? '', 'La contraseña no se publica: deja DB_PASSWORD vacío en .env.example.');
    }

    // Grupo 'entorno': lee tu .env y se conecta a tu MariaDB. La corrección automática lo excluye.
    #[Group('principal')]
    #[Group('entorno')]
    public function test_el_eportfolio_usa_mariadb_con_su_propio_usuario(): void
    {
        $env = $this->variables('.env');

        $this->assertSame('mariadb', $env['DB_CONNECTION'] ?? null, 'En .env, DB_CONNECTION debe ser mariadb.');
        $this->assertSame('mariadb', $env['DB_HOST'] ?? null, 'En .env, DB_HOST es el nombre del servicio de Laradock: mariadb.');
        $this->assertSame('eportfolio', $env['DB_DATABASE'] ?? null, 'En .env, DB_DATABASE debe ser eportfolio.');
        $this->assertNotSame('root', $env['DB_USERNAME'] ?? 'root', 'Laravel no se conecta como root, sino con su propio usuario.');

        $pdo = new PDO(
            "mysql:host={$env['DB_HOST']};port=" . ($env['DB_PORT'] ?? '3306') . ";dbname={$env['DB_DATABASE']}",
            $env['DB_USERNAME'],
            $env['DB_PASSWORD'] ?? ''
        );
        $tablas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        foreach (['migrations', 'users', 'tareas'] as $tabla) {
            $this->assertContains($tabla, $tablas, "Falta la tabla {$tabla} en MariaDB: ejecuta php artisan migrate.");
        }
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 1: la tabla de las evidencias
    // ---------------------------------------------------------------------------------------------

    #[Group('evidencias')]
    public function test_la_tabla_de_evidencias(): void
    {
        $this->comprobarColumnas('evidencias', [
            'id' => false,
            'estudiante_id' => false,
            'tarea_id' => false,
            'url' => false,
            'descripcion' => false,
            'estado_validacion' => false,
            'created_at' => true,
            'updated_at' => true,
        ]);
    }

    #[Group('evidencias')]
    public function test_el_estado_de_una_evidencia_es_de_una_lista_cerrada(): void
    {
        $this->crearUsuarioYTarea();
        $evidencia = [
            'estudiante_id' => 1,
            'tarea_id' => 1,
            'url' => 'https://example.com/evidencias/1',
            'descripcion' => 'Instalación de Laravel y desarrollo colaborativo con GitHub',
        ];
        foreach (['pendiente', 'validada', 'rechazada', 'asignada'] as $estado) {
            DB::table('evidencias')->insert([...$evidencia, 'estado_validacion' => $estado]);
        }
        $this->assertDatabaseCount('evidencias', 4);

        $this->expectException(QueryException::class);
        DB::table('evidencias')->insert([...$evidencia, 'estado_validacion' => 'aprobada']);
    }

    #[Group('evidencias')]
    public function test_el_down_de_evidencias(): void
    {
        $this->comprobarDown('evidencias');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 2: la tabla de las familias profesionales
    // ---------------------------------------------------------------------------------------------

    #[Group('familias-profesionales')]
    public function test_la_tabla_de_familias_profesionales(): void
    {
        $this->comprobarColumnas('familias_profesionales', [
            'id' => false,
            'nombre' => false,
            'codigo' => false,
            'descripcion' => true,
            'created_at' => true,
            'updated_at' => true,
        ]);
    }

    #[Group('familias-profesionales')]
    public function test_el_codigo_de_una_familia_no_se_repite(): void
    {
        DB::table('familias_profesionales')->insert(['codigo' => 'IFC', 'nombre' => 'INFORMÁTICA Y COMUNICACIONES']);

        $this->expectException(QueryException::class);
        DB::table('familias_profesionales')->insert(['codigo' => 'IFC', 'nombre' => 'OTRA FAMILIA']);
    }

    #[Group('familias-profesionales')]
    public function test_el_down_de_familias_profesionales(): void
    {
        $this->comprobarDown('familias_profesionales');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 3: la tabla de los ciclos formativos
    // ---------------------------------------------------------------------------------------------

    #[Group('ciclos-formativos')]
    public function test_la_tabla_de_ciclos_formativos(): void
    {
        $this->comprobarColumnas('ciclos_formativos', [
            'id' => false,
            'familia_profesional_id' => false,
            'nombre' => false,
            'codigo' => false,
            'grado' => false,
            'descripcion' => true,
            'created_at' => true,
            'updated_at' => true,
        ]);
    }

    #[Group('ciclos-formativos')]
    public function test_el_grado_es_de_una_lista_cerrada(): void
    {
        $this->crearFamilias();
        foreach (['basico', 'medio', 'superior'] as $posicion => $grado) {
            DB::table('ciclos_formativos')->insert([
                'familia_profesional_id' => 1, 'codigo' => "CIC{$posicion}", 'nombre' => "Ciclo {$grado}", 'grado' => $grado,
            ]);
        }
        $this->assertDatabaseCount('ciclos_formativos', 3);

        $this->expectException(QueryException::class);
        DB::table('ciclos_formativos')->insert([
            'familia_profesional_id' => 1, 'codigo' => 'CIC9', 'nombre' => 'Ciclo avanzado', 'grado' => 'avanzado',
        ]);
    }

    #[Group('ciclos-formativos')]
    public function test_el_codigo_no_se_repite_dentro_de_una_familia(): void
    {
        $this->crearFamilias();
        $ciclo = ['codigo' => 'DAPW3', 'nombre' => 'Técnico Superior en Desarrollo de Aplicaciones Web', 'grado' => 'superior'];
        DB::table('ciclos_formativos')->insert([...$ciclo, 'familia_profesional_id' => 1]);
        DB::table('ciclos_formativos')->insert([...$ciclo, 'familia_profesional_id' => 2]);
        $this->assertDatabaseCount('ciclos_formativos', 2);

        $this->expectException(QueryException::class);
        DB::table('ciclos_formativos')->insert([...$ciclo, 'familia_profesional_id' => 1]);
    }

    #[Group('ciclos-formativos')]
    public function test_el_down_de_ciclos_formativos(): void
    {
        $this->comprobarDown('ciclos_formativos');
    }

    // ---------------------------------------------------------------------------------------------
    // Issue 4: la tabla de los módulos formativos
    // ---------------------------------------------------------------------------------------------

    #[Group('modulos-formativos')]
    public function test_la_tabla_de_modulos_formativos(): void
    {
        $this->comprobarColumnas('modulos_formativos', [
            'id' => false,
            'ciclo_formativo_id' => false,
            'nombre' => false,
            'codigo' => false,
            'horas_totales' => false,
            'curso_escolar' => true,
            'centro' => true,
            'docente_id' => true,
            'descripcion' => true,
            'created_at' => true,
            'updated_at' => true,
        ]);
    }

    #[Group('modulos-formativos')]
    public function test_un_modulo_sin_docente_ni_curso_ni_centro(): void
    {
        $this->crearCiclo();
        DB::table('modulos_formativos')->insert([
            'ciclo_formativo_id' => 1, 'codigo' => '0613', 'nombre' => 'Desarrollo Web en Entorno Servidor', 'horas_totales' => 150,
        ]);

        $this->assertDatabaseHas('modulos_formativos', ['codigo' => '0613', 'docente_id' => null]);
    }

    #[Group('modulos-formativos')]
    public function test_el_down_de_modulos_formativos(): void
    {
        $this->comprobarDown('modulos_formativos');
    }
}

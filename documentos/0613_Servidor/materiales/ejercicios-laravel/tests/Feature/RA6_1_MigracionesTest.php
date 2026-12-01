<?php

namespace Tests\Feature;

use App\Models\User;
use Dotenv\Dotenv;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * 6.1. Las migraciones de marcapersonalfp.
 *
 * Los tests usan la base SQLite en memoria de phpunit.xml: RefreshDatabase ejecuta las migraciones
 * del proyecto antes de cada test. Solo el último (grupo entorno) se conecta a tu MariaDB.
 */
class RA6_1_MigracionesTest extends TestCase
{
    use RefreshDatabase;

    /** Las columnas de la tabla, por nombre: ['nombre' => ['nullable' => false, …], …]. */
    private function columnas(string $tabla): array
    {
        return collect(Schema::getColumns($tabla))->keyBy('name')->all();
    }

    /** La migración de database/migrations cuyo nombre termina así. */
    private function migracion(string $final): object
    {
        $ficheros = glob(database_path("migrations/*_{$final}.php"));
        $this->assertCount(1, $ficheros, "Debe haber una única migración *_{$final}.php.");

        return require $ficheros[0];
    }

    /** Un proyecto válido, con las columnas obligatorias. */
    private function proyecto(array $cambios = []): array
    {
        return array_merge([
            'docente_id' => 2,
            'nombre' => 'Robótica',
            'dominio' => 'Robotica',
        ], $cambios);
    }

    public function test_la_tabla_proyectos_tiene_sus_columnas(): void
    {
        $this->assertTrue(Schema::hasTable('proyectos'), 'Falta la tabla proyectos: crea su migración.');
        $this->assertTrue(
            Schema::hasColumns('proyectos', ['id', 'docente_id', 'nombre', 'dominio', 'metadatos', 'created_at', 'updated_at']),
            'La tabla proyectos debe tener id, docente_id, nombre, dominio, metadatos y los timestamps.'
        );
    }

    public function test_columnas_obligatorias_y_opcionales(): void
    {
        $columnas = $this->columnas('proyectos');

        foreach (['docente_id', 'nombre', 'dominio'] as $columna) {
            $this->assertFalse($columnas[$columna]['nullable'], "La columna {$columna} es obligatoria: no admite NULL.");
        }
        $this->assertTrue($columnas['metadatos']['nullable'], 'La columna metadatos es opcional: admite NULL.');
    }

    public function test_se_puede_guardar_un_proyecto_con_y_sin_metadatos(): void
    {
        // Desde 6.3, docente_id es una clave ajena: el docente tiene que existir.
        User::factory(2)->create();
        DB::table('proyectos')->insert($this->proyecto([
            'metadatos' => json_encode(['fecha_inicio' => '2024-09-15', 'calificacion' => 8.5]),
        ]));
        DB::table('proyectos')->insert($this->proyecto(['nombre' => 'Turismo', 'dominio' => 'Turismo']));

        $this->assertDatabaseHas('proyectos', ['dominio' => 'Robotica', 'docente_id' => 2]);
        $this->assertDatabaseCount('proyectos', 2);
    }

    public function test_el_dominio_no_se_repite(): void
    {
        User::factory(2)->create();
        DB::table('proyectos')->insert($this->proyecto());

        $this->expectException(QueryException::class);
        DB::table('proyectos')->insert($this->proyecto(['nombre' => 'Robótica 2']));
    }

    public function test_el_down_de_proyectos_borra_la_tabla(): void
    {
        $this->migracion('create_proyectos_table')->down();

        $this->assertFalse(Schema::hasTable('proyectos'), 'El down() de la migración debe borrar la tabla proyectos.');
    }

    public function test_users_tiene_nombre_y_apellidos(): void
    {
        $columnas = $this->columnas('users');

        $this->assertArrayHasKey('nombre', $columnas, 'Falta la columna nombre en users.');
        $this->assertArrayHasKey('apellidos', $columnas, 'Falta la columna apellidos en users.');
        $this->assertTrue(
            $columnas['nombre']['nullable'] && $columnas['apellidos']['nullable'],
            'nombre y apellidos admiten NULL: los usuarios que ya existen no los tienen.'
        );
    }

    public function test_el_down_de_users_solo_quita_nombre_y_apellidos(): void
    {
        $this->migracion('add_nombre_apellidos_to_users_table')->down();

        $this->assertFalse(Schema::hasColumn('users', 'nombre'), 'El down() debe quitar la columna nombre.');
        $this->assertFalse(Schema::hasColumn('users', 'apellidos'), 'El down() debe quitar la columna apellidos.');
        $this->assertTrue(Schema::hasColumn('users', 'name'), 'El down() solo debe quitar las columnas que añadió el up().');
    }

    public function test_el_env_example_documenta_mariadb_sin_contrasena(): void
    {
        $ejemplo = Dotenv::parse((string) @file_get_contents(base_path('.env.example')));

        $this->assertSame('mariadb', $ejemplo['DB_CONNECTION'] ?? null, 'En .env.example, DB_CONNECTION debe ser mariadb.');
        $this->assertSame('marcapersonalfp', $ejemplo['DB_DATABASE'] ?? null, 'En .env.example, DB_DATABASE debe ser marcapersonalfp.');
        $this->assertSame('', $ejemplo['DB_PASSWORD'] ?? '', 'La contraseña no se publica: deja DB_PASSWORD vacío en .env.example.');
    }

    // Grupo 'entorno': lee tu .env y se conecta a tu MariaDB. La corrección automática lo excluye.
    #[Group('entorno')]
    public function test_el_proyecto_usa_mariadb_con_su_propio_usuario(): void
    {
        $env = Dotenv::parse((string) @file_get_contents(base_path('.env')));

        $this->assertSame('mariadb', $env['DB_CONNECTION'] ?? null, 'En .env, DB_CONNECTION debe ser mariadb.');
        $this->assertSame('mariadb', $env['DB_HOST'] ?? null, 'En .env, DB_HOST es el nombre del servicio de Laradock: mariadb.');
        $this->assertSame('marcapersonalfp', $env['DB_DATABASE'] ?? null, 'En .env, DB_DATABASE debe ser marcapersonalfp.');
        $this->assertNotSame('root', $env['DB_USERNAME'] ?? 'root', 'Laravel no se conecta como root, sino con su propio usuario.');

        $pdo = new PDO(
            "mysql:host={$env['DB_HOST']};port=" . ($env['DB_PORT'] ?? '3306') . ";dbname={$env['DB_DATABASE']}",
            $env['DB_USERNAME'],
            $env['DB_PASSWORD'] ?? ''
        );
        $tablas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        foreach (['migrations', 'users', 'proyectos'] as $tabla) {
            $this->assertContains($tabla, $tablas, "Falta la tabla {$tabla} en MariaDB: ejecuta php artisan migrate.");
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 6.4. Altas, cambios y bajas que guardan; validación contra la base de datos; transacciones y
 * bloqueos; el registro con nombre y apellidos.
 *
 * Antes de cada test, RefreshDatabase crea las tablas en la base SQLite en memoria de phpunit.xml,
 * y seed() ejecuta DatabaseSeeder: Elena Ruiz es el usuario 1; Ana López, el 5; Marcos Pérez, el 6;
 * Laura García, el 7. En el proyecto 1 participan Ana López y Marcos Pérez.
 */
class RA6_4_TransaccionesTest extends TestCase
{
    use RefreshDatabase;

    // Un proyecto válido, con dos participantes. Durante los tests, Laravel no exige el token CSRF.
    private const VALIDO = [
        'docente_id' => 2,
        'nombre' => 'Robótica',
        'dominio' => 'Robotica',
        'fecha_inicio' => '2024-09-15',
        'fecha_fin' => '2025-06-20',
        'calificacion' => 8.5,
        'participantes' => [5, 6],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    private function elena(): User
    {
        return User::findOrFail(1);
    }

    public function test_el_alta_guarda_el_proyecto_y_sus_participantes(): void
    {
        $this->actingAs($this->elena())
            ->post('/proyectos', self::VALIDO)
            ->assertRedirect(route('proyectos.index'));

        $proyecto = Proyecto::where('dominio', 'Robotica')->first();
        $this->assertNotNull($proyecto, 'El alta debe guardar el proyecto.');
        $this->assertSame(8.5, (float) ($proyecto->metadatos['calificacion'] ?? -1), 'La calificación se guarda en metadatos.');
        $this->assertEqualsCanonicalizing([5, 6], $proyecto->participantes->pluck('id')->all(), 'El alta guarda también sus participantes.');
    }

    public function test_la_edicion_guarda_los_cambios(): void
    {
        $this->actingAs($this->elena())
            ->put('/proyectos/edit/3', self::VALIDO)
            ->assertRedirect(route('proyectos.show', 3));

        $this->assertDatabaseHas('proyectos', ['id' => 3, 'nombre' => 'Robótica', 'dominio' => 'Robotica']);
        $this->assertEqualsCanonicalizing([5, 6], Proyecto::find(3)->participantes->pluck('id')->all(), 'La edición sincroniza los participantes.');
    }

    public function test_el_dominio_no_se_repite_salvo_en_su_propio_proyecto(): void
    {
        $this->actingAs($this->elena())
            ->post('/proyectos', [...self::VALIDO, 'dominio' => 'DisenyoGrafico'])
            ->assertSessionHasErrors(['dominio']);

        // El proyecto 2 ya tiene ese dominio: al editarlo, no es una repetición.
        $this->actingAs($this->elena())
            ->put('/proyectos/edit/2', [...self::VALIDO, 'dominio' => 'DisenyoGrafico'])
            ->assertSessionHasNoErrors();
    }

    public function test_el_docente_y_los_participantes_tienen_que_existir(): void
    {
        $this->actingAs($this->elena())
            ->post('/proyectos', [...self::VALIDO, 'docente_id' => 999, 'participantes' => [999]])
            ->assertSessionHasErrors(['docente_id', 'participantes.0']);
    }

    public function test_el_formulario_elige_de_una_lista(): void
    {
        $html = (string) $this->actingAs($this->elena())->get('/proyectos/create')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<select[^>]*name="docente_id"/', $html, 'El docente se elige en una lista: <select name="docente_id">.');
        $this->assertStringContainsString('Elena Ruiz', $html, 'La lista muestra los nombres de los usuarios.');
        $this->assertStringContainsString('name="participantes[]"', $html, 'Los participantes se eligen con casillas: name="participantes[]".');
    }

    public function test_borrar_un_proyecto(): void
    {
        $this->actingAs($this->elena())
            ->delete('/proyectos/1')
            ->assertRedirect(route('proyectos.index'))
            ->assertSessionHas('mensaje', 'Proyecto «Tecnologías de la Información» eliminado.');

        $this->assertDatabaseMissing('proyectos', ['id' => 1]);
        $this->assertDatabaseMissing('proyecto_user', ['proyecto_id' => 1]);
    }

    public function test_un_invitado_no_puede_borrar(): void
    {
        $this->delete('/proyectos/1')->assertRedirect(route('login'));

        $this->assertDatabaseHas('proyectos', ['id' => 1]);
    }

    public function test_participar_en_un_proyecto(): void
    {
        $this->actingAs(User::findOrFail(7))
            ->post('/proyectos/1/participar')
            ->assertRedirect(route('proyectos.show', 1));

        $this->assertSame(3, Proyecto::find(1)->participantes()->count(), 'Laura García se une a Ana López y Marcos Pérez.');
    }

    public function test_no_mas_de_cuatro_participantes(): void
    {
        Proyecto::find(1)->participantes()->attach([7, 8]);

        $this->actingAs(User::findOrFail(9))
            ->post('/proyectos/1/participar')
            ->assertSessionHasErrors(['participantes']);

        $this->assertSame(4, Proyecto::find(1)->participantes()->count(), 'Con cuatro participantes, no se admite ninguno más.');
    }

    public function test_participar_usa_una_transaccion_y_un_bloqueo(): void
    {
        // SQLite no bloquea filas: el test comprueba el código. La espera se prueba en MariaDB (ejercicio 5).
        $codigo = (string) file_get_contents(app_path('Http/Controllers/ProyectoController.php'));

        $this->assertStringContainsString('DB::transaction', $codigo, 'Las operaciones de varias filas van dentro de DB::transaction().');
        $this->assertStringContainsString('lockForUpdate', $codigo, 'participar() bloquea el proyecto con lockForUpdate() mientras comprueba las plazas.');
    }

    public function test_el_registro_guarda_nombre_y_apellidos(): void
    {
        $datos = [
            'name' => 'Lucía Martín',
            'nombre' => 'Lucía',
            'apellidos' => 'Martín Sanz',
            'email' => 'lucia.martin@marcapersonalfp.test',
            'password' => 'lucia-secreta',
            'password_confirmation' => 'lucia-secreta',
        ];

        $this->post('/register', array_diff_key($datos, ['apellidos' => '']))->assertSessionHasErrors(['apellidos']);

        $this->post('/register', $datos)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'lucia.martin@marcapersonalfp.test', 'nombre' => 'Lucía', 'apellidos' => 'Martín Sanz']);
    }
}

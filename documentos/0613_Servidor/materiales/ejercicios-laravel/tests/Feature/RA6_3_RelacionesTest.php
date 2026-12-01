<?php

namespace Tests\Feature;

use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 6.3. Las relaciones: el docente de un proyecto (1:N), el currículo de un usuario (1:1) y los
 * participantes de un proyecto (N:M).
 *
 * Antes de cada test, RefreshDatabase crea las tablas en la base SQLite en memoria de phpunit.xml,
 * y seed() ejecuta DatabaseSeeder. Los id empiezan siempre en 1: Elena Ruiz es el usuario 1.
 */
class RA6_3_RelacionesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    private function usuario(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_la_clave_ajena_del_docente(): void
    {
        $this->expectException(QueryException::class);

        Proyecto::create(['docente_id' => 999, 'nombre' => 'Robótica', 'dominio' => 'Robotica']);
    }

    public function test_uno_a_muchos_el_docente_y_sus_proyectos(): void
    {
        $proyecto = Proyecto::find(1);
        $elena = $this->usuario('elena.ruiz@marcapersonalfp.test');

        $this->assertInstanceOf(BelongsTo::class, $proyecto->docente(), 'Proyecto::docente() devuelve belongsTo().');
        $this->assertSame('Elena Ruiz', $proyecto->docente?->name, 'El docente del proyecto 1 es Elena Ruiz.');
        $this->assertInstanceOf(HasMany::class, $elena->proyectosDirigidos(), 'User::proyectosDirigidos() devuelve hasMany().');
        $this->assertSame(2, $elena->proyectosDirigidos->count(), 'Elena Ruiz dirige los proyectos 1 y 2.');
    }

    public function test_uno_a_uno_el_curriculo(): void
    {
        $ana = $this->usuario('ana.lopez@marcapersonalfp.test');

        $this->assertInstanceOf(HasOne::class, $ana->curriculo(), 'User::curriculo() devuelve hasOne().');
        $this->assertSame('DAPW3', $ana->curriculo?->ciclo?->codigo, 'Ana López estudia DAPW3: Curriculo::ciclo() devuelve su ciclo.');
        $this->assertSame($ana->id, $ana->curriculo?->user?->id, 'Curriculo::user() devuelve el usuario del currículo.');
    }

    public function test_un_usuario_solo_tiene_un_curriculo(): void
    {
        $this->expectException(QueryException::class);

        $this->usuario('ana.lopez@marcapersonalfp.test')->curriculo()->create(['video_curriculum' => 'https://youtu.be/otro']);
    }

    public function test_muchos_a_muchos_los_participantes(): void
    {
        $proyecto = Proyecto::find(1);
        $ana = $this->usuario('ana.lopez@marcapersonalfp.test');

        $this->assertInstanceOf(BelongsToMany::class, $proyecto->participantes(), 'Proyecto::participantes() devuelve belongsToMany().');
        $this->assertEqualsCanonicalizing(['Ana López', 'Marcos Pérez'], $proyecto->participantes->pluck('name')->all(), 'En el proyecto 1 participan Ana López y Marcos Pérez.');
        $this->assertEqualsCanonicalizing([1, 3], $ana->proyectos->pluck('id')->all(), 'Ana López participa en los proyectos 1 y 3.');

        $proyecto->participantes()->attach($this->usuario('laura.garcia@marcapersonalfp.test')->id);
        $this->assertSame(3, $proyecto->participantes()->count());
    }

    public function test_el_detalle_muestra_el_docente_y_los_participantes(): void
    {
        $this->get('/proyectos/show/1')
            ->assertOk()
            ->assertSeeText('Elena Ruiz')
            ->assertSeeText('Ana López')
            ->assertSeeText('Marcos Pérez');
    }

    public function test_el_listado_carga_los_docentes_con_una_consulta(): void
    {
        DB::enableQueryLog();
        $respuesta = $this->get('/proyectos');
        $consultas = collect(DB::getQueryLog())->filter(fn ($consulta) => str_contains($consulta['query'], 'from "users"'))->count();

        $respuesta->assertOk()->assertSeeText('Elena Ruiz');
        $this->assertSame(1, $consultas, "La tarjeta muestra el docente: cárgalo con with('docente'), en una sola consulta, no en una por proyecto.");
    }

    public function test_el_perfil_muestra_el_curriculo(): void
    {
        $ana = $this->usuario('ana.lopez@marcapersonalfp.test');

        $this->get("/perfil/{$ana->id}")
            ->assertOk()
            ->assertSeeText("Visualizar el currículo de {$ana->id}")
            ->assertSeeText('Ana López')
            ->assertSeeText('Técnico Superior en Desarrollo de Aplicaciones Web')
            ->assertSee('https://youtu.be/curriculo1');
    }

    public function test_borrar_un_usuario_borra_su_curriculo_y_sus_participaciones(): void
    {
        $ana = $this->usuario('ana.lopez@marcapersonalfp.test');
        $ana->delete();

        $this->assertDatabaseMissing('curriculos', ['user_id' => $ana->id]);
        $this->assertDatabaseMissing('proyecto_user', ['user_id' => $ana->id]);
    }
}

# 6.3. Relaciones
<!-- {% raw %} -->

**Presentación de apoyo** (_RevealJS_): [RA6_3_relaciones_slides.html](./materiales/slides/RA6_3_relaciones_slides.html)

## Tablas que se apuntan

En 6.2, el detalle de un proyecto muestra `Docente: 1`: el `docente_id`, un número. Para mostrar el nombre habría que buscar el usuario a mano, con `User::find($proyecto->docente_id)`, en cada vista que lo necesite.

En una base de datos relacional, las tablas se apuntan unas a otras con **claves ajenas**, y _Eloquent_ convierte esas claves en **relaciones** entre modelos: `$proyecto->docente->name`. En este apartado:
1. ponemos las restricciones de clave ajena que dejamos pendientes en 6.1;
2. definimos los tres tipos de relación habituales;
3. las publicamos en las vistas, sin disparar el número de consultas.

| Relación | En la base de datos | En los modelos | En _marcapersonalFP_ |
|---|---|---|---|
| Uno a muchos (1:N) | Una clave ajena en la tabla del lado "muchos" | `hasMany()` y `belongsTo()` | Un docente dirige muchos proyectos |
| Uno a uno (1:1) | Una clave ajena **única** | `hasOne()` y `belongsTo()` | Un usuario tiene un currículo |
| Muchos a muchos (N:M) | Una **tabla intermedia** con dos claves ajenas | `belongsToMany()` en los dos | Un alumno participa en varios proyectos, y un proyecto tiene varios participantes |

![Las tablas users, proyectos, curriculos, ciclos_formativos y proyecto_user. proyectos.docente_id apunta a users: uno a muchos, con docente() y proyectosDirigidos(). curriculos.user_id, único, apunta a users: uno a uno, con curriculo() y user(); curriculos.ciclo_id apunta a ciclos_formativos, con ciclo(). proyecto_user une proyectos y users: muchos a muchos, con participantes() y proyectos(). El nombre del docente de un proyecto se obtiene siguiendo su flecha: un SELECT en users con el docente_id del proyecto](./images/RA6_3_relaciones.svg)

Las flechas van siempre de la clave ajena a la clave primaria a la que apunta: 1:N (1), 1:1 (2) y N:M, con su tabla intermedia (3). Seguir una flecha es una consulta (4).

## Las claves ajenas, por fin

En 6.1 creamos `docente_id` como una columna más, sin restricción. Ahora que `users` y `proyectos` tienen datos coherentes (los cuatro docentes del _seeder_ existen), añadimos la clave ajena. La tabla ya existe, así que es una migración que la modifica (6.1):

```bash
php artisan make:migration add_docente_foreign_to_proyectos_table
```

```php
public function up(): void
{
    Schema::table('proyectos', function (Blueprint $table) {
        $table->foreign('docente_id')->references('id')->on('users');
    });
}

public function down(): void
{
    Schema::table('proyectos', function (Blueprint $table) {
        $table->dropForeign(['docente_id']);
    });
}
```

Sin `onDelete`, el gestor **impide** borrar un usuario que dirige proyectos. Desde ahora, `Proyecto::create(['docente_id' => 999, …])` falla: no hay usuario 999.

`php artisan migrate:fresh --seed` sigue funcionando porque `DatabaseSeeder` crea los usuarios **antes** que los proyectos. Si cambias el orden, el primer proyecto ya no encuentra a su docente.

## Uno a muchos: el docente y sus proyectos

Una relación es un **método** del modelo que devuelve la relación. En los dos lados:

```php
// app/Models/Proyecto.php
use Illuminate\Database\Eloquent\Relations\BelongsTo;

public function docente(): BelongsTo
{
    return $this->belongsTo(User::class, 'docente_id');
}
```

```php
// app/Models/User.php
use Illuminate\Database\Eloquent\Relations\HasMany;

public function proyectosDirigidos(): HasMany
{
    return $this->hasMany(Proyecto::class, 'docente_id');
}
```

- **`belongsTo()`** ("pertenece a") va en el modelo que **tiene** la clave ajena: el proyecto tiene `docente_id`.
- **`hasMany()`** ("tiene muchos") va en el otro lado: el usuario no tiene ninguna columna nueva, son los proyectos los que lo apuntan.

El segundo argumento es la clave ajena. _Eloquent_ la deduce, como deducía el nombre de la tabla en 6.2:

| Método | Qué deduce | Aquí |
|---|---|---|
| `belongsTo()` | El nombre del **método** más `_id` | `docente` + `_id` = `docente_id`: acierta, y el argumento sobra |
| `hasMany()` y `hasOne()` | El nombre del **modelo** que la define, en minúsculas, más `_id` | `User` → `user_id`: no acierta, y el argumento hace falta |

### Usar una relación

La relación se usa de dos formas, y no es lo mismo:

```php
$proyecto = Proyecto::find(1);

$proyecto->docente->name;                       // "Elena Ruiz": como propiedad, el modelo relacionado
$proyecto->docente();                           // como método, la relación: una consulta por construir

$elena = User::find(1);
$elena->proyectosDirigidos;                     // una colección con sus dos proyectos
$elena->proyectosDirigidos()->where('dominio', 'like', 'D%')->count();   // 1
```

- **Como propiedad** (`->docente`), _Eloquent_ ejecuta la consulta la primera vez que se usa, y guarda el resultado en el objeto.
- **Como método** (`->docente()`), devuelve un constructor de consultas al que se pueden añadir condiciones, como en 6.2.

## La carga anticipada y el problema N+1

Si la tarjeta del listado muestra el nombre del docente, la vista hace esto con cada proyecto:

```blade
@foreach ($proyectos as $proyecto)
    {{ $proyecto->docente->name }}
@endforeach
```

Con los diez proyectos, son **once** consultas: una para los proyectos y una por cada docente. Es el **problema N+1**, y crece con los datos: mil proyectos, mil y una consultas.

La solución es pedir los docentes **de antemano**, junto con los proyectos, con `with()`:

```php
$proyectos = Proyecto::with('docente')->orderBy('nombre')->get();
```

Ahora son **dos** consultas, pase lo que pase: los proyectos, y todos sus docentes de una vez.

```sql
select * from `proyectos` order by `nombre` asc
select * from `users` where `users`.`id` in (1, 2, 3, 4)
```

Es la **carga anticipada** (_eager loading_). Otras formas útiles:

| Código | Qué carga |
|---|---|
| `Proyecto::with(['docente', 'participantes'])` | Varias relaciones |
| `User::with('curriculo.ciclo')` | Una relación de una relación |
| `User::withCount('proyectosDirigidos')` | Solo cuántos tiene cada uno: la propiedad `proyectos_dirigidos_count`, sin traer los proyectos |

## Uno a uno: el currículo

Cada alumno tiene **un** currículo, como en _v0_ (4.4), donde se guardaba en `$_SESSION['curriculo']`. Ahora tiene su tabla:

```bash
php artisan make:migration create_curriculos_table
```

```php
Schema::create('curriculos', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
    $table->foreignId('ciclo_id')->nullable()->constrained('ciclos_formativos')->nullOnDelete();
    $table->string('video_curriculum')->nullable();
    $table->string('texto_curriculum')->nullable();
    $table->timestamps();
});
```

- **`user_id`**, **único**: es lo que convierte la relación en uno a uno. Sin `unique()`, un usuario podría tener varios currículos. `constrained()` sin argumentos deduce la tabla del nombre de la columna: `user_id` → `users`. Si se borra el usuario, se borra su currículo (`cascadeOnDelete()`).
- **`ciclo_id`**: el ciclo que estudia, de la tabla `ciclos_formativos` del catálogo. Es opcional, y si se borra el ciclo, el currículo se queda sin él (`nullOnDelete()`).
- **`video_curriculum`**: el enlace al vídeo, como en _v0_.
- **`texto_curriculum`**: la ruta del currículo en PDF. Subir ficheros llegará en el Bloque 7: de momento, la columna queda vacía.

El nombre del alumno no se repite en el currículo: está en `users`, y se llega a él por la relación.

El modelo `Curriculo` tiene sus dos `belongsTo()`, y `User`, la relación inversa:

```php
// app/Models/Curriculo.php
class Curriculo extends Model
{
    protected $fillable = ['user_id', 'ciclo_id', 'video_curriculum', 'texto_curriculum'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(CicloFormativo::class, 'ciclo_id');
    }
}
```

```php
// app/Models/User.php
use Illuminate\Database\Eloquent\Relations\HasOne;

public function curriculo(): HasOne
{
    return $this->hasOne(Curriculo::class);
}
```

`hasOne()` se usa igual que `hasMany()`, pero devuelve un modelo, o `null`, en lugar de una colección: `$ana->curriculo->ciclo->nombre`.

> Si tu proyecto tiene el código de 5.8, `App\Dominio\Curriculo` es otra clase, del dominio. El modelo vive en `App\Models`, y el espacio de nombres los distingue (5.2).

### Crear a través de la relación

La relación también sirve para crear: `$ana->curriculo()->create([...])` crea el currículo y le pone el `user_id` de Ana, sin escribirlo. Así lo hace el _seeder_:

```php
public function run(): void
{
    $ciclos = CicloFormativo::pluck('id', 'codigo');

    $curriculos = [
        'ana.lopez@marcapersonalfp.test' => ['DAPW3', 'https://youtu.be/curriculo1'],
        'marcos.perez@marcapersonalfp.test' => ['DAPM3', 'https://youtu.be/curriculo2'],
        'laura.garcia@marcapersonalfp.test' => ['ASIR3', 'https://youtu.be/curriculo3'],
    ];

    foreach ($curriculos as $email => [$ciclo, $video]) {
        User::where('email', $email)->first()->curriculo()->create([
            'ciclo_id' => $ciclos[$ciclo],
            'video_curriculum' => $video,
        ]);
    }
}
```

`pluck('id', 'codigo')` devuelve los `id` de los ciclos indexados por su código, como en los _seeders_ del catálogo. Y `[$ciclo, $video]` desestructura cada array en dos variables (3.3).

Para eso, `UserSeeder` crea también a Marcos Pérez y a Laura García, con correos `@marcapersonalfp.test`, en lugar de dos de los alumnos inventados.

## Muchos a muchos: los participantes

Un proyecto tiene varios alumnos participantes, y un alumno participa en varios proyectos. Ninguna de las dos tablas puede guardar la clave ajena de la otra: haría falta una lista. Se necesita una **tabla intermedia**, con una fila por cada pareja:

```bash
php artisan make:migration create_proyecto_user_table
```

```php
Schema::create('proyecto_user', function (Blueprint $table) {
    $table->id();
    $table->foreignId('proyecto_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->timestamps();
    $table->unique(['proyecto_id', 'user_id']);
});
```

Por convenio, la tabla intermedia se llama con los dos modelos en singular, en orden alfabético y unidos por `_`: `proyecto_user`. El índice único impide que el mismo alumno participe dos veces en el mismo proyecto.

Los dos modelos usan `belongsToMany()`:

```php
// app/Models/Proyecto.php
public function participantes(): BelongsToMany
{
    return $this->belongsToMany(User::class)->withTimestamps();
}

// app/Models/User.php
public function proyectos(): BelongsToMany
{
    return $this->belongsToMany(Proyecto::class)->withTimestamps();
}
```

`withTimestamps()` hace que _Eloquent_ rellene `created_at` y `updated_at` de la tabla intermedia. Si la tabla o sus columnas no siguieran el convenio, se indicarían en los argumentos: `belongsToMany(User::class, 'participaciones', 'proyecto_id', 'alumno_id')`.

Las filas de la tabla intermedia se crean y se borran desde la relación:

| Método | Qué hace |
|---|---|
| `$proyecto->participantes()->attach($id)` | Añade una pareja; también admite un array de `id` |
| `$proyecto->participantes()->detach($id)` | La quita; sin argumentos, las quita todas |
| `$proyecto->participantes()->sync([5, 6])` | Deja exactamente esos: añade los que faltan y quita los demás |

Al final de `ProyectoSeeder`, Ana López participa en los proyectos 1 y 3, Marcos Pérez en el 1 y Laura García en el 2:

```php
User::where('email', 'ana.lopez@marcapersonalfp.test')->first()->proyectos()->attach([1, 3]);
```

En 6.4 veremos más formas de guardar a través de las relaciones.

## Publicar las relaciones

El controlador carga las relaciones que va a usar la vista:

```php
// ProyectoController
public function index(Request $request): View
{
    $consulta = Proyecto::with('docente')->orderBy('nombre');
    // ... el filtro por docente de 6.2
}

public function show(int $id): View
{
    $proyecto = Proyecto::with(['docente', 'participantes'])->findOrFail($id);

    return view('proyectos.show', ['proyecto' => $proyecto, 'id' => $proyecto->id]);
}
```

```blade
{{-- proyectos/show.blade.php --}}
<p><strong>Docente:</strong> {{ $proyecto->docente->name }}</p>

<h3 class="font-semibold">Participantes</h3>
<ul>
    @forelse ($proyecto->participantes as $participante)
        <li>{{ $participante->name }}</li>
    @empty
        <li>Todavía no tiene participantes.</li>
    @endforelse
</ul>
```

Y el perfil de 5.3, `/perfil/{id?}`, muestra por fin el currículo de un usuario:

```php
// PerfilController
public function __invoke(?int $id = null): View
{
    $usuario = $id === null
        ? auth()->user()
        : User::with(['curriculo.ciclo', 'proyectos'])->findOrFail($id);

    return view('perfil', ['id' => $id, 'usuario' => $usuario]);
}
```

Sin `{id}`, el perfil es el del usuario identificado, que puede no haberlo (`null`): la vista lo tiene en cuenta. La vista conserva sus títulos ("Visualizar el currículo de {id}" y "Visualizar el currículo propio"), y debajo muestra el nombre, el ciclo, el enlace al vídeo y los proyectos en los que participa. Si el usuario no tiene currículo, `$usuario->curriculo` es `null`: usa un `@if`, o el operador _nullsafe_ `?->`, que devuelve `null` en lugar de dar un error cuando lo de su izquierda es `null`: `$usuario->curriculo?->ciclo?->nombre`.

## Preparación del entorno de trabajo

> **Curso 2026/27: los ejercicios, en el _ePortfolio_.** Este curso, los ejercicios de este apartado los resuelve el docente en _marcapersonalfp_, y tú aplicas lo aprendido en el _ePortfolio_ de tu grupo, con el _issue_ de 6.3 de su repositorio. Por eso:
>
> - **En _marcapersonalfp_**, no crees la rama `RA6_3`: cuando el docente publique su solución, actualiza `main` (`git switch main` y `git pull upstream main`), ejecuta `php artisan migrate:fresh --seed` y úsala para seguir el apartado.
> - **En el _ePortfolio_**, resuelve el _issue_ en su rama (`RA6_3` o `RA6_3_recurso`, según tu parte) y abre tu _pull request_ hacia el repositorio del grupo. Ese es el que se corrige: el resultado de sus tests aparece en la pestaña **Checks**. Las preguntas de **Investiga** de este apartado, respóndelas en la descripción de ese _pull request_.

Seguimos en el proyecto `marcapersonalfp`, con los datos de 6.2. Crea la rama del apartado en el terminal de la máquina virtual:

```bash
git switch main
git pull upstream main
git switch -c RA6_3
```

## Ejercicios

1. **La clave ajena del docente.** Crea la migración que añade la clave ajena a `proyectos.docente_id` y ejecútala. En _phpMyAdmin_, mira la pestaña **Vista de relaciones** de la tabla `proyectos`. En `tinker`, intenta crear un proyecto con `docente_id` 999.

2. **Uno a muchos.**
    - Añade `docente()` a `Proyecto` y `proyectosDirigidos()` a `User`.
    - El detalle de un proyecto muestra el nombre de su docente, no su `id`.
    - La tarjeta del listado también muestra el docente, y `index` lo carga con `with()`.

3. **Uno a uno.**
    - Crea la tabla `curriculos`, el modelo `Curriculo` con sus relaciones y `curriculo()` en `User`.
    - Añade a Marcos Pérez y a Laura García a `UserSeeder`, y crea `CurriculoSeeder`. Llámalo desde `DatabaseSeeder` después de los _seeders_ del catálogo.
    - El perfil (`/perfil/{id}`) muestra el nombre del usuario, el nombre de su ciclo y el enlace a su vídeo, o un aviso si no tiene currículo.

4. **Muchos a muchos.**
    - Crea la tabla `proyecto_user`, `participantes()` en `Proyecto` y `proyectos()` en `User`.
    - Al final de `ProyectoSeeder`, añade los participantes de este apartado.
    - El detalle de un proyecto lista sus participantes, y el perfil, los proyectos en los que participa el usuario.

5. **Investiga.** Responde en tu _pull request_:
    - En `AppServiceProvider::boot()`, añade `Model::preventLazyLoading(! app()->isProduction());` (con `use Illuminate\Database\Eloquent\Model;`). Quita el `with('docente')` de `index` y carga `/proyectos`. ¿Qué ocurre? Vuelve a ponerlo. ¿Por qué conviene activarlo solo fuera de producción?
    - En `tinker`, borra a Ana López. ¿Qué ha pasado con su currículo y con sus participaciones? ¿Y si intentas borrar a Elena Ruiz? ¿Por qué la diferencia?
    - ¿Por qué `belongsTo(User::class, 'docente_id')` funcionaría sin el segundo argumento, y `hasMany(Proyecto::class, 'docente_id')` no?

> **Puente.** En _v0_, el currículo de un alumno vivía en su sesión (4.4), y no había forma de saber quién participaba en qué: cada dato estaba aislado. En una base de datos relacional, las tablas se apuntan con claves ajenas, y la base de datos garantiza que lo apuntado existe. _Eloquent_ convierte esas claves en métodos: `$proyecto->docente->name` sustituye a una consulta escrita a mano en cada vista. Esto que haríamos a mano, el framework lo automatiza así.

## Comprueba tu solución automáticamente (opcional)

Para los ejercicios 1 a 4, copia el archivo [RA6_3_RelacionesTest.php](./materiales/ejercicios-laravel/tests/Feature/RA6_3_RelacionesTest.php) a la carpeta `tests/Feature/` de tu proyecto y ejecuta, en el terminal de `workspace`, ese test en concreto:

```bash
php artisan test --filter=RA6_3_RelacionesTest
```

El test comprueba:
- la clave ajena del docente;
- las relaciones de los tres tipos, en los dos lados, con los datos de los _seeders_;
- el detalle del proyecto, con su docente y sus participantes;
- que el listado carga los docentes con una sola consulta;
- el perfil, con el currículo;
- que borrar un usuario borra su currículo y sus participaciones.

Si todo está bien: `Tests: 9 passed (27 assertions)`.

Los tests de 6.1, 6.2 y del Bloque 5 deben seguir pasando:

```bash
php artisan test --filter="RA5_|RA6_"
```

---

**Siguiente:** [6.4. Altas, cambios y bajas; transacciones y bloqueos](./RA6_4_transacciones.md)
<!-- {% endraw %} -->

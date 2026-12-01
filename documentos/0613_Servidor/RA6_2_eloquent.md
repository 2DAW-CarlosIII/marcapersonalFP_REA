# 6.2. Modelos _Eloquent_, _seeders_ y consultas
<!-- {% raw %} -->

**Presentación de apoyo** (_RevealJS_): [RA6_2_eloquent_slides.html](./materiales/slides/RA6_2_eloquent_slides.html)

## De la fila al objeto

En 6.1 creamos la tabla `proyectos`, pero sigue vacía, y `ProyectoController` sigue leyendo su array. En este apartado:
1. llenamos las tablas con datos de prueba, con **_seeders_** y **_factories_**;
2. las leemos desde PHP con **_Eloquent_**, el ORM de _Laravel_;
3. publicamos esos datos en las vistas, y el array desaparece del controlador.

Un **ORM** (_Object-Relational Mapping_, mapeo objeto-relacional) traduce entre las tablas de la base de datos y las clases de PHP:

| En la base de datos | En PHP, con _Eloquent_ |
|---|---|
| La tabla `proyectos` | La clase `Proyecto`, el **modelo** |
| Una fila | Un objeto `Proyecto` |
| Una columna (`nombre`) | Una propiedad del objeto (`$proyecto->nombre`) |
| `SELECT * FROM proyectos WHERE id = 2` | `Proyecto::find(2)` |

_Eloquent_ sigue el patrón **_Active Record_**: cada objeto sabe guardarse, `$proyecto->save()`, y borrarse, `$proyecto->delete()`. Es la idea de 3.5: una clase que hereda de otra que ya sabe hacer el trabajo.

![El array de proyectos sale de ProyectoController y pasa a ProyectoSeeder. php artisan db:seed ejecuta Proyecto::create() por cada proyecto, y la tabla proyectos se llena con los id 1 a 10. GET /proyectos/show/2 llega al controlador, que pide Proyecto::findOrFail(2); Eloquent ejecuta un SELECT con el id como parámetro. La fila vuelve convertida en un objeto Proyecto, con metadatos como array, y el controlador se lo pasa a la vista](./images/RA6_2_viajeProyecto.svg)

El diagrama resume el apartado: los datos pasan del controlador a un _seeder_ (1), que los guarda en la tabla (2); al pedir un proyecto, el modelo lo busca con un `SELECT` (3) y lo devuelve como objeto (4).

## Definir un modelo

Los modelos están en `app/Models/`, como `User`, que trae el proyecto. Se crean con _Artisan_:

```bash
php artisan make:model Proyecto
```

El modelo es una clase que hereda de `Model`. Así queda el de los proyectos:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proyecto extends Model
{
    protected $fillable = ['docente_id', 'nombre', 'dominio', 'metadatos'];

    protected function casts(): array
    {
        return [
            'metadatos' => 'array',
        ];
    }
}
```

`$fillable` y `casts()` se explican más abajo. Con ellos, el modelo ya sabe leer, crear, modificar y borrar proyectos: todo lo hereda de `Model`.

Para ver qué ha deducido _Laravel_ (la tabla, sus columnas y sus conversiones), en el terminal de `workspace`:

```bash
php artisan model:show Proyecto
```

### Los convenios

_Eloquent_ deduce casi todo del nombre de la clase. Si el convenio no se cumple, una propiedad lo corrige:

| Convenio | Para `Proyecto` | Si no se cumple |
|---|---|---|
| La tabla es el nombre de la clase en plural, en inglés y en minúsculas, con `_` entre palabras | `proyectos` | `protected $table = 'familias_profesionales';` |
| La clave primaria es `id`, autoincremental | `id` | `protected $primaryKey = 'codigo';` |
| La tabla tiene `created_at` y `updated_at`, y _Eloquent_ los rellena | Sí: `timestamps()` | `public $timestamps = false;` |

El plural **en inglés** es la trampa habitual con nombres en español. `Proyecto` funciona por casualidad (_proyecto_ + _s_). Pero `FamiliaProfesional` buscaría la tabla `familia_profesionals`, y `CicloFormativo`, `ciclo_formativos`: los dos necesitan `$table`.

### `casts()`: de la columna al tipo de PHP

La columna `metadatos` es un texto JSON en la base de datos. Con el _cast_ `'metadatos' => 'array'`, _Eloquent_ la convierte en array al leerla, y en JSON al guardarla. En las vistas, `$proyecto->metadatos['calificacion']` funciona igual que con el array de 5.5.

Otros _casts_ habituales:

| _Cast_ | Convierte la columna en |
|---|---|
| `'array'` | Un array de PHP, guardado como JSON |
| `'boolean'` | `true` o `false`, en lugar de `1` o `0` |
| `'datetime'` | Un objeto de fecha (`Carbon`), con métodos como `->format('d/m/Y')` |
| `'hashed'` | Un _hash_ de la contraseña, al guardarla. Es el que usa `User` |

El último es el `password_hash()` de 4.2, automático: en `User`, `'password' => 'hashed'`.

## Consultar datos

Los métodos estáticos del modelo construyen la consulta y la ejecutan. Pruébalos en `php artisan tinker`, con la tabla ya llena (más abajo, "_Seeders_"):

```php
use App\Models\Proyecto;

Proyecto::count();                                   // 10
Proyecto::find(2)->nombre;                           // "Diseño Gráfico"
Proyecto::where('docente_id', 3)->pluck('nombre');   // Gastronomía, Medicina y Mecatrónica
Proyecto::orderBy('nombre')->first()->nombre;        // "Arquitectura"
Proyecto::where('docente_id', '>', 2)->count();      // 6
```

| Método | Qué hace |
|---|---|
| `all()` | Todas las filas |
| `find($id)` | La fila con ese `id`, o `null` |
| `findOrFail($id)` | La fila con ese `id`, o un error 404 |
| `where('columna', valor)` y `where('columna', '>', valor)` | Filtra. Varios `where` seguidos se unen con `AND`; `orWhere()`, con `OR` |
| `orderBy('columna')` y `orderBy('columna', 'desc')` | Ordena |
| `take(5)` | Solo las cinco primeras |
| `get()` | Ejecuta la consulta y devuelve todas las filas |
| `first()` y `firstOrFail()` | Ejecuta la consulta y devuelve la primera fila |
| `count()`, `max('col')`, `min('col')`, `avg('col')` y `sum('col')` | Ejecuta la consulta y devuelve un número |
| `pluck('columna')` | Solo los valores de esa columna |

Los métodos como `where()` u `orderBy()` **no ejecutan nada**: van construyendo la consulta. Solo `get()`, `first()`, `count()`… la envían a la base de datos. Por eso se pueden encadenar, e incluso añadir condiciones por partes:

```php
$consulta = Proyecto::orderBy('nombre');

if ($soloDelDocente) {
    $consulta->where('docente_id', 2);
}

$proyectos = $consulta->get();
```

`findOrFail()` sustituye al `abort_unless(isset(…), 404)` de 5.5: si el `id` no existe, _Laravel_ responde con un 404.

## Conjuntos de datos: las colecciones

`get()` y `all()` no devuelven un array, sino una **colección** (`Illuminate\Support\Collection`): una lista de objetos `Proyecto` que se recorre con `foreach`, como un array, pero que además tiene decenas de métodos para trabajar con el conjunto.

```php
$proyectos = Proyecto::all();

$proyectos->count();                                           // 10
$proyectos->countBy('docente_id');                             // [1 => 2, 2 => 2, 3 => 3, 4 => 3]
$proyectos->filter(fn ($p) => $p->metadatos['calificacion'] >= 9)->pluck('nombre');
$proyectos->avg(fn ($p) => $p->metadatos['calificacion']);
$proyectos->sortBy('nombre')->first()->nombre;                 // "Arquitectura"
```

Las funciones flecha (`fn ($p) => …`) son las de 3.4.

Hay dos sitios donde filtrar, contar u ordenar, y no es lo mismo:

| | En la base de datos | En la colección |
|---|---|---|
| Ejemplo | `Proyecto::where('docente_id', 3)->count()` | `Proyecto::all()->where('docente_id', 3)->count()` |
| SQL que se ejecuta | `SELECT COUNT(*) … WHERE docente_id = ?` | `SELECT * FROM proyectos` |
| Qué viaja a PHP | Un número | Todas las filas |

Con diez proyectos da igual; con cien mil, no. Lo que se pueda resolver en la base de datos, se resuelve allí. La colección es para lo que SQL no hace bien, como calcular con el array de `metadatos`.

### Paginar

Un listado con doscientos ciclos formativos no se muestra de una vez, sino en **páginas**. `paginate()` sustituye a `get()`:

```php
$proyectos = Proyecto::orderBy('nombre')->paginate(4);
```

Hace dos consultas: una cuenta el total, y la otra trae solo los cuatro de la página que pide la dirección (`/proyectos?page=2`). En la vista, `$proyectos` se recorre igual, y `{{ $proyectos->links() }}` dibuja los enlaces a las demás páginas, ya con clases de _Tailwind_.

## El _Query Builder_

Debajo de _Eloquent_ está el **constructor de consultas** (_Query Builder_), que trabaja con tablas en lugar de modelos. Se usa a través de la fachada `DB`:

```php
use Illuminate\Support\Facades\DB;

DB::table('proyectos')->where('docente_id', 3)->orderBy('nombre')->get();
DB::table('proyectos')->where('docente_id', 3)->toSql();
// "select * from `proyectos` where `docente_id` = ?"
```

Los métodos son los mismos, pero las filas son objetos genéricos (`stdClass`), sin los métodos ni los _casts_ del modelo: `metadatos` llega como texto JSON. Y `toSql()` muestra el SQL que se ejecutaría, con el `?` de las consultas preparadas de 6.1.

También se puede escribir el SQL directamente, con sus parámetros aparte:

```php
DB::select('SELECT nombre FROM proyectos WHERE docente_id = ?', [3]);
```

| Herramienta | Cuándo |
|---|---|
| _Eloquent_ | Casi siempre: modelos, relaciones (6.3), _casts_ y altas y cambios (6.4) |
| _Query Builder_ | Consultas sobre tablas sin modelo, o informes con agregados y agrupaciones |
| `DB::select()` | SQL que no se puede expresar de otra forma |

## Publicar los datos en la web

Con el modelo, `ProyectoController` ya no necesita su array. Sus acciones piden los proyectos a la base de datos:

```php
use App\Models\Proyecto;
use Illuminate\Http\Request;

class ProyectoController extends Controller
{
    public function index(Request $request): View
    {
        $consulta = Proyecto::orderBy('nombre');

        if ($request->filled('docente')) {
            $consulta->where('docente_id', $request->integer('docente'));
        }

        return view('proyectos.index', ['proyectos' => $consulta->get()]);
    }

    public function show(int $id): View
    {
        $proyecto = Proyecto::findOrFail($id);

        return view('proyectos.show', ['proyecto' => $proyecto, 'id' => $proyecto->id]);
    }

    // edit(), igual que show(). store() y update() todavía no guardan: llegará en 6.4.
}
```

- **El filtro.** `/proyectos?docente=2` muestra solo los proyectos del docente 2. `filled()` comprueba que el parámetro llega y no está vacío (5.6), e `integer()` lo lee ya convertido en número. Sin el parámetro, el listado es el de siempre.
- **El `id`.** Las vistas de 5.4 lo usan en el título (`Vista detalle proyecto 7`), así que se lo seguimos pasando. Ahora es el `id` de la base de datos, no una posición del array.
- **`update()`**, que todavía no guarda, también cambia su `abort_unless()` por `Proyecto::findOrFail($id)`.

En las vistas, dos cambios:

```blade
{{-- proyectos/index.blade.php: el id sale del proyecto, no de la posición en la lista --}}
@forelse ($proyectos as $proyecto)
    <x-tarjeta-proyecto :proyecto="$proyecto" :id="$proyecto->id" />
@empty
    <p>No hay proyectos.</p>
@endforelse

{{-- en todas: las columnas, como propiedades --}}
<h2 class="text-2xl font-semibold">{{ $proyecto->nombre }}</h2>
```

El segundo cambio no es obligatorio: los modelos también admiten la sintaxis de los arrays, y `$proyecto['nombre']` sigue funcionando. Pero `$proyecto->nombre` es la forma habitual, y la que necesitaremos para las relaciones de 6.3.

Ahora los `id` empiezan en 1, no en 0: el primer proyecto está en `/proyectos/show/1`. Los tests del Bloque 5 se han adaptado para que valgan con los dos.

## _Seeders_: datos de prueba reproducibles

Un **_seeder_** es una clase que llena tablas. Así, cualquiera que clone el proyecto tiene los mismos datos de prueba con una orden, igual que tiene las mismas tablas con `migrate`. Están en `database/seeders/`:

```bash
php artisan make:seeder ProyectoSeeder
```

El array de proyectos sale del controlador y pasa al _seeder_:

```php
<?php

namespace Database\Seeders;

use App\Models\Proyecto;
use Illuminate\Database\Seeder;

class ProyectoSeeder extends Seeder
{
    private array $proyectos = [
        [
            'docente_id' => 1,
            'nombre' => 'Tecnologías de la Información',
            'dominio' => 'TecnologiaInformacion',
            'metadatos' => ['fecha_inicio' => '2023-01-15', 'fecha_fin' => '2023-05-30', 'calificacion' => 9.5],
        ],
        // ... los diez proyectos de array_proyectos.php, en el mismo orden
    ];

    public function run(): void
    {
        foreach ($this->proyectos as $proyecto) {
            Proyecto::create($proyecto);
        }
    }
}
```

`Proyecto::create()` crea el objeto, le da los valores del array y lo guarda: un `INSERT` por proyecto. Como el array se recorre en orden, los `id` coinciden con la posición más uno.

### `$fillable`: la asignación masiva

`create()` asigna todos los valores de un array de golpe: es una **asignación masiva**. Es cómoda, pero peligrosa: si algún día se escribe `Proyecto::create($request->all())`, un usuario podría añadir al formulario un campo que no debería tocar, como el `id`.

Por eso _Eloquent_ solo asigna de golpe las columnas que el modelo declara en **`$fillable`**, y descarta las demás sin avisar. Si olvidas una columna en `$fillable`, `create()` no la guarda, y la base de datos se quejará si es obligatoria.

### `DatabaseSeeder` y las órdenes

`php artisan db:seed` ejecuta `database/seeders/DatabaseSeeder.php`, que llama a los demás en orden:

```php
public function run(): void
{
    $this->call([
        UserSeeder::class,
        ProyectoSeeder::class,
    ]);
}
```

| Orden | Qué hace |
|---|---|
| `php artisan db:seed` | Ejecuta `DatabaseSeeder` |
| `php artisan db:seed --class=ProyectoSeeder` | Solo ese _seeder_ |
| `php artisan migrate:fresh --seed` | Borra todas las tablas, las crea y las llena |

`db:seed` no vacía las tablas: ejecutarlo dos veces intentaría crear dos veces cada proyecto, y el índice único del dominio lo impediría. Mientras desarrollas, lo habitual es `migrate:fresh --seed`.

## _Factories_: datos falsos, pero realistas

Para los usuarios no hace falta escribirlos uno a uno. Una **_factory_** describe cómo es un usuario cualquiera, y _Faker_ inventa los valores. El proyecto ya trae `database/factories/UserFactory.php`, que usa el modelo `User`:

```php
public function definition(): array
{
    $nombre = fake()->firstName();
    $apellidos = fake()->lastName() . ' ' . fake()->lastName();

    return [
        'name' => "{$nombre} {$apellidos}",
        'nombre' => $nombre,
        'apellidos' => $apellidos,
        'email' => fake()->unique()->safeEmail(),
        'email_verified_at' => now(),
        'password' => static::$password ??= Hash::make('password'),
        'remember_token' => Str::random(10),
    ];
}
```

Hemos añadido `nombre` y `apellidos`, las columnas de 6.1, y `name` se compone con ellos. Como `APP_FAKER_LOCALE` es `es_ES` (5.2), los nombres son españoles. Todos los usuarios de la _factory_ tienen la contraseña `password`.

```php
User::factory()->create();                     // un usuario inventado
User::factory(5)->create();                    // cinco
User::factory()->create(['nombre' => 'Ana']);  // inventado, salvo el nombre
```

`UserSeeder` combina los dos: los usuarios que necesitamos conocer, con sus datos, y el resto inventados. Los proyectos son de los docentes 1 a 4, así que los cuatro primeros usuarios son docentes:

```php
public function run(): void
{
    User::factory()->create([
        'name' => 'Elena Ruiz', 'nombre' => 'Elena', 'apellidos' => 'Ruiz',
        'email' => 'elena.ruiz@marcapersonalfp.test', 'password' => 'docente-secreta',
    ]);
    User::factory(3)->create();                // los otros tres docentes

    User::factory()->create([
        'name' => 'Ana López', 'nombre' => 'Ana', 'apellidos' => 'López',
        'email' => 'ana.lopez@marcapersonalfp.test', 'password' => 'ana-secreta',
    ]);
    User::factory(5)->create();                // más alumnos
}
```

La contraseña se escribe en claro: el _cast_ `'hashed'` de `User` la guarda como _hash_.

Hasta el Bloque 7, que traerá los roles, nada distingue a un docente de un alumno: son docentes porque los proyectos los citan.

## Preparación del entorno de trabajo

> **Curso 2026/27: los ejercicios, en el _ePortfolio_.** Este curso, los ejercicios de este apartado los resuelve el docente en _marcapersonalfp_, y tú aplicas lo aprendido en el _ePortfolio_ de tu grupo, con el _issue_ de 6.2 de su repositorio. Por eso:
>
> - **En _marcapersonalfp_**, no crees la rama `RA6_2`: cuando el docente publique su solución, actualiza `main` (`git switch main` y `git pull upstream main`), ejecuta `php artisan migrate:fresh --seed` y úsala para seguir el apartado.
> - **En el _ePortfolio_**, resuelve el _issue_ en su rama (`RA6_2` o `RA6_2_recurso`, según tu parte) y abre tu _pull request_ hacia el repositorio del grupo. Ese es el que se corrige: el resultado de sus tests aparece en la pestaña **Checks**. Las preguntas de **Investiga** de este apartado, respóndelas en la descripción de ese _pull request_.

Seguimos en el proyecto `marcapersonalfp`, con la base de datos de 6.1. Crea la rama del apartado en el terminal de la máquina virtual:

```bash
git switch main
git pull upstream main
git switch -c RA6_2
```

## Ejercicios

1. **El modelo.** Crea el modelo `Proyecto` con su `$fillable` y su _cast_. Comprueba con `php artisan model:show Proyecto` la tabla, las columnas y la conversión de `metadatos`.

2. **Los _seeders_.**
    - Crea `ProyectoSeeder` con el array de [`array_proyectos.php`](./materiales/ejercicios-laravel/array_proyectos.php), en el mismo orden.
    - Añade `nombre` y `apellidos` a `UserFactory`, y crea `UserSeeder` con Elena Ruiz, los otros tres docentes, Ana López y cinco alumnos más.
    - Llama a los dos desde `DatabaseSeeder`, ejecuta `php artisan migrate:fresh --seed` y comprueba los datos en _phpMyAdmin_.

3. **Consultas en `tinker`.** Escribe una consulta para cada pregunta, en la base de datos o en la colección, según convenga:
    - ¿Cuántos proyectos dirige el docente 4?
    - ¿Cuál es el último proyecto por orden alfabético?
    - ¿Qué proyectos tienen un dominio que empieza por `In`? (`where('dominio', 'like', 'In%')`)
    - ¿Qué proyectos están suspensos?
    - ¿Cuál es el correo de Ana López, buscándola por su nombre?

4. **El controlador, a la base de datos.** Cambia `ProyectoController` para que lea los proyectos con el modelo, el listado por orden alfabético y el detalle y la edición con `findOrFail()` en lugar de `abort_unless()`. Borra su array. Cambia las vistas para que usen `$proyecto->id` y las propiedades del modelo.

5. **El filtro por docente.** Añade al listado el filtro `?docente=N`. Encima de las tarjetas, muestra cuántos proyectos aparecen (`$proyectos->count()`), y un enlace para quitar el filtro.

6. **Investiga.** Responde en tu _pull request_:
    - En `tinker`, ejecuta `DB::enableQueryLog()`, después `Proyecto::where('docente_id', 3)->count()` y `Proyecto::all()->where('docente_id', 3)->count()`, y por último `DB::getQueryLog()`. ¿Qué SQL ha ejecutado cada una?
    - Cambia en `index` el `get()` por `paginate(4)` y añade los enlaces a la vista. ¿Qué tests de "Comprueba tu solución" de 5.4 y 5.5 dejan de pasar? ¿Por qué? Deshaz el cambio.
    - Quita `metadatos` de `$fillable` y ejecuta `php artisan migrate:fresh --seed`. ¿Qué ha pasado con esa columna? Vuelve a ponerla.

> **Puente.** En _v0_, los currículos eran arrays escritos en el código (2.5), y para leerlos o guardarlos había que recorrerlos y modificarlos a mano, en la sesión (4.4). _Eloquent_ hace ese trabajo para cualquier tabla: un modelo de cuatro líneas ya sabe buscar, guardar y borrar, y convierte cada fila en un objeto. Y los _seeders_ convierten los datos de prueba en código, que viaja en _git_ como las migraciones. Esto que hicimos a mano, el framework lo automatiza así.

## Comprueba tu solución automáticamente (opcional)

Para los ejercicios 1, 2, 4 y 5, copia el archivo [RA6_2_EloquentTest.php](./materiales/ejercicios-laravel/tests/Feature/RA6_2_EloquentTest.php) a la carpeta `tests/Feature/` de tu proyecto y ejecuta, en el terminal de `workspace`, ese test en concreto:

```bash
php artisan test --filter=RA6_2_EloquentTest
```

El test comprueba:
- el modelo, su tabla, su `$fillable` y su _cast_;
- que los _seeders_ crean los diez proyectos y los usuarios de prueba;
- que el listado, por orden alfabético, y el detalle salen de la base de datos, y que el controlador ya no tiene su array;
- el filtro por docente.

Si todo está bien: `Tests: 7 passed (29 assertions)`.

Los tests de 5.3 a 5.7 también deben seguir pasando:

```bash
php artisan test --filter=RA5_
```

---

**Siguiente:** [6.3. Relaciones](./RA6_3_relaciones.md)
<!-- {% endraw %} -->

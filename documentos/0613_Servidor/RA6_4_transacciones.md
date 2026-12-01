# 6.4. Altas, cambios y bajas; _transacciones_ y _bloqueos_
<!-- {% raw %} -->

**Presentación de apoyo** (_RevealJS_): [RA6_4_transacciones_slides.html](./materiales/slides/RA6_4_transacciones_slides.html)

## Por fin, guardar

Desde 5.6, el alta y la edición de un proyecto validan los datos y redirigen con un mensaje, pero no guardan nada. En este apartado:
1. el alta, la edición y la baja modifican la base de datos, y la validación la consulta;
2. las operaciones que tocan varias filas se hacen **todas o ninguna**, con **transacciones**;
3. dos peticiones que compiten por los mismos datos se ordenan con **bloqueos**;
4. lo comprobamos con tests sobre la base de datos.

## Altas, cambios y bajas con _Eloquent_

| Operación | Con un modelo | SQL |
|---|---|---|
| Alta | `Proyecto::create([...])`, o `new Proyecto([...])` y `->save()` | `INSERT` |
| Cambio | `$proyecto->update([...])`, o cambiar sus propiedades y `->save()` | `UPDATE` |
| Baja | `$proyecto->delete()` | `DELETE` |
| Varias filas a la vez | `Proyecto::where('docente_id', 4)->update([...])` o `->delete()` | `UPDATE` o `DELETE` con `WHERE` |

`create()` y `update()` asignan un array de golpe, así que solo tienen en cuenta las columnas de `$fillable` (6.2). `save()` decide solo si es un `INSERT` o un `UPDATE`: si el objeto ya está en la base de datos, lo actualiza. Y `isDirty()` dice si alguna propiedad ha cambiado desde que se leyó.

### El alta y la edición, en `ProyectoController`

El formulario de 5.6 envía los campos planos, y el controlador construye `metadatos`. Como el alta y la edición guardan lo mismo, un método privado prepara los datos:

```php
/** Los datos del proyecto, tal como se guardan: las fechas y la calificación, en metadatos. */
private function datos(ProyectoRequest $request): array
{
    return [
        'docente_id' => $request->integer('docente_id'),
        'nombre' => $request->input('nombre'),
        'dominio' => $request->input('dominio'),
        'metadatos' => $request->safe()->only(['fecha_inicio', 'fecha_fin', 'calificacion']),
    ];
}

public function store(ProyectoRequest $request): RedirectResponse
{
    $proyecto = Proyecto::create($this->datos($request));

    return redirect()->route('proyectos.index')->with('mensaje', "Proyecto «{$proyecto->nombre}» creado.");
}
```

`$request->safe()` contiene solo los campos validados, y `only()` se queda con los tres de los metadatos. La edición es igual, con `update()` sobre el proyecto que busca `findOrFail()`. Los mensajes son los de 5.6.

### La baja

Borrar es una acción con su propia ruta, por el método `DELETE`, y solo con sesión (5.7):

```php
// routes/proyectos.php, dentro del grupo con auth
Route::delete('{id}', 'destroy')->whereNumber('id')->name('destroy');
```

```php
public function destroy(int $id): RedirectResponse
{
    $proyecto = Proyecto::findOrFail($id);
    $proyecto->delete();

    return redirect()->route('proyectos.index')->with('mensaje', "Proyecto «{$proyecto->nombre}» eliminado.");
}
```

Los navegadores solo envían formularios por `GET` y `POST`, así que el botón de borrar es un formulario con `@method('DELETE')`, como el `PUT` de la edición (5.6):

```blade
@auth
    <form method="POST" action="{{ route('proyectos.destroy', $proyecto->id) }}"
          onsubmit="return confirm('¿Borrar el proyecto?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded bg-red-600 px-4 py-2 font-semibold text-white">Borrar proyecto</button>
    </form>
@endauth
```

¿Y las filas que apuntan al proyecto? Las participaciones se borran solas: la clave ajena de `proyecto_user` tiene `cascadeOnDelete()` (6.3). Si no lo tuviera, el gestor impediría borrar el proyecto.

## La validación consulta la base de datos

Las reglas de 5.6 comprobaban el formato. Con la base de datos, dos reglas comprueban además su contenido:

| Regla | Comprueba que… | Ejemplo |
|---|---|---|
| `unique:tabla,columna` | …el valor **no** está ya en la tabla | El dominio de un proyecto nuevo |
| `exists:tabla,columna` | …el valor **sí** está en la tabla | Que el docente sea un usuario |

En `ProyectoRequest`:

```php
use Illuminate\Validation\Rule;

public function rules(): array
{
    return [
        'docente_id' => ['required', 'integer', 'exists:users,id'],
        'nombre' => ['required', 'string', 'max:100'],
        'dominio' => ['required', 'alpha_dash', 'max:60', Rule::unique('proyectos', 'dominio')->ignore($this->route('id'))],
        'fecha_inicio' => ['required', 'date'],
        'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        'calificacion' => ['nullable', 'numeric', 'between:0,10'],
        'participantes' => ['nullable', 'array'],
        'participantes.*' => ['integer', 'exists:users,id'],
    ];
}
```

- **`ignore()`**: al editar un proyecto, su propio dominio ya está en la tabla. `ignore($this->route('id'))` excluye de la comprobación la fila que se está editando: el `{id}` de la ruta. En el alta no hay `{id}`, y no excluye nada.
- **`participantes.*`**: la regla se aplica a cada elemento del array `participantes`.

Añade sus mensajes en español a `messages()`, como en 5.6: por ejemplo, `'dominio.unique' => 'Ya hay un proyecto con ese dominio.'`.

El índice único de 6.1 ya impedía repetir el dominio. Pero el gestor responde con una excepción, un error 500; la regla `unique` responde antes, con un mensaje junto al campo.

### Listas en lugar de números

Con `exists`, el formulario ya no pide escribir el `id` del docente: lo elige de una lista. El controlador pasa los usuarios a las vistas de alta y de edición (`User::orderBy('name')->get()`), y el formulario los muestra:

```blade
<select name="docente_id" id="docente_id">
    @foreach ($usuarios as $usuario)
        <option value="{{ $usuario->id }}" @selected(old('docente_id', $proyecto->docente_id ?? null) == $usuario->id)>
            {{ $usuario->name }}
        </option>
    @endforeach
</select>
```

`@selected()` marca la opción si se cumple la condición: la que se eligió antes de un error de validación (`old()`) o, al editar, la que tiene el proyecto. Los participantes son casillas, una por usuario, con el nombre `participantes[]`: los corchetes hacen que lleguen como un array.

## Transacciones: todo o nada

Al guardar un proyecto con sus participantes hay **dos** operaciones: el `INSERT` en `proyectos` y los de `proyecto_user`. Si la segunda falla (un error, un corte de luz), queda un proyecto sin sus participantes: la base de datos está **inconsistente**.

Una **transacción** agrupa varias operaciones en una sola unidad: o se aplican todas, o no se aplica ninguna. Es la "A" de las propiedades **ACID** de las bases de datos relacionales:

| Propiedad | Garantiza que… |
|---|---|
| Atomicidad | …la transacción se aplica entera o no se aplica |
| Consistencia | …la base de datos pasa de un estado válido a otro válido: claves ajenas, índices únicos… |
| Aislamiento | …las transacciones simultáneas no ven los cambios a medias de las demás |
| Durabilidad | …lo confirmado sobrevive a un fallo posterior |

En _Laravel_, `DB::transaction()` recibe una función: si termina, confirma los cambios (`COMMIT`); si lanza una excepción, los deshace (`ROLLBACK`) y vuelve a lanzarla.

```php
use Illuminate\Support\Facades\DB;

public function store(ProyectoRequest $request): RedirectResponse
{
    $proyecto = DB::transaction(function () use ($request) {
        $proyecto = Proyecto::create($this->datos($request));
        $proyecto->participantes()->sync($request->input('participantes', []));

        return $proyecto;
    });

    return redirect()->route('proyectos.index')->with('mensaje', "Proyecto «{$proyecto->nombre}» creado.");
}
```

`DB::transaction()` devuelve lo que devuelva la función. La edición hace lo mismo con `update()` y `sync()`.

También se puede controlar a mano, con `DB::beginTransaction()`, `DB::commit()` y `DB::rollBack()` dentro de un `try`/`catch`. Pero es fácil olvidar el `rollBack()` en algún camino: `DB::transaction()` no se olvida.

`RefreshDatabase` usa la misma idea en los tests: cada test se ejecuta dentro de una transacción que se deshace al terminar.


## Bloqueos: peticiones que compiten

Un proyecto admite como máximo **cuatro** participantes. Un alumno se une con un botón, que comprueba si quedan plazas:

```php
$proyecto = Proyecto::findOrFail($id);

if ($proyecto->participantes()->count() >= 4) {
    // no quedan plazas
}

$proyecto->participantes()->attach($request->user()->id);
```

Con un solo usuario funciona. Pero si dos alumnos pulsan a la vez cuando hay tres participantes, las dos peticiones leen `3`, las dos ven que queda una plaza, y las dos se unen: **cinco** participantes. Es una **condición de carrera**: el resultado depende de cómo se intercalen las peticiones. Una transacción no basta: cada una, por separado, es correcta.

![Sin bloqueo, las peticiones de Laura y de Pablo cuentan a la vez tres participantes en el proyecto 1, que admite cuatro; las dos se añaden, y quedan cinco](./images/RA6_4_sinBloqueo.svg)

La solución es un **bloqueo pesimista**: la primera petición bloquea la fila del proyecto mientras decide, y la segunda **espera** a que termine:

```php
public function participar(Request $request, int $id): RedirectResponse
{
    return DB::transaction(function () use ($request, $id) {
        $proyecto = Proyecto::lockForUpdate()->findOrFail($id);

        if ($proyecto->participantes()->count() >= 4) {
            return back()->withErrors(['participantes' => 'Este proyecto ya tiene cuatro participantes.']);
        }

        $proyecto->participantes()->syncWithoutDetaching([$request->user()->id]);

        return redirect()->route('proyectos.show', $proyecto->id)->with('mensaje', 'Ya participas en el proyecto.');
    });
}
```

```php
// routes/proyectos.php, dentro del grupo con auth
Route::post('{id}/participar', 'participar')->whereNumber('id')->name('participar');
```

- **`lockForUpdate()`** añade `FOR UPDATE` al `SELECT`. La fila queda bloqueada **hasta el final de la transacción**: por eso tiene que ir dentro de `DB::transaction()`. Cuando la segunda petición llega, espera; cuando la primera confirma, lee ya `4`.
- **`syncWithoutDetaching()`** añade al usuario sin quitar a los demás, y no lo duplica si ya participaba.

![Con lockForUpdate dentro de una transacción, la petición de Laura bloquea la fila del proyecto, cuenta tres y se añade; la de Pablo espera; cuando Laura confirma, Pablo cuenta cuatro y se le responde que no quedan plazas](./images/RA6_4_conBloqueo.svg)

Con el bloqueo, la segunda petición espera a que la primera confirme, y cuenta ya los cuatro participantes.

| Bloqueo | SQL en _MariaDB_ | Las demás transacciones… |
|---|---|---|
| `lockForUpdate()` | `SELECT … FOR UPDATE` | …no pueden leer la fila con bloqueo, ni modificarla, hasta que termine |
| `sharedLock()` | `SELECT … LOCK IN SHARE MODE` | …pueden leerla, también con `sharedLock()`, pero no modificarla |

El bloqueo **compartido** sirve para leer datos que no deben cambiar mientras se usan, por ejemplo, para comprobar algo antes de guardar en otra tabla. El **exclusivo** (`lockForUpdate()`), para leer lo que se va a modificar.

La alternativa es el **bloqueo optimista**: no se bloquea nada, pero cada fila tiene una columna `version`, y el `UPDATE` solo se aplica si la versión no ha cambiado desde que se leyó. Si ha cambiado, otro se adelantó, y se le avisa al usuario. Conviene cuando los conflictos son raros; el pesimista, cuando son probables o caros.

Hasta ahora, en todo el módulo solo habíamos bloqueado un fichero: el `LOCK_EX` de `file_put_contents()`, en el repositorio JSON de 5.8. La idea es la misma, pero el gestor bloquea filas, no ficheros enteros.

**En _SQLite_, los bloqueos no hacen nada**: `lockForUpdate()` no añade nada al SQL, porque _SQLite_ bloquea la base de datos entera al escribir. Los tests que usan _SQLite_ en memoria no pueden comprobar la espera: se comprueba en _MariaDB_, con dos terminales (ejercicio 5).

## El registro, con nombre y apellidos

En 6.1 añadimos `nombre` y `apellidos` a `users`, pero el registro de _Breeze_ no los pide. Para pedirlos, tres cambios:

1. **`app/Models/User.php`**: añade `nombre` y `apellidos` a `$fillable`. Si no, `User::create()` los descartaría.
2. **`app/Http/Controllers/Auth/RegisteredUserController.php`**: en `store()`, añade a la validación `'nombre' => ['required', 'string', 'max:50']` y `'apellidos' => ['required', 'string', 'max:100']`, y los dos campos a `User::create()`.
3. **`resources/views/auth/register.blade.php`**: añade los dos campos, con los componentes de _Breeze_, después del nombre:

```blade
<div class="mt-4">
    <x-input-label for="nombre" value="Nombre" />
    <x-text-input id="nombre" class="mt-1 block w-full" type="text" name="nombre" :value="old('nombre')" required />
    <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
</div>
```

Y lo mismo para `apellidos`. El formulario del perfil de _Breeze_ (`profile/partials/update-profile-information-form.blade.php`) puede recibir los mismos campos, con sus reglas en `ProfileUpdateRequest`.

## Probar con la base de datos

Los tests de este bloque usan siempre la misma receta, que conviene conocer para escribir los tuyos:

| Pieza | Para qué |
|---|---|
| `use RefreshDatabase;` | Cada test empieza con las tablas recién creadas, en _SQLite_ en memoria, y deshace sus cambios al terminar |
| `$this->seed()` | Llena las tablas con `DatabaseSeeder`: los mismos datos de prueba que en el navegador |
| `User::factory()->create()` | Un usuario más, inventado, para un caso concreto |
| `$this->actingAs($usuario)` | La petición la hace un usuario identificado |
| `assertDatabaseHas('tabla', [...])` y `assertDatabaseMissing()` | Hay, o no hay, una fila con esos valores |
| `assertDatabaseCount('tabla', 10)` | La tabla tiene esas filas |

Por ejemplo, el test de la baja:

```php
public function test_borrar_un_proyecto(): void
{
    $this->actingAs(User::find(1))
        ->delete('/proyectos/1')
        ->assertRedirect(route('proyectos.index'));

    $this->assertDatabaseMissing('proyectos', ['id' => 1]);
    $this->assertDatabaseMissing('proyecto_user', ['proyecto_id' => 1]);
}
```

La **documentación** del esquema son las propias migraciones, que viajan en _git_, y `php artisan model:show`, que la muestra modelo a modelo: tabla, columnas, _casts_ y relaciones. Los comentarios PHPDoc de los métodos de relación, y sus tipos de retorno (`BelongsTo`, `HasMany`…), la completan para quien lea el código.

## Preparación del entorno de trabajo

> **Curso 2026/27: los ejercicios, en el _ePortfolio_.** Este curso, los ejercicios de este apartado los resuelve el docente en _marcapersonalfp_, y tú aplicas lo aprendido en el _ePortfolio_ de tu grupo, con el _issue_ de 6.4 de su repositorio. Por eso:
>
> - **En _marcapersonalfp_**, no crees la rama `RA6_4`: cuando el docente publique su solución, actualiza `main` (`git switch main` y `git pull upstream main`), ejecuta `php artisan migrate:fresh --seed` y úsala para seguir el apartado. El ejercicio 5, el de los bloqueos, sí tienes que hacerlo en tu máquina.
> - **En el _ePortfolio_**, resuelve el _issue_ en su rama (`RA6_4` o `RA6_4_recurso`, según tu parte) y abre tu _pull request_ hacia el repositorio del grupo. Ese es el que se corrige: el resultado de sus tests aparece en la pestaña **Checks**. Las preguntas de **Investiga** de este apartado, respóndelas en la descripción de ese _pull request_.

Seguimos en el proyecto `marcapersonalfp`, con las relaciones de 6.3. Crea la rama del apartado en el terminal de la máquina virtual:

```bash
git switch main
git pull upstream main
git switch -c RA6_4
```

## Ejercicios

1. **El alta y la edición, con sus participantes.**
    - `store` y `update` guardan el proyecto y sincronizan sus participantes, dentro de `DB::transaction()`.
    - `ProyectoRequest` comprueba que el docente y los participantes existen y que el dominio no se repite, con sus mensajes en español.
    - Los formularios eligen el docente de una lista y los participantes con casillas.

2. **La baja.** Crea la ruta y la acción `destroy`, y el botón de borrar en el detalle, solo con sesión y con confirmación.

3. **Participar.** Crea la ruta y la acción `participar` de este apartado, con el bloqueo, y un botón "Participar" en el detalle, solo con sesión. Comprueba en el navegador que el quinto alumno recibe el aviso.

4. **El registro.** Pide el nombre y los apellidos al registrarse, y guárdalos.

5. **Los bloqueos, en dos terminales.** Abre dos terminales de `workspace` con `php artisan tinker`:
    - En el primero: `DB::beginTransaction();` y `App\Models\Proyecto::lockForUpdate()->find(1);`.
    - En el segundo: `App\Models\Proyecto::lockForUpdate()->find(1);`. ¿Qué ocurre?
    - En el primero: `DB::commit();`. ¿Qué pasa en el segundo?
    - Repite con `sharedLock()` en los dos. ¿Y si el segundo, en lugar de leer, hace `App\Models\Proyecto::find(1)->update(['nombre' => 'Otro'])`?

6. **Investiga.** Responde en tu _pull request_:
    - En `store`, añade `throw new \Exception('Fallo');` justo después del `create()`, dentro de la transacción, y da de alta un proyecto. ¿Se ha guardado? Muévelo fuera de `DB::transaction()`, después de él, y repite. ¿Qué cambia? Deshaz el cambio.
    - Quita el `ignore()` de la regla del dominio y edita un proyecto sin cambiar su dominio. ¿Qué ocurre? ¿Por qué?
    - ¿Qué pasaría si `lockForUpdate()` estuviera fuera de `DB::transaction()`? Busca en la documentación de _MariaDB_ cuánto tiempo espera una transacción bloqueada (`innodb_lock_wait_timeout`) y qué ocurre después.

### Ejercicios colaborativos opcionales

Si hiciste los controladores de [reconocimientos](./0363_reconocimientoController.md) o de [actividades](./0364_actividadController.md) en 5.5, y sus tablas en 6.1, llévalos a la base de datos con todo el bloque: su modelo y su _seeder_ (6.2), sus relaciones (6.3) y sus altas, cambios y bajas (6.4). Un reconocimiento relaciona un estudiante con una actividad, y la valida un docente: es una relación muchos a muchos entre usuarios y actividades, con datos propios en la tabla intermedia.

> **Puente.** En _v0_, guardar era añadir un elemento a un array en la sesión (4.4), y si dos usuarios hubieran compartido esos datos, nada habría impedido que uno pisara los cambios del otro. Con una base de datos, la validación consulta lo que ya existe, las transacciones garantizan que un cambio de varias filas se aplica entero o no se aplica, y los bloqueos ordenan las peticiones que compiten por la misma fila. Esto que haríamos a mano, el framework lo automatiza así.

## Comprueba tu solución automáticamente (opcional)

Para los ejercicios 1 a 4, copia el archivo [RA6_4_TransaccionesTest.php](./materiales/ejercicios-laravel/tests/Feature/RA6_4_TransaccionesTest.php) a la carpeta `tests/Feature/` de tu proyecto y ejecuta, en el terminal de `workspace`, ese test en concreto:

```bash
php artisan test --filter=RA6_4_TransaccionesTest
```

El test comprueba:
- que el alta y la edición guardan el proyecto y sus participantes;
- las reglas `unique` y `exists`, y las listas del formulario;
- la baja, que exige sesión y borra también las participaciones;
- que participar respeta el máximo de cuatro, y que el código usa una transacción y un bloqueo;
- el registro con nombre y apellidos.

Si todo está bien: `Tests: 11 passed (39 assertions)`.

Para terminar el bloque, ejecuta juntos los tests de los cuatro apartados:

```bash
php artisan test --filter=RA6_
```

Si todo está bien: `Tests: 36 passed (123 assertions)`. Los del Bloque 5 deben seguir pasando: `php artisan test --filter=RA5_`.

---

**Siguiente:** Bloque 7 — Servicios web reutilizables (RA7).
<!-- {% endraw %} -->

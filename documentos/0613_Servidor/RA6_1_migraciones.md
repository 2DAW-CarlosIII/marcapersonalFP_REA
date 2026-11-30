# 6.1. Conexión a la base de datos, _migraciones_ y _Schema Builder_
<!-- {% raw %} -->

**Presentación de apoyo** (_RevealJS_): [RA6_1_migraciones_slides.html](./materiales/slides/RA6_1_migraciones_slides.html)

> **Bloque 6 · Acceso a almacenes de datos (RA6).** Al terminar el Bloque 5, _marcapersonalFP_ separa la lógica de la presentación, pero sus datos siguen en arrays dentro de los controladores. Un alta se valida y se "guarda", pero desaparece al terminar la petición, como el currículo de _v0_ al cerrar la sesión (4.4). En este bloque llegan las **bases de datos**:
>
> - en 6.1, conectamos _Laravel_ con _MariaDB_ y creamos las tablas desde el código;
> - en 6.2, leemos y publicamos los datos con _Eloquent_;
> - en 6.3, relacionamos unas tablas con otras;
> - en 6.4, guardamos, modificamos y borramos de forma consistente, con transacciones y bloqueos.

## Dónde guardar los datos

Un **almacén de datos** es cualquier sitio donde los datos sobreviven a la petición. Ya hemos usado algunos: la sesión (4.1), un fichero JSON (5.8) y la base _SQLite_ en la que _Laravel_ guarda sus usuarios desde 5.1.

Para los datos de la aplicación usaremos una **base de datos relacional**, _MariaDB_. Desde PHP se puede acceder a ella de tres formas, de más manual a más automática:

| Tecnología | Cómo se escribe | Qué aporta | En el bloque |
|---|---|---|---|
| SQL con _PDO_ | `$consulta = $pdo->prepare('SELECT * FROM proyectos WHERE id = ?')` | Control total: el SQL, y convertir las filas en datos de PHP, son cosa tuya | Los tests de 5.1 ya lo usaban |
| _Query Builder_ | `DB::table('proyectos')->where('id', 7)->first()` | El SQL se construye con métodos de PHP, y vale para cualquier gestor | 6.2 |
| ORM (_Eloquent_) | `Proyecto::find(7)` | Cada fila es un objeto de una clase, el **modelo** | 6.2 |

Las tres se apoyan en **_PDO_** (_PHP Data Objects_), la capa de PHP que habla con el gestor a través de un controlador (_driver_) para cada uno: `pdo_mysql` para _MySQL_ y _MariaDB_, `pdo_sqlite`, `pdo_pgsql`… El contenedor `php-fpm` ya trae `pdo_mysql` y `pdo_sqlite`.

Así es una consulta con _PDO_, escrita a mano:

```php
$pdo = new PDO('mysql:host=mariadb;dbname=marcapersonalfp', 'marcapersonalfp', 'marcapersonalfp-secreta');

$consulta = $pdo->prepare('SELECT nombre FROM proyectos WHERE docente_id = ?');
$consulta->execute([2]);
$nombres = $consulta->fetchAll(PDO::FETCH_COLUMN);
```

El `?` es un **parámetro**: el gestor recibe el valor por separado, nunca pegado al texto del SQL. Así se evita la **inyección de SQL**, igual que `e()` evitaba la inyección de HTML (5.3). _Laravel_ usa siempre consultas preparadas, también en el _Query Builder_ y en _Eloquent_.

También hay almacenes **no relacionales** (_NoSQL_):
- _Redis_ guarda pares clave-valor en memoria, y _Laravel_ puede usarlo para la caché y las sesiones;
- _MongoDB_ guarda documentos JSON, y tiene un paquete para _Laravel_ (`mongodb/laravel-mongodb`).

En este módulo nos quedamos con el modelo relacional.

## La conexión: `config/database.php` y `.env`

La configuración de las bases de datos está en `config/database.php` (5.2). Su primera clave dice qué conexión se usa por defecto:

```php
'default' => env('DB_CONNECTION', 'sqlite'),
```

Por eso, hasta ahora, todo iba a _SQLite_: el `.env` del proyecto trae `DB_CONNECTION=sqlite`. Más abajo, la clave `connections` define una conexión por gestor: `sqlite`, `mysql`, `mariadb`, `pgsql` y `sqlsrv`. Desde _Laravel_ 11, _MariaDB_ tiene su propia conexión, `mariadb`, separada de la de _MySQL_. Todos sus valores salen del `.env`:

```php
'mariadb' => [
    'driver' => 'mariadb',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'laravel'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => env('DB_CHARSET', 'utf8mb4'),
    'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
    // ...
],
```

Para cambiar de gestor no se toca este fichero: basta con el `.env`. En nuestra máquina virtual, el `.env` queda así:

```dotenv
DB_CONNECTION=mariadb
DB_HOST=mariadb
DB_PORT=3306
DB_DATABASE=marcapersonalfp
DB_USERNAME=marcapersonalfp
DB_PASSWORD=marcapersonalfp-secreta
```

`DB_HOST` es `mariadb`, el **nombre del servicio** de _Laradock_, y no `127.0.0.1`: _Laravel_ se ejecuta en otro contenedor (`php-fpm` o `workspace`), y _Docker_ resuelve ese nombre a la dirección del contenedor de _MariaDB_. Es lo mismo que hacía el test de 5.1 con `http://nginx/`.

## Crear la base de datos y su usuario

_Laravel_ no crea la base de datos ni el usuario: eso lo hace el administrador del gestor. Lo haremos como `root`, una sola vez, y después _Laravel_ se conectará con un usuario propio que solo tiene permisos sobre su base de datos. Es el **principio de mínimo privilegio**: si alguien consiguiera la contraseña del `.env`, no podría tocar nada más.

Los contenedores `mariadb` y `phpmyadmin` se levantaron en [§9 de la preparación del entorno](./00_instalacionEntorno.md#9-levantar-el-entorno). Si no están en marcha, en un terminal de la máquina virtual:

```bash
cd ~/Documentos/laravel/laradock
docker compose up -d mariadb phpmyadmin
```

Puedes crear la base de datos y el usuario de dos formas.

**Con SQL.** Abre el cliente de _MariaDB_ dentro de su contenedor, como `root`. La contraseña de `root` es la de `MARIADB_ROOT_PASSWORD` en el `.env` de _Laradock_ (`root`, por defecto):

```bash
docker compose exec mariadb mariadb -u root -p
```

Y ejecuta:

```sql
CREATE DATABASE marcapersonalfp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'marcapersonalfp'@'%' IDENTIFIED BY 'marcapersonalfp-secreta';
GRANT ALL PRIVILEGES ON marcapersonalfp.* TO 'marcapersonalfp'@'%';
```

| Sentencia | Qué hace |
|---|---|
| `CREATE DATABASE` | Crea la base de datos con el juego de caracteres y la ordenación que usa _Laravel_ (`utf8mb4`, que admite cualquier carácter, también los emojis) |
| `CREATE USER` | Crea el usuario. `'%'` significa "desde cualquier máquina": se conectará desde otros contenedores |
| `GRANT` | Le da todos los permisos, pero solo sobre las tablas de `marcapersonalfp` (`marcapersonalfp.*`) |

Sal del cliente con `exit`.

**Con _phpMyAdmin_.** Abre [http://localhost:8081](http://localhost:8081). En la pantalla de acceso, escribe `mariadb` en el campo **Servidor**, el nombre del servicio, y entra como `root`. En **Cuentas de usuarios** → **Agregar cuenta de usuario**:
1. escribe el nombre `marcapersonalfp`, el servidor `%` y la contraseña;
2. marca **Crear base de datos con el mismo nombre y otorgar todos los privilegios**;
3. pulsa **Continuar**.

### Las tablas, en _MariaDB_

Con el `.env` cambiado, en el terminal de `workspace`:

```bash
php artisan migrate
php artisan db:show
```

`migrate` crea en _MariaDB_ las tablas que _Laravel_ trae de serie: `users`, `sessions`, `cache`, `jobs`… `db:show` muestra la conexión en uso (el gestor, la base de datos, el servidor, el usuario) y la lista de tablas.

Los usuarios que registraste en 5.7 siguen en `database/database.sqlite`: no se copian. Como las sesiones también están ahora en _MariaDB_, tendrás que registrarte de nuevo. En 6.2, un _seeder_ creará los usuarios de prueba.

### _SQLite_ sigue en los tests

Los tests no usan el `.env`: `phpunit.xml` fija `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:`, una base _SQLite_ en memoria que se crea y se destruye en cada ejecución. Es rápida, no necesita ningún servidor y no toca tus datos. A cambio, hay que tener en cuenta que no se comporta exactamente igual que _MariaDB_:

| Aspecto | _MariaDB_ | _SQLite_ |
|---|---|---|
| Longitud de un `VARCHAR(100)` | Rechaza un texto más largo (modo estricto) | La ignora: guarda el texto entero |
| `->after('columna')` | Coloca la columna en esa posición | Lo ignora: la añade al final |
| `enum` | Tipo `ENUM` propio | Un texto con una restricción `CHECK` |
| Bloqueos (6.4) | Bloquea las filas | No hace nada |

Un test que pasa con _SQLite_ puede fallar con _MariaDB_. Por eso, además de los tests, conviene probar en el navegador.

## Migraciones

Si creas la tabla `proyectos` a mano en _phpMyAdmin_, cada compañero tendrá que repetir lo mismo en su máquina, sin equivocarse en ninguna columna. Y cuando alguien añada una, tendrá que avisar a los demás.

Las **migraciones** resuelven ese problema: son un **control de versiones del esquema** de la base de datos. Cada cambio en la estructura (crear una tabla, añadir una columna) es un fichero PHP en `database/migrations/`, que viaja con el código en _git_. `php artisan migrate` aplica en cualquier máquina los que falten.

_Laravel_ apunta las que ya ha aplicado en la tabla **`migrations`**, con el nombre de cada fichero y su **lote** (_batch_): todas las que se aplican en una misma ejecución de `migrate` forman un lote.

Los ficheros empiezan por la fecha y la hora de su creación, y se aplican en ese orden. Los tres que trae el proyecto empiezan por `0001_01_01_` para ir siempre los primeros:

| Fichero | Tablas |
|---|---|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens` y `sessions` |
| `0001_01_01_000001_create_cache_table.php` | `cache` y `cache_locks` |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches` y `failed_jobs` |

![Los ficheros de database/migrations, en orden, frente a la tabla migrations. Las tres migraciones de serie están aplicadas en el lote 1. Dos migraciones nuevas quedan pendientes; php artisan migrate ejecuta su up() y las apunta en el lote 2; php artisan migrate:rollback ejecuta el down() del último lote, de la última a la primera, las borra de la tabla y vuelven a estar pendientes](./images/RA6_1_migraciones.svg)

El diagrama sigue dos migraciones nuevas: `migrate` las aplica en un lote nuevo, y `migrate:rollback` deshace ese lote entero y las deja otra vez pendientes.

### Crear una migración

```bash
php artisan make:migration create_proyectos_table
```

Crea `database/migrations/AAAA_MM_DD_HHMMSS_create_proyectos_table.php`. Como el nombre sigue el patrón `create_<tabla>_table`, _Artisan_ deduce la tabla y prepara el código para crearla:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('proyectos', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proyectos');
    }
};
```

- **`return new class extends Migration`**: el fichero devuelve un objeto de una **clase anónima**, sin nombre, que hereda de `Migration` (3.5). Así, dos migraciones nunca chocan por el nombre de su clase.
- **`up()`** aplica el cambio: aquí, crea la tabla.
- **`down()`** lo deshace: aquí, la borra. Tiene que dejar la base de datos exactamente como estaba antes de `up()`.

### Ejecutar las migraciones

| Orden | Qué hace |
|---|---|
| `php artisan migrate` | Ejecuta el `up()` de las migraciones pendientes, todas en un lote nuevo |
| `php artisan migrate:status` | Lista las migraciones: aplicadas (`Ran`), con su lote, o pendientes (`Pending`) |
| `php artisan migrate:rollback` | Ejecuta el `down()` de las del **último lote**. Con `--step=1`, solo de la última migración |
| `php artisan migrate:reset` | Ejecuta el `down()` de todas |
| `php artisan migrate:refresh` | `reset` y después `migrate` |
| `php artisan migrate:fresh` | **Borra todas las tablas**, sin pasar por los `down()`, y ejecuta `migrate` |

Todas admiten `--pretend`, que muestra el SQL que se ejecutaría, sin ejecutarlo.

`migrate:refresh` y `migrate:fresh` **borran todos los datos**. Son útiles mientras desarrollas, con datos de prueba que un _seeder_ vuelve a crear (6.2); nunca en producción.

**Una migración aplicada no se modifica.** Si ya está en _git_ y tus compañeros la han ejecutado, cambiarla no cambia sus tablas: `migrate` la ve como aplicada y la salta. Cualquier cambio posterior va en una migración nueva. Es la misma regla que seguimos con la historia de _git_: lo publicado no se reescribe.

## _Schema Builder_

Dentro de las migraciones, la estructura se describe con la fachada **`Schema`**, el _Schema Builder_, y no con SQL. _Laravel_ traduce cada método al SQL del gestor que esté en uso: la misma migración crea la tabla en _MariaDB_ y en la base _SQLite_ de los tests.

| Método | Para qué |
|---|---|
| `Schema::create('tabla', function (Blueprint $table) { … })` | Crear una tabla |
| `Schema::table('tabla', function (Blueprint $table) { … })` | Modificar una tabla existente |
| `Schema::dropIfExists('tabla')` | Borrar una tabla, si existe |
| `Schema::hasTable('tabla')` y `Schema::hasColumn('tabla', 'columna')` | Comprobar si existen |

La función recibe un objeto `Blueprint` (el "plano" de la tabla), con un método para cada tipo de columna. Estos son los más usados:

| Método | Tipo en _MariaDB_ | Para qué |
|---|---|---|
| `$table->id()` | `BIGINT UNSIGNED AUTO_INCREMENT`, clave primaria | El `id` |
| `$table->string('nombre', 100)` | `VARCHAR(100)`; sin longitud, `VARCHAR(255)` | Textos cortos |
| `$table->char('codigo', 4)` | `CHAR(4)` | Textos de longitud fija |
| `$table->text('descripcion')` | `TEXT` | Textos largos |
| `$table->integer('horas')` | `INT` | Números enteros |
| `$table->unsignedBigInteger('docente_id')` | `BIGINT UNSIGNED` | El `id` de otra tabla |
| `$table->decimal('nota', 4, 2)` | `DECIMAL(4,2)` | Números con decimales exactos |
| `$table->boolean('activo')` | `TINYINT(1)` | Sí o no |
| `$table->date('fecha')` y `$table->dateTime('cierre')` | `DATE` y `DATETIME` | Fechas |
| `$table->json('metadatos')` | `LONGTEXT` con una comprobación de JSON válido | Un array de PHP, guardado como JSON |
| `$table->enum('estado', ['pendiente', 'validada'])` | `ENUM(…)` | Un valor de una lista cerrada |
| `$table->timestamps()` | `created_at` y `updated_at`, `TIMESTAMP` | Cuándo se creó y se modificó la fila |

Cada columna admite **modificadores**, encadenados detrás:

| Modificador | Para qué |
|---|---|
| `->nullable()` | Admite `NULL`. Sin él, la columna es obligatoria |
| `->default(valor)` | Valor si no se indica otro |
| `->unique()` | No se puede repetir: crea un índice único |
| `->index()` | Crea un índice, para buscar más rápido por esa columna |
| `->after('columna')` | La coloca detrás de esa columna (solo _MariaDB_ y _MySQL_) |

Los índices de varias columnas se declaran aparte: `$table->unique(['codigo', 'familia_id'])` impide que se repita la **pareja**, aunque cada valor por separado sí se pueda repetir.

La lista completa está en la [documentación de _Laravel_](https://laravel.com/docs/13.x/migrations#available-column-types).

### La tabla `proyectos`

Los proyectos del array de 5.5 tienen un docente, un nombre, un dominio y sus metadatos (las fechas y la calificación). Su tabla:

```php
Schema::create('proyectos', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('docente_id');
    $table->string('nombre', 100);
    $table->string('dominio', 60)->unique();
    $table->json('metadatos')->nullable();
    $table->timestamps();
});
```

- Las **longitudes** son las de las reglas de `ProyectoRequest` (5.6): `max:100` para el nombre y `max:60` para el dominio. La validación y la tabla tienen que estar de acuerdo.
- **El dominio no se repite**: es el nombre del repositorio en _GitHub_. Además de la regla del formulario, el índice único lo garantiza en la propia base de datos.
- **`docente_id`** guarda el `id` del usuario que dirige el proyecto. Que ese usuario exista lo garantizará una clave ajena, en 6.3.
- **`metadatos`** guarda como JSON el mismo array de 5.5. En 6.2, el modelo lo convertirá en array automáticamente.

### Modificar una tabla: `nombre` y `apellidos` en `users`

Los usuarios de _Breeze_ tienen un único campo `name`. Queremos además su nombre y sus apellidos por separado. La tabla `users` ya existe, así que no se cambia su migración: se añade otra.

```bash
php artisan make:migration add_nombre_apellidos_to_users_table
```

Con el patrón `<acción>_to_<tabla>_table`, _Artisan_ prepara el código para modificar la tabla `users`, con `Schema::table()`:

```php
public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->string('nombre', 50)->nullable()->after('name');
        $table->string('apellidos', 100)->nullable()->after('nombre');
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn(['nombre', 'apellidos']);
    });
}
```

Las dos columnas admiten `NULL` porque la tabla ya tiene filas: los usuarios que ya están registrados no tienen ni nombre ni apellidos. El formulario de registro los pedirá en 6.2.

### Claves ajenas

Una **clave ajena** obliga a que el valor de una columna exista en otra tabla: por ejemplo, que el `docente_id` de un proyecto sea el `id` de un usuario. Se declara con `foreign()`:

```php
$table->foreign('docente_id')->references('id')->on('users');
```

O, si la columna se crea en ese momento, en una sola línea:

```php
$table->foreignId('docente_id')->constrained('users');
```

`foreignId()` crea la columna `BIGINT UNSIGNED`, del mismo tipo que el `id()` al que apunta, y `constrained()` añade la clave ajena.

También se puede decidir qué pasa con las filas que apuntan a una fila que se borra:

| Método | Al borrar el usuario… |
|---|---|
| `->restrictOnDelete()` | …el gestor lo impide mientras tenga proyectos. Es lo que pasa si no se indica nada |
| `->cascadeOnDelete()` | …se borran también sus proyectos |
| `->nullOnDelete()` | …sus proyectos quedan con `docente_id` a `NULL` (la columna tiene que admitirlo) |

En el `down()`, la clave ajena se quita antes que la columna: `$table->dropForeign(['docente_id']);`.

La tabla a la que se apunta tiene que existir antes. Con _MariaDB_, `migrate` falla si la migración que crea `users` va después de la que crea la clave ajena.

En este apartado creamos las columnas, como `docente_id`, sin clave ajena. Las claves ajenas llegarán en 6.3, con las relaciones, en una migración que modifica cada tabla. Así, cada tabla se puede crear por separado, en cualquier orden.

## Preparación del entorno de trabajo

> **Curso 2026/27: los ejercicios, en el _ePortfolio_.** Este curso, los ejercicios de este apartado los resuelve el docente en _marcapersonalfp_, y tú aplicas lo aprendido en el _ePortfolio_ de tu grupo, con el _issue_ de 6.1 de su repositorio. Por eso:
>
> - **En _marcapersonalfp_**, no crees la rama `RA6_1`: cuando el docente publique su solución, actualiza `main` (`git switch main` y `git pull upstream main`) y úsala para seguir el apartado. El ejercicio 1, el de la base de datos, sí tienes que hacerlo en tu máquina, porque cada uno tiene su propia _MariaDB_. Después, `php artisan migrate` crea las tablas de la solución.
> - **En el _ePortfolio_**, resuelve el _issue_ en su rama (`RA6_1` o `RA6_1_recurso`, según tu parte) y abre tu _pull request_ hacia el repositorio del grupo. Ese es el que se corrige: el resultado de sus tests aparece en la pestaña **Checks**. Las preguntas de **Investiga** de este apartado, respóndelas en la descripción de ese _pull request_.

Seguimos en el proyecto `marcapersonalfp`. Crea la rama del apartado en el terminal de la máquina virtual:

```bash
git switch main
git pull upstream main
git switch -c RA6_1
```

## Ejercicios

1. **La base de datos de _marcapersonalfp_.**
    - Crea en _MariaDB_ la base de datos `marcapersonalfp` y su usuario, con SQL o con _phpMyAdmin_.
    - Cambia el `.env` para usarla, y ejecuta `php artisan migrate` y `php artisan db:show`.
    - En el `.env.example`, que sí va a _git_, deja las mismas variables `DB_…`, pero con `DB_PASSWORD` vacío: la contraseña de cada uno no se publica (5.2).

2. **La tabla `proyectos`.** Crea su migración con _Artisan_ y complétala con las columnas de este apartado. Ejecútala y comprueba en _phpMyAdmin_, en la pestaña **Estructura** de la tabla, el tipo de cada columna, cuáles admiten nulos y el índice único del dominio.

3. **Nombre y apellidos.** Añade a `users` las columnas `nombre` y `apellidos` con una migración nueva, sin tocar la de `users`.

4. **Ida y vuelta.**
    - Ejecuta `php artisan migrate:status` y fíjate en el lote de cada migración.
    - Deshaz la última con `php artisan migrate:rollback --step=1` y comprueba en _phpMyAdmin_ que `users` ya no tiene `nombre` ni `apellidos`.
    - Vuelve a aplicarla con `php artisan migrate`. ¿En qué lote queda ahora?

5. **Las tablas del catálogo.** Las tablas de las familias profesionales, los ciclos formativos y los módulos formativos se crean en el _issue_ del _ePortfolio_ de este apartado, y en _marcapersonalfp_ se crean igual. Si estás haciendo los ejercicios colaborativos opcionales de 5.5, crea también la tabla de tu recurso, sin claves ajenas:
    - `reconocimientos`: `estudiante_id` y `actividad_id` (obligatorios), `documento` y `docente_validador` (opcionales);
    - `actividades`: `docente_id` (obligatorio) e `insignia` (opcional).

6. **Investiga.** Responde en tu _pull request_:
    - Ejecuta `php artisan migrate:rollback --pretend`. ¿Qué SQL ejecutaría? Después, mira en _phpMyAdmin_ el tipo de la columna `metadatos`: ¿es el que esperabas por el método `json()`? Busca qué es un _alias_ de tipo en _MariaDB_.
    - Cambia la longitud de `nombre` en la migración de `proyectos`, que ya está aplicada, y ejecuta `php artisan migrate`. ¿Cambia la tabla? ¿Por qué? Deshaz el cambio. ¿Cómo lo harías bien?
    - Desde la pestaña **SQL** de _phpMyAdmin_, intenta insertar un proyecto con un nombre de 150 caracteres. ¿Qué ocurre? ¿Qué pasaría en la base _SQLite_ de los tests?

> **Puente.** En _v0_, los datos estaban escritos en el código, y lo que se daba de alta vivía en la sesión hasta el _logout_. En 4.4 llegamos a la conclusión de que la sesión no es un almacén de datos. Una base de datos, creada a mano en _phpMyAdmin_, lo resolvería en tu máquina, pero no en la de tus compañeros. Las migraciones guardan en _git_ la estructura de la base de datos, junto al código que la usa, y `php artisan migrate` la reproduce en cualquier máquina. Esto que haríamos a mano, el framework lo automatiza así.

## Comprueba tu solución automáticamente (opcional)

Para los ejercicios 1 a 4, copia el archivo [RA6_1_MigracionesTest.php](./materiales/ejercicios-laravel/tests/Feature/RA6_1_MigracionesTest.php) a la carpeta `tests/Feature/` de tu proyecto y ejecuta, en el terminal de `workspace`, ese test en concreto:

```bash
php artisan test --filter=RA6_1_MigracionesTest
```

El test comprueba:
- las columnas de `proyectos`, cuáles son obligatorias y que el dominio no se repite;
- que se puede guardar un proyecto, con y sin metadatos;
- las columnas `nombre` y `apellidos` de `users`;
- que el `down()` de cada migración deshace su `up()`;
- el `.env.example`;
- y, en tu máquina, que el `.env` usa _MariaDB_ con su propio usuario y que las tablas están creadas (grupo `entorno`).

Si todo está bien: `Tests: 9 passed (28 assertions)`.

---

**Siguiente:** [6.2. Modelos _Eloquent_, _seeders_ y consultas](./RA6_2_eloquent.md)
<!-- {% endraw %} -->

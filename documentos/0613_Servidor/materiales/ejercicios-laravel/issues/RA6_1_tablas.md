# Las tablas del _ePortfolio_
<!-- {% raw %} -->

> **Para el profesorado.** Este documento contiene cinco _issues_: el **principal** y cuatro **_sub-issues_**. Cada uno empieza en un encabezado `## Issue …` y termina justo antes del siguiente. Copia cada sección en su _issue_ del repositorio del grupo, con el texto del encabezado como título. Crea los cuatro _sub-issues_ desde el principal, con **Create sub-issue**, y asigna cada uno a un integrante. El principal lo resuelve un solo integrante, y se fusiona antes de que empiecen los demás.
>
> Todos comparten un único test, [RA6_1_TablasTest.php](https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_1_TablasTest.php). Cada _issue_ ejecuta solo sus tests, con `--group`. Todos se fusionan en la rama `RA6_1` del repositorio del grupo, que crea quien empieza el principal, y llegan juntos a `main` en un último _pull request_, en el que el test completo debe pasar.

---

## Issue principal: la base de datos del _ePortfolio_ y la tabla de tareas

En el apartado [6.1. Conexión a la base de datos, migraciones y _Schema Builder_](https://github.com/2DAW-CarlosIII/marcapersonalFP_REA/blob/master/documentos/0613_Servidor/RA6_1_migraciones.md) conectaste _marcapersonalfp_ con _MariaDB_ y creaste sus tablas con migraciones. En el _ePortfolio_ vais a hacer lo mismo, repartiendo el trabajo:

- Este _issue_ documenta la conexión con _MariaDB_, crea la tabla **`tareas`** y fija las **convenciones** que seguiréis todos.
- Después, cuatro _sub-issues_, uno por integrante, crean la tabla de las **evidencias**, las **familias profesionales**, los **ciclos formativos** y los **módulos formativos**, con las columnas del [diagrama entidad-relación](https://github.com/2DAW-CarlosIII/ePortfolio/blob/master/docs/eportfolio_er_diagram.mermaid).

Los controladores siguen leyendo sus arrays: pasarán a la base de datos en 6.2.

### Antes de empezar, todos

Cada integrante tiene su propia _MariaDB_, en su máquina virtual. Así que **todos**, no solo quien resuelve este _issue_, tenéis que crear la base de datos del _ePortfolio_ antes de ejecutar ninguna migración:

1. Crea en _MariaDB_, como en el apartado, la base de datos `eportfolio` y su usuario `eportfolio`, con permisos solo sobre ella. Elige tú la contraseña.
2. En el `.env` del _ePortfolio_, cambia `DB_CONNECTION` a `mariadb` y completa las variables `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`.
3. Ejecuta `php artisan migrate` y `php artisan db:show`: deben aparecer las tablas que _Laravel_ trae de serie.

Tus usuarios registrados en 5.7 se quedan en la base _SQLite_: tendrás que registrarte de nuevo.

### Cómo organizaros

Este _issue_ lo resuelve **un solo integrante**, el que tenga asignado.

**La rama del apartado.** Todo el trabajo de este _issue_ y de sus _sub-issues_ se reúne primero en la rama `RA6_1` del repositorio del grupo, y llega a `main` al final, de una vez. Antes de empezar, créala a partir de `main`: en _GitHub_, con el selector de ramas del repositorio del grupo, o desde tu terminal:

```bash
git fetch upstream
git push upstream upstream/main:refs/heads/RA6_1
```

Después, crea tu rama a partir de la última versión de `RA6_1`:

```bash
git fetch upstream
git switch --no-track -c RA6_1 upstream/RA6_1
```

`--no-track` evita que un `git push` sin más suba tus cambios directamente a la rama del grupo: súbelos a tu _fork_, como siempre, con `git push -u origin` y el nombre de tu rama.

Al abrir el _pull request_, elige como rama base **`RA6_1`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado. **Los _sub-issues_ no empiezan hasta entonces.**

### Tareas

#### 1. La conexión, documentada

En el `.env.example`, que sí va a _git_, deja las variables `DB_…` del `.env`, con la base de datos `eportfolio` y el usuario `eportfolio`, pero con `DB_PASSWORD` vacío: la contraseña de cada uno no se publica.

#### 2. La tabla de tareas

Crea con _Artisan_ la migración `create_tareas_table`. Sus columnas son las de la migración del _ePortfolio_ de producción:

| Columna | Tipo | Obligatoria |
|---|---|---|
| `id` | El `id` de siempre | Sí |
| `fecha_apertura` | Fecha y hora | Sí |
| `fecha_cierre` | Fecha y hora | Sí |
| `activo` | Sí o no, con `false` por defecto | Sí |
| `observaciones` | Texto largo | No |
| `created_at` y `updated_at` | Los _timestamps_ | |

El diagrama llama `enunciadoo` a la columna de texto, con una errata; la migración de producción la llama `observaciones`. Usad `observaciones`, porque es la que esperan los _seeders_ de producción que usaréis en 6.2.

#### 3. Pruébalo

- Ejecuta `php artisan migrate` y comprueba la estructura de la tabla en _phpMyAdmin_.
- Deshazla con `php artisan migrate:rollback --step=1`, comprueba que la tabla ya no está y vuelve a crearla.

### Las convenciones de los _sub-issues_

Cada _sub-issue_ crea la tabla de un recurso. Para que el resultado sea coherente, todos siguen estas convenciones:

| Pieza | Convención | Ejemplo |
|---|---|---|
| Nombre de la migración | `create_<tabla>_table`, creada con _Artisan_ | `create_familias_profesionales_table` |
| Tabla y columnas | Los nombres de la tabla del diagrama, y las columnas de su _sub-issue_ | `familias_profesionales` |
| Obligatoria u opcional | Las opcionales, con `nullable()`; las demás, sin él | `descripcion` |
| Claves ajenas | De momento, solo la columna, como `unsignedBigInteger`, **sin** `foreign()`: las restricciones llegarán en 6.3, con las relaciones | `familia_profesional_id` |
| `down()` | Borra la tabla que crea el `up()` | `Schema::dropIfExists(…)` |
| Migraciones ajenas | No se modifican: cada uno crea solo la suya | |

Sin claves ajenas, cada tabla se puede crear por separado y en cualquier orden, y ningún _sub-issue_ tiene que esperar a otro.

### Comprobación automática

Copia el test [RA6_1_TablasTest.php](https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_1_TablasTest.php) a la carpeta `tests/Feature/` del _ePortfolio_ y ejecuta los tests de este _issue_ en el terminal de `workspace`:

```bash
curl -o tests/Feature/RA6_1_TablasTest.php https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_1_TablasTest.php
php artisan test --filter=RA6_1_TablasTest --group=principal
```

El test comprueba:
- las columnas de `tareas`, cuáles son obligatorias, y que una tarea nueva no está activa;
- que el `down()` borra la tabla;
- el `.env.example`;
- y, en tu máquina, que el `.env` usa _MariaDB_ con su propio usuario y que las tablas están creadas.

Si todo está bien: `Tests: 5 passed`.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El último no se ejecuta allí, porque _GitHub_ no tiene tu _MariaDB_. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_1`, y no `main`. Después, descarga su rama (5.1, "Probar un _pull request_ localmente"), ejecuta `php artisan migrate` y el test.
2. Compara en _phpMyAdmin_ la estructura de `tareas` con la tabla de este _issue_.
3. Revisa el código:
    - ¿El `.env.example` documenta la conexión sin publicar ninguna contraseña?
    - ¿El `down()` deshace exactamente lo que hace el `up()`?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_1`, empiezan los _sub-issues_. Este _issue_ no se cierra todavía: queda abierto hasta que sus cuatro _sub-issues_ lleguen a `main`.

### Al final: de `RA6_1` a `main`

Cuando los cuatro _sub-issues_ estén fusionados en `RA6_1`, el apartado está completo. Uno de vosotros abre en el repositorio del grupo un _pull request_ de `RA6_1` a `main`:

- **Su comprobación automática** ejecuta el test completo, el de los cinco _issues_, y los de los _issues_ anteriores. No cuenta para la nota de nadie: comprueba que todo funciona junto.
- **Lo revisa todo el grupo.** Cada uno comprueba en la pestaña **Checks** que el test completo pasa (`Tests: 17 passed`), y en su máquina, que `php artisan migrate` crea las cinco tablas.
- **Se fusiona** en cuanto esté aprobado. Después, cerrad este _issue_, y cada integrante actualiza su _fork_ (`git switch main` y `git pull upstream main`) y ejecuta `php artisan migrate`.

Para comprobar el test completo en local antes de abrirlo:

```bash
git fetch upstream
git switch --detach upstream/RA6_1
php artisan migrate
php artisan test --filter=RA6_1_TablasTest
```

En local, con el test de tu _MariaDB_, son `Tests: 18 passed`.

---

## Issue 1: la tabla de las evidencias

En este _sub-issue_ creas la migración de la tabla `evidencias` del diagrama. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_1`. Antes, crea tu base de datos como se explica en el _issue_ principal. Crea tu rama a partir de la última versión de `RA6_1`:

```bash
git fetch upstream
git switch --no-track -c RA6_1_evidencias upstream/RA6_1
```

Súbela a tu _fork_ con `git push -u origin RA6_1_evidencias`. Al abrir el _pull request_, elige como rama base **`RA6_1`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. La migración

Crea con _Artisan_ la migración `create_evidencias_table`, con estas columnas:

| Columna | Tipo | Obligatoria |
|---|---|---|
| `id` | El `id` de siempre | Sí |
| `estudiante_id` | El `id` de un usuario (clave ajena a `users`, sin restricción) | Sí |
| `tarea_id` | El `id` de una tarea (clave ajena a `tareas`, sin restricción) | Sí |
| `url` | Texto corto | Sí |
| `descripcion` | Texto largo | Sí |
| `estado_validacion` | Uno de estos valores: `pendiente`, `validada`, `rechazada` o `asignada` | Sí |
| `created_at` y `updated_at` | Los _timestamps_ | |

Son los mismos campos que el array de `EvidenciaController`, con los mismos valores posibles para el estado.

#### 2. Pruébalo

- Ejecuta `php artisan migrate` y comprueba la estructura de la tabla en _phpMyAdmin_. ¿Qué tipo tiene `estado_validacion`?
- En la pestaña **SQL** de _phpMyAdmin_, intenta insertar una evidencia con el estado `aprobada`. ¿Qué ocurre?
- Deshaz la migración con `php artisan migrate:rollback --step=1` y vuelve a aplicarla.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_1_TablasTest --group=evidencias
```

Si todo está bien: `Tests: 3 passed`.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_1`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate` y los tests de este _issue_.
2. Compara en _phpMyAdmin_ la estructura de `evidencias` con la tabla de este _sub-issue_.
3. Revisa el código:
    - ¿Las claves ajenas son solo columnas, sin `foreign()`?
    - ¿El estado admite exactamente los cuatro valores, ni uno más?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_1`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 2: la tabla de las familias profesionales

En este _sub-issue_ creas la migración de la tabla `familias_profesionales` del diagrama. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_1`. Antes, crea tu base de datos como se explica en el _issue_ principal. Crea tu rama a partir de la última versión de `RA6_1`:

```bash
git fetch upstream
git switch --no-track -c RA6_1_familias-profesionales upstream/RA6_1
```

Súbela a tu _fork_ con `git push -u origin RA6_1_familias-profesionales`. Al abrir el _pull request_, elige como rama base **`RA6_1`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. La migración

Crea con _Artisan_ la migración `create_familias_profesionales_table`, con estas columnas:

| Columna | Tipo | Obligatoria |
|---|---|---|
| `id` | El `id` de siempre | Sí |
| `nombre` | Texto corto | Sí |
| `codigo` | Texto corto, **que no se repite** | Sí |
| `descripcion` | Texto largo | No |
| `created_at` y `updated_at` | Los _timestamps_ | |

Son los campos del array de `FamiliaProfesionalController`, el del _seeder_ de producción.

#### 2. Pruébalo

- Ejecuta `php artisan migrate` y comprueba en _phpMyAdmin_ la estructura de la tabla y su índice único.
- En la pestaña **SQL**, inserta dos familias con el mismo código. ¿Qué ocurre con la segunda?
- Deshaz la migración con `php artisan migrate:rollback --step=1` y vuelve a aplicarla.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_1_TablasTest --group=familias-profesionales
```

Si todo está bien: `Tests: 3 passed`.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_1`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate` y los tests de este _issue_.
2. Compara en _phpMyAdmin_ la estructura de `familias_profesionales` con la tabla de este _sub-issue_. ¿Tiene el índice único del código?
3. Revisa el código: ¿el `down()` deshace exactamente lo que hace el `up()`?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_1`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 3: la tabla de los ciclos formativos

En este _sub-issue_ creas la migración de la tabla `ciclos_formativos` del diagrama. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_1`. Antes, crea tu base de datos como se explica en el _issue_ principal. Crea tu rama a partir de la última versión de `RA6_1`:

```bash
git fetch upstream
git switch --no-track -c RA6_1_ciclos-formativos upstream/RA6_1
```

Súbela a tu _fork_ con `git push -u origin RA6_1_ciclos-formativos`. Al abrir el _pull request_, elige como rama base **`RA6_1`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. La migración

Crea con _Artisan_ la migración `create_ciclos_formativos_table`, con estas columnas:

| Columna | Tipo | Obligatoria |
|---|---|---|
| `id` | El `id` de siempre | Sí |
| `familia_profesional_id` | El `id` de una familia profesional (clave ajena, sin restricción) | Sí |
| `nombre` | Texto corto | Sí |
| `codigo` | Texto corto | Sí |
| `grado` | Uno de estos valores: `basico`, `medio` o `superior` | Sí |
| `descripcion` | Texto largo | No |
| `created_at` y `updated_at` | Los _timestamps_ | |

Además, la **pareja** `codigo` y `familia_profesional_id` no se repite: dos familias distintas pueden tener un ciclo con el mismo código, pero una familia no puede tenerlo dos veces. Es un índice único de dos columnas.

En el array de `CicloFormativoController`, la familia es un código (`codigo_familia`). En la tabla será su `id`: el _seeder_ de 6.2 hará la conversión.

#### 2. Pruébalo

- Ejecuta `php artisan migrate` y comprueba en _phpMyAdmin_ la estructura de la tabla y su índice único de dos columnas.
- Deshaz la migración con `php artisan migrate:rollback --step=1` y vuelve a aplicarla.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_1_TablasTest --group=ciclos-formativos
```

Si todo está bien: `Tests: 4 passed`.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_1`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate` y los tests de este _issue_.
2. Compara en _phpMyAdmin_ la estructura de `ciclos_formativos` con la tabla de este _sub-issue_. ¿El índice único es de las dos columnas a la vez, y no de cada una por separado?
3. Revisa el código:
    - ¿La clave ajena es solo una columna, sin `foreign()`?
    - ¿El grado admite exactamente los tres valores?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_1`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 4: la tabla de los módulos formativos

En este _sub-issue_ creas la migración de la tabla `modulos_formativos` del diagrama. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_1`. Antes, crea tu base de datos como se explica en el _issue_ principal. Crea tu rama a partir de la última versión de `RA6_1`:

```bash
git fetch upstream
git switch --no-track -c RA6_1_modulos-formativos upstream/RA6_1
```

Súbela a tu _fork_ con `git push -u origin RA6_1_modulos-formativos`. Al abrir el _pull request_, elige como rama base **`RA6_1`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. La migración

Crea con _Artisan_ la migración `create_modulos_formativos_table`, con estas columnas:

| Columna | Tipo | Obligatoria |
|---|---|---|
| `id` | El `id` de siempre | Sí |
| `ciclo_formativo_id` | El `id` de un ciclo formativo (clave ajena, sin restricción) | Sí |
| `nombre` | Texto corto | Sí |
| `codigo` | Texto corto | Sí |
| `horas_totales` | Número entero | Sí |
| `curso_escolar` | Texto corto | No |
| `centro` | Texto corto | No |
| `docente_id` | El `id` del usuario que lo imparte (clave ajena a `users`, sin restricción) | No |
| `descripcion` | Texto largo | No |
| `created_at` y `updated_at` | Los _timestamps_ | |

En el array de `ModuloFormativoController`, el ciclo es un código (`codigo_ciclo`). En la tabla será su `id`: el _seeder_ de 6.2 hará la conversión. Los módulos del _seeder_ no tienen docente: por eso `docente_id` es opcional.

#### 2. Pruébalo

- Ejecuta `php artisan migrate` y comprueba la estructura de la tabla en _phpMyAdmin_.
- Deshaz la migración con `php artisan migrate:rollback --step=1` y vuelve a aplicarla.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_1_TablasTest --group=modulos-formativos
```

Si todo está bien: `Tests: 3 passed`.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_1`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate` y los tests de este _issue_.
2. Compara en _phpMyAdmin_ la estructura de `modulos_formativos` con la tabla de este _sub-issue_: ¿son opcionales exactamente las cuatro columnas que lo son?
3. Revisa el código: ¿las dos claves ajenas son solo columnas, sin `foreign()`?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_1`, este _sub-issue_ queda resuelto: ciérralo. Cuando lo estén los cuatro, llevad `RA6_1` a `main` como se explica al final del _issue_ principal.
<!-- {% endraw %} -->

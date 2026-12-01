# Los modelos y los datos del _ePortfolio_
<!-- {% raw %} -->

> **Para el profesorado.** Este documento contiene cinco _issues_: el **principal** y cuatro **_sub-issues_**. Cada uno empieza en un encabezado `## Issue …` y termina justo antes del siguiente. Copia cada sección en su _issue_ del repositorio del grupo, con el texto del encabezado como título. Crea los cuatro _sub-issues_ desde el principal, con **Create sub-issue**, y asigna cada uno a un integrante. El principal lo resuelve un solo integrante, y se fusiona antes de que empiecen los demás.
>
> Todos comparten un único test, [RA6_2_DatosTest.php](https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_2_DatosTest.php). Cada _issue_ ejecuta solo sus tests, con `--group`. Todos se fusionan en la rama `RA6_2` del repositorio del grupo, que crea quien empieza el principal, y llegan juntos a `main` en un último _pull request_, en el que el test completo debe pasar.

---

## Issue principal: los modelos y los _seeders_ del _ePortfolio_

En el apartado [6.2. Modelos _Eloquent_, _seeders_ y consultas](https://github.com/2DAW-CarlosIII/marcapersonalFP_REA/blob/master/documentos/0613_Servidor/RA6_2_eloquent.md) creaste el modelo `Proyecto`, llenaste su tabla con un _seeder_ y el controlador pasó a leer de la base de datos. En el _ePortfolio_ vais a hacer lo mismo con las cinco tablas de 6.1:

- Este _issue_ crea los **modelos** y los **_seeders_** de todas las tablas, para que los datos estén en la base de datos antes de que nadie los lea.
- Después, cuatro _sub-issues_, uno por integrante, cambian el controlador de las **evidencias**, las **familias profesionales**, los **ciclos formativos** y los **módulos formativos** para que lea de la base de datos, y le añaden un filtro.

### Cómo organizaros

Este _issue_ lo resuelve **un solo integrante**, el que tenga asignado.

**La rama del apartado.** Todo el trabajo de este _issue_ y de sus _sub-issues_ se reúne primero en la rama `RA6_2` del repositorio del grupo, y llega a `main` al final, de una vez. Antes de empezar, créala a partir de `main`: en _GitHub_, con el selector de ramas del repositorio del grupo, o desde tu terminal:

```bash
git fetch upstream
git push upstream upstream/main:refs/heads/RA6_2
```

Después, crea tu rama a partir de la última versión de `RA6_2`:

```bash
git fetch upstream
git switch --no-track -c RA6_2 upstream/RA6_2
```

`--no-track` evita que un `git push` sin más suba tus cambios directamente a la rama del grupo: súbelos a tu _fork_, como siempre, con `git push -u origin` y el nombre de tu rama.

Al abrir el _pull request_, elige como rama base **`RA6_2`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado. **Los _sub-issues_ no empiezan hasta entonces.**

### Tareas

#### 1. Los modelos

Crea con _Artisan_ un modelo para cada tabla de 6.1:

| Modelo | Tabla | _Casts_ |
|---|---|---|
| `Tarea` | `tareas` | `fecha_apertura` y `fecha_cierre`, `datetime`; `activo`, `boolean` |
| `Evidencia` | `evidencias` | |
| `FamiliaProfesional` | `familias_profesionales` | |
| `CicloFormativo` | `ciclos_formativos` | |
| `ModuloFormativo` | `modulos_formativos` | |

- Comprueba con `php artisan model:show` la tabla que deduce _Laravel_ para cada uno. Los tres últimos necesitan `$table`: el plural en inglés no acierta.
- En cada modelo, `$fillable` tiene todas las columnas de su tabla salvo `id` y los _timestamps_.

#### 2. Los _seeders_

Crea un _seeder_ por tabla, más el de los usuarios:

| _Seeder_ | Qué crea |
|---|---|
| `UserSeeder` | Ana López (`ana.lopez@eportfolio.test`, contraseña `ana-secreta`), la primera, y tres usuarios más con la _factory_: los cuatro estudiantes de las evidencias |
| `TareaSeeder` | Las tres tareas de la tabla siguiente, en ese orden |
| `EvidenciaSeeder` | Las ocho evidencias del array de `EvidenciaController`, en el mismo orden |
| `FamiliaProfesionalSeeder` | Las 26 familias: copia el [_seeder_ de producción](https://github.com/2DAW-CarlosIII/ePortfolio/blob/master/database/seeders/FamiliaProfesionalSeeder.php) |
| `CicloFormativoSeeder` | Los 202 ciclos: copia el [_seeder_ de producción](https://github.com/2DAW-CarlosIII/ePortfolio/blob/master/database/seeders/CicloFormativoSeeder.php) |
| `ModuloFormativoSeeder` | Los 82 módulos: copia el [_seeder_ de producción](https://github.com/2DAW-CarlosIII/ePortfolio/blob/master/database/seeders/ModuloFormativoSeeder.php) |

Las tres tareas:

| `fecha_apertura` | `fecha_cierre` | `activo` | `observaciones` |
|---|---|---|---|
| `2026-11-02 08:00:00` | `2026-11-09 23:59:00` | `false` | `Instalación de Laravel y desarrollo colaborativo` |
| `2026-11-05 08:00:00` | `2026-11-12 23:59:00` | `false` | `Configuración del proyecto` |
| `2026-11-09 08:00:00` | `2026-11-16 23:59:00` | `true` | `Rutas` |

Lee el `run()` de `CicloFormativoSeeder`: en el array, la familia es un código (`codigo_familia`). El _seeder_ consulta con `pluck('id', 'codigo')` el `id` de cada familia, y lo guarda en `familia_profesional_id`. Por eso las familias tienen que estar en la base de datos **antes** que los ciclos, y los ciclos antes que los módulos.

#### 3. `DatabaseSeeder`

Llama a los seis _seeders_ desde `DatabaseSeeder`, en este orden: usuarios, tareas, evidencias, familias, ciclos y módulos. Sustituye lo que trae de serie.

#### 4. Pruébalo

Ejecuta `php artisan migrate:fresh --seed` y comprueba en _phpMyAdmin_ cuántas filas tiene cada tabla: 4 usuarios, 3 tareas, 8 evidencias, 26 familias, 202 ciclos y 82 módulos.

### Las convenciones de los _sub-issues_

Cada _sub-issue_ cambia el controlador de una tabla. Todos siguen estas convenciones:

| Pieza | Convención |
|---|---|
| Datos | El modelo, nunca el array: el array se borra del controlador |
| Listado | Con un filtro opcional por la dirección (`?parametro=valor`). Sin él, el listado completo, como hasta ahora |
| Detalle y edición | `findOrFail($id)`. Los títulos de las vistas siguen llevando el `id`, que ahora es el de la base de datos |
| Claves ajenas | Donde hasta ahora se mostraba un código (la familia de un ciclo, el ciclo de un módulo), se sigue mostrando, pero buscándolo con `find()` en la otra tabla. En 6.3 lo hará una relación |
| Alta y edición | `store()` y `update()` todavía no guardan: llegará en 6.4 |

Ahora los `id` empiezan en 1, no en 0. Los tests de los _issues_ del Bloque 5 se han adaptado para que valgan con los dos.

### Comprobación automática

Copia el test [RA6_2_DatosTest.php](https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_2_DatosTest.php) a la carpeta `tests/Feature/` del _ePortfolio_ y ejecuta los tests de este _issue_ en el terminal de `workspace`:

```bash
curl -o tests/Feature/RA6_2_DatosTest.php https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_2_DatosTest.php
php artisan test --filter=RA6_2_DatosTest --group=principal
```

El test comprueba:
- que cada modelo existe y usa su tabla;
- cuántas filas crean los _seeders_;
- que cada ciclo apunta a la familia de su código;
- los _casts_ de las tareas y la contraseña de Ana López.

Si todo está bien: `Tests: 5 passed`.

Los tests de los _issues_ del Bloque 5 deben seguir pasando: con los datos en la base de datos y los controladores todavía con sus arrays, también pasan. Descarga de nuevo los de 5.3, 5.5, 5.6 y 5.7, porque se han actualizado.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_2`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y el test.
2. Cuenta en _phpMyAdmin_ las filas de cada tabla.
3. Revisa el código:
    - ¿Cada modelo tiene `$table` solo cuando hace falta?
    - ¿`$fillable` tiene todas las columnas que llenan los _seeders_?
    - ¿`DatabaseSeeder` llama a los _seeders_ en el orden correcto?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_2`, empiezan los _sub-issues_. Este _issue_ no se cierra todavía: queda abierto hasta que sus cuatro _sub-issues_ lleguen a `main`.

### Al final: de `RA6_2` a `main`

Cuando los cuatro _sub-issues_ estén fusionados en `RA6_2`, el apartado está completo. Uno de vosotros abre en el repositorio del grupo un _pull request_ de `RA6_2` a `main`:

- **Su comprobación automática** ejecuta el test completo, el de los cinco _issues_, y los de los _issues_ anteriores. No cuenta para la nota de nadie: comprueba que todo funciona junto.
- **Lo revisa todo el grupo.** Cada uno comprueba en la pestaña **Checks** que el test completo pasa (`Tests: 21 passed`), y en el navegador, que su parte sigue funcionando.
- **Se fusiona** en cuanto esté aprobado. Después, cerrad este _issue_, y cada integrante actualiza su _fork_ (`git switch main` y `git pull upstream main`) y ejecuta `php artisan migrate:fresh --seed`.

Para comprobar el test completo en local antes de abrirlo:

```bash
git fetch upstream
git switch --detach upstream/RA6_2
php artisan migrate:fresh --seed
php artisan test --filter=RA6_2_DatosTest
```

---

## Issue 1: las evidencias, desde la base de datos

En este _sub-issue_, `EvidenciaController` deja su array y lee las evidencias con el modelo `Evidencia`. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_2`. Crea tu rama a partir de la última versión de `RA6_2`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_2_evidencias upstream/RA6_2
```

Súbela a tu _fork_ con `git push -u origin RA6_2_evidencias`. Al abrir el _pull request_, elige como rama base **`RA6_2`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. El controlador, con el modelo

- `index`, `show` y `edit` leen las evidencias con `Evidencia`. `show` y `edit`, con `findOrFail()`.
- `update`, que todavía no guarda, también comprueba con `findOrFail()` que la evidencia existe.
- Borra el array `$evidencias`.

#### 2. El filtro por estado

El listado admite el parámetro `?estado=`: `/evidencias?estado=validada` muestra solo las evidencias validadas. Sin el parámetro, todas.

Encima de las tarjetas, muestra cuántas evidencias aparecen, y un enlace para cada uno de los cuatro estados.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_2_DatosTest --group=evidencias
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.3, 5.5, 5.6 y 5.7 también deben seguir pasando.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_2`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. Prueba el filtro con los cuatro estados. Pide `/evidencias/show/1` y `/evidencias/show/9`: el primero existe; el segundo da 404.
3. Revisa el código: ¿el filtro se hace en la base de datos, con `where()`, y no en la colección?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_2`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 2: las familias profesionales, desde la base de datos

En este _sub-issue_, `FamiliaProfesionalController` deja su array y lee las familias con el modelo `FamiliaProfesional`. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_2`. Crea tu rama a partir de la última versión de `RA6_2`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_2_familias-profesionales upstream/RA6_2
```

Súbela a tu _fork_ con `git push -u origin RA6_2_familias-profesionales`. Al abrir el _pull request_, elige como rama base **`RA6_2`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. El controlador, con el modelo

- `index`, `show` y `edit` leen las familias con `FamiliaProfesional`; el listado, por orden alfabético del nombre. `show` y `edit`, con `findOrFail()`.
- `update`, que todavía no guarda, también comprueba con `findOrFail()` que la familia existe.
- Borra el array `$familiasProfesionales`.

#### 2. Un buscador

El listado admite el parámetro `?buscar=`: `/familias-profesionales?buscar=INFORM` muestra solo las familias cuyo nombre contiene ese texto. Usa `where('nombre', 'like', …)`, con `%` delante y detrás del texto.

Encima de las tarjetas, pon un formulario con un campo `buscar` que se envíe por GET al propio listado, y muestra cuántas familias aparecen.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_2_DatosTest --group=familias-profesionales
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.5, 5.6 y 5.7 también deben seguir pasando.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_2`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. Busca `INFORM`, `inform` y `SANIDAD`. ¿Distingue mayúsculas y minúsculas? ¿Por qué?
3. Revisa el código: ¿el buscador se hace en la base de datos, y el texto llega como parámetro, nunca pegado al SQL?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_2`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 3: los ciclos formativos, desde la base de datos

En este _sub-issue_, `CicloFormativoController` deja su array y lee los ciclos con el modelo `CicloFormativo`. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_2`. Crea tu rama a partir de la última versión de `RA6_2`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_2_ciclos-formativos upstream/RA6_2
```

Súbela a tu _fork_ con `git push -u origin RA6_2_ciclos-formativos`. Al abrir el _pull request_, elige como rama base **`RA6_2`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. El controlador, con el modelo

- `index`, `show` y `edit` leen los ciclos con `CicloFormativo`. `show` y `edit`, con `findOrFail()`.
- `update`, que todavía no guarda, también comprueba con `findOrFail()` que el ciclo existe.
- Borra el array `$ciclosFormativos`.
- El detalle y el formulario de edición siguen mostrando el **código** de la familia del ciclo. En la tabla solo está su `id` (`familia_profesional_id`): búscala con `FamiliaProfesional::find()`.

#### 2. El filtro por grado

El listado admite el parámetro `?grado=`: `/ciclos-formativos?grado=basico` muestra solo los ciclos de grado básico. Sin el parámetro, los 202.

Encima de las tarjetas, muestra cuántos ciclos aparecen, y un enlace para cada grado.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_2_DatosTest --group=ciclos-formativos
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.5, 5.6 y 5.7 también deben seguir pasando: el de 5.5 comprueba el código de la familia en el detalle.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_2`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. Prueba el filtro con los tres grados: ¿cuántos ciclos de grado superior hay?
3. Revisa el código: ¿el filtro se hace en la base de datos? ¿Cuántas consultas hace el detalle de un ciclo?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_2`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 4: los módulos formativos, desde la base de datos

En este _sub-issue_, `ModuloFormativoController` deja su array y lee los módulos con el modelo `ModuloFormativo`. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_2`. Crea tu rama a partir de la última versión de `RA6_2`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_2_modulos-formativos upstream/RA6_2
```

Súbela a tu _fork_ con `git push -u origin RA6_2_modulos-formativos`. Al abrir el _pull request_, elige como rama base **`RA6_2`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. El controlador, con el modelo

- `index`, `show` y `edit` leen los módulos con `ModuloFormativo`. `show` y `edit`, con `findOrFail()`.
- `update`, que todavía no guarda, también comprueba con `findOrFail()` que el módulo existe.
- Borra el array `$modulosFormativos`.
- El detalle y el formulario de edición siguen mostrando el **código** del ciclo del módulo. En la tabla solo está su `id` (`ciclo_formativo_id`): búscalo con `CicloFormativo::find()`.

#### 2. El filtro por curso

El listado admite el parámetro `?curso=`: `/modulos-formativos?curso=SEGUNDO` muestra solo los módulos de segundo curso. Sin el parámetro, los 82.

Encima de las tarjetas, muestra cuántos módulos aparecen y la **suma de sus horas** (`sum('horas_totales')`), como un número sin separador de miles.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_2_DatosTest --group=modulos-formativos
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.5, 5.6 y 5.7 también deben seguir pasando: el de 5.5 comprueba el código del ciclo en el detalle.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_2`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. Prueba el filtro con los dos cursos: ¿suman las horas de los dos lo mismo que el listado completo?
3. Revisa el código: ¿la suma se calcula en la base de datos o en la colección? ¿Por qué da igual aquí, y cuándo no daría igual?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_2`, este _sub-issue_ queda resuelto: ciérralo. Cuando lo estén los cuatro, llevad `RA6_2` a `main` como se explica al final del _issue_ principal.
<!-- {% endraw %} -->

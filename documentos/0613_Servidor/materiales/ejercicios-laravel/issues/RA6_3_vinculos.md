# Las relaciones del _ePortfolio_
<!-- {% raw %} -->

> **Para el profesorado.** Este documento contiene cinco _issues_: el **principal** y cuatro **_sub-issues_**. Cada uno empieza en un encabezado `## Issue …` y termina justo antes del siguiente. Copia cada sección en su _issue_ del repositorio del grupo, con el texto del encabezado como título. Crea los cuatro _sub-issues_ desde el principal, con **Create sub-issue**, y asigna cada uno a un integrante. El principal lo resuelve un solo integrante, y se fusiona antes de que empiecen los demás.
>
> Todos comparten un único test, [RA6_3_VinculosTest.php](https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_3_VinculosTest.php). Cada _issue_ ejecuta solo sus tests, con `--group`. Todos se fusionan en la rama `RA6_3` del repositorio del grupo, que crea quien empieza el principal, y llegan juntos a `main` en un último _pull request_, en el que el test completo debe pasar.

---

## Issue principal: las matrículas y el perfil

En el apartado [6.3. Relaciones](https://github.com/2DAW-CarlosIII/marcapersonalFP_REA/blob/master/documentos/0613_Servidor/RA6_3_relaciones.md) pusiste las claves ajenas que quedaron pendientes en 6.1, y relacionaste los modelos de _marcapersonalfp_: uno a muchos, uno a uno y muchos a muchos. En el _ePortfolio_ vais a hacer lo mismo con las relaciones del [diagrama entidad-relación](https://github.com/2DAW-CarlosIII/ePortfolio/blob/master/docs/eportfolio_er_diagram.mermaid):

- Este _issue_ crea la relación **muchos a muchos** entre los usuarios y los módulos formativos: las **matrículas**. Y el perfil muestra por fin los módulos de cada usuario.
- Después, cuatro _sub-issues_, uno por integrante, ponen las claves ajenas y las relaciones de las **evidencias**, las **familias profesionales**, los **ciclos formativos** y los **módulos formativos**, y las muestran en sus vistas.

### Cómo organizaros

Este _issue_ lo resuelve **un solo integrante**, el que tenga asignado.

**La rama del apartado.** Todo el trabajo de este _issue_ y de sus _sub-issues_ se reúne primero en la rama `RA6_3` del repositorio del grupo, y llega a `main` al final, de una vez. Antes de empezar, créala a partir de `main`: en _GitHub_, con el selector de ramas del repositorio del grupo, o desde tu terminal:

```bash
git fetch upstream
git push upstream upstream/main:refs/heads/RA6_3
```

Después, crea tu rama a partir de la última versión de `RA6_3`:

```bash
git fetch upstream
git switch --no-track -c RA6_3 upstream/RA6_3
```

`--no-track` evita que un `git push` sin más suba tus cambios directamente a la rama del grupo: súbelos a tu _fork_, como siempre, con `git push -u origin` y el nombre de tu rama.

Al abrir el _pull request_, elige como rama base **`RA6_3`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado. **Los _sub-issues_ no empiezan hasta entonces.**

### Tareas

#### 1. La tabla de matrículas

Crea con _Artisan_ la migración `create_matriculas_table`. Es la tabla intermedia entre `users` y `modulos_formativos`:

| Columna | Tipo |
|---|---|
| `id` | El `id` de siempre |
| `estudiante_id` | Clave ajena a `users`. Si se borra el usuario, se borran sus matrículas |
| `modulo_formativo_id` | Clave ajena a `modulos_formativos`. Si se borra el módulo, se borran sus matrículas |
| `created_at` y `updated_at` | Los _timestamps_ |

La **pareja** `estudiante_id` y `modulo_formativo_id` no se repite: nadie se matricula dos veces del mismo módulo.

#### 2. Las relaciones

- En `User`, `modulosMatriculados()`: los módulos en los que está matriculado.
- En `ModuloFormativo`, `estudiantes()`: los usuarios matriculados en él.

Las dos son `belongsToMany()`, con `withTimestamps()`. La tabla no sigue el convenio (sería `modulo_formativo_user`), y sus columnas tampoco (serían `user_id`): indícalos en los argumentos, como en el apartado.

#### 3. El _seeder_ de las matrículas

Crea `MatriculaSeeder` y llámalo desde `DatabaseSeeder`, el último:

- Ana López, el usuario 1, está matriculada en todos los módulos de **segundo** curso del ciclo `DAPW3`.
- Los otros tres usuarios, en todos los módulos de **primero** del mismo ciclo.

Usa `attach()` con los `id` de los módulos, que puedes obtener con una consulta y `pluck('id')`.

#### 4. El perfil

`PerfilController` muestra el perfil de un usuario de verdad:

- Con `{id}`, busca el usuario con `findOrFail()`, cargando sus módulos con `with()`.
- Sin `{id}`, es el perfil del usuario identificado, que puede no haberlo: la vista lo tiene en cuenta.
- La vista mantiene sus títulos (`Perfil del usuario {id}` y `Mi perfil`), y debajo muestra el nombre del usuario y la lista de sus módulos.

### Comprobación automática

Copia el test [RA6_3_VinculosTest.php](https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_3_VinculosTest.php) a la carpeta `tests/Feature/` del _ePortfolio_ y ejecuta los tests de este _issue_ en el terminal de `workspace`:

```bash
curl -o tests/Feature/RA6_3_VinculosTest.php https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_3_VinculosTest.php
php artisan test --filter=RA6_3_VinculosTest --group=principal
```

El test comprueba la tabla de matrículas y sus claves ajenas, las dos relaciones, las matrículas del _seeder_ y el perfil.

Si todo está bien: `Tests: 5 passed`.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_3`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y el test.
2. Abre `/perfil/1` y `/perfil/2`: ¿salen los módulos de cada uno? En _phpMyAdmin_, mira la **Vista de relaciones** de `matriculas`.
3. Revisa el código: ¿el perfil carga los módulos con `with()`? ¿Los argumentos de `belongsToMany()` están en el orden correcto en los dos modelos?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_3`, empiezan los _sub-issues_. Este _issue_ no se cierra todavía: queda abierto hasta que sus cuatro _sub-issues_ lleguen a `main`.

### Las convenciones de los _sub-issues_

| Pieza | Convención |
|---|---|
| Clave ajena | Una migración que modifica la tabla, `add_…_foreign_to_<tabla>_table`, con `foreign()` en el `up()` y `dropForeign()` en el `down()` |
| Relaciones | Métodos del modelo, con su tipo de retorno (`BelongsTo`, `HasMany`…). Si la clave ajena no sigue el convenio, se indica en el segundo argumento |
| Vistas | Donde se mostraba un código o un `id` de otra tabla, ahora se usa la relación: `$ciclo->familia->codigo`, no `FamiliaProfesional::find()` |
| Consultas | Lo que la vista use de otra tabla, el controlador lo carga con `with()` o `withCount()`: sin el problema N+1 |
| Formularios | No cambian: siguen con los códigos. Llegarán a ser listas desplegables en 6.4 |

Cada _sub-issue_ toca su propio modelo, pero dos de ellos añaden también una relación a otro modelo (`User` o `Tarea`). Si aparece un conflicto, resuélvelo como en 5.5, conservando los métodos de todos.

### Al final: de `RA6_3` a `main`

Cuando los cuatro _sub-issues_ estén fusionados en `RA6_3`, el apartado está completo. Uno de vosotros abre en el repositorio del grupo un _pull request_ de `RA6_3` a `main`:

- **Su comprobación automática** ejecuta el test completo, el de los cinco _issues_, y los de los _issues_ anteriores. No cuenta para la nota de nadie: comprueba que todo funciona junto.
- **Lo revisa todo el grupo.** Cada uno comprueba en la pestaña **Checks** que el test completo pasa (`Tests: 21 passed`), y en el navegador, que su parte sigue funcionando.
- **Se fusiona** en cuanto esté aprobado. Después, cerrad este _issue_, y cada integrante actualiza su _fork_ (`git switch main` y `git pull upstream main`) y ejecuta `php artisan migrate:fresh --seed`.

Para comprobar el test completo en local antes de abrirlo:

```bash
git fetch upstream
git switch --detach upstream/RA6_3
php artisan migrate:fresh --seed
php artisan test --filter=RA6_3_VinculosTest
```

---

## Issue 1: las relaciones de las evidencias

Una evidencia es de un estudiante y demuestra una tarea. En este _sub-issue_, esas dos claves ajenas pasan a ser relaciones. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_3`. Crea tu rama a partir de la última versión de `RA6_3`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_3_evidencias upstream/RA6_3
```

Súbela a tu _fork_ con `git push -u origin RA6_3_evidencias`. Al abrir el _pull request_, elige como rama base **`RA6_3`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. Las claves ajenas

Crea la migración `add_foreign_keys_to_evidencias_table`: `estudiante_id` apunta a `users`, y `tarea_id`, a `tareas`. Si se borra el estudiante o la tarea, se borran sus evidencias.

#### 2. Las relaciones

| Modelo | Método | Tipo |
|---|---|---|
| `Evidencia` | `estudiante()` | El usuario de `estudiante_id` |
| `Evidencia` | `tarea()` | La tarea de `tarea_id` |
| `User` | `evidencias()` | Las evidencias del usuario |
| `Tarea` | `evidencias()` | Las evidencias de la tarea |

#### 3. Las vistas

- **El listado** muestra el nombre del estudiante de cada evidencia, cargado con `with()`.
- **El detalle** muestra el nombre del estudiante y las observaciones de la tarea, en lugar de sus `id`.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_3_VinculosTest --group=evidencias
```

Si todo está bien: `Tests: 4 passed`.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_3`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. En `tinker`, intenta crear una evidencia de la tarea 99. ¿Qué ocurre?
3. Revisa el código: ¿qué relaciones necesitan el segundo argumento, y cuáles no? ¿Por qué?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_3`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 2: las familias profesionales y sus ciclos

Una familia profesional tiene muchos ciclos. En este _sub-issue_ defines esa relación desde el lado de la familia. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_3`. Crea tu rama a partir de la última versión de `RA6_3`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_3_familias-profesionales upstream/RA6_3
```

Súbela a tu _fork_ con `git push -u origin RA6_3_familias-profesionales`. Al abrir el _pull request_, elige como rama base **`RA6_3`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. La relación

En `FamiliaProfesional`, `ciclos()`: los ciclos formativos de la familia. La clave ajena de `ciclos_formativos` la pone el _sub-issue_ de los ciclos: tú solo defines la relación.

#### 2. Las vistas

- **El listado** muestra, en cada familia, cuántos ciclos tiene. Usa `withCount()`, no `$familia->ciclos->count()`.
- **El detalle** lista los ciclos de la familia, con su código y su nombre. Si no tiene ninguno: `Esta familia no tiene ciclos.`

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_3_VinculosTest --group=familias-profesionales
```

Si todo está bien: `Tests: 4 passed`.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_3`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. ¿Cuántos ciclos tiene la familia `IFC`? Compruébalo también en _phpMyAdmin_.
3. Revisa el código: ¿por qué `ciclos()` funciona sin indicar la clave ajena?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_3`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 3: los ciclos formativos, su familia y sus módulos

Un ciclo pertenece a una familia y tiene muchos módulos. En este _sub-issue_ pones la clave ajena de la familia y las dos relaciones del ciclo. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_3`. Crea tu rama a partir de la última versión de `RA6_3`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_3_ciclos-formativos upstream/RA6_3
```

Súbela a tu _fork_ con `git push -u origin RA6_3_ciclos-formativos`. Al abrir el _pull request_, elige como rama base **`RA6_3`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. La clave ajena

Crea la migración `add_familia_foreign_to_ciclos_formativos_table`: `familia_profesional_id` apunta a `familias_profesionales`. Como en producción, si se borra la familia, se borran sus ciclos.

#### 2. Las relaciones

En `CicloFormativo`:
- `familia()`: la familia profesional del ciclo;
- `modulos()`: sus módulos formativos.

#### 3. Las vistas

- **El listado** muestra el nombre de la familia de cada ciclo, cargada con `with()`.
- **El detalle** muestra el código y el nombre de la familia con la relación, ya sin `FamiliaProfesional::find()`, y lista los módulos del ciclo.
- **El formulario de edición** sigue mostrando el código de la familia, ahora con la relación.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_3_VinculosTest --group=ciclos-formativos
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.5 y 5.6 también deben seguir pasando: comprueban el código de la familia en el detalle y en la edición.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_3`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. Abre el detalle de `DAPW3`: ¿salen su familia y sus doce módulos?
3. Revisa el código: ¿por qué `familia()` necesita el segundo argumento, y `modulos()` no?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_3`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 4: los módulos formativos, su ciclo y su docente

Un módulo pertenece a un ciclo, y puede tener un docente que lo imparte. En este _sub-issue_ pones esas dos claves ajenas y sus relaciones. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_3`. Crea tu rama a partir de la última versión de `RA6_3`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_3_modulos-formativos upstream/RA6_3
```

Súbela a tu _fork_ con `git push -u origin RA6_3_modulos-formativos`. Al abrir el _pull request_, elige como rama base **`RA6_3`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

#### 1. Las claves ajenas

Crea la migración `add_foreign_keys_to_modulos_formativos_table`:
- `ciclo_formativo_id` apunta a `ciclos_formativos`. Si se borra el ciclo, se borran sus módulos.
- `docente_id` apunta a `users`. Si se borra el docente, el módulo se queda **sin docente** (`nullOnDelete()`).

#### 2. Las relaciones

En `ModuloFormativo`:
- `ciclo()`: el ciclo formativo del módulo;
- `docente()`: el usuario que lo imparte, que puede no haberlo.

#### 3. Las vistas

- **El listado** muestra el código del ciclo de cada módulo, cargado con `with()`.
- **El detalle** muestra el código y el nombre del ciclo con la relación, ya sin `CicloFormativo::find()`, y el nombre del docente o, si no tiene, `Sin docente asignado`.
- **El formulario de edición** sigue mostrando el código del ciclo, ahora con la relación.

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_3_VinculosTest --group=modulos-formativos
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.5 y 5.6 también deben seguir pasando: comprueban el código del ciclo en el detalle y en la edición.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_3`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. En `tinker`, asigna un docente a un módulo y abre su detalle. Después, borra ese usuario: ¿qué le pasa al módulo?
3. Revisa el código: ¿el detalle funciona con los módulos sin docente, sin errores?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_3`, este _sub-issue_ queda resuelto: ciérralo. Cuando lo estén los cuatro, llevad `RA6_3` a `main` como se explica al final del _issue_ principal.
<!-- {% endraw %} -->

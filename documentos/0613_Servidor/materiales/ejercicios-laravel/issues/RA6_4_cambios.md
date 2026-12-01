# Guardar en el _ePortfolio_
<!-- {% raw %} -->

> **Para el profesorado.** Este documento contiene cinco _issues_: el **principal** y cuatro **_sub-issues_**. Cada uno empieza en un encabezado `## Issue …` y termina justo antes del siguiente. Copia cada sección en su _issue_ del repositorio del grupo, con el texto del encabezado como título. Crea los cuatro _sub-issues_ desde el principal, con **Create sub-issue**, y asigna cada uno a un integrante. El principal lo resuelve un solo integrante, y se fusiona antes de que empiecen los demás.
>
> Todos comparten un único test, [RA6_4_CambiosTest.php](https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_4_CambiosTest.php). Cada _issue_ ejecuta solo sus tests, con `--group`. Todos se fusionan en la rama `RA6_4` del repositorio del grupo, que crea quien empieza el principal, y llegan juntos a `main` en un último _pull request_, en el que el test completo debe pasar.

---

## Issue principal: las matrículas, con plazas limitadas

En el apartado [6.4. Altas, cambios y bajas; transacciones y bloqueos](https://github.com/2DAW-CarlosIII/marcapersonalFP_REA/blob/master/documentos/0613_Servidor/RA6_4_transacciones.md), el alta, la edición y la baja de los proyectos pasaron a guardar, y la participación en un proyecto se protegió con una transacción y un bloqueo. En el _ePortfolio_ vais a hacer lo mismo:

- Este _issue_ permite **matricularse** en un módulo formativo, con un máximo de plazas. Dos alumnos que se matriculan a la vez no pueden superarlo: hace falta un **bloqueo**.
- Después, cuatro _sub-issues_, uno por integrante, hacen que el alta, la edición y la baja de las **evidencias**, las **familias profesionales**, los **ciclos formativos** y los **módulos formativos** guarden en la base de datos.

### Cómo organizaros

Este _issue_ lo resuelve **un solo integrante**, el que tenga asignado.

**La rama del apartado.** Todo el trabajo de este _issue_ y de sus _sub-issues_ se reúne primero en la rama `RA6_4` del repositorio del grupo, y llega a `main` al final, de una vez. Antes de empezar, créala a partir de `main`: en _GitHub_, con el selector de ramas del repositorio del grupo, o desde tu terminal:

```bash
git fetch upstream
git push upstream upstream/main:refs/heads/RA6_4
```

Después, crea tu rama a partir de la última versión de `RA6_4`:

```bash
git fetch upstream
git switch --no-track -c RA6_4 upstream/RA6_4
```

`--no-track` evita que un `git push` sin más suba tus cambios directamente a la rama del grupo: súbelos a tu _fork_, como siempre, con `git push -u origin` y el nombre de tu rama.

Al abrir el _pull request_, elige como rama base **`RA6_4`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado. **Los _sub-issues_ no empiezan hasta entonces.**

### Tareas

#### 1. La ruta y el controlador

Crea el controlador `MatriculaController`, con una acción `store`, y su ruta en un fichero nuevo, `routes/matriculas.php`, incluido desde `routes/web.php`:

| Método | Dirección | Nombre | Acción |
|---|---|---|---|
| `POST` | `/modulos-formativos/{id}/matricula` | `matriculas.store` | `MatriculaController@store` |

La ruta exige sesión, y el `{id}` es un número.

#### 2. Matricularse, con plazas

Cada módulo tiene **30 plazas**. `store` matricula en el módulo `{id}` al usuario identificado:

- Todo va dentro de `DB::transaction()`, y el módulo se lee con `lockForUpdate()`, como `participar()` en el apartado.
- Si el módulo no existe, 404.
- Si el usuario ya está matriculado, no se duplica: usa `syncWithoutDetaching()`.
- Si no quedan plazas, vuelve atrás con un error en el campo `matricula`: `Este módulo ya no tiene plazas.`
- Si todo va bien, redirige al detalle del módulo con el mensaje `Te has matriculado en «{nombre del módulo}».`

#### 3. El botón

En el detalle de un módulo, con sesión, un formulario con un botón "Matricularme" que envía un `POST` a `route('matriculas.store', $id)`. Muestra también cuántas plazas quedan.

#### 4. Pruébalo con dos terminales

En dos terminales de `workspace` con `php artisan tinker`, como en el ejercicio 5 del apartado, comprueba que un `lockForUpdate()` sobre un módulo hace esperar al otro hasta el `DB::commit()`.

### Las convenciones de los _sub-issues_

| Pieza | Convención |
|---|---|
| Guardar | `store` crea y `update` modifica, con los datos validados. Los mensajes de 5.6 no cambian |
| Borrar | Ruta `DELETE /recurso/{id}`, con el nombre `recurso.destroy`, solo con sesión. Un botón en el detalle, con `@method('DELETE')` y confirmación. Redirige al listado con el mensaje `{Recurso} «…» eliminado.` (o `eliminada`) |
| Claves ajenas en los formularios | Una lista desplegable (`<select>`) con los datos de la otra tabla. Los campos que eran un código siguen llamándose igual y siguen enviando el código: `<option value="IFC">IFC · INFORMÁTICA Y COMUNICACIONES</option>`. El controlador lo convierte en el `id` |
| Validación | `exists:` para lo que debe estar en otra tabla; `unique:` (con `ignore()` en la edición) para lo que no se puede repetir |
| Transacciones | Si una acción hace más de una operación en la base de datos, va dentro de `DB::transaction()` |

### Comprobación automática

Copia el test [RA6_4_CambiosTest.php](https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_4_CambiosTest.php) a la carpeta `tests/Feature/` del _ePortfolio_ y ejecuta los tests de este _issue_ en el terminal de `workspace`:

```bash
curl -o tests/Feature/RA6_4_CambiosTest.php https://raw.githubusercontent.com/2DAW-CarlosIII/marcapersonalFP_REA/master/documentos/0613_Servidor/materiales/ejercicios-laravel/issues/RA6_4_CambiosTest.php
php artisan test --filter=RA6_4_CambiosTest --group=principal
```

El test comprueba que matricularse exige sesión, que guarda la matrícula sin duplicarla, que respeta las 30 plazas y que el código usa una transacción y un bloqueo.

Si todo está bien: `Tests: 5 passed`.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. Descarga de nuevo el test del _issue_ de 5.6, que se ha actualizado. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_4`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y el test.
2. Matricúlate en un módulo y comprueba tu perfil. Pulsa otra vez el botón: ¿se duplica?
3. Revisa el código: ¿la comprobación de las plazas y la matrícula están dentro de la misma transacción, después del `lockForUpdate()`?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_4`, empiezan los _sub-issues_. Este _issue_ no se cierra todavía: queda abierto hasta que sus cuatro _sub-issues_ lleguen a `main`.

### Al final: de `RA6_4` a `main`

Cuando los cuatro _sub-issues_ estén fusionados en `RA6_4`, el apartado y el Bloque 6 están completos. Uno de vosotros abre en el repositorio del grupo un _pull request_ de `RA6_4` a `main`:

- **Su comprobación automática** ejecuta el test completo, el de los cinco _issues_, y los de los _issues_ anteriores. No cuenta para la nota de nadie: comprueba que todo funciona junto.
- **Lo revisa todo el grupo.** Cada uno comprueba en la pestaña **Checks** que el test completo pasa (`Tests: 21 passed`), y en el navegador, que su parte sigue funcionando.
- **Se fusiona** en cuanto esté aprobado. Después, cerrad este _issue_, y cada integrante actualiza su _fork_ (`git switch main` y `git pull upstream main`) y ejecuta `php artisan migrate:fresh --seed`.

Para comprobar el test completo en local antes de abrirlo:

```bash
git fetch upstream
git switch --detach upstream/RA6_4
php artisan migrate:fresh --seed
php artisan test --filter=RA6_4_CambiosTest
```

---

## Issue 1: guardar las evidencias

En este _sub-issue_, el alta, la edición y la baja de las evidencias guardan en la base de datos. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_4`. Crea tu rama a partir de la última versión de `RA6_4`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_4_evidencias upstream/RA6_4
```

Súbela a tu _fork_ con `git push -u origin RA6_4_evidencias`. Al abrir el _pull request_, elige como rama base **`RA6_4`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado. Lee en el _issue_ principal de 5.5 qué hacer si aparece un conflicto.

### Tareas

1. **Guardar.** `store` crea la evidencia y `update` la modifica.
2. **Las listas.** En los formularios, el estudiante y la tarea se eligen en una lista: los usuarios por su nombre, y las tareas por sus observaciones. Aquí el valor sí es el `id`.
3. **Validación.** En `EvidenciaRequest`, `estudiante_id` y `tarea_id` deben existir en sus tablas, con mensajes en español.
4. **Borrar.** La ruta `evidencias.destroy`, la acción y el botón. El mensaje: `Evidencia «{descripción}» eliminada.`

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_4_CambiosTest --group=evidencias
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.6 y 5.7 también deben seguir pasando.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_4`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. Da de alta, edita y borra una evidencia en el navegador. Intenta borrarla sin sesión, con `curl -X DELETE`: ¿qué responde?
3. Revisa el código: ¿las listas marcan el valor actual al editar, y el anterior tras un error de validación (`old()`)?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_4`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 2: guardar las familias profesionales

En este _sub-issue_, el alta, la edición y la baja de las familias guardan en la base de datos. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_4`. Crea tu rama a partir de la última versión de `RA6_4`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_4_familias-profesionales upstream/RA6_4
```

Súbela a tu _fork_ con `git push -u origin RA6_4_familias-profesionales`. Al abrir el _pull request_, elige como rama base **`RA6_4`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

1. **Guardar.** `store` crea la familia y `update` la modifica.
2. **Validación.** En `FamiliaProfesionalRequest`, el código no se repite, salvo en la propia familia que se edita: `Rule::unique(…)->ignore(…)`. Mensaje: `Ya hay una familia con ese código.`
3. **Borrar, con cuidado.** La ruta `familias-profesionales.destroy`, la acción y el botón. Al borrar una familia se borrarían en cascada sus ciclos y los módulos de estos (6.3): por eso, una familia con ciclos **no se borra**. La acción vuelve atrás con un error en el campo `familia`: `No se puede borrar una familia con ciclos.` Sin ciclos, se borra, con el mensaje `Familia profesional «{nombre}» eliminada.`

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_4_CambiosTest --group=familias-profesionales
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.6 y 5.7 también deben seguir pasando.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_4`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. Intenta borrar la familia `IFC`, y después una familia nueva, sin ciclos.
3. Revisa el código: ¿la comprobación de los ciclos usa `exists()` sobre la relación, sin traer todos los ciclos?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_4`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 3: guardar los ciclos formativos

En este _sub-issue_, el alta, la edición y la baja de los ciclos guardan en la base de datos. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_4`. Crea tu rama a partir de la última versión de `RA6_4`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_4_ciclos-formativos upstream/RA6_4
```

Súbela a tu _fork_ con `git push -u origin RA6_4_ciclos-formativos`. Al abrir el _pull request_, elige como rama base **`RA6_4`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

1. **La lista de familias.** En los formularios, `codigo_familia` pasa a ser una lista con las 26 familias. El valor de cada opción es el **código**, como hasta ahora.
2. **Validación.** En `CicloFormativoRequest`, `codigo_familia` debe existir en la columna `codigo` de `familias_profesionales`: `exists:familias_profesionales,codigo`.
3. **Guardar.** `store` crea el ciclo y `update` lo modifica. El controlador convierte el código de la familia en su `familia_profesional_id`, como hacía el _seeder_ de 6.2.
4. **Borrar.** La ruta `ciclos-formativos.destroy`, la acción y el botón. Sus módulos se borran en cascada (6.3): la confirmación lo avisa. El mensaje: `Ciclo formativo «{nombre}» eliminado.`

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_4_CambiosTest --group=ciclos-formativos
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.6 y 5.7 también deben seguir pasando: el de 5.6 comprueba que el formulario de edición muestra el código de la familia.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_4`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. Edita un ciclo y cámbialo de familia: ¿aparece en el detalle de la nueva familia?
3. Revisa el código: ¿qué pasa si se envía un `codigo_familia` que no está en la lista, por ejemplo con `curl`?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_4`, este _sub-issue_ queda resuelto: ciérralo.

---

## Issue 4: guardar los módulos formativos

En este _sub-issue_, el alta, la edición y la baja de los módulos guardan en la base de datos, y se les puede asignar un docente. Sigue las convenciones del _issue_ principal.

### Cómo organizaros

Lo resuelve el integrante que lo tenga asignado, cuando el _issue_ principal esté fusionado en `RA6_4`. Crea tu rama a partir de la última versión de `RA6_4`, y ejecuta `php artisan migrate:fresh --seed`:

```bash
git fetch upstream
git switch --no-track -c RA6_4_modulos-formativos upstream/RA6_4
```

Súbela a tu _fork_ con `git push -u origin RA6_4_modulos-formativos`. Al abrir el _pull request_, elige como rama base **`RA6_4`**, no `main`. Lo revisa otro integrante, y se fusiona en cuanto esté aprobado.

### Tareas

1. **Las listas.** En los formularios, `codigo_ciclo` pasa a ser una lista con los ciclos, con el **código** como valor. Y un campo nuevo, `docente_id`, es otra lista, con los usuarios y una primera opción vacía: `Sin docente asignado`.
2. **Validación.** En `ModuloFormativoRequest`, `codigo_ciclo` debe existir en la columna `codigo` de `ciclos_formativos`, y `docente_id`, si llega, en `users`.
3. **Guardar.** `store` crea el módulo y `update` lo modifica. El controlador convierte el código del ciclo en su `ciclo_formativo_id`.
4. **Borrar.** La ruta `modulos-formativos.destroy`, la acción y el botón. Sus matrículas se borran en cascada (6.3). El mensaje: `Módulo formativo «{nombre}» eliminado.`

### Comprobación automática

Si aún no tienes el test, descárgalo como se explica en el _issue_ principal. Ejecuta los tests de este _issue_:

```bash
php artisan test --filter=RA6_4_CambiosTest --group=modulos-formativos
```

Si todo está bien: `Tests: 4 passed`. Los de los _issues_ de 5.6 y 5.7 también deben seguir pasando: el de 5.6 comprueba que el formulario de edición muestra el código del ciclo.

Al abrir tu _pull request_, el repositorio del grupo ejecuta en _GitHub_ estos mismos tests, y los de los _issues_ anteriores, que deben seguir pasando. El resultado aparece en la pestaña **Checks**, y es el que cuenta para la nota. Para eso, la rama debe llamarse exactamente como se indica arriba.

### Revisión por un compañero

1. Comprueba que la rama base del _pull request_ es `RA6_4`, y no `main`. Después, descarga su rama, ejecuta `php artisan migrate:fresh --seed` y los tests de este _issue_.
2. Asigna un docente a un módulo y quítaselo después: ¿el detalle lo refleja?
3. Revisa el código: ¿la lista de ciclos tiene más de doscientas opciones? ¿Cómo la harías más cómoda?
4. Deja en el _pull request_ un comentario con el resultado del test y lo que habría que mejorar. Si todo está bien, apruébalo.

Cuando el _pull request_ esté fusionado en `RA6_4`, este _sub-issue_ queda resuelto: ciérralo. Cuando lo estén los cuatro, llevad `RA6_4` a `main` como se explica al final del _issue_ principal.
<!-- {% endraw %} -->

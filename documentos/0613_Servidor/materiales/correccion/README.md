# Corrección automática de los _pull requests_ (profesorado)

Herramientas para corregir automáticamente los ejercicios del alumnado y reunir sus resultados en hojas de calificaciones: los ejercicios de PHP sin _framework_ de los Bloques 2 a 4 (ver "Corregir los ejercicios de _vanilla_php_") y los _pull requests_ del _ePortfolio_ a partir del Bloque 5.

**Desde 5.5, se corrigen los ejercicios del _ePortfolio_**: los _pull requests_ que cada alumno abre en el repositorio de _ePortfolio_ de su grupo (por ejemplo, `2DAW-CarlosIII/eportfolio_g1`) para resolver los _issues_ de [`ejercicios-laravel/issues/`](../ejercicios-laravel/issues/). El docente va generando las soluciones de los ejercicios del REA en _marcapersonalfp_ (`marcapersonalfp2627`), donde el alumnado ya no abre _pull requests_. Hasta 5.4, el flujo se aplicó a ese repositorio, y `recoger_notas.py` sigue leyendo sus resultados (ver "Los resultados de _marcapersonalfp_").

| Fichero | Qué es |
|---|---|
| [`correccion.yml`](./correccion.yml) | Flujo de _GitHub Actions_ que ejecuta los tests de cada _pull request_ |
| [`recoger_notas.py`](./recoger_notas.py) | Script que reúne los resultados de uno o varios repositorios en dos CSV |
| [`desempeno_github.py`](./desempeno_github.py) | Script que mide la aportación de cada alumno al repositorio de su grupo, a partir del registro de auditoría de la organización |
| [`corregir_vanilla.py`](./corregir_vanilla.py) | Script que corrige los ejercicios de los Bloques 2 a 4 en el repositorio _vanilla_php_ de cada alumno, con los tests de [`ejercicios-vanilla/tests/`](../ejercicios-vanilla/tests/) |
| [`alumnos.example.csv`](./alumnos.example.csv) | Ejemplo de la relación entre usuarios de _GitHub_, alumnos y grupos, que usan los tres _scripts_ |

## Qué hace el flujo

En cada _pull request_ que se abre, se reabre o recibe nuevos _commits_:

1. Descarga el código del _pull request_ en una máquina limpia de _GitHub_.
2. Restaura `phpunit.xml` y `tests/TestCase.php` desde la rama base, para que el alumno no pueda cambiar cómo se ejecutan los tests.
3. Prepara la aplicación igual que en 5.1, con _SQLite_: `composer install`, `.env` a partir de `.env.example`, clave y migraciones. Desde el Bloque 6, `.env.example` documenta la conexión con _MariaDB_, que en _GitHub_ no hay: el flujo cambia en el `.env` la conexión a `sqlite` y quita las demás variables `DB_…`. Además, compila los estilos con `npm run build`.
4. Deduce del nombre de la rama **qué ejercicio** se corrige (tabla siguiente) y descarga del REA los **tests oficiales** de los _issues_: el de ese ejercicio y los de los _issues_ anteriores. Antes, borra las copias del alumno, que podrían estar modificadas.
5. Ejecuta el test del ejercicio (solo su `#[Group]`, si es un _sub-issue_), que es el que **cuenta para la nota**, y después los de los _issues_ anteriores, que deben **seguir pasando**. En los dos casos, con `--exclude-group=entorno`. Si falla cualquiera de ellos, la ejecución sale en rojo.
6. Guarda el resultado (dos JUnit XML y un `meta.json` con el repositorio, el número del _pull request_, el autor, la rama y el ejercicio) como **artefacto** de la ejecución, durante 90 días.
7. Muestra al alumno una tabla con los tests aprobados y fallidos de cada test, en la pestaña **Checks** de su _pull request_.

### De la rama al ejercicio

| Rama | Ejercicio | Qué se ejecuta para la nota |
|---|---|---|
| `RA5_2`, `RA5_3`, `RA5_4` | `RA5_2`, `RA5_3`, `RA5_4` | El test del _issue_ completo (`RA5_2_ConfiguracionTest`…) |
| `RA5_5` | `RA5_5_principal` | `RA5_5_RecursosTest --group=principal` (igual en `RA5_6` y `RA5_7`, con `RA5_6_ValidacionTest` y `RA5_7_UsuariosTest`) |
| `RA5_5_evidencias` | `RA5_5_evidencias` | `RA5_5_RecursosTest --group=evidencias` (igual con los otros tres recursos, y en `RA5_6_…` y `RA5_7_…`) |
| `RA5_6` desde el repositorio del grupo (integración, hacia `main`) | ninguno | El test completo del apartado, sin `--group`, y los de los _issues_ anteriores: comprueba que todo funciona junto, pero no cuenta para la nota |
| `RA5_8`, sin _issue_ | ninguno | Solo los tests de los _issues_ anteriores, con un aviso |
| `RA6_1`, `RA6_1_evidencias`… | `RA6_1_principal`, `RA6_1_evidencias`… | Igual que en 5.5, con `RA6_1_TablasTest`. Los _issues_ anteriores son todos los de los bloques anteriores y los del mismo bloque con un número menor |
| Cualquier otra | ninguno | Todos los tests, con un aviso: no cuentan para la nota |

Las ramas se reconocen desde `RA5_1` hasta `RA9_9`. Detrás del nombre se admite un sufijo con guion (`RA5_3-arreglo`, `RA5_5_evidencias-v2`). El _issue_ del 5.4 es el de 5.4.1 (la plantilla), en la rama `RA5_4`.

**La rama de integración.** En los _issues_ con _sub-issues_, el principal y los _sub-issues_ se fusionan en la rama `RA5_x` del repositorio del grupo, y esta llega a `main` en un último _pull request_. El flujo lo distingue porque su rama está en el propio repositorio del grupo, y no en un _fork_. Por eso el alumnado trabaja siempre en su _fork_: un _pull request_ desde una rama del repositorio del grupo no cuenta para la nota.

Los tests que conoce el flujo están en su variable `TESTS_EPORTFOLIO`. **Cuando se redacta el test de un _issue_ nuevo** (5.6, 5.7, 6.1…), hay que añadirlo a esa lista en [`correccion.yml`](./correccion.yml) y actualizar el flujo en los repositorios de los grupos (ver "Puesta en marcha"). Si el test tiene un `#[Group]` por _sub-issue_, el flujo los reconoce solo: basta con que cada rama lleve el nombre del grupo, como en 5.5.

### El grupo `entorno`

Algunas comprobaciones dependen de la máquina virtual de cada alumno, no del código que sube, y no se pueden hacer en _GitHub_. Llevan el atributo `#[Group('entorno')]` y el flujo las excluye. En los _issues_ del _ePortfolio_, de momento dos:

- en 5.2, `test_configuracion_regional_del_env`, porque `APP_LOCALE` y `APP_FAKER_LOCALE` del `.env` no se suben;
- en 6.1, `test_el_eportfolio_usa_mariadb_con_su_propio_usuario`, porque lee el `.env` y se conecta a la _MariaDB_ del alumno. Lleva también el grupo `principal`, para que `--group=principal` lo ejecute en su máquina.

El alumnado las sigue ejecutando en su máquina, y las revisa el compañero.

Si un ejercicio solo tiene comprobaciones del grupo `entorno`, su _pull request_ termina en verde con el aviso "Este ejercicio no tiene tests automáticos", y no aparece en los CSV. Si no se encuentra ningún test por otro motivo (por ejemplo, un error fatal de la aplicación), la ejecución sí falla.

### Seguridad

El flujo usa el evento `pull_request`, el que _GitHub_ recomienda para el código que llega desde un _fork_: el código del alumno se ejecuta con un _token_ de **solo lectura** (`permissions: contents: read`) y **sin acceso a los secretos** del repositorio. Además, los datos del _pull request_, como el nombre de la rama, solo se usan a través de variables de entorno, para que no se puedan inyectar órdenes. No añadas secretos a este flujo.

Con este evento, la versión de `correccion.yml` que se ejecuta es **la del propio _pull request_**: un alumno podría modificarla para aprobar sin pasar los tests. Por eso `recoger_notas.py` comprueba los ficheros de cada _pull request_ y marca en la columna `revisar` los que cambian algo de `.github/`. Su nota no es fiable hasta que lo revises.

En el _ePortfolio_ hay un riesgo más: el alumnado **fusiona** los _pull requests_ en el repositorio del grupo, así que un cambio en `.github/` que nadie detecte acabaría en `main` y se ejecutaría en todos los _pull requests_ siguientes. Por eso `recoger_notas.py` compara también el `correccion.yml` de la rama principal de cada repositorio con el de esta carpeta, y avisa si no coinciden. Para evitarlo del todo, puedes proteger `.github/` en cada repositorio: un fichero `.github/CODEOWNERS` con la línea `/.github/ @tu-usuario` y, en **Settings → Rules**, una regla para `main` que exija la revisión de los _code owners_.

> **¿Por qué no `pull_request_target`?** Ese evento ejecutaría siempre la versión del flujo de `main`, que el alumno no puede tocar. Pero `actions/checkout` ya se niega a descargar con él el código de un _fork_ (habría que activar `allow-unsafe-pr-checkout`), y _GitHub_ restringe ese evento en los repositorios públicos desde el 2 de diciembre de 2026.

## Puesta en marcha (en cada repositorio de grupo)

1. Crea en la rama `main` de cada repositorio de _ePortfolio_ el fichero `.github/workflows/correccion.yml`, con el contenido de [`correccion.yml`](./correccion.yml). Así llega a todos los _pull requests_, aunque el alumno hiciera su _fork_ antes de que existiera: _GitHub_ ejecuta el flujo sobre la combinación del _pull request_ con `main`. Con `gh`, desde esta carpeta, se suben los cinco a la vez:

    ```bash
    gh auth refresh -s workflow
    for n in 1 2 3 4 5; do
      gh api -X PUT "repos/2DAW-CarlosIII/eportfolio_g$n/contents/.github/workflows/correccion.yml" \
        -f message="Añade la corrección automática" -f content="$(base64 -w0 correccion.yml)"
    done
    ```

    El permiso `workflow` hace falta para crear o cambiar flujos de _GitHub Actions_. Para **actualizar** el fichero cuando ya existe, la API pide además su _hash_ actual: añade `-f sha="$(gh api repos/2DAW-CarlosIII/eportfolio_g$n/contents/.github/workflows/correccion.yml --jq .sha)"`. Cada integrante recibe el flujo en su _fork_ la próxima vez que actualice su `main` (`git pull upstream main`).

2. En **Settings → Actions → General** de cada repositorio:
    - comprueba que _Actions_ está activado y que se permiten las acciones que usa: `actions/checkout`, `actions/setup-node`, `actions/upload-artifact` y `shivammathur/setup-php`;
    - en **Approval for running fork pull request workflows from contributors**, elige **Require approval for first-time contributors who are new to GitHub**. Con la opción por defecto, tendrías que pulsar **Approve and run** en el primer _pull request_ de cada alumno que aún no tenga ninguno fusionado. Con la que se propone, solo en los de las cuentas de _GitHub_ recién creadas.
3. (Recomendado) Fija la versión de los tests: en **Settings → Secrets and variables → Actions → Variables** de la **organización**, crea la variable `REA_REF` con el _hash_ de un _commit_ del REA, y dale acceso a los repositorios de los grupos. Así la cambias una sola vez para los cinco. Si no existe, se usa `master`, y cualquier cambio en los tests del REA afectaría a las correcciones en curso.
4. Los _pull requests_ que ya estaban abiertos antes de añadir el flujo no se corrigen solos. Pide al alumno que suba un _commit_ nuevo, o ciérralo y vuelve a abrirlo.

**Los conflictos detienen el flujo.** Un _pull request_ con conflictos con `main` no ejecuta el flujo: _GitHub_ necesita poder combinarlo con la rama base. En el _ePortfolio_ es normal, porque `main` avanza cada vez que el grupo fusiona un _pull request_, y en los _sub-issues_ los conflictos son seguros (ver el _issue_ de 5.5). En cuanto el alumno los resuelve y sube su rama, el flujo se ejecuta.

## Recoger las notas

Necesitas _GitHub CLI_ (`gh`) en la máquina virtual, identificado con tu cuenta ([§12 de la preparación del entorno](../../00_instalacionEntorno.md#12-github-cli-gh)). Copia `alumnos.example.csv` como `alumnos.csv` y complétalo con el usuario de _GitHub_, el nombre y el grupo de cada alumno. `recoger_notas.py` no usa el grupo, pero `desempeno_github.py` sí. Después, con los cinco repositorios a la vez:

```bash
python3 recoger_notas.py --alumnos alumnos.csv 2DAW-CarlosIII/eportfolio_g{1..5}
```

(`{1..5}` lo expande _bash_ en los cinco nombres.) El script avisa de los repositorios cuyo `correccion.yml` de `main` no coincide con el de esta carpeta, y genera, en la carpeta desde la que lo ejecutas:

| Fichero | Contenido |
|---|---|
| `notas_detalle.csv` | Una fila por _pull request_ y clase de test: repositorio, ejercicio, tipo (`ejercicio`, el que cuenta; `anterior`; o `integracion`, el test completo de un _pull request_ de integración, que no es de nadie), tests, aprobados, fallidos, nota (0-10) y el nombre de los tests fallidos |
| `notas_resumen.csv` | Una fila por alumno, con su repositorio, una columna por ejercicio (`RA5_2`, `RA5_3`, `RA5_4`, `RA5_5_principal`, `RA5_5_evidencias`…) y la columna `revisar`, con los _pull requests_ que cambian `.github/` |

En el resumen, la nota de cada ejercicio es la de **su propio test** (o de su grupo, en un _sub-issue_) en el _pull request_ de ese ejercicio: aprobados ÷ tests × 10. Si un alumno abre varios _pull requests_ del mismo ejercicio, cuenta el último. Los tests de los _issues_ anteriores aparecen en el detalle, pero no cambian la nota.

En los ejercicios con trabajo repartido, cada alumno tiene nota en **su** _sub-issue_, y solo uno en el principal: la columna de cada recurso tiene una nota por grupo. La nota final del bloque se calcula en la hoja de cálculo, con los pesos que decidas (por ejemplo, las horas de cada apartado, o una sola nota por apartado con el _sub-issue_ de cada alumno).

Los artefactos caducan a los 90 días. Ejecuta el script al terminar cada apartado y guarda los CSV.

### Los resultados de _marcapersonalfp_

Los artefactos del flujo anterior (5.1 a 5.4, en `marcapersonalfp2627`) se leen igual: su ejercicio es el apartado de la rama (`RA5_2`, `RA5_3`…), y en el detalle los tests de los apartados anteriores salen como `anterior`. Recógelos **antes de que caduquen**, por ejemplo junto con los de los grupos:

```bash
python3 recoger_notas.py --alumnos alumnos.csv 2DAW-CarlosIII/marcapersonalfp2627 2DAW-CarlosIII/eportfolio_g{1..5}
```

El aviso de que su `correccion.yml` no coincide con el de esta carpeta es normal: es la versión anterior del flujo. Como el alumnado ya no abre _pull requests_ en ese repositorio, puedes dejarlo o borrarlo: borrarlo no elimina los artefactos que ya existen.

### Los _pull requests_, después de corregirlos

En el _ePortfolio_, **el grupo decide qué se fusiona**: de cada _issue_ fusiona un _pull request_ y cierra los demás (en los _sub-issues_, se fusionan todos). Ni fusionar ni cerrar un _pull request_ borra su artefacto, así que el script lo sigue encontrando. Antes de recoger las notas, comprueba que la ejecución del último _commit_ de cada _pull request_ ha terminado (una marca verde o roja junto a él).

## Medir el desempeño de cada alumno

Los tests dicen si el código de un _pull request_ cumple el _issue_. No dicen quién ha trabajado en el grupo. [`desempeno_github.py`](./desempeno_github.py) lo estima a partir del **registro de auditoría** de la organización: los _pull requests_ que cada alumno crea, revisa e integra, sus comentarios de revisión y sus _pushes_.

### Ejecutarlo

1. Exporta el registro, en formato JSON, desde `https://github.com/organizations/2DAW-CarlosIII/settings/audit-log`. Hace falta ser propietario de la organización.
2. Usa el mismo `alumnos.csv` que con `recoger_notas.py`, con la columna `grupo` rellena, y el `notas_detalle.csv` que genera ese _script_. Sin él, la nota es solo de actividad.
3. Ejecuta el _script_ desde esta carpeta:

    ```bash
    python3 desempeno_github.py export-audit-log.json \
        --estudiantes alumnos.csv \
        --planificacion ../planificacion/planificacion.toml \
        --tests notas_detalle.csv \
        --exclude tu-usuario-de-github
    ```

Necesita Python 3.11 o posterior y `matplotlib` (`pip install matplotlib`). Toma las tareas y sus fechas de `planificacion.toml`, con las funciones de `planificar_eportfolio.py`, así que coinciden con las de los proyectos de _GitHub_.

### Cómo puntúa

1. **Puntos.** Cada evento suma puntos a quien lo hace: crear un _pull request_ (3), que se integre uno suyo (3), una revisión (2), un comentario de revisión (1), un _merge_ (1), un _push_ (0,5)… Los puntos se cambian con `--pesos-eventos`.
2. **La tarea.** Cada _pull request_ se asigna a una tarea por su **contenido** antes que por su fecha. Se busca el código `RAx_y` (sin distinguir mayúsculas: `RA5_7`, `ra5-7`, `Ra5 7`), por este orden:
    1. en la asignación manual de `--tareas-prs`;
    2. en su **rama**, según el `notas_detalle.csv` de `--tests`;
    3. en su **título**;
    4. en su rama según _GitHub_, que el _script_ consulta con `gh` y guarda en `cache_ramas.json` (`--sin-api` lo evita).

    Si no aparece en ninguno, se usa la **fecha** de creación del _pull request_. El día en que acaba una tarea y empieza la siguiente cuenta para la que acaba. La columna `tarea_segun` de `eventos_atribuidos.csv` dice cómo se asignó cada acción, y el _script_ avisa de cuántos _pull requests_ se han asignado por fecha.
3. **La nota de actividad** de una tarea es la parte de los puntos del grupo que ha hecho el alumno, multiplicada por el número de miembros: quien aporta su parte proporcional, o más, saca un 10.
4. **Las notas de los tests.** Con `--tests`, la nota de cada tarea combina las dos: `--peso-tests` (0,6 por defecto) para los tests y el resto para la actividad.
5. **El retraso.** Las acciones posteriores a la fecha límite de su tarea están fuera de plazo; las del mismo día de la fecha límite, no. A la nota de la tarea se le resta hasta un 10 % (`--penalizacion-retraso`), en proporción a la parte de los puntos del alumno que llegó tarde: si llega tarde la mitad, un 5 %.
6. **La nota final** es la media de las tareas, ponderada por sus horas. Solo cuentan:
    - las tareas en las que algún alumno tiene actividad: las que se hicieron en otro repositorio (5.1 a 5.4, en _marcapersonalfp_) no dan un 0 a todos;
    - las tareas cuya fecha límite ha llegado en la fecha de corte (`--to` o, si no se indica, el día en que se ejecuta). Una tarea que acaba de empezar pesaría por todas sus horas con muy poca actividad. El _script_ avisa de las que deja fuera; con `--incluir-en-curso` se evalúan también.

Para que la asignación sea fiable, pasa siempre `--tests notas_detalle.csv`, aunque no quieras usar los tests en la nota (`--peso-tests 0`): así cada _pull request_ va a la tarea de su rama, que es la que exige el flujo de corrección.

Es una estimación, no una calificación automática: revisa `eventos_atribuidos.csv` antes de usarla.

### Opciones

| Opción | Para qué |
|---|---|
| `--tests notas_detalle.csv` | Las notas de los tests de cada _pull request_: el `notas_detalle.csv` de `recoger_notas.py`, tal cual. De cada _pull request_ cuenta su propio test (`tipo` igual a `ejercicio`) y, si se corrigió varias veces, la corrección más reciente. También admite un CSV propio con las columnas `pull_request_url` (o `repo` y `numero`) y `nota` |
| `--peso-tests 0.6` | El peso de los tests en la nota de cada tarea, entre 0 y 1 |
| `--from` y `--to` | El periodo, en formato `AAAA-MM-DD`, por ejemplo una evaluación. `--to` es también la fecha de corte para decidir qué tareas han terminado |
| `--tareas-prs tareas_prs.csv` | La tarea de los _pull requests_ que no se asignan bien solos: columnas `pull_request_url` (o `repo` y `numero`) y `tarea` (`5.7`, `5.4.1`, `RA5_7`, `7` o `Bloque 7`). Tiene prioridad sobre todo lo demás |
| `--sin-api` | No pregunta a _GitHub_ la rama de los _pull requests_ sin código en el título |
| `--penalizacion-retraso 0.10` | La parte de la nota de una tarea que se resta si todo lo del alumno llega tarde (0 para no penalizar) |
| `--incluir-en-curso` | Evalúa también las tareas cuya fecha límite aún no ha llegado |
| `--exclude` | Las cuentas que no se cuentan, como la del profesorado (separadas por comas o repitiendo la opción) |
| `--commits` | Cuenta también los _commits_ de cada _pull request_, consultando la API de _GitHub_ con el _token_ de `gh auth token` o de `--token` |
| `--pesos-eventos pesos.toml` | Otros puntos por tipo de evento (por ejemplo, `revision = 3`) |
| `--escalar` | Añade las notas **escaladas**: cada nota (actividad, tests y final) se multiplica para que la más alta de la clase sea un 10. Con `--escalar grupo`, la más alta de cada grupo. Como la nota de actividad ya tiene un máximo de 10, solo cambia algo si nadie lo alcanza |
| `--planificador` | La ruta de `planificar_eportfolio.py`, si no está junto a `planificacion.toml` |
| `--repos` | La expresión regular de los repositorios de grupo. Si cambian sus nombres, se cambia aquí |
| `--salida carpeta` | Dónde se guardan los resultados (por defecto, `informe_desempeno/`) |
| `--csv-sep` | `;` con coma decimal, para _Excel_ en español (por defecto), o `,` |

### Resultados

| Fichero | Contenido |
|---|---|
| `desempeno_estudiantes.csv` | Una fila por alumno: cuántos eventos de cada tipo, su parte del grupo, la nota de cada tarea y la final y, con `--escalar`, las notas escaladas |
| `desempeno_por_tarea.csv` | Una fila por alumno y tarea, con sus puntos, los del grupo, los puntos fuera de plazo, el porcentaje que se resta y sus notas |
| `eventos_atribuidos.csv` | Cada evento contado: a quién, qué tarea, cómo se asignó (`tarea_segun`: `manual`, `rama`, `título` o `fecha`), si está fuera de plazo y cuántos puntos. Sirve para revisar la nota |
| `informe.html` | El informe, en un único fichero: notas, aportaciones por tipo, notas por tarea y actividad diaria de cada grupo |

El registro exportado y los resultados contienen datos personales: guárdalos fuera del repositorio.

La lista completa de opciones, con sus valores por defecto, está al principio del _script_ y en `python3 desempeno_github.py --help`.

## Corregir los ejercicios de _vanilla_php_

En los Bloques 2 a 4, cada alumno resuelve los ejercicios de PHP sin _framework_ en un repositorio propio, `https://github.com/<usuario>/vanilla_php`, con una carpeta `tests/` que debería ser una copia de [`ejercicios-vanilla/tests/`](../ejercicios-vanilla/tests/) (ver [§11 de la preparación del entorno](../../00_instalacionEntorno.md#11-proyecto-vanilla_php-y-phpunit-bloques-2-a-4)). [`corregir_vanilla.py`](./corregir_vanilla.py) los corrige todos a la vez, con los mismos tests y el mismo entorno de _Laradock_ que en clase.

Aquí no hay _GitHub Actions_: los tests hacen peticiones HTTP a `http://nginx/`, así que necesitan el entorno de _Docker_ (`nginx`, `php-fpm` y `workspace`), y la corrección tiene que respetar una fecha de entrega.

### Ejecutarlo

Desde la máquina virtual del docente, con _Laradock_ en `~/Documentos/laravel/laradock`, `gh` identificado ([§12](../../00_instalacionEntorno.md#12-github-cli-gh)) y Python 3.11 o posterior con `matplotlib`:

1. Levanta los contenedores: `docker compose up -d nginx php-fpm workspace`, desde la carpeta de _Laradock_.
2. Usa el mismo `alumnos.csv` que con los otros _scripts_ (el grupo no se usa). Si un alumno tiene el repositorio con un nombre que el _script_ no encuentra, añade una columna `repo` con ese nombre.
3. Prueba primero con un alumno y, si todo va bien, con todos:

    ```bash
    python3 corregir_vanilla.py --estudiantes alumnos.csv --plazo 2026-11-03 --solo usuario-de-un-alumno
    python3 corregir_vanilla.py --estudiantes alumnos.csv --plazo 2026-11-03 --exclude tu-usuario-de-github
    ```

`--plazo` es el **primer día fuera de plazo**: cuenta lo confirmado antes de las 00:00 de ese día, hora de Madrid. Cámbialo cada curso.

### Qué hace

Con cada alumno de `alumnos.csv`:

1. **Busca su repositorio.** Si tiene uno llamado `vanilla_php`, ese. Si no, el que tenga «vanilla» en el nombre (sin distinguir mayúsculas) y se creara entre el 1 de septiembre y el 31 de octubre del curso; si hay varios, el que se actualizó por última vez, y lo indica en `observaciones`. Lo clona, o lo actualiza, en `~/Documentos/laravel/correccion_vanilla/repos/`.
2. **Toma dos versiones**: la del último _commit_ anterior al plazo y la última.
3. **Prepara cada versión** en `correccion_vanilla/alumnos/<usuario>/`: sustituye su carpeta `tests/` por la del REA, sin RA4_3 (Xdebug depende de la máquina del alumno, no de su código), y anota en `tests_modificados` los tests que el alumno había cambiado.
4. **Ejecuta PHPUnit** en el contenedor `workspace`, después de cambiar el `root` de `laradock/nginx/sites/default.conf` para que `http://nginx/` sirva el `public/` de ese alumno. Al terminar, o si lo interrumpes con Ctrl+C, deja `default.conf` como estaba. Si un error fatal detiene PHPUnit, repite por separado los ejercicios que faltan. La primera vez instala PHPUnit 11 en `correccion_vanilla/_phpunit/` con el _Composer_ del contenedor.

**Seguridad.** El código del alumnado se ejecuta dentro de los contenedores, que tienen montada toda la carpeta `~/Documentos/laravel`. Haz la corrección en una máquina virtual que no guarde nada importante.

### Cómo puntúa

1. **Cada ejercicio**: tests superados ÷ tests del ejercicio × 10, con su mejor versión.
2. **Cada RA** (RA2, RA3 y RA4): la media de sus ejercicios.
3. **El retraso solo cuenta en RA4** (`--plazo-en`). A la nota de RA4 se le resta 1 punto (`--penalizacion`) por cada semana o fracción de retraso del ejercicio que más se retrasó, contado desde el último _commit_ que cambió sus ficheros. Si la media de lo entregado en plazo es mayor, cuenta esa. En RA2 y RA3 cuenta la última versión, sin penalización.
4. **La media final**: la de los RA, cada uno con el peso de su número de ejercicios.

Las fechas son las de los _commits_, que pone el equipo de cada alumno.

### Opciones

| Opción | Para qué |
|---|---|
| `--estudiantes alumnos.csv` | La relación de alumnos: `usuario_github`, `alumno` y, opcionalmente, `repo`. Obligatoria |
| `--plazo AAAA-MM-DD` | El primer día fuera de plazo. Obligatoria |
| `--plazo-en RA4` | Los RA con plazo y penalización (por defecto, RA4); se puede repetir |
| `--penalizacion 1` | Los puntos que se restan a la nota del RA por semana o fracción de retraso |
| `--excluir RA3_7` | Un ejercicio que no se corrige, además de RA4_3; se puede repetir |
| `--reubicar` | Si un fichero que buscan los tests está en una subcarpeta (`public/RA2/RA2_holaMundo.php`), lo copia a `public/` o `src/` antes de ejecutarlos. Sin esta opción, esos ficheros no cuentan, pero se indican en `observaciones` |
| `--solo` y `--exclude` | Los usuarios que se corrigen, o los que no (separados por comas o repitiendo la opción) |
| `--nombre-repo`, `--creado-desde` y `--creado-hasta` | Cómo se busca el repositorio: lo que debe contener su nombre (`vanilla`) y entre qué fechas se creó (1 de septiembre y 31 de octubre del curso) |
| `--tests-rea` | Otra carpeta de tests. Por defecto, [`ejercicios-vanilla/tests/`](../ejercicios-vanilla/tests/) de este repositorio |
| `--laradock` y `--trabajo` | La carpeta de _Laradock_ (`~/Documentos/laravel/laradock`) y la subcarpeta de trabajo (`correccion_vanilla`) |
| `--tiempo 300` | Los segundos máximos de cada ejecución de PHPUnit |
| `--salida carpeta` | Dónde se guardan los resultados (por defecto, `informe_vanilla/`) |
| `--csv-sep` | `;` con coma decimal, para _Excel_ en español (por defecto), o `,` |

La lista completa, con sus valores por defecto, está al principio del _script_ y en `python3 corregir_vanilla.py --help`.

### Resultados

| Fichero | Contenido |
|---|---|
| `correccion_vanilla.csv` | Una fila por alumno: su repositorio, los _commits_ evaluados, la nota de cada ejercicio, las semanas de retraso de RA4, la nota de cada RA y la media, los tests que había cambiado y las observaciones |
| `correccion_vanilla_detalle.csv` | Una fila por alumno y ejercicio: tests superados en plazo y en la última versión, fecha del último cambio, semanas de retraso, nota y nombre de los tests que fallan |
| `informe_vanilla.html` | El informe, en un único fichero: notas de cada RA, mapa de notas por ejercicio, alumnos que superan cada ejercicio y tablas |

Para comprobar un resultado, ejecuta los tests a mano en el repositorio del alumno (`docker compose exec --workdir /var/www/vanilla_php workspace vendor/bin/phpunit`) y compara: el _script_ usa lo que hay en _GitHub_, no los cambios sin confirmar, y los tests del REA, no los del alumno.

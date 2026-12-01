# Plan de integración normativa ↔ práctica guiada (REA 0613) · v3

**Objetivo:** alinear los Resultados de Aprendizaje (RA) y criterios de evaluación (CE) del módulo *Desarrollo web en entorno servidor* con la práctica guiada del REA *marcapersonalFP*, reflejando la secuencia lógica de los RA e integrando los fundamentos de PHP (RA2–RA4) dentro de la propia práctica.

> **Cambios respecto a la v2:** el antiguo Bloque 4 (RA4 + RA5, 36 h) se divide en dos bloques, uno por RA, de modo que el **Bloque _n_ corresponde siempre al RA _n_** (9 bloques, con el Bloque 1 fuera del REA); se reajustan las horas (Bloque 2: 12 → 8 h; Bloque 5: 26 → 34 h; Acceso a datos: 28 → 24 h); se pasa a **Laravel 13**; y se actualiza el flujo de contribución (§6).

## Datos confirmados

- **Repo REA (docs):** personal `github.com/albsierra/marcapersonalFP_REA` (`origin`) y global `github.com/2DAW-CarlosIII/marcapersonalFP_REA` (`upstream`, el que usa el alumnado). Mismos SHAs en ambos (ver §6).
- **Repo de código Laravel:** uno por curso, creado por el profesor en la organización y *forkeado* por el alumnado (flujo descrito en [5.1. Instalación de _Laravel_ y desarrollo colaborativo](./RA5_1_instalacion.md)). Curso 2026/27: `github.com/2DAW-CarlosIII/marcapersonalfp2627` — Laravel **13**, PHP **8.4** (composer `^8.3`), Breeze **2.4** (pila _Blade_), Sanctum **4.3**. Referencia del curso anterior: `marcapersonalfp2526` (Laravel 12, Breeze 2.3, Sanctum 4).
- **Modelos:** los definidos en `materiales/swagger/marcapersonalFP_api.yaml` (`Ciclo`, `Curriculo`, `FamiliaProfesional`, `Proyecto`, `User`, `Reconocimiento`, `Actividad`, `Competencia`, `Empresa`, `Idioma`…), según los vaya necesitando cada bloque.
- **Decisión aceptada:** RA4 en **PHP nativo** (sesiones/cookies/login), en su propio bloque, + **refuerzo en Laravel** (Bloque 5).
- **Carga lectiva Murcia:** ~**150 h**; ver la distribución adaptada de §1.
- **Ejecución:** en **Claude Code**, sobre el repo, fichero a fichero (§6).
- **Fuera de alcance — Bloque 1 (RA1, Selección de arquitecturas y herramientas):** se imparte con recursos externos vivos y no se desarrolla como contenido del REA. Recursos usados: [Stack Overflow Survey](https://survey.stackoverflow.co/), [índice TIOBE](https://www.tiobe.com/tiobe-index/), [índice PYPL](https://pypl.github.io/PYPL.html), [StackShare](https://stackshare.io), [CNCF Landscape](https://landscape.cncf.io/).

---

## 1. Distribución horaria: oficial (Murcia) y adaptada al REA

La distribución oficial de Murcia tiene 8 bloques y agrupa RA4 y RA5 en su bloque 4. El REA usa 9 bloques, **uno por RA**:

| Bloque REA | Título | RA | Horas | Bloque oficial (h) |
|-----------:|--------|----|------:|--------------------|
| 1 | Selección de arquitecturas y herramientas *(fuera del REA: recursos externos)* | RA1 | 8 | 1 (8) |
| 2 | Inserción de código en páginas web | RA2 | 8 | 2 (12) |
| 3 | Programación basada en lenguajes de marcas con código embebido | RA3 | 24 | 3 (24) |
| 4 | Desarrollo de aplicaciones web utilizando código embebido | RA4 | 10 | 4 (36), junto con RA5 |
| 5 | Generación dinámica de páginas web: introducción a Laravel | RA5 | 34 | 4 (36), junto con RA4 |
| 6 | Acceso a almacenes de datos | RA6 | 24 | 5 (28) |
| 7 | Servicios web reutilizables | RA7 | 28 | 6 (28) |
| 8 | Aplicaciones web dinámicas | RA8 | 6 | 7 (6) |
| 9 | Aplicaciones web híbridas | RA9 | 6 | 8 (6) |
| | **Total** | | **148** | **148** |

**Reajuste de horas:** el alumnado llega con conocimientos previos de programación, así que el Bloque 2 baja de 12 a 8 h; esas 4 h pasaron al de acceso a datos, que asume los modelos _Eloquent_ (ver §2), y lo dejaron en 32 h. Ya durante la impartición del Bloque 5, este sube de 26 a 34 h, y el de acceso a datos baja otras 8 h, a 24. El Bloque 6 se reestructura para planificarse sobre **20 h**, con menos ejercicios, y deja 4 h de margen.

**Cómo se gana tiempo (curso 2026/27, desde 5.5):** el docente va generando en _marcapersonalfp_ (`marcapersonalfp2627`) las soluciones de los ejercicios de cada bloque, y el alumnado hace sus ejercicios solo en el repositorio de _ePortfolio_ de su grupo, con los _issues_ de §6. Así no repite cada ejercicio dos veces, en el hilo guiado y en su _ePortfolio_. La corrección automática pasa a los _pull requests_ de los repositorios de _ePortfolio_ (§6).

**Lectura clave:** los bloques 2, 3 y 4 (≈ **42 h**, casi un tercio del módulo) son **programación embebida / PHP plano**. El REA original apenas los cubría: ahí está el grueso del trabajo nuevo.

---

## 2. Tensión secuencia-RA ↔ lógica Laravel (resuelta en la v3)

La normativa pone RA4 (estado/autenticación) antes de RA5 (separación lógica/presentación, frameworks). En Laravel lo natural es enseñar el MVC primero. La distribución oficial lo resolvía fundiendo RA4 y RA5 en un único bloque de 36 h. La v3 los **separa**:

- **Bloque 4 (RA4)**, en PHP plano: *cookies*, sesiones, *login* básico y depuración con Xdebug. Cierra _marcapersonalFP v0_ (`vanilla_php`): el alta de 3.8 conserva lo dado de alta en la sesión y redirige con un mensaje (patrón POST/Redirect/GET), y aparece un área privada con *login*.
- **Bloque 5 (RA5)**, con Laravel: empieza por las ventajas de separar lógica y presentación (RA5 a), justo después de haber sufrido una _v0_ que las mezcla; las sesiones, el *middleware* `auth` y _Breeze_ refuerzan RA4 dentro del framework (RA5 f: "mantenimiento de estado y separación de la lógica de negocio").

Motivos: la evaluación en FP es por RA (cada bloque tiene su cierre y sus instrumentos); se respeta el orden normativo; y el nombre de los ficheros (`RAn_x_…`) coincide con el número de bloque en todo el REA.

**Decisiones de diseño del Bloque 5 (Laravel):**

- **Sin base de datos propia hasta el Bloque 6.** El proyecto usa la base _SQLite_ que _Laravel_ crea por defecto; _MariaDB_ se configura al empezar el Bloque 6.
- **_Breeze_ (pila _Blade_) como caja negra:** se instala y se explica qué automatiza frente al *login* nativo del Bloque 4. Lo que exige migraciones o *seeders* (campos propios de `users`, usuarios de prueba) pasa al Bloque 6. Se prefieren a los nuevos *starter kits* de _Laravel_ porque estos solo se eligen al crear el proyecto, se apoyan en _Fortify_ (lógica dentro de `vendor`) y sustituyen _Blade_ por _Inertia_/_TypeScript_ o _Livewire_; además, los capítulos de API (Bloque 7) y _React-Admin_ (Bloque 8) dependen de _Breeze_.
- **Hilo `Curriculo` + patrón repositorio:** las clases de `vanilla_php/src/` pasan a `app/` con espacio de nombres (autoload de _Composer_); los datos se sirven a través de un repositorio con una implementación sobre array en el Bloque 5, sustituida por una implementación _Eloquent_ en el Bloque 6 sin tocar los controladores. `Proyecto` sigue siendo el ejemplo guiado de los ejercicios (array en el controlador → BD en el Bloque 6 → _React-Admin_).
- **Proyecto `~/Documentos/laravel/marcapersonalfp`**, servido en `http://marcapersonalfp.test`; el sitio por defecto de _nginx_ sigue sirviendo `vanilla_php`.

---

## 3. Estructura del REA reorganizada (mapeo a los 9 bloques)

| Bloque (RA · h) | Contenido del REA | Procedencia |
|---|---|---|
| **1 · RA1 · 8h** | *Fuera del REA.* Se imparte con recursos externos (Stack Overflow Survey, TIOBE, PYPL, StackShare, CNCF Landscape). El REA solo mantiene la instalación del entorno como prerrequisito | — |
| **2 · RA2 · 8h** | PHP embebido en HTML; etiquetas `<?php ?>`; tipos y conversiones; variables/constantes; operadores; ámbitos | **Nuevo** |
| **3 · RA3 · 24h** | Decisión, bucles, arrays/tipos compuestos, funciones; **POO en PHP**; formularios y procesamiento (`$_GET`/`$_POST`), validación; comentarios | **Nuevo** |
| **4 · RA4 · 10h** | Mantenimiento del estado (*cookies*, sesiones), autenticación nativa (*login*/*logout*, `password_hash`), depuración con Xdebug; proyecto: área privada de _v0_ | **Nuevo** |
| **5 · RA5 · 34h** | *Laravel:* instalación, rutas, Artisan, vistas/Blade/layout, controladores, middleware, redirecciones, formularios/datos de entrada/validación, **Breeze** (control de usuarios); separación lógica/presentación (MVC), **POO y patrones** (Singleton, repositorio, DAO) | Actuales cap. 2, 3 y 5 + patrones **nuevo** |
| **6 · RA6 · 24h** | Configuración BD (MariaDB), migraciones, Schema Builder, **Eloquent/ORM**, seeding, Query Builder, relaciones (1:1, 1:N, N:M), transacciones y **bloqueos** | Actuales cap. 4 y 8 (+ bloqueos) |
| **7 · RA7 · 28h** | API y REST, esqueleto de la API, controladores de recursos, autenticación de API (tokens/sesiones), autorización (gates/policies/roles), manejo de ficheros en la API, **documentación OpenAPI/Swagger** | Actuales cap. 6 (REST), 7, 9, 10, 11 |
| **8 · RA8 · 6h** | React-Admin / Inertia, validación de formularios, **internacionalización (i18n)**, **TDD** | React-Admin del actual cap. 6 (+ i18n, TDD) |
| **9 · RA9 · 6h** | Consumo de APIs externas, reutilización, repositorios a medida, correo, **introducción a Big Data / inteligencia de negocios** | Actuales cap. 12 y 13 (+ Big Data/BI) |

Hilo conductor: **marcapersonalFP v0 en PHP plano (bloques 2–4) → reconstrucción con Laravel (bloque 5+)**, con la frase puente "esto que hicimos a mano, el framework lo automatiza así".

---

## 4. Trazabilidad criterio a criterio (bloques nuevos y huecos)

**Bloque 1 — RA1 (arquitecturas).** *Fuera del alcance del REA:* se evalúa con actividades sobre recursos externos vivos (Stack Overflow Survey, TIOBE, PYPL, StackShare, CNCF Landscape), difícilmente igualables por contenido estático. No se desarrolla en el repositorio.

**Bloque 2 — RA2 (inserción de código).**

| CE | Contenido |
|----|-----------|
| a, b, c | PHP embebido, tecnologías asociadas (PHP; mención ASP/JSP/Python), etiquetas `<?php ?>` |
| d, e, f | Sintaxis, sentencias simples y efectos, directivas (`echo`/`print`) |
| g | Tipos, variables/constantes, operadores |
| h | Ámbitos de las variables |

**Bloque 3 — RA3 (programación embebida).**

| CE | Contenido |
|----|-----------|
| a | Tomas de decisión |
| b | Bucles |
| c | Arrays y tipos compuestos |
| d | Funciones (+ **POO** exigida por el contenido c del currículo) |
| e, f | Formularios y recuperación/procesamiento de datos |
| g | Comentarios |

**Bloque 4 — RA4 (aplicaciones web con código embebido).**

| CE | Contenido |
|----|-----------|
| a | Mecanismos para mantener información de un cliente concreto (*cookies*, sesiones) y sus ventajas |
| b | Mantenimiento del estado con `$_SESSION` |
| c | Almacenamiento y recuperación de información en el cliente (*cookies*) |
| d, e | Mecanismos de autenticación; *login* nativo (`password_hash`/`password_verify`, `session_regenerate_id`) |
| f | Herramientas de depuración (Xdebug) y prueba (PHPUnit) |

**Bloque 5 — RA5 (separación lógica/presentación).** Separación lógica (a, b), controles/vistas dinámicas (c, d), configuración (e), estado + lógica (f: sesiones, *middleware* `auth`, Breeze), **POO y patrones (g)**, prueba y documentación (h).

**Huecos a rellenar (marcados en la matriz v1):** POO/patrones (RA5 g), **bloqueos** de BD (RA6), **i18n** y **TDD** (RA8), **Big Data/BI** (RA9), y documentación OpenAPI explícita (RA7).

---

## 5. Plan de Pull Requests

*(El bloque 1 / RA1 queda fuera: no genera PR.)*

1. **PR 0** — Este plan + `README` de la nueva estructura de bloques (sin mover aún contenido). *Base de acuerdo.* ✅
2. **PR 1** — Bloque 2 (RA2): fundamentos de PHP embebido. marcapersonalFP v0 (listado). ✅
3. **PR 2** — Bloque 3 (RA3): estructuras, POO y formularios en PHP. v0 (alta + validación). ✅
4. **PR 3** — Bloques 4 y 5: RA4 nativo (cierre de _v0_) + reescritura de los capítulos Laravel (rutas/controladores/vistas/Breeze) + POO/patrones.
5. **PR 4** — Bloques 6 y 7: reubicación de BD/relaciones y API/servicios a la nueva numeración + modelos Eloquent + bloqueos + doc OpenAPI.
6. **PR 5** — Bloques 8 y 9: React-Admin, i18n, TDD, APIs externas, Big Data/BI.

Cada PR es revisable y reversible por separado. Los alumnos usan la rama estable; el trabajo vive en ramas de *feature*.

---

## 6. Flujo de trabajo

- **Ramas** en el repo personal (`PR1`, `PR2`, `PR3`…), creadas desde `master`. Historia lineal, sin *merge commits*: la integración se hace con *fast-forward* desde una máquina con permiso de escritura en los dos repos, empujando los mismos SHAs a `origin/master` y `upstream/master`. Nunca "Rebase and merge" ni "Squash" en GitHub, ni *rebase* de ramas ya publicadas.
- **Fichero a fichero:** se redacta cada apartado (`.md` + test + presentación _RevealJS_ + enlace en el README), se revisa, y solo entonces se hace **un commit por apartado** con todo junto. Si el apartado reescribe un capítulo antiguo, lo precede un commit que **solo renombra** ese capítulo con `git mv` (y retira con `git rm` los que se fusionan en él), sin cambiar su contenido: tras una reescritura completa, _git_ ya no reconoce el renombrado, y así `git log --follow` conserva su historial.
- **Bloque 5 en dos pasadas:** desde 5.4, cada apartado se publica primero con el `.md`, el test y su línea del README. Su presentación y sus diagramas SVG (animados en la presentación, estáticos en el `.md`) se hacen después, en otra conversación y en un commit aparte. Los puntos donde irá cada diagrama quedan marcados en el `.md` con un comentario `<!-- DIAGRAMA: … -->`, y la línea "Presentación de apoyo" se añade junto con la presentación.
- **Código _Blade_ y GitHub Pages:** el REA se publica con _Jekyll_, que trata las dobles llaves y las etiquetas de llave y porcentaje como código _Liquid_: las primeras salen vacías y las segundas pueden romper la publicación. Un `.md` que muestre código _Blade_ envuelve todo su contenido, desde justo debajo del título hasta el final, en las etiquetas `raw` y `endraw` de _Liquid_, cada una dentro de un comentario HTML (ver el principio y el final de [5.4](./RA5_4_vistas.md)). En GitHub son comentarios invisibles; en Pages, el código sale tal cual.
- **Tests:** reales y enlazados (nunca embebidos), uno por fichero de contenido, con el comando de ese fichero en cada `.md` y el comando agregado del bloque en el último. Bloques 2–4: `materiales/ejercicios-vanilla/tests/`, con `vendor/bin/phpunit`; desde el Bloque 5: `materiales/ejercicios-laravel/tests/Feature/`, con `php artisan test --filter=…`. La cifra de aserciones documentada se verifica siempre con una ejecución real.
- **Corrección automática:** el flujo de _GitHub Actions_ de [`materiales/correccion/`](./materiales/correccion/README.md) ejecuta los tests oficiales del REA en cada _pull request_. Hasta 5.4 se aplicó a _marcapersonalfp_, con los tests de los apartados (`ejercicios-laravel/tests/Feature/`); desde 5.5 se aplica a los **repositorios de _ePortfolio_** de los grupos, con los tests de sus _issues_ (`ejercicios-laravel/issues/`). Las comprobaciones que dependen de la máquina virtual de cada alumno (remotos de _git_, `.env`, _nginx_…) llevan `#[Group('entorno')]`, y el flujo las excluye: todo test nuevo debe marcar así las suyas. El flujo solo conoce los tests que figuran en su lista `TESTS_EPORTFOLIO`: cada test nuevo de un _issue_ hay que añadirlo a ella.
- **_Issues_ del _ePortfolio_:** además de _marcapersonalfp_, el hilo guiado, cada grupo desarrolla su propio _ePortfolio_ (_Laravel_ 13 en la carpeta `eportfolio`, servido en `http://eportfolio.test`, con un repositorio por grupo del que cada integrante tiene un _fork_). Sus entidades son las del [diagrama entidad-relación](https://github.com/2DAW-CarlosIII/ePortfolio/blob/master/docs/eportfolio_er_diagram.mermaid) del _ePortfolio_ de producción, y sus datos de ejemplo, los de sus _seeders_. Cada apartado que se aplica al _ePortfolio_ tiene un _issue_ en [`materiales/ejercicios-laravel/issues/`](./materiales/ejercicios-laravel/issues/):
    - **Ficheros:** `RA5_x_tema.md` y su test `RA5_x_TemaTest.php`, con un nombre distinto del test del apartado para no confundirlos.
    - **Formato:** título, protección de _Liquid_, enlace absoluto al apartado, "Cómo organizaros", "Tareas" (requisitos, sin código: se remite al apartado), "Comprobación automática" (el `curl` del test desde `master` y su `php artisan test --filter=…`) y "Revisión por un compañero". Es una aplicación, no una copia: sin las preguntas de investigación del apartado.
    - **Flujo:** cada integrante resuelve el _issue_ en su rama `RA5_x` (en los _sub-issues_, `RA5_x_recurso`), un compañero revisa el _pull request_ ejecutando el test en local, el grupo fusiona uno y cierra el resto. Desde 5.5, el flujo de corrección automática corre además en cada _pull request_ y guarda su nota; el nombre de la rama le dice qué test, y qué `#[Group]`, corresponde.
    - **Trabajo repartido** (desde 5.5): un único documento con el _issue_ principal y los _sub-issues_, cada uno desde su encabezado `## Issue …` hasta el siguiente, para que el profesorado los copie en el repositorio del grupo. Un solo test, con un `#[Group]` por _issue_ (`--group=…`). Todo se reúne en una **rama de integración** `RA5_x` del repositorio del grupo, que crea a partir de `main` quien empieza el principal. El principal se fusiona primero en ella, y después todos los _sub-issues_, cuyas ramas salen de ella (`git switch --no-track -c RA5_x_recurso upstream/RA5_x`). Cada integrante resuelve los conflictos de su rama. Al final, un _pull request_ de `RA5_x` a `main` ejecuta el test completo del apartado, que no cuenta para la nota. Desde 5.7 en el curso 2026/27; en 5.5 y 5.6, el principal y los _sub-issues_ se fusionaron directamente en `main`.
    - **Datos hasta el Bloque 6:** arrays en una propiedad del controlador, copiados de los _seeders_ del _ePortfolio_; el `id` es la posición en el array, desde 0, y las claves ajenas se muestran como código (`codigo_familia`, `codigo_ciclo`).
    - **Planificación:** el _script_ de [`materiales/planificacion/`](./materiales/planificacion/README.md) crea, en cada repositorio de grupo, los _issues_ a partir de estos `.md` (con sus _sub-issues_ enlazados) y un proyecto de _GitHub_ con la fecha de planteamiento y la fecha límite de cada uno, calculadas sobre el calendario y las horas de [`planificacion.toml`](./materiales/planificacion/planificacion.toml). Todo se genera primero en `marcapersonalfp2627`, cuyo proyecto sirve de plantilla a los de los grupos. Al redactar el _issue_ de un apartado, se anota en `planificacion.toml` y se vuelve a ejecutar.

---

## 7. Evaluación

Desde el curso 2026/27, la evaluación de los ejercicios del _ePortfolio_ se apoya en cuatro herramientas. Están en `materiales/` para reutilizarlas y mejorarlas en cursos posteriores:

| Herramienta | Qué hace | Lee | Genera |
|---|---|---|---|
| [`planificacion/planificar_eportfolio.py`](./materiales/planificacion/README.md) | Crea en cada repositorio de grupo los _issues_ y un proyecto de _GitHub_ con la fecha de planteamiento y la fecha límite de cada ejercicio | [`planificacion.toml`](./materiales/planificacion/planificacion.toml) (calendario, horas y _issues_) y los `.md` de [`ejercicios-laravel/issues/`](./materiales/ejercicios-laravel/issues/) | Los _issues_, sus _sub-issues_ y los proyectos |
| [`correccion/correccion.yml`](./materiales/correccion/README.md) | Flujo de _GitHub Actions_ que ejecuta los tests oficiales del REA en cada _pull request_, según el nombre de su rama | Los tests de `TESTS_EPORTFOLIO` | Un artefacto por ejecución, con los resultados en JUnit, durante 90 días |
| [`correccion/recoger_notas.py`](./materiales/correccion/README.md#recoger-las-notas) | Reúne los artefactos de los repositorios de los grupos | La relación de alumnos y los artefactos | `notas_detalle.csv` y `notas_resumen.csv`: la nota de los tests de cada ejercicio |
| [`correccion/desempeno_github.py`](./materiales/correccion/README.md#medir-el-desempeño-de-cada-alumno) | Mide la aportación de cada alumno al repositorio de su grupo: _pull requests_, revisiones, _merges_… y, con las notas de los tests, calcula una nota por tarea | La exportación del registro de auditoría de la organización, la relación de alumnos con su grupo, `planificacion.toml` y, opcionalmente, el `notas_detalle.csv` de `recoger_notas.py` | Tres CSV y un informe HTML con gráficos |

**A lo largo del curso:**

1. **Antes de plantear un apartado**, se redacta su _issue_, se anota en `planificacion.toml` y se ejecuta `planificar_eportfolio.py`.
2. **Mientras se resuelve**, el flujo corrige cada _pull request_, y el alumnado ve el resultado en la pestaña **Checks**.
3. **Al terminar cada apartado**, y siempre antes de que caduquen los artefactos, se ejecuta `recoger_notas.py`.
4. **Al cerrar un bloque o una evaluación**, se exporta el registro de auditoría y se ejecuta `desempeno_github.py`. Calcula la nota de cada tarea a partir de dos notas:
    - la de **actividad**: la parte del trabajo del grupo que ha hecho cada alumno;
    - la de **tests**: la media de sus _pull requests_.

    Su nota final es la media de las tareas, ponderada por sus horas. Antes de usarla, se revisa `eventos_atribuidos.csv`: es una estimación a partir de la actividad, no una calificación automática.

**Al empezar un curso nuevo:**

- En `planificacion.toml`:
    - el calendario (`inicio`, `fin_curso`, `horas_por_dia` y `no_lectivos`);
    - los destinos: el repositorio de referencia y los de los grupos;
    - las fechas reales de planteamiento, a medida que se imparte.
- **Los repositorios de los grupos:**
    - se copia `correccion.yml` a `.github/workflows/` de cada uno;
    - si sus nombres cambian, se actualiza el patrón `--repos` de `desempeno_github.py`.
- **La relación de alumnos.** Es un CSV con el usuario de _GitHub_, el nombre y el grupo de cada alumno. La relación, las exportaciones del registro de auditoría y los CSV y el informe que generan los _scripts_ contienen datos personales: se guardan fuera del repositorio.

Las ideas para mejorar estas herramientas se anotan en §8.

---

## 8. Mejoras futuras

Ideas detectadas durante el desarrollo que no se abordan ahora. Al resolver una, se borra de la lista y se indica en el mensaje del commit.

- **Ejercicios que modifiquen, no solo que reproduzcan.** En los Bloques 2 y 3, los ejercicios piden sobre todo copiar y probar el código expuesto en el apartado. Conviene añadir en cada apartado al menos un ejercicio que obligue a **modificarlo o ampliarlo** (otro campo, otra regla, otro caso), con su comprobación en el test.
- **_Traits_ en la POO de 3.5.** [3.5. Programación Orientada a Objetos](./RA3_5_poo.md) trata herencia e interfaces, pero no los **_traits_** (`trait`, `use` dentro de una clase), el mecanismo de PHP para reutilizar métodos entre clases que no comparten herencia. Conviene introducirlos allí (por ejemplo, entre "Herencia" e "Interfaces", con un ejemplo del dominio), porque _Laravel_ los usa constantemente en los modelos: `use HasFactory;` (Bloque 6, [6.2. Modelos _Eloquent_, _seeders_ y consultas](./RA6_2_eloquent.md)) o `use HasApiTokens;` (Bloque 7, [Autenticación por tokens](./091_autenticacionTokens.md)).
- **Desbordes horizontales en presentaciones del Bloque 3.** Diapositivas más anchas que los 960 px de _RevealJS_: 3.1 (diapositiva 12, 970 px), 3.6 (diapositiva 18, 1023 px) y 3.8 (diapositiva 14, 1128 px). Las tablas con la clase `sin-salto` y la primera columna de cualquier tabla (`tbody th`) no admiten saltos de línea. Desde el Bloque 4, la validación de las presentaciones mide el ancho además del alto.
- **Contenidos de RA4 en el currículo de Murcia que el REA trata en otros bloques.** El apartado d) del currículo ("Desarrollo de aplicaciones web utilizando código embebido") incluye "Manejo de ficheros. Subida y manipulación" y "Envíos de correos electrónicos con documentos adjuntos". En el REA están en los Bloques 7 ([Manejo de ficheros](./11_manejarFicheros.md)) y 9 ([Correo](./13_email.md)). Una opción, descartada por ahora para 4.4: guardar los currículos en un fichero JSON compartido (con `LOCK_EX`, que anticipa los bloqueos de RA6) y subir el PDF del campo `texto_curriculum`.
- **Comandos de _Laravel_ sin entrar en `workspace`.** Desde 5.1, los comandos `composer`, `php artisan` y `npm` se escriben en un terminal abierto dentro del contenedor con `docker compose exec --user=laradock --workdir /var/www/marcapersonalfp workspace bash`. El parámetro `--user=laradock` es imprescindible: como _root_, los ficheros que se crean (la base _SQLite_, `storage/`) no los puede escribir `php-fpm` (comprobado en la VM). Sería más cómodo ejecutarlos directamente desde un terminal de la máquina virtual, sin abrir esa sesión y sin tener que acordarse del parámetro. Opciones que hay que estudiar y probar en la VM:
    - **Pequeños _scripts_ en `~/bin`** (`artisan`, `composer`, `npm`), al estilo del `sail` de _Laravel Sail_, que lancen el `docker compose exec` completo con `--project-directory ~/Documentos/laravel/laradock`, `--user=laradock` y la carpeta del proyecto. Por ejemplo, `artisan migrate` desde cualquier carpeta. Habría que pasar bien los argumentos (`"$@"`) y decidir cómo se elige el proyecto (`marcapersonalfp` o `vanilla_php`).
    - **Que `workspace` use `laradock` por defecto** (`user:` en su servicio de _Docker Compose_), para que `docker compose exec workspace …` no entre como _root_. Hay que comprobar que no rompe el arranque del contenedor ni otros servicios de _Laradock_.
    - **Un terminal de VS Code conectado al contenedor** (extensión _Dev Containers_, "Attach to Running Container"), con `laradock` como usuario remoto.

    Afectaría a la preparación del entorno (§11 de `00_instalacionEntorno.md`), a 5.1 (paso 3) y a la línea de "Preparación del entorno de trabajo" de cada apartado `RA5_x` y siguientes.
- **`gh` en la máquina virtual del alumnado.** [§12 de la preparación del entorno](./00_instalacionEntorno.md#12-github-cli-gh) instala _GitHub CLI_ (`gh`) para el profesorado, que lo usa para recoger los resultados de los tests de los _pull requests_. La máquina virtual del alumnado del curso 2026/27 no lo trae. Cuando lo traiga, la sección "Probar un _pull request_ localmente" de [5.1](./RA5_1_instalacion.md#probar-un-pull-request-localmente) puede ofrecer, junto al `git fetch upstream pull/ID/head:NOMBRE_RAMA`, la alternativa de una sola orden `gh pr checkout ID`, que crea la rama y cambia a ella. Requiere que cada alumno se identifique con `gh auth login` y que el profesorado ejecute `gh auth logout` antes de exportar la máquina virtual (§13).

#!/usr/bin/env python3
"""Corrige los ejercicios de los Bloques 2 a 4 en el repositorio vanilla_php de cada estudiante.

Para cada estudiante de la relación (CSV con usuario_github, alumno):

1. Busca su repositorio: vanilla_php o, si no lo tiene, el que tenga "vanilla" en el nombre y
   se creara entre septiembre y octubre del curso (el más reciente, si hay varios; la columna
   opcional "repo" del CSV lo fija a mano). Lo clona (o actualiza) con gh.
2. Toma dos versiones: la del último commit anterior al plazo y la última (HEAD).
3. En cada versión sustituye la carpeta tests/ por los tests del REA (no se fía de los del
   estudiante, pero avisa si los ha cambiado), hace que nginx sirva su public/ y ejecuta PHPUnit
   dentro del contenedor workspace de Laradock, como en clase.
4. Nota de cada ejercicio = 10 × tests superados / tests del ejercicio, con su mejor versión.
   Nota de cada RA = media de sus ejercicios. En RA4 (--plazo-en) se resta 1 punto a la nota del
   RA por cada semana (o fracción) de retraso del ejercicio que más se retrasó, contado desde el
   último commit que cambió sus ficheros; si la media de lo entregado en plazo es mayor, cuenta
   esa. Media final = media de los RA, cada uno con el peso de su número de ejercicios.

Genera en --salida:
  correccion_vanilla.csv          una fila por estudiante: nota de cada ejercicio y de cada RA
  correccion_vanilla_detalle.csv  una fila por estudiante y ejercicio: tests, fechas, retraso
  informe_vanilla.html            el informe con los gráficos

Uso (desde la máquina con Laradock, con los contenedores levantados):

    python3 corregir_vanilla.py --estudiantes alumnos.csv --plazo AAAA-MM-DD [opciones]

    python3 corregir_vanilla.py --estudiantes alumnos.csv --plazo 2026-11-03 --solo usuario   # prueba

Opciones (entre paréntesis, el valor por defecto):

  Estudiantes y repositorios
    --estudiantes CSV        relación de estudiantes: usuario_github, alumno y, opcionalmente,
                             repo (el nombre del repositorio, si no se quiere buscar); vale el
                             alumnos.csv de recoger_notas.py, cuyo grupo no se usa. Obligatoria.
    --solo USUARIO           corrige solo esos usuarios (se puede repetir o separar por comas)
    --exclude USUARIOS       usuarios que no se corrigen (se puede repetir o separar por comas)
    --nombre-repo REGEX      lo que debe contener el nombre del repositorio, sin distinguir
                             mayúsculas ("vanilla"); si hay uno llamado vanilla_php, se elige ese
    --creado-desde FECHA     el repositorio se creó desde ese día (1 de septiembre del curso)
    --creado-hasta FECHA     y hasta ese día, incluido (31 de octubre del curso)

  Corrección
    --plazo FECHA            primer día fuera de plazo, AAAA-MM-DD: cuenta lo confirmado antes de
                             las 00:00 de ese día, hora de Madrid. Obligatoria.
    --plazo-en RA            RA a los que se aplican el plazo y la penalización (RA4); se puede
                             repetir. En los demás cuenta la última versión
    --penalizacion PUNTOS    puntos que se restan a la nota del RA por semana o fracción de
                             retraso (1)
    --excluir EJERCICIO      ejercicio que no se corrige, además de RA4_3; se puede repetir
    --reubicar               si un fichero que buscan los tests está en una subcarpeta
                             (public/RA2/...), lo copia a public/ o src/ antes de ejecutarlos
    --tests-rea CARPETA      carpeta con los tests (por defecto, ../ejercicios-vanilla/tests del REA
                             en el que está el script; si no existe, se descargan del REA)
    --tiempo SEGUNDOS        tiempo máximo de cada ejecución de PHPUnit (300)

  Entorno y resultados
    --laradock CARPETA       carpeta de Laradock (~/Documentos/laravel/laradock)
    --trabajo NOMBRE         subcarpeta de la carpeta de proyectos donde se clonan y prueban los
                             repositorios (correccion_vanilla)
    --salida CARPETA         carpeta de los CSV y el informe (informe_vanilla)
    --csv-sep {;,,}          separador de los CSV: ";" con coma decimal, para Excel en español
                             (por defecto), o "," con punto decimal

Ejemplo con todo explícito:

    python3 corregir_vanilla.py --estudiantes alumnos.csv \\
        --plazo 2026-11-03 --plazo-en RA4 --penalizacion 1 --reubicar \\
        --exclude profesor1 --salida informe_vanilla

Mientras corrige, cambia temporalmente el "root" de laradock/nginx/sites/default.conf para
servir el public/ de cada estudiante, y lo deja como estaba al terminar (también si se
interrumpe con Ctrl+C). El código de los estudiantes se ejecuta dentro de los contenedores, que
tienen montada la carpeta de proyectos (~/Documentos/laravel): conviene hacer la corrección en
una máquina o VM dedicada a ello, no en la que guarda otros datos importantes.

Necesita Python 3.11+, gh identificado (gh auth login), git, Docker con Laradock levantado
(nginx, php-fpm y workspace) y, para el informe, matplotlib.
"""

from __future__ import annotations

import argparse
import base64
import csv
import hashlib
import html
import io
import json
import math
import re
import shutil
import subprocess
import sys
import tarfile
import time
import xml.etree.ElementTree as ET
from collections import defaultdict
from dataclasses import dataclass, field
from datetime import date, datetime, timedelta
from pathlib import Path
from zoneinfo import ZoneInfo

ZONA = ZoneInfo('Europe/Madrid')
REA = 'https://github.com/2DAW-CarlosIII/marcapersonalFP_REA.git'
RUTA_TESTS_REA = 'documentos/0613_Servidor/materiales/ejercicios-vanilla/tests'
RE_EJERCICIO = re.compile(r'^(RA\d+_\d+)')


# --------------------------------------------------------------------------------------------
# Utilidades
# --------------------------------------------------------------------------------------------

def ejecutar(orden: list[str], cwd: Path | None = None, comprobar: bool = True,
             salida_binaria: bool = False) -> subprocess.CompletedProcess:
    r = subprocess.run(orden, cwd=cwd, capture_output=True, text=not salida_binaria)
    if comprobar and r.returncode != 0:
        error = r.stderr if not salida_binaria else r.stderr.decode(errors='replace')
        raise RuntimeError(f'{" ".join(orden)}\n{error.strip()}')
    return r


def leer_csv_flexible(ruta: Path) -> list[dict[str, str]]:
    for codificacion in ('utf-8-sig', 'cp1252'):
        try:
            texto = ruta.read_text(encoding=codificacion)
            break
        except UnicodeDecodeError:
            continue
    try:
        separador = csv.Sniffer().sniff(texto.splitlines()[0], delimiters=',;\t').delimiter
    except (csv.Error, IndexError):
        separador = ','
    lector = csv.DictReader(io.StringIO(texto), delimiter=separador, skipinitialspace=True)
    return [{(k or '').strip().lower(): (v or '').strip() for k, v in fila.items()} for fila in lector]


def leer_estudiantes(ruta: Path) -> list[tuple[str, str, str]]:
    """(usuario, nombre, repositorio). La columna opcional "repo" fija el repositorio a mano."""
    estudiantes = []
    for fila in leer_csv_flexible(ruta):
        login = (fila.get('usuario_github') or fila.get('usuario') or '').lstrip('@')
        if login:
            estudiantes.append((login, fila.get('alumno') or fila.get('nombre') or login,
                                (fila.get('repo') or '').split('/')[-1]))
    if not estudiantes:
        sys.exit(f'Error: {ruta} no tiene la columna usuario_github o está vacío.')
    return estudiantes


def normalizado(texto: bytes) -> str:
    """Contenido de un fichero sin diferencias de fin de línea ni espacios al final."""
    lineas = texto.decode('utf-8', errors='replace').replace('\r\n', '\n').split('\n')
    return hashlib.sha1('\n'.join(l.rstrip() for l in lineas).strip().encode()).hexdigest()


# --------------------------------------------------------------------------------------------
# Los tests del REA
# --------------------------------------------------------------------------------------------

@dataclass
class Ejercicio:
    codigo: str                  # RA3_5
    fichero: Path                # RA3_5_PooTest.php
    tests: int                   # nº de métodos test_ (si PHPUnit no informa)
    ficheros_alumno: list[str]   # rutas del repo que cambian este ejercicio


def obtener_tests_rea(destino: Path, carpeta: Path | None) -> Path:
    """La carpeta indicada; si no, la del REA en el que está este script; si no, se descarga."""
    if carpeta:
        return carpeta
    junto = Path(__file__).resolve().parent.parent / 'ejercicios-vanilla' / 'tests'
    if junto.is_dir():
        return junto
    clon = destino / '_rea'
    if clon.exists():
        ejecutar(['git', 'pull', '-q'], cwd=clon)
    else:
        ejecutar(['git', 'clone', '-q', '--depth', '1', '--filter=blob:none', '--sparse', REA, str(clon)])
        ejecutar(['git', 'sparse-checkout', 'set', RUTA_TESTS_REA], cwd=clon)
    return clon / RUTA_TESTS_REA


def ra_de(codigo: str) -> str:
    return codigo.split('_')[0]           # RA3_5 → RA3


def leer_ejercicios(carpeta: Path, excluidos: set[str]) -> list[Ejercicio]:
    ejercicios = []
    for fichero in sorted(carpeta.glob('RA*Test.php'), key=lambda f: [int(n) for n in re.findall(r'\d+', f.name)[:2]]):
        codigo = RE_EJERCICIO.match(fichero.name).group(1)
        if codigo in excluidos:
            continue
        texto = fichero.read_text(encoding='utf-8')
        tests = len(re.findall(r'public\s+function\s+test\w*\s*\(', texto)) or 1
        nombres = {n for n in re.findall(r'([A-Za-z0-9_]+\.php)', texto) if not n.endswith('Test.php')}
        ficheros_alumno = sorted(f'{d}/{n}' for n in nombres for d in ('public', 'src'))
        ejercicios.append(Ejercicio(codigo, fichero, tests, ficheros_alumno))
    if not ejercicios:
        sys.exit(f'Error: no hay ficheros RA*Test.php en {carpeta}.')
    return ejercicios


# --------------------------------------------------------------------------------------------
# Laradock
# --------------------------------------------------------------------------------------------

class Laradock:
    def __init__(self, carpeta: Path, trabajo: str):
        self.carpeta = carpeta.expanduser().resolve()
        env = self.carpeta / '.env'
        if not env.exists():
            sys.exit(f'Error: no encuentro {env}. Indica la carpeta de Laradock con --laradock.')
        valores = {}
        for linea in env.read_text().splitlines():
            if '=' in linea and not linea.lstrip().startswith('#'):
                clave, valor = linea.split('=', 1)
                valores[clave.strip()] = valor.split('#')[0].strip().strip('"\'')
        host = Path(valores.get('APP_CODE_PATH_HOST', '../'))
        self.raiz_host = (host if host.is_absolute() else self.carpeta / host).resolve()
        self.raiz_contenedor = valores.get('APP_CODE_PATH_CONTAINER', '/var/www').split(':')[0].rstrip('/')
        self.trabajo = self.raiz_host / trabajo
        self.trabajo_contenedor = f'{self.raiz_contenedor}/{trabajo}'
        self.conf_nginx = self.carpeta / 'nginx' / 'sites' / 'default.conf'
        self.conf_original: str | None = None

    def contenedor(self, ruta: Path) -> str:
        return f'{self.raiz_contenedor}/{ruta.resolve().relative_to(self.raiz_host).as_posix()}'

    def compose(self, *args: str, comprobar: bool = True) -> subprocess.CompletedProcess:
        return ejecutar(['docker', 'compose', *args], cwd=self.carpeta, comprobar=comprobar)

    def comprobar(self) -> None:
        activos = set(self.compose('ps', '--services', '--status', 'running').stdout.split())
        faltan = {'nginx', 'php-fpm', 'workspace'} - activos
        if faltan:
            sys.exit(f'Error: no están levantados {", ".join(sorted(faltan))}. '
                     f'Ejecuta en {self.carpeta}: docker compose up -d nginx php-fpm workspace')
        if not self.conf_nginx.exists():
            sys.exit(f'Error: no encuentro {self.conf_nginx}.')

    def instalar_phpunit(self) -> str:
        carpeta = self.trabajo / '_phpunit'
        carpeta.mkdir(parents=True, exist_ok=True)
        (carpeta / 'composer.json').write_text('{\n    "require-dev": {\n        "phpunit/phpunit": "^11"\n    }\n}\n')
        if not (carpeta / 'vendor' / 'bin' / 'phpunit').exists():
            print('Instalando PHPUnit en el contenedor workspace...')
            self.compose('exec', '-T', '--workdir', self.contenedor(carpeta), 'workspace',
                          'composer', 'install', '--no-interaction', '--quiet')
        return self.contenedor(carpeta / 'vendor')

    def servir(self, publica: Path) -> None:
        """Hace que http://nginx/ sirva esa carpeta public/."""
        if self.conf_original is None:
            self.conf_original = self.conf_nginx.read_text()
        nueva, cambios = re.subn(r'(?m)^(\s*root\s+)[^;]+;', rf'\g<1>{self.contenedor(publica)};',
                                 self.conf_original, count=1)
        if not cambios:
            sys.exit(f'Error: no encuentro la directiva root en {self.conf_nginx}.')
        self.conf_nginx.write_text(nueva)
        self.compose('exec', '-T', 'nginx', 'nginx', '-s', 'reload')
        time.sleep(0.5)

    def restaurar(self) -> None:
        if self.conf_original is not None:
            self.conf_nginx.write_text(self.conf_original)
            self.compose('exec', '-T', 'nginx', 'nginx', '-s', 'reload', comprobar=False)
            self.conf_original = None


# --------------------------------------------------------------------------------------------
# Los repositorios de los estudiantes
# --------------------------------------------------------------------------------------------

def buscar_repo(login: str, patron: re.Pattern, desde: date, hasta: date) -> tuple[str | None, str]:
    """El repositorio del estudiante cuyo nombre encaja con el patrón y que se creó entre esas
    fechas. Si hay varios, el que se actualizó por última vez. Devuelve (nombre, aviso)."""
    r = ejecutar(['gh', 'repo', 'list', login, '--limit', '500', '--source', '--json',
                  'name,createdAt,pushedAt,isEmpty'], comprobar=False)
    if r.returncode != 0:
        # gh no admite --source con algunos usuarios: se repite sin filtrar los forks.
        r = ejecutar(['gh', 'repo', 'list', login, '--limit', '500', '--json',
                      'name,createdAt,pushedAt,isEmpty'], comprobar=False)
    if r.returncode != 0:
        return None, 'no se pudo consultar la cuenta: ' + (r.stderr.strip().splitlines() or ['?'])[-1]
    candidatos = []
    for repo in json.loads(r.stdout or '[]'):
        creado = datetime.fromisoformat(repo['createdAt'].replace('Z', '+00:00')).astimezone(ZONA).date()
        if patron.search(repo['name']) and desde <= creado <= hasta and not repo.get('isEmpty'):
            candidatos.append(repo)
    if not candidatos:
        return None, 'sin repositorio'
    exacto = [c for c in candidatos if c['name'].lower() == 'vanilla_php']
    elegido = exacto[0] if exacto else max(candidatos, key=lambda c: c['pushedAt'])
    otros = [c['name'] for c in candidatos if c is not elegido]
    aviso = '' if elegido['name'] == 'vanilla_php' else f"repositorio {elegido['name']}"
    if otros:
        aviso = (aviso + '; ' if aviso else '') + f"otros candidatos: {', '.join(otros)}"
    return elegido['name'], aviso


def actualizar_repo(login: str, nombre_repo: str, carpeta: Path) -> str | None:
    """Clona o actualiza el repo. Devuelve un error, o None si todo fue bien."""
    try:
        origen = ejecutar(['git', 'remote', 'get-url', 'origin'], cwd=carpeta, comprobar=False).stdout.strip() \
            if (carpeta / '.git').exists() else ''
        if origen.rstrip('/').removesuffix('.git').lower().endswith(f'/{login}/{nombre_repo}'.lower()):
            ejecutar(['git', 'fetch', '-q', '--force', 'origin'], cwd=carpeta)
            rama = ejecutar(['git', 'symbolic-ref', '-q', '--short', 'refs/remotes/origin/HEAD'],
                            cwd=carpeta, comprobar=False).stdout.strip() or 'origin/main'
            ejecutar(['git', 'reset', '-q', '--hard', rama], cwd=carpeta)
        else:
            if carpeta.exists():
                shutil.rmtree(carpeta)
            ejecutar(['gh', 'repo', 'clone', f'{login}/{nombre_repo}', str(carpeta), '--', '-q'])
        if not ejecutar(['git', 'rev-parse', '-q', '--verify', 'HEAD'], cwd=carpeta, comprobar=False).stdout:
            return 'el repositorio está vacío'
        return None
    except RuntimeError as e:
        mensaje = str(e).splitlines()[-1]
        return 'no existe o no es accesible' if 'Could not resolve' in mensaje or 'not found' in mensaje.lower() else mensaje


def commit_antes_de(repo: Path, limite: datetime) -> str | None:
    sha = ejecutar(['git', 'rev-list', '-1', f'--before={limite.isoformat()}', 'HEAD'], cwd=repo).stdout.strip()
    return sha or None


def fecha_commit(repo: Path, sha: str) -> datetime:
    return datetime.fromisoformat(ejecutar(['git', 'show', '-s', '--format=%cI', sha], cwd=repo).stdout.strip())


def ultimo_cambio(repo: Path, desde: str | None, rutas: list[str]) -> datetime | None:
    rango = f'{desde}..HEAD' if desde else 'HEAD'
    fecha = ejecutar(['git', 'log', '-1', '--format=%cI', rango, '--', *rutas], cwd=repo).stdout.strip()
    return datetime.fromisoformat(fecha) if fecha else None


def tests_modificados(repo: Path, sha: str, ejercicios: list[Ejercicio]) -> list[str]:
    cambiados = []
    for ej in ejercicios:
        r = ejecutar(['git', 'show', f'{sha}:tests/{ej.fichero.name}'], cwd=repo, comprobar=False, salida_binaria=True)
        if r.returncode == 0 and normalizado(r.stdout) != normalizado(ej.fichero.read_bytes()):
            cambiados.append(ej.codigo)
    return cambiados


def exportar(repo: Path, sha: str, destino: Path, ejercicios: list[Ejercicio], vendor: str,
             reubicar: bool) -> list[str]:
    """Prepara la versión para los tests. Devuelve los ficheros que no están donde los buscan los
    tests (en public/ o src/) pero sí en una subcarpeta; con reubicar=True, los copia a su sitio."""
    if destino.exists():
        shutil.rmtree(destino)
    destino.mkdir(parents=True)
    contenido = ejecutar(['git', 'archive', sha], cwd=repo, salida_binaria=True).stdout
    with tarfile.open(fileobj=io.BytesIO(contenido)) as tar:
        tar.extractall(destino, filter='data')
    shutil.rmtree(destino / 'tests', ignore_errors=True)
    (destino / 'tests').mkdir()
    for ej in ejercicios:
        shutil.copy2(ej.fichero, destino / 'tests' / ej.fichero.name)
    (destino / 'public').mkdir(exist_ok=True)
    (destino / 'src').mkdir(exist_ok=True)
    descolocados = []
    for ruta in sorted({r for ej in ejercicios for r in ej.ficheros_alumno}):
        carpeta, nombre = ruta.split('/')
        if (destino / 'public' / nombre).exists() or (destino / 'src' / nombre).exists():
            continue
        encontrados = sorted((destino / carpeta).rglob(nombre))
        if encontrados:
            descolocados.append(encontrados[0].relative_to(destino).as_posix())
            if reubicar:
                shutil.copy2(encontrados[0], destino / carpeta / nombre)
    (destino / 'phpunit-correccion.xml').write_text(f'''<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="{vendor}/autoload.php" cacheResult="false">
    <testsuites><testsuite name="correccion"><directory>tests</directory></testsuite></testsuites>
</phpunit>
''')
    # php-fpm (www-data) debe poder escribir donde lo hagan los ejercicios.
    for ruta in [destino, *destino.rglob('*')]:
        ruta.chmod(0o777 if ruta.is_dir() else 0o666)
    return descolocados


# --------------------------------------------------------------------------------------------
# PHPUnit
# --------------------------------------------------------------------------------------------

@dataclass
class Resultado:
    superados: int = 0
    total: int = 0
    fallidos: list[str] = field(default_factory=list)
    error: str = ''

    @property
    def nota(self) -> float:
        return 10 * self.superados / self.total if self.total else 0.0


def leer_junit(ruta: Path) -> dict[str, Resultado]:
    resultados: dict[str, Resultado] = defaultdict(Resultado)
    if not ruta.exists():
        return {}
    try:
        raiz = ET.parse(ruta).getroot()
    except ET.ParseError:
        # Un mensaje de error con caracteres de control o bytes que no son UTF-8 (la respuesta de
        # la aplicación copiada en el mensaje) impide leerlo: se quitan y se vuelve a intentar.
        texto = ruta.read_bytes().decode('utf-8', errors='replace')
        texto = re.sub(r'[\x00-\x08\x0b\x0c\x0e-\x1f\ufffe\uffff]', '', texto)
        texto = re.sub(r'&#(?:x0*(?:[0-8bcef]|1[0-9a-f])|0*(?:[0-8]|1[124-9]|2[0-9]|3[01]));', '', texto, flags=re.I)
        try:
            raiz = ET.fromstring(re.sub(r'^<\?xml[^>]*\?>', '', texto))
        except ET.ParseError:
            return {}
    for caso in raiz.iter('testcase'):
        clase = (caso.get('class') or caso.get('classname') or '').split('\\')[-1].split('.')[-1]
        m = RE_EJERCICIO.match(clase)
        if not m:
            continue
        r = resultados[m.group(1)]
        r.total += 1
        if any(hijo.tag in ('failure', 'error', 'skipped', 'incomplete') for hijo in caso):
            r.fallidos.append(caso.get('name', ''))
        else:
            r.superados += 1
    return dict(resultados)


def ejecutar_tests(laradock: Laradock, carpeta: Path, ejercicios: list[Ejercicio], vendor: str,
                   tiempo: int) -> dict[str, Resultado]:
    laradock.servir(carpeta / 'public')
    dentro = laradock.contenedor(carpeta)

    def phpunit(junit: str, *extra: str) -> None:
        laradock.compose('exec', '-T', '--workdir', dentro, 'workspace', 'timeout', str(tiempo),
                         'php', f'{vendor}/bin/phpunit', '-c', 'phpunit-correccion.xml',
                         '--log-junit', junit, '--no-progress', *extra, comprobar=False)

    phpunit('resultados.xml')
    resultados = leer_junit(carpeta / 'resultados.xml')
    # Un error fatal en un ejercicio detiene PHPUnit: los que falten se ejecutan por separado.
    for ej in ejercicios:
        if ej.codigo not in resultados:
            nombre = f'resultados_{ej.codigo}.xml'
            phpunit(nombre, f'tests/{ej.fichero.name}')
            parcial = leer_junit(carpeta / nombre).get(ej.codigo)
            resultados[ej.codigo] = parcial or Resultado(0, ej.tests, [], 'PHPUnit no pudo ejecutarlo (error fatal o tiempo agotado)')
    return resultados


# --------------------------------------------------------------------------------------------
# Informe
# --------------------------------------------------------------------------------------------

SERIES = ['#257de0', '#f47230', '#00b894', '#f2a600']
TEXTO, TEXTO_2, REJILLA = '#191919', '#666666', '#e6e6e6'


def guardar_csv(ruta: Path, filas: list[dict], separador: str) -> None:
    if not filas:
        return
    decimal = ',' if separador == ';' else '.'
    with open(ruta, 'w', encoding='utf-8-sig', newline='') as f:
        escritor = csv.DictWriter(f, fieldnames=list(filas[0]), delimiter=separador)
        escritor.writeheader()
        for fila in filas:
            escritor.writerow({k: (f'{v:.2f}'.replace('.', decimal) if isinstance(v, float) else v)
                               for k, v in fila.items()})


def informe(ruta: Path, filas: list[dict], detalle: list[dict], ejercicios: list[Ejercicio], ajustes: dict) -> None:
    try:
        import matplotlib
        matplotlib.use('Agg')
        import matplotlib.pyplot as plt
        import numpy as np
        from matplotlib.colors import LinearSegmentedColormap
    except ImportError:
        print('Aviso: sin matplotlib no se generan gráficos (pip install matplotlib).')
        plt = None
    graficos = []
    if plt:
        plt.rcParams.update({
            'font.size': 9, 'axes.edgecolor': REJILLA, 'axes.labelcolor': TEXTO_2,
            'xtick.color': TEXTO_2, 'ytick.color': TEXTO, 'axes.spines.top': False,
            'axes.spines.right': False, 'axes.grid': True, 'grid.color': REJILLA,
            'grid.linewidth': 0.6, 'axes.axisbelow': True, 'figure.dpi': 110,
            'axes.titlesize': 11, 'axes.titleweight': 'bold', 'axes.titlelocation': 'left'})

        def png(fig) -> str:
            buffer = io.BytesIO()
            fig.savefig(buffer, format='png', bbox_inches='tight', facecolor='white')
            plt.close(fig)
            return 'data:image/png;base64,' + base64.b64encode(buffer.getvalue()).decode()

        evaluados = [f for f in filas if f['observaciones'] != 'sin repositorio'] or filas
        ras = ajustes['ras']
        orden = sorted(filas, key=lambda f: f['nota_final'])
        alto = 0.8 / len(ras)
        fig, ax = plt.subplots(figsize=(8, 0.22 * len(ras) * len(orden) + 1.2))
        posiciones = np.arange(len(orden))
        for k, ra in enumerate(ras):
            y = posiciones + (len(ras) - 1 - 2 * k) * alto / 2
            barras = ax.barh(y, [f[f'nota_{ra}'] for f in orden], height=alto * 0.92,
                             color=SERIES[k % len(SERIES)], label=ra)
            for b, f in zip(barras, orden):
                ax.text(b.get_width() + 0.1, b.get_y() + b.get_height() / 2, f"{f[f'nota_{ra}']:.1f}",
                        va='center', fontsize=7, color=TEXTO_2)
        ax.set_yticks(posiciones, [f['alumno'] for f in orden])
        ax.set_xlim(0, 10.8)
        ax.set_xlabel('Nota (0–10)')
        ax.grid(axis='y', visible=False)
        handles, labels = ax.get_legend_handles_labels()
        fig.legend(handles, labels, loc='upper center', bbox_to_anchor=(0.5, 0.0), ncol=len(ras),
                   frameon=False, fontsize=8)
        ax.set_title('Nota de cada RA por estudiante (ordenados por la media)')
        graficos.append(png(fig))

        mapa = LinearSegmentedColormap.from_list('azul', ['#eef5fd', '#9cc5f2', '#257de0', '#0b3f7a'])
        nombres = [f['alumno'] for f in filas]
        datos = np.array([[f[ej.codigo] for ej in ejercicios] for f in filas])
        fig, ax = plt.subplots(figsize=(0.55 * len(ejercicios) + 3.5, 0.28 * len(filas) + 1.3))
        imagen = ax.imshow(datos, aspect='auto', cmap=mapa, vmin=0, vmax=10)
        ax.set_xticks(range(len(ejercicios)), [ej.codigo for ej in ejercicios], rotation=45, ha='right')
        ax.set_yticks(range(len(filas)), nombres)
        ax.grid(False)
        for s in ax.spines.values():
            s.set_visible(False)
        ax.set_xticks([x - 0.5 for x in range(1, len(ejercicios))], minor=True)
        ax.set_yticks([y - 0.5 for y in range(1, len(filas))], minor=True)
        ax.grid(which='minor', color='white', linewidth=2)
        ax.tick_params(which='minor', length=0)
        tarde = {(d['usuario_github'], d['ejercicio']) for d in detalle if d['semanas_retraso']}
        for y, f in enumerate(filas):
            for x, ej in enumerate(ejercicios):
                marca = '*' if (f['usuario_github'], ej.codigo) in tarde else ''
                ax.text(x, y, f'{datos[y, x]:.0f}{marca}', ha='center', va='center', fontsize=7,
                        color='white' if datos[y, x] >= 5 else TEXTO)
        fig.colorbar(imagen, ax=ax, fraction=0.03, pad=0.02).set_label('Nota')
        ax.set_title('Nota por ejercicio, sin penalizar (* = entregado con retraso)')
        graficos.append(png(fig))

        fig, ax = plt.subplots(figsize=(8, 3.2))
        x = np.arange(len(ejercicios))
        en_plazo = [sum(1 for d in detalle if d['ejercicio'] == ej.codigo and d['nota_plazo'] == 10)
                    for ej in ejercicios]
        al_final = [sum(1 for d in detalle if d['ejercicio'] == ej.codigo and d['nota_ultima_version'] == 10)
                    for ej in ejercicios]
        ax.bar(x - 0.2, en_plazo, 0.38, color=SERIES[0], label='Todo superado en plazo')
        ax.bar(x + 0.2, al_final, 0.38, color=SERIES[1], label='Todo superado en la última versión')
        ax.set_xticks(x, [ej.codigo for ej in ejercicios], rotation=45, ha='right')
        ax.set_ylabel('Estudiantes')
        ax.set_ylim(0, max(1, len(evaluados)))
        ax.grid(axis='x', visible=False)
        fig.legend(loc='upper center', bbox_to_anchor=(0.5, 0.0), ncol=2, frameon=False, fontsize=8)
        ax.set_title('Estudiantes que superan todos los tests de cada ejercicio')
        graficos.append(png(fig))

    def tabla(filas_t: list[dict], columnas: list[tuple[str, str]]) -> str:
        def celda(v):
            if isinstance(v, float):
                return f'<td class="n">{v:.1f}</td>'
            if isinstance(v, int):
                return f'<td class="n">{v}</td>'
            return f'<td>{html.escape(str(v))}</td>'
        cabecera = ''.join(f'<th>{html.escape(t)}</th>' for _, t in columnas)
        cuerpo = ''.join('<tr>' + ''.join(celda(f.get(c, '')) for c, _ in columnas) + '</tr>' for f in filas_t)
        return f'<div class="tabla"><table><thead><tr>{cabecera}</tr></thead><tbody>{cuerpo}</tbody></table></div>'

    columnas = [('alumno', 'Alumno'), ('usuario_github', 'Usuario'), ('repositorio', 'Repositorio')] + \
               [(ej.codigo, ej.codigo) for ej in ejercicios] + \
               [(f'retraso_{ra}', f'Semanas de retraso {ra}') for ra in sorted(ajustes['ras_con_plazo'])
                if any(f'retraso_{ra}' in f for f in filas)] + \
               [(f'nota_{ra}', ra) for ra in ajustes['ras']] + \
               [('nota_final', 'Media'), ('tests_modificados', 'Tests cambiados'), ('observaciones', 'Observaciones')]
    fallos = [d for d in detalle if d['tests_fallidos']]
    figuras = ''.join(f'<figure><img src="{g}" alt=""></figure>' for g in graficos)
    ruta.write_text(f'''<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Corrección de vanilla_php</title>
<style>
  body {{ font: 15px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; color: {TEXTO};
         max-width: 1150px; margin: 2rem auto; padding: 0 1.2rem; }}
  h1 {{ font-size: 1.6rem; margin-bottom: .2rem; }} h2 {{ margin-top: 2.2rem; font-size: 1.2rem; }}
  .sub {{ color: {TEXTO_2}; margin-top: 0; }} figure {{ margin: 1.5rem 0; }} img {{ max-width: 100%; }}
  .tabla {{ overflow-x: auto; }} table {{ border-collapse: collapse; font-size: 13px; }}
  th, td {{ padding: .35rem .6rem; border-bottom: 1px solid {REJILLA}; text-align: left; vertical-align: top; }}
  th {{ color: {TEXTO_2}; font-weight: 600; background: white; position: sticky; top: 0; }}
  td.n {{ text-align: right; font-variant-numeric: tabular-nums; }}
  .nota {{ background: #f6f8fa; padding: .8rem 1rem; border-radius: 6px; font-size: 14px; }}
</style></head><body>
<h1>Corrección de los ejercicios de los Bloques 2 a 4</h1>
<p class="sub">Repositorios vanilla_php · plazo: commits anteriores al {ajustes["plazo"]:%d/%m/%Y} ·
generado el {datetime.now(ZONA):%d/%m/%Y %H:%M}</p>
<div class="nota"><strong>Cómo se calcula.</strong> Se ejecutan los tests del REA (no los del estudiante)
sobre la versión del plazo y sobre la última. Nota de un ejercicio = 10 × tests superados / tests.
La nota de cada RA es la media de sus ejercicios con su mejor versión. En
{html.escape(", ".join(sorted(ajustes["ras_con_plazo"])))}, a esa media se le restan {ajustes["penalizacion"]:g} punto(s)
por semana o fracción de retraso (la del ejercicio que más se retrasó, contada desde el último commit que cambió sus
ficheros), salvo que la media de lo entregado en plazo sea mayor: entonces cuenta esa. En el resto de RA no hay plazo.
La media final es la de los RA, cada uno con el peso de su número de ejercicios.
Ejercicios excluidos: {html.escape(", ".join(sorted(ajustes["excluidos"])) or "ninguno")}.
Las fechas son las de los commits, que fija el equipo de cada estudiante.</div>
{figuras}
<h2>Notas por estudiante</h2>
{tabla(filas, columnas)}
<h2>Tests que no se superan en la versión evaluada</h2>
{tabla(fallos, [("alumno", "Alumno"), ("ejercicio", "Ejercicio"), ("tests_fallidos", "Tests"), ("error", "Error")]) if fallos else "<p>Ninguno.</p>"}
</body></html>''', encoding='utf-8')


# --------------------------------------------------------------------------------------------
# Programa principal
# --------------------------------------------------------------------------------------------

def main() -> None:
    p = argparse.ArgumentParser(description=__doc__.split('\n\n')[0])
    p.add_argument('--estudiantes', type=Path, required=True, help='CSV con usuario_github, alumno')
    p.add_argument('--laradock', type=Path, default=Path('~/Documentos/laravel/laradock'),
                   help='carpeta de Laradock (por defecto ~/Documentos/laravel/laradock)')
    p.add_argument('--trabajo', default='correccion_vanilla',
                   help='subcarpeta de la carpeta de proyectos donde se clonan y prueban los repos')
    p.add_argument('--plazo', type=date.fromisoformat, required=True,
                   help='primer día fuera de plazo (AAAA-MM-DD): cuenta lo confirmado antes de las 00:00 de ese día')
    p.add_argument('--plazo-en', action='append', default=None, metavar='RA',
                   help='RA a los que se aplican el plazo y la penalización (por defecto RA4; se puede repetir). '
                        'En los demás cuenta la última versión sin penalizar')
    p.add_argument('--penalizacion', type=float, default=1.0, help='puntos que se restan por semana de retraso')
    p.add_argument('--excluir', action='append', default=['RA4_3'], metavar='EJERCICIO',
                   help='ejercicio que no se corrige (RA4_3 ya está excluido; se puede repetir)')
    p.add_argument('--tests-rea', type=Path, help='carpeta local con los tests del REA (por defecto se descargan)')
    p.add_argument('--solo', action='append', default=[], metavar='USUARIO', help='corrige solo estos usuarios')
    p.add_argument('--exclude', action='append', default=[], metavar='USUARIOS', help='usuarios que no se corrigen')
    p.add_argument('--nombre-repo', default='vanilla',
                   help='expresión regular que debe contener el nombre del repositorio (por defecto "vanilla", sin distinguir mayúsculas)')
    p.add_argument('--creado-desde', type=date.fromisoformat,
                   help='el repositorio debe haberse creado desde ese día (por defecto, 1 de septiembre del curso)')
    p.add_argument('--creado-hasta', type=date.fromisoformat,
                   help='y hasta ese día, incluido (por defecto, 31 de octubre del curso)')
    p.add_argument('--reubicar', action='store_true',
                   help='si un fichero que buscan los tests está en una subcarpeta (public/RA2/...), '
                        'lo copia a public/ o src/ antes de ejecutarlos')
    p.add_argument('--tiempo', type=int, default=300, help='segundos máximos de cada ejecución de PHPUnit')
    p.add_argument('--salida', type=Path, default=Path('informe_vanilla'), help='carpeta de resultados')
    p.add_argument('--csv-sep', default=';', choices=[';', ','], help='separador de los CSV (por defecto ";")')
    a = p.parse_args()
    a.plazo_en = a.plazo_en or ['RA4']

    for programa in ('gh', 'git', 'docker'):
        if not shutil.which(programa):
            sys.exit(f'Error: no encuentro {programa} en el PATH.')
    excluidos_usuarios = {u.strip().lower() for g in a.exclude for u in g.split(',') if u.strip()}
    solo = {u.strip().lower() for g in a.solo for u in g.split(',') if u.strip()}
    estudiantes = [(l, n, r) for l, n, r in leer_estudiantes(a.estudiantes)
                   if l.lower() not in excluidos_usuarios and (not solo or l.lower() in solo)]
    patron_repo = re.compile(a.nombre_repo, re.IGNORECASE)
    hoy = date.today()
    curso = hoy.year if hoy.month >= 9 else hoy.year - 1
    periodo_repo = (a.creado_desde or date(curso, 9, 1), a.creado_hasta or date(curso, 10, 31))
    limite = datetime.combine(a.plazo, datetime.min.time(), ZONA)
    excluidos = {e.upper() for e in a.excluir}

    laradock = Laradock(a.laradock, a.trabajo)
    laradock.comprobar()
    laradock.trabajo.mkdir(parents=True, exist_ok=True)
    ejercicios = leer_ejercicios(obtener_tests_rea(laradock.trabajo, a.tests_rea), excluidos)
    vendor = laradock.instalar_phpunit()
    ras = sorted({ra_de(ej.codigo) for ej in ejercicios}, key=lambda r: int(r[2:]))
    ras_con_plazo = {f'RA{r.upper().removeprefix("RA").lstrip("0")}' for g in a.plazo_en for r in g.split(',')}

    filas, detalle = [], []
    try:
        for i, (login, nombre, nombre_repo) in enumerate(estudiantes, 1):
            print(f'[{i}/{len(estudiantes)}] {login}...', flush=True)
            repo = laradock.trabajo / 'repos' / login
            fila = {'alumno': nombre, 'usuario_github': login, 'repositorio': '',
                    'commit_plazo': '', 'commit_final': ''}
            fila.update({ej.codigo: 0.0 for ej in ejercicios})
            for ra in ras:
                if ra in ras_con_plazo:
                    fila[f'retraso_{ra}'] = 0
                fila[f'nota_{ra}'] = 0.0
            notas_plazo: dict[str, float] = {}
            retraso: dict[str, int] = defaultdict(int)
            fila.update({'nota_final': 0.0, 'tests_modificados': '', 'observaciones': ''})
            aviso_repo = ''
            if not nombre_repo:
                nombre_repo, aviso_repo = buscar_repo(login, patron_repo, *periodo_repo)
            fila['repositorio'] = nombre_repo or ''
            error = actualizar_repo(login, nombre_repo, repo) if nombre_repo else aviso_repo
            if error:
                fila['observaciones'] = 'sin repositorio' if 'no existe' in error else error
                filas.append(fila)
                print(f'    {error}')
                continue

            final = ejecutar(['git', 'rev-parse', 'HEAD'], cwd=repo).stdout.strip()
            plazo = commit_antes_de(repo, limite)
            fila['commit_plazo'] = plazo[:7] if plazo else ''
            fila['commit_final'] = final[:7]
            fila['tests_modificados'] = ', '.join(tests_modificados(repo, final, ejercicios))
            alumno = laradock.trabajo / 'alumnos' / login

            res_plazo: dict[str, Resultado] = {}
            descolocados: list[str] = []
            if plazo:
                descolocados = exportar(repo, plazo, alumno / 'plazo', ejercicios, vendor, a.reubicar)
                res_plazo = ejecutar_tests(laradock, alumno / 'plazo', ejercicios, vendor, a.tiempo)
            if final != plazo:
                descolocados = exportar(repo, final, alumno / 'final', ejercicios, vendor, a.reubicar)
                res_final = ejecutar_tests(laradock, alumno / 'final', ejercicios, vendor, a.tiempo)
            else:
                res_final = res_plazo
            observaciones = [aviso_repo] if aviso_repo else []
            if not plazo:
                observaciones.append('ningún commit en plazo')
            if descolocados:
                observaciones.append(('reubicados' if a.reubicar else 'fuera de su carpeta') +
                                     ': ' + ', '.join(descolocados))
            fila['observaciones'] = '; '.join(observaciones)

            for ej in ejercicios:
                rp = res_plazo.get(ej.codigo, Resultado(0, ej.tests))
                rf = res_final.get(ej.codigo, Resultado(0, ej.tests))
                semanas, cambio, nota = 0, None, rp.nota
                if rf.nota > rp.nota and ra_de(ej.codigo) not in ras_con_plazo:
                    nota = rf.nota                      # sin plazo: cuenta la última versión
                elif rf.nota > rp.nota:
                    cambio = ultimo_cambio(repo, plazo, ej.ficheros_alumno) or fecha_commit(repo, final)
                    semanas = max(1, math.ceil((cambio - limite) / timedelta(weeks=1))) if cambio >= limite else 0
                    nota = rf.nota                      # la penalización se aplica a la nota del RA
                usada = rf if nota > rp.nota or (not plazo) else rp
                fila[ej.codigo] = nota
                notas_plazo[ej.codigo] = rp.nota
                retraso[ra_de(ej.codigo)] = max(retraso[ra_de(ej.codigo)], semanas)
                detalle.append({
                    'alumno': nombre, 'usuario_github': login, 'ejercicio': ej.codigo,
                    'tests': rf.total or rp.total or ej.tests,
                    'superados_plazo': rp.superados, 'superados_ultima_version': rf.superados,
                    'nota_plazo': rp.nota, 'nota_ultima_version': rf.nota,
                    'ultimo_cambio': f'{cambio.astimezone(ZONA):%Y-%m-%d %H:%M}' if cambio else '',
                    'semanas_retraso': semanas if nota > rp.nota else 0, 'nota_sin_penalizar': nota,
                    'tests_fallidos': ', '.join(usada.fallidos), 'error': usada.error})
            for ra in ras:
                del_ra = [ej.codigo for ej in ejercicios if ra_de(ej.codigo) == ra]
                media = sum(fila[c] for c in del_ra) / len(del_ra)
                if ra in ras_con_plazo:
                    # Lo mejor entre lo entregado en plazo y lo último con la penalización de la
                    # semana de mayor retraso de sus ejercicios.
                    en_plazo = sum(notas_plazo[c] for c in del_ra) / len(del_ra)
                    con_retraso = max(0.0, media - a.penalizacion * retraso[ra])
                    media = max(en_plazo, con_retraso)
                    fila[f'retraso_{ra}'] = retraso[ra] if con_retraso > en_plazo else 0
                fila[f'nota_{ra}'] = media
            # Media final: la de los RA, cada uno con el peso de su número de ejercicios.
            fila['nota_final'] = sum(fila[f'nota_{ra}'] * sum(1 for ej in ejercicios if ra_de(ej.codigo) == ra)
                                     for ra in ras) / len(ejercicios)
            print('    ' + ' · '.join(f'{ra} {fila[f"nota_{ra}"]:.2f}' for ra in ras) +
                  f' · media {fila["nota_final"]:.2f}')
            filas.append(fila)
    except KeyboardInterrupt:
        print('\nInterrumpido: se guardan los estudiantes ya corregidos.')
    finally:
        laradock.restaurar()

    a.salida.mkdir(parents=True, exist_ok=True)
    guardar_csv(a.salida / 'correccion_vanilla.csv', filas, a.csv_sep)
    guardar_csv(a.salida / 'correccion_vanilla_detalle.csv', detalle, a.csv_sep)
    if filas:
        informe(a.salida / 'informe_vanilla.html', filas, detalle, ejercicios,
                {'plazo': a.plazo, 'penalizacion': a.penalizacion, 'excluidos': excluidos,
                 'ras': ras, 'ras_con_plazo': ras_con_plazo})
    print(f'Resultados en {a.salida}/')


if __name__ == '__main__':
    main()

"""Publica el sitio por FTP en InfinityFree, que a veces corta la conexión.

- Sube solo lo que cambió, según un registro guardado en el hosting.
- Cada archivo va primero con un nombre temporal; reemplaza al publicado recién
  cuando llegó completo. Así un corte nunca deja un .htaccess vacío en el sitio.
- Ante un corte reconecta y reintenta. Si el despliegue no termina, el registro
  conserva lo ya subido y el siguiente continúa desde ahí.

RESUBIR_TODO=true ignora el registro y vuelve a subir todos los archivos.
"""
import ftplib
import hashlib
import json
import os
import subprocess
import sys
import time
from io import BytesIO
from pathlib import Path

RAIZ = os.environ.get('FTP_DIR', '/htdocs/').rstrip('/')
REGISTRO = '.despliegue.json'
# No se suben: lo de git, los .sql, la documentación, las pruebas y las claves.
CARPETAS_EXCLUIDAS = ('.github/', '.tmp', 'base de datos/', 'documentacion/', 'tests/')
ARCHIVOS_EXCLUIDOS = {'includes/db_config.php', 'includes/mail_config.php', 'README.md'}
IMAGENES = ('.png', '.jpg', '.jpeg', '.ico')
INTENTOS = 6
ESPERA = float(os.environ.get('FTP_ESPERA', '4'))
CORTES = (ftplib.error_temp, ftplib.error_proto, ftplib.error_reply, OSError, EOFError)


class SubidaIncompleta(OSError):
    """El hosting dijo que terminó, pero el archivo no llegó entero."""


def excluido(ruta):
    return ruta.startswith(CARPETAS_EXCLUIDAS) or ruta in ARCHIVOS_EXCLUIDOS or Path(ruta).name.startswith('.git')


def archivos_del_sitio():
    salida = subprocess.run(['git', 'ls-files', '-z'], capture_output=True, check=True).stdout.decode('utf-8')
    return [ruta for ruta in salida.split('\0') if ruta and not excluido(ruta)]


class Hosting:
    def __init__(self):
        self.ftp = None
        self.carpetas = set()

    def conectar(self):
        ftp = ftplib.FTP(timeout=60)
        ftp.connect(os.environ['FTP_SERVER'], int(os.environ.get('FTP_PORT', '21')))
        ftp.login(os.environ['FTP_USERNAME'], os.environ['FTP_PASSWORD'])
        ftp.voidcmd('TYPE I')
        self.ftp = ftp

    def cerrar(self):
        if self.ftp:
            self.ftp.close()
        self.ftp = None

    def reintentar(self, accion):
        for intento in range(1, INTENTOS + 1):
            try:
                if self.ftp is None:
                    self.conectar()
                return accion()
            except CORTES as error:
                self.cerrar()
                if intento == INTENTOS:
                    raise
                print(f'  Corte del hosting ({type(error).__name__}: {error}). Reintento {intento}.', flush=True)
                time.sleep(ESPERA * intento)

    def _tamano(self, ruta):
        try:
            self.ftp.voidcmd('TYPE I')
            return self.ftp.size(f'{RAIZ}/{ruta}')
        except ftplib.error_perm as error:
            if str(error).startswith('550'):
                return None  # No existe.
            raise

    def tamano(self, ruta):
        return self.reintentar(lambda: self._tamano(ruta))

    def _crear_carpetas(self, ruta):
        carpeta = RAIZ
        for parte in Path(ruta).parts[:-1]:
            carpeta += '/' + parte
            if carpeta in self.carpetas:
                continue
            try:
                self.ftp.mkd(carpeta)
            except ftplib.error_perm:
                pass  # Ya existía.
            self.carpetas.add(carpeta)

    def _subir(self, ruta, contenido):
        temporal = ruta + '.subiendo'
        self._crear_carpetas(ruta)
        self.ftp.storbinary(f'STOR {RAIZ}/{temporal}', BytesIO(contenido))
        llegaron = self._tamano(temporal)
        if llegaron != len(contenido):
            raise SubidaIncompleta(f'llegaron {llegaron} de {len(contenido)} bytes')
        try:
            self.ftp.rename(f'{RAIZ}/{temporal}', f'{RAIZ}/{ruta}')
        except ftplib.error_perm:
            # Algunos servidores no reemplazan al renombrar.
            self._borrar(ruta)
            self.ftp.rename(f'{RAIZ}/{temporal}', f'{RAIZ}/{ruta}')
        publicado = self._tamano(ruta)
        if publicado != len(contenido):
            raise SubidaIncompleta(f'quedaron {publicado} de {len(contenido)} bytes')

    def subir(self, ruta, contenido):
        self.reintentar(lambda: self._subir(ruta, contenido))

    def _borrar(self, ruta):
        try:
            self.ftp.delete(f'{RAIZ}/{ruta}')
        except ftplib.error_perm as error:
            if not str(error).startswith('550'):
                raise

    def borrar(self, ruta):
        self.reintentar(lambda: self._borrar(ruta))

    def leer_registro(self):
        def leer():
            datos = BytesIO()
            try:
                self.ftp.retrbinary(f'RETR {RAIZ}/{REGISTRO}', datos.write)
            except ftplib.error_perm as error:
                if str(error).startswith('550'):
                    return {}
                raise
            try:
                registro = json.loads(datos.getvalue().decode('utf-8'))
            except ValueError:
                return {}
            return registro if isinstance(registro, dict) else {}
        return self.reintentar(leer)

    def guardar_registro(self, registro):
        self.subir(REGISTRO, json.dumps(registro, ensure_ascii=False, indent=0, sort_keys=True).encode('utf-8'))


def main():
    resubir = os.environ.get('RESUBIR_TODO', '').lower() == 'true'
    hosting = Hosting()
    registro = hosting.leer_registro()
    contenidos = {ruta: Path(ruta).read_bytes() for ruta in archivos_del_sitio()}
    huellas = {ruta: hashlib.sha256(c).hexdigest() for ruta, c in contenidos.items()}

    # Lo más chico primero: una imagen pesada no demora el arreglo de una página.
    # .htaccess va al final de las páginas para no apuntar a pantallas que aún no están.
    def orden(ruta):
        return (ruta.endswith(IMAGENES), ruta == '.htaccess', len(contenidos[ruta]))

    subidos, fallidos = 0, []
    for ruta in sorted(contenidos, key=orden):
        contenido = contenidos[ruta]
        try:
            remoto = hosting.tamano(ruta)
            completo = remoto == len(contenido)
            # Sin registro previo, una imagen con el mismo tamaño se da por buena.
            igual = registro.get(ruta) == huellas[ruta] or (ruta not in registro and ruta.endswith(IMAGENES))
            if not (completo and igual) or resubir:
                motivo = 'nuevo' if remoto is None else 'actualizado' if completo or ruta in registro and registro[ruta] != huellas[ruta] else f'tenía {remoto} de {len(contenido)} bytes'
                print(f'Subiendo {ruta} ({motivo})', flush=True)
                hosting.subir(ruta, contenido)
                subidos += 1
            registro[ruta] = huellas[ruta]
        except (*CORTES, ftplib.error_perm) as error:
            hosting.cerrar()
            registro.pop(ruta, None)
            fallidos.append(ruta)
            print(f'::error::No se pudo subir {ruta}: {error}', flush=True)
            if len(fallidos) >= 5:
                print('::error::Demasiados errores seguidos: el hosting no responde.')
                break

    # Archivos que ya no existen en el proyecto. Solo los que subió este script.
    borrados = 0
    if not fallidos:
        for ruta in [r for r in registro if r not in contenidos]:
            if not excluido(ruta):
                print(f'Borrando {ruta}')
                hosting.borrar(ruta)
                borrados += 1
            del registro[ruta]

    try:
        hosting.guardar_registro(registro)
    except (*CORTES, ftplib.error_perm) as error:
        print(f'::warning::No se guardó el registro; el próximo despliegue revisa todo de nuevo: {error}')
    hosting.cerrar()
    print(f'{len(contenidos)} archivos revisados, {subidos} subidos, {borrados} borrados, {len(fallidos)} con problemas.')
    return 1 if fallidos else 0


if __name__ == '__main__':
    sys.exit(main())

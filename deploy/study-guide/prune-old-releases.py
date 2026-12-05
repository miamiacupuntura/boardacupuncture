"""Free space from old Study Guide releases, retaining the active release and two rollbacks."""

import argparse
import re
import shutil
import subprocess
from pathlib import Path

GIB = 1024**3
args = argparse.ArgumentParser(description=__doc__)
args.add_argument('--root', type=Path, default=Path('/var/www/acupuncturetests-study-guide'))
args.add_argument('--apply', action='store_true', help='Delete the old releases shown in the plan')
options = args.parse_args()
base = options.root.resolve(strict=True)
releases = base / 'releases'
if releases.is_symlink() or not releases.is_dir():
    raise SystemExit('SIN CAMBIOS. El directorio de publicaciones no es válido.')
device = releases.stat().st_dev
current_link = base / 'current'
history = base / 'deployments.log'


def inventory():
    if not current_link.is_symlink():
        raise SystemExit('SIN CAMBIOS. No se pudo identificar la publicación activa.')
    current = current_link.resolve(strict=True)
    if current.parent != releases or not (current / 'index.html').is_file():
        raise SystemExit('SIN CAMBIOS. La publicación activa no es válida.')

    records = []
    for line in history.read_text().splitlines():
        match = re.fullmatch(r'[^\t]+\t([0-9a-f]{40})', line)
        if match:
            candidate = releases / match[1]
            if (not candidate.is_symlink() and candidate.is_dir()
                    and candidate.stat().st_dev == device and (candidate / 'index.html').is_file()):
                records.append(candidate)
    recent = list(dict.fromkeys(reversed(records)))
    if current not in recent:
        raise SystemExit('SIN CAMBIOS. La publicación activa falta en el historial.')
    keep = [current, *(item for item in recent if item != current)][:3]
    return keep, [item for item in reversed(recent) if item not in keep]


keep, candidates = inventory()
free = shutil.disk_usage(releases).free
print(f'Espacio disponible: {free / GIB:.2f} GiB')
print('Se conservan:', ', '.join(path.name[:12] for path in keep))
target = 2 * GIB
if free >= target:
    print('YA HAY ESPACIO. No se eliminaron publicaciones.')
    raise SystemExit(0)

plan = []
expected = free
for path in candidates:
    size = int(subprocess.check_output(['du', '-sx', '--block-size=1', '--', str(path)], text=True).split()[0])
    plan.append((path, size))
    expected += size
    if expected >= target:
        break
if expected < target:
    raise SystemExit('SIN CAMBIOS. No hay suficientes publicaciones antiguas elegibles.')

for path, size in plan:
    print(f'Publicación antigua: {path.name} ({size / GIB:.2f} GiB)')
if not options.apply:
    print(f'VISTA PREVIA. Espacio disponible estimado: {expected / GIB:.2f} GiB. No se eliminó nada.')
    raise SystemExit(0)

if not shutil.rmtree.avoids_symlink_attacks:
    raise SystemExit('SIN CAMBIOS. Este sistema no admite el borrado seguro de directorios.')
for path, _ in plan:
    if shutil.disk_usage(releases).free >= target:
        break
    current_keep, eligible = inventory()
    if current_keep != keep or path not in eligible:
        raise SystemExit('DETENIDO. Cambió el historial de publicaciones durante la limpieza.')
    shutil.rmtree(path)
    print(f'Eliminada: {path.name}')
remaining = shutil.disk_usage(releases).free
print(f'Espacio disponible: {remaining / GIB:.2f} GiB')
if remaining < target:
    raise SystemExit('REVISAR. El espacio liberado fue menor que el estimado.')
print('LISTO PARA REINTENTAR EL DESPLIEGUE.')

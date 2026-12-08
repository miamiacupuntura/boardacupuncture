#!/usr/bin/env python3
"""Install temporary PHP timing checkpoints for Moodle's Study by Domain page."""

import argparse
import grp
import os
import re
import shutil
import stat
import subprocess
import tempfile
import time
from pathlib import Path

LOG = Path('/dev/shm/acupuncture-herbology-domains-timing.log')
BEGIN = b'// BEGIN study-by-domain timing'
END = b'// END study-by-domain timing'
MARKS = (
    (rb'^\$clinicalcasesbankpath\s*=', b'antes_casos'),
    (rb'^\$domainbankdirectory\s*=', b'antes_bancos_dominios'),
    (rb'^[ \t]*\$domaincandidatepath\s*=', b'antes_candidatos'),
    (rb'^[ \t]*\$questionrevisionstore\s*=\s*is_array\(\$attemptpreloadedstore\)', b'antes_revisiones'),
    (rb'^[ \t]*\$domainbank\[\x27domains\x27\]\s*=\s*block_myprogress_herbology_merge_custom_questions\(',
     b'antes_preguntas_personalizadas'),
    (rb'^[ \t]*\$domainbank\[\x27domains\x27\]\s*=\s*block_myprogress_herbology_apply_revisions_to_domains\(',
     b'antes_aplicar_revisiones'),
    (rb'^[ \t]*foreach \(\$publishedsimulationexams as &\$publishedsimulationexam\)',
     b'antes_preparar_examenes'),
    (rb'^// Frozen Exam 1 snapshot adapter v1', b'antes_version_examen_1'),
    (rb'^\$selecteddomain\s*=\s*null;', b'antes_filtrar_dominios'),
    (rb'^\$domainperpage\s*=', b'dominios_preparados'),
    (rb'^[ \t]*\$studentcoveragecachepath\s*=', b'antes_inventario'),
    (rb'^\$pagetitle\s*=', b'antes_titulo'),
    (rb'^\$formulaquestionbankpath\s*=', b'datos_preparados'),
)
START = b"""$studyDomainMark = null;
if ($track === 'domains' && time() <= __EXPIRES__) {
    $studyDomainStart = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
    $studyDomainTimes = [];
    $studyDomainMark = static function (string $label) use ($studyDomainStart, &$studyDomainTimes): void {
        $studyDomainTimes[$label] = round((microtime(true) - $studyDomainStart) * 1000, 1);
    };
    $studyDomainMark('inicio_php');
    register_shutdown_function(static function () use ($studyDomainMark, &$studyDomainTimes): void {
        $studyDomainMark('fin_php');
        $timingFile = '/dev/shm/acupuncture-herbology-domains-timing.log';
        if (is_file($timingFile) && !is_link($timingFile) && is_writable($timingFile)) {
            file_put_contents($timingFile, json_encode($studyDomainTimes) . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    });
}"""


def instrument(source):
    # Remove only previous blocks from this installer before refreshing the timing window.
    previous = re.compile(rb'(?m)^' + BEGIN + rb'\r?\n.*?^' + END + rb'\r?\n', re.S)
    clean = previous.sub(b'', source)
    newline = b'\r\n' if b'\r\n' in clean else b'\n'
    starts = list(re.finditer(rb"(?m)^\$track\s*=\s*optional_param\('track', 'herbs', PARAM_ALPHA\);\r?\n", clean))
    if len(starts) != 1:
        raise ValueError('No se encontró la entrada de la ruta Study by Domain.')
    start = START.replace(b'__EXPIRES__', str(int(time.time()) + 900).encode())
    insertions = [(starts[0].end(), start)]
    for anchor, label in MARKS:
        matches = list(re.finditer(anchor, clean, re.M))
        if len(matches) != 1:
            raise ValueError(f'No se pudo localizar el punto {label.decode()}.')
        insertions.append((matches[0].start(), b"if ($studyDomainMark !== null) { $studyDomainMark('" + label + b"'); }"))
    for offset, code in sorted(insertions, reverse=True):
        block = newline.join([BEGIN, *code.split(b'\n'), END, b''])
        clean = clean[:offset] + block + clean[offset:]
    return clean


def prepare_log():
    descriptor = os.open(LOG, os.O_WRONLY | os.O_CREAT | os.O_NOFOLLOW | os.O_NONBLOCK, 0o660)
    try:
        metadata = os.fstat(descriptor)
        if not stat.S_ISREG(metadata.st_mode) or metadata.st_uid != os.geteuid():
            raise ValueError('El archivo de medición existente no pertenece al instalador.')
        os.fchown(descriptor, -1, grp.getgrnam('www-data').gr_gid)
        os.fchmod(descriptor, 0o660)
        os.ftruncate(descriptor, 0)
    finally:
        os.close(descriptor)


def install(page, backup_directory, remove):
    original = page.read_bytes()
    if remove:
        pattern = re.compile(rb'(?m)^' + BEGIN + rb'\r?\n.*?^' + END + rb'\r?\n', re.S)
        updated = pattern.sub(b'', original)
    else:
        updated = instrument(original)
    if updated == original:
        print('Sin cambios.')
        return
    with tempfile.TemporaryDirectory(prefix='.medir-dominios-', dir=page.parent) as temp:
        draft = Path(temp) / page.name
        draft.write_bytes(updated)
        subprocess.run(['php', '-l', str(draft)], check=True)
        owner = page.stat()
        os.chown(draft, owner.st_uid, owner.st_gid)
        os.chmod(draft, owner.st_mode & 0o7777)
        if page.read_bytes() != original:
            raise ValueError('El archivo cambió durante la revisión.')
        backup_directory.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='medir-dominios-', dir=backup_directory)) / page.name
        shutil.copy2(page, backup)
        if not remove:
            prepare_log()
        os.replace(draft, page)
    print('MEDICIÓN RETIRADA.' if remove else 'MEDICIÓN ACTIVA durante 15 minutos.')
    print('Respaldo:', backup)
    if not remove:
        print('Registro:', LOG)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--page', type=Path, default=Path('/var/www/html/moodle/blocks/menu/herbology-board.php'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    parser.add_argument('--remove', action='store_true')
    args = parser.parse_args()
    try:
        install(args.page.resolve(strict=True), args.backups, args.remove)
    except (OSError, ValueError, KeyError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'SIN CAMBIOS EN MOODLE. {error}')

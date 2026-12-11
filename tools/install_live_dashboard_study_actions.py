#!/usr/bin/env python3
"""Extend the installed Board cards while retaining the published dashboard source."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path
from urllib.request import urlopen


FILES = (
    ('dashboard-study-actions.php', b'function block_menu_dashboard_study_links'),
    ('foundations-exam-history.php', b'$sectionswithexams'),
    ('live-dashboard-study-actions.php', b'function block_menu_extend_live_dashboard'),
    ('live-dashboard-study-actions.js', b'data-live-dashboard-study-actions'),
)
CLASS = re.compile(rb'^class[ \t]+block_menu[ \t]+extends[ \t]+block_base\b', re.MULTILINE)
RETURN = re.compile(rb'(?m)^([ \t]*)return[ \t]+\$this->content;')
INCLUDE = b"require_once(__DIR__ . '/live-dashboard-study-actions.php');"
CALL = b'return block_menu_extend_live_dashboard($this->content);'


def dashboard_update(source):
    if b'Smart Study Tools' not in source or b'Comprehensive Review' not in source:
        raise ValueError('No se reconoció el dashboard publicado. El archivo sigue intacto.')
    if INCLUDE in source and CALL in source:
        return source
    classes = list(CLASS.finditer(source))
    if len(classes) != 1 or not RETURN.search(source):
        raise ValueError('No se reconoció el punto de integración en block_menu.php. El archivo sigue intacto.')
    newline = b'\r\n' if b'\r\n' in source else b'\n'
    start = classes[0].start()
    updated = source[:start] + INCLUDE + newline + newline + source[start:]
    return RETURN.sub(lambda match: match[1] + CALL, updated)


def install(args):
    dashboard = (args.moodle / 'blocks/menu/block_menu.php').resolve(strict=True)
    previous = {dashboard: dashboard.read_bytes()}
    updated = dashboard_update(previous[dashboard])
    changes = {}
    for name, marker in FILES:
        path = dashboard.parent / name
        previous[path] = path.read_bytes() if path.is_file() else None
        with urlopen(f'{args.source_url.rstrip("/")}/blocks/menu/{name}', timeout=40) as response:
            content = response.read()
        if marker not in content:
            raise ValueError(f'El archivo descargado no corresponde a {name}.')
        if content != previous[path]:
            changes[path] = content
    if updated != previous[dashboard]:
        changes[dashboard] = updated
    if not changes:
        print('Los botones del Dashboard ya están instalados.')
        return

    with tempfile.TemporaryDirectory(prefix='.dashboard-study-actions-', dir=dashboard.parent) as work:
        drafts = {}
        for target, content in changes.items():
            draft = Path(work) / target.name
            draft.write_bytes(content)
            if target.suffix == '.php':
                subprocess.run(['php', '-l', str(draft)], check=True)
            if target.is_file():
                metadata = target.stat()
                os.chown(draft, metadata.st_uid, metadata.st_gid)
                shutil.copymode(target, draft)
            else:
                draft.chmod(0o644)
            drafts[target] = draft

        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='dashboard-study-actions-', dir=args.backups))
        for target in drafts:
            current = target.read_bytes() if target.is_file() else None
            if current != previous[target]:
                raise ValueError(f'{target.name} cambió durante la instalación.')
            if current is not None:
                shutil.copy2(target, backup / target.name)
        published = []
        try:
            for target, draft in drafts.items():
                os.replace(draft, target)
                published.append(target)
        except OSError:
            for target in reversed(published):
                saved = backup / target.name
                if saved.is_file():
                    shutil.copy2(saved, target)
                else:
                    target.unlink()
            raise
    print('Instalado. Abre Dashboard → NCBAHM Comprehensive Review.')
    print(f'Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-url', required=True)
    parser.add_argument('--moodle', type=Path, default='/var/www/html/moodle')
    parser.add_argument('--backups', type=Path, default='/var/backups/acupuncturetests')
    try:
        install(parser.parse_args())
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo instalar la actualización del Dashboard. {error}') from error

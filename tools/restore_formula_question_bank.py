#!/usr/bin/env python3
"""Restore a missing question bank in the active Study Guide release."""

import argparse
import os
import re
import tempfile
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import unquote, urlsplit
from zipfile import ZIP_DEFLATED, ZipFile

BANK = ('formula-question-bank.html', 'formula-question-bank-es.html', 'formula-question-bank.js')
DUI_YAO = ('dui-yao-practice.html', 'dui-yao-practice-es.html')
ID = re.compile(r'[0-9a-f]{40}')
SCRIPT_ASSET = re.compile(r"""['"`]([\w./-]+\.(?:json|css|js|mjs|woff2?|svg|png|webp))(?:[?#][^'"`\s]*)?['"`]""")


class Assets(HTMLParser):
    def __init__(self):
        super().__init__()
        self.paths = []

    def handle_starttag(self, tag, attrs):
        attributes = dict(attrs)
        if tag in {'script', 'img', 'source'} and attributes.get('src'):
            self.paths.append(attributes['src'])
        if tag == 'link' and attributes.get('rel') in {'stylesheet', 'preload', 'modulepreload'}:
            if attributes.get('href'):
                self.paths.append(attributes['href'])


def release_candidates(base, releases, active):
    history = base / 'deployments.log'
    if history.is_file():
        recorded = [line.rpartition('\t')[2] for line in history.read_text().splitlines()]
    else:
        recorded = []
    directories = (
        candidate for candidate in releases.iterdir()
        if ID.fullmatch(candidate.name) and not candidate.is_symlink() and candidate.is_dir()
    )
    names = dict.fromkeys([*reversed(recorded), *(path.name for path in
                         sorted(directories, key=lambda path: path.stat().st_mtime, reverse=True))])
    for name in names:
        if ID.fullmatch(name):
            candidate = releases / name
            if candidate != active and not candidate.is_symlink() and candidate.is_dir():
                yield candidate


def relative_asset(value, parent):
    link = urlsplit(value)
    if link.scheme or link.netloc or not link.path:
        return None
    path = unquote(link.path)
    if path.startswith('/study-guide/'):
        relative = Path(path[len('/study-guide/'):])
    elif path.startswith('/'):
        return None
    else:
        relative = parent / path
    normalized = Path(os.path.normpath(relative))
    if normalized.is_absolute() or '..' in normalized.parts:
        return None
    return normalized


def is_inside(path, root):
    resolved = path.resolve()
    return resolved == root or root in resolved.parents


def is_file(root, relative):
    file = root / relative
    return file.is_file() and file.stat().st_size > 0 and is_inside(file, root)


def inventory(source, active):
    pending = [(Path('comparisons') / name, True) for name in BANK]
    used = set()
    while pending:
        relative, required = pending.pop()
        if relative in used:
            continue
        if not is_file(source, relative):
            if required and not is_file(active, relative):
                raise ValueError(f'Falta {relative} en la copia y en la publicación activa.')
            continue
        used.add(relative)
        extension = relative.suffix
        if extension not in {'.html', '.js', '.mjs'}:
            continue
        text = (source / relative).read_text()
        if extension == '.html':
            parser = Assets()
            parser.feed(text)
            references = [(value, True) for value in parser.paths]
            references.extend((value, True) for value in SCRIPT_ASSET.findall(text) if value.endswith('.json'))
        else:
            references = [(value, value.endswith('.json')) for value in SCRIPT_ASSET.findall(text)]
        for value, mandatory in references:
            target = relative_asset(value, relative.parent)
            if target is not None:
                pending.append((target, mandatory))
    return sorted(used)


def bank_assets(source, active, core, paths):
    # Keep the original bank data independent from data used by the live practice page.
    private_data = {
        path: path.with_name('formula-question-bank-' + path.name)
        for path in paths
        if path.suffix == '.json'
        and not path.name.startswith('formula-question-bank-')
    }
    assets = {}
    for relative in paths:
        destination = private_data.get(relative, relative)
        owned = relative in core or destination.name.startswith('formula-question-bank')
        if not owned and is_file(active, destination):
            continue
        source_file = source / relative
        if relative.suffix not in {'.html', '.js', '.mjs'} or not private_data:
            assets[destination] = source_file.read_bytes()
            continue

        def replace_data(match):
            value = match[1]
            private = private_data.get(relative_asset(value, relative.parent))
            if private is None:
                return match[0]
            start, end = match.span(1)
            start -= match.start()
            end -= match.start()
            directory = value[:value.rfind('/') + 1]
            return match[0][:start] + directory + private.name + match[0][end:]

        assets[destination] = SCRIPT_ASSET.sub(replace_data, source_file.read_text()).encode('utf-8')
    return assets


def restore(base, export_dir):
    releases = base / 'releases'
    link = base / 'current'
    if not link.is_symlink() or releases.resolve() != releases:
        raise ValueError('No se pudo identificar el directorio activo de publicaciones.')
    active = link.resolve(strict=True)
    if active.parent != releases or not ID.fullmatch(active.name):
        raise ValueError('La publicación activa no coincide con la estructura esperada.')

    core = [Path('comparisons') / name for name in BANK]
    if all(is_file(active, relative) for relative in core):
        print('Los tres archivos principales ya existen. No se reemplazó ningún archivo.')
        return

    source = next((release for release in release_candidates(base, releases, active)
                   if all(is_file(release, relative) for relative in core)), None)
    if source is None:
        raise ValueError('No encontré una publicación anterior con los tres archivos del banco.')

    paths = inventory(source, active)
    assets = bank_assets(source, active, core, paths)
    missing = []
    for relative, content in sorted(assets.items()):
        current = active / relative
        if current.exists():
            if not is_file(active, relative) or current.read_bytes() != content:
                raise ValueError(f'El archivo activo {relative} difiere de la copia. No se reemplazó.')
        elif current.is_symlink() or not is_inside(current.parent, active):
            raise ValueError(f'Ruta de destino no disponible: {relative}.')
        else:
            missing.append(relative)

    export_dir.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(dir=active, prefix='.restaurar-banco-') as temp:
        staging = Path(temp)
        staged = []
        for number, relative in enumerate(missing):
            draft = staging / str(number)
            draft.write_bytes(assets[relative])
            draft.chmod(0o644)
            staged.append((relative, draft))

        export_fd, export_name = tempfile.mkstemp(
            prefix='formula-question-bank-recovered-', suffix='.zip', dir=export_dir
        )
        export = Path(export_name)
        with os.fdopen(export_fd, 'wb') as archive:
            with ZipFile(archive, 'w', compression=ZIP_DEFLATED) as bundle:
                for relative, content in sorted(assets.items()):
                    bundle.writestr('study-guide/' + relative.as_posix(), content)

        installed = []
        try:
            for relative, draft in sorted(staged, key=lambda entry: entry[0].suffix == '.html'):
                if link.resolve(strict=True) != active:
                    raise ValueError('La publicación activa cambió mientras se copiaban los archivos.')
                destination = active / relative
                destination.parent.mkdir(parents=True, exist_ok=True)
                os.link(draft, destination)
                installed.append(destination)
        except (ValueError, OSError):
            for destination in reversed(installed):
                destination.unlink()
            raise

    print(f'Copia recuperada: {source.name}')
    for relative in missing:
        print(f'Restaurado: {relative}')
    print(f'Archivo para conservar el banco en GitHub: {export}')


def dui_yao_sources(base, active, backup_dir, explicit):
    historical = [release / 'comparisons' for release in release_candidates(base, base / 'releases', active)]
    old_web_roots = [Path('/var/www/html/moodle/study-guide/comparisons'), Path('/var/www/html/study-guide/comparisons')]
    backups = sorted(
        {page.parent for name in DUI_YAO for page in backup_dir.rglob(name) if page.is_file()},
        key=lambda directory: directory.stat().st_mtime, reverse=True,
    )
    return dict.fromkeys(path.resolve() for path in [*explicit, *historical, *old_web_roots, *backups])


def dui_yao_assets(source, active):
    comparison = Path('comparisons')
    targets = {comparison / name for name in DUI_YAO if is_file(source, Path(name))}
    targets.update(
        comparison / path.name for path in source.glob('dui-yao-practice*')
        if path.suffix in {'.css', '.js', '.mjs', '.json'} and is_file(source, Path(path.name))
    )
    pending = [(target, True) for target in targets]
    assets = {}
    seen = set()
    while pending:
        relative, required = pending.pop()
        if relative in seen:
            continue
        # Original copies may be a release's comparisons/ directory or a flat backup.
        local = source / relative.name if relative.parent == comparison else source.parent / relative
        if is_file(active, relative):
            existing = active / relative
            if relative.suffix in {'.html', '.js', '.mjs', '.json'}:
                pending_source = existing
            else:
                seen.add(relative)
                continue
        elif local.is_file() and local.stat().st_size > 0 and is_inside(local, source.parent):
            pending_source = local
            assets[relative] = local.read_bytes()
        elif required:
            raise ValueError(f'La copia de Dui Yao requiere {relative}, que falta.')
        else:
            continue
        seen.add(relative)
        if relative.suffix not in {'.html', '.js', '.mjs', '.json'}:
            continue
        text = pending_source.read_text()
        references = []
        if relative.suffix == '.html':
            parser = Assets()
            parser.feed(text)
            references.extend((reference, True) for reference in parser.paths)
        references.extend((reference, reference.endswith(('.json', '.js', '.mjs'))) for reference in SCRIPT_ASSET.findall(text))
        for reference, mandatory in references:
            target = relative_asset(reference, relative.parent)
            if target is not None:
                pending.append((target, mandatory))
    return assets


def restore_dui_yao(base, backup_dir, explicit):
    link = base / 'current'
    active = link.resolve(strict=True)
    releases = base / 'releases'
    if not link.is_symlink() or releases.resolve() != releases or active.parent != releases or not ID.fullmatch(active.name):
        raise ValueError('No se pudo identificar la publicación activa de Study Guide.')

    sources = dui_yao_sources(base, active, backup_dir, explicit)
    candidates = [path for path in sources if path != active / 'comparisons' and path.is_dir()]
    candidates.sort(key=lambda path: not all(is_file(path, Path(name)) for name in DUI_YAO))
    entry = Path('comparisons') / DUI_YAO[0]
    if is_file(active, entry):
        candidates.insert(0, active / 'comparisons')
    else:
        candidates = [path for path in candidates if is_file(path, Path(DUI_YAO[0]))]
    failures = []
    for source in candidates:
        try:
            assets = dui_yao_assets(source, active)
        except ValueError as error:
            failures.append(str(error))
            continue
        if entry in assets or is_file(active, entry):
            break
    else:
        detail = ' ' + failures[0] if failures else ''
        raise ValueError('No encontré una copia utilizable del cuestionario Dui Yao.' + detail)

    with tempfile.TemporaryDirectory(dir=base, prefix='.restaurar-dui-yao-') as temp:
        installed = []
        try:
            for number, (relative, contents) in enumerate(sorted(assets.items(), key=lambda item: item[0].suffix == '.html')):
                destination = active / relative
                if link.resolve(strict=True) != active or not is_inside(destination.parent, active):
                    raise ValueError('La publicación o el destino cambió durante la restauración.')
                if not destination.parent.is_dir():
                    raise ValueError(f'Falta el directorio de destino de {relative}.')
                draft = Path(temp) / str(number)
                draft.write_bytes(contents)
                draft.chmod(0o644)
                os.link(draft, destination)
                installed.append(destination)
        except (OSError, ValueError):
            for destination in reversed(installed):
                destination.unlink()
            raise
    for relative in assets:
        print(f'Restaurado: {relative}')
    print(f'Cuestionario de Dui Yao disponible. Copia de origen: {source}')
    if not is_file(active, Path('comparisons') / DUI_YAO[1]):
        print('La página en español no está disponible en la copia recuperada.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=Path, default=Path('/var/www/acupuncturetests-study-guide'))
    parser.add_argument('--export-dir', type=Path, default=Path('/var/backups/acupuncturetests'))
    parser.add_argument('--bank', choices=['formulas', 'dui-yao'], default='formulas')
    parser.add_argument('--source', type=Path, action='append', default=[], help='Directorio con una copia del cuestionario Dui Yao.')
    args = parser.parse_args()
    try:
        base = args.root.resolve(strict=True)
        if args.bank == 'dui-yao':
            restore_dui_yao(base, args.export_dir, args.source)
        else:
            restore(base, args.export_dir)
    except (OSError, ValueError) as error:
        raise SystemExit(f'SIN CAMBIOS EN LA GUÍA. {error}')

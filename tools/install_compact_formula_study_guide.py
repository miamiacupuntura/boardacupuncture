#!/usr/bin/env python3
"""Install the compact audio layout on Moodle's Formula Study Guide page."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from contextlib import ExitStack
from pathlib import Path
from urllib.request import urlopen


ASSETS = ('formula-study-guide-compact.js', 'formula-study-guide-compact.css')
TAG = '<script defer src="/study-guide/comparisons/formula-study-guide-compact.js?v=12"></script>'
PREVIOUS_TAGS = [TAG.replace('?v=12', f'?v={version}') for version in range(1, 12)]
MOODLE_TAG = TAG.replace('/study-guide/comparisons/', '/blocks/myprogress/')
HERB_STYLE = """<style id="single-herbs-short-header">
.single-herbs-guide { margin-top: 12px !important; }
.single-herbs-guide__top {
    padding: 12px 16px !important;
    margin-bottom: 10px !important;
    gap: 8px 16px !important;
}
.single-herbs-guide__top :is(h1,h2) {
    font-size: clamp(1.4rem, 3vw, 2rem) !important;
    margin: 0 0 4px !important;
}
.single-herbs-guide__top .single-herbs-guide__actions {
    gap: 6px !important;
    margin-top: 6px !important;
}
.single-herbs-guide__top [data-study-guide-audio="single-herbs"] {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 8px;
    margin: 4px 0 !important;
}
.single-herbs-guide__top audio {
    max-width: 100%;
    height: 36px;
}
:where(div,nav):has(> #herbology-resource-toolbar:only-child) {
    padding-block: 5px !important;
    margin-bottom: 8px !important;
}
@media (max-width: 720px) {
    .single-herbs-guide__top { padding: 10px 12px !important; }
}
</style>"""
HERB_READER = """<script id="single-herbs-short-reader">
(() => {
    function foldReader() {
        const main = document.getElementById("region-main") || document.body;
        const title = [...main.querySelectorAll("h2,h3,h4,strong,span,div")].find(node =>
            /^(Escuchar esta guía|Listen to this (Study )?Guide)$/i.test(node.textContent.trim()));
        if (!title) return false;
        const details = title.closest("details");
        if (details && title.closest("summary")) {
            details.open = false;
            return true;
        }

        for (let panel = title.parentElement; panel && panel !== main; panel = panel.parentElement) {
            const buttons = [...panel.querySelectorAll("button")];
            const toggle = buttons.find(button =>
                button.hasAttribute("aria-expanded") ||
                /^[+−–-]$/.test(button.textContent.trim()));
            if (!toggle || panel.querySelectorAll("select").length < 2) continue;

            const expanded = () => toggle.hasAttribute("aria-expanded") ?
                toggle.getAttribute("aria-expanded") === "true" : /^[−–-]$/.test(toggle.textContent.trim());
            if (expanded()) toggle.click();
            return !expanded();
        }
        return false;
    }

    function start() {
        let folded = false;
        const observer = new MutationObserver(update);
        function update() {
            if (!folded && foldReader()) {
                folded = true;
                observer.disconnect();
            }
        }
        observer.observe(document.body, {childList: true, subtree: true});
        update();
        window.addEventListener("load", update, {once: true});
        setTimeout(() => observer.disconnect(), 5000);
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", start, {once: true});
    } else {
        start();
    }
})();
</script>"""
AUDIO = re.compile(r'echo[ \t]+[\'\"][^\n]*data-study-guide-review="(?:formulas-categories|single-herbs(?:-list)?)"[^\n]*?</script>[\'\"][ \t]*;')
HEADER = re.compile(r'\becho\s+\$OUTPUT->header\(\)\s*;')


def update_page(source, tag):
    if f"echo '{tag}';" in source:
        return source
    for previous in (*PREVIOUS_TAGS, TAG, MOODLE_TAG, HERB_STYLE):
        if source.count(f"echo '{previous}';") == 1:
            return source.replace(previous, tag, 1)
    if ASSETS[0] in source:
        raise ValueError('La página ya incluye otra versión del diseño compacto.')
    locations = list(AUDIO.finditer(source)) or list(HEADER.finditer(source))
    if len(locations) != 1:
        raise ValueError('No se pudo identificar un punto único para cargar el diseño en la guía.')
    position = locations[0].end()
    return source[:position] + f"\necho '{tag}';\n" + source[position:]


def install(args):
    filename = args.page
    page = args.moodle / 'blocks/myprogress' / filename
    previous = page.read_bytes()
    single_herbs = filename == 'single-herbs-study-guide.php'
    tag = HERB_STYLE + HERB_READER if single_herbs else TAG
    updated = update_page(previous.decode('utf-8'), tag).encode('utf-8')
    if not single_herbs and not args.source_url:
        raise ValueError('Indica --source-url para descargar los archivos de diseño.')
    release = None if single_herbs else args.guide.resolve(strict=True)
    changes = {}
    for name in (() if single_herbs else ASSETS):
        with urlopen(f'{args.source_url.rstrip("/")}/{name}', timeout=40) as response:
            content = response.read(128 * 1024)
        if b'formula-study-compact-options' not in content:
            raise ValueError(f'El archivo descargado no contiene el diseño esperado: {name}.')
        target = release / 'comparisons' / name
        if not target.is_file() or target.read_bytes() != content:
            changes[target] = content
    if previous != updated:
        changes[page] = updated

    with ExitStack() as stack:
        drafts = {}
        for target, content in changes.items():
            parent = stack.enter_context(tempfile.TemporaryDirectory(prefix='.formula-compact-', dir=target.parent))
            draft = Path(parent) / target.name
            draft.write_bytes(content)
            if target.is_file():
                shutil.copystat(target, draft)
                owner = target.stat()
                os.chown(draft, owner.st_uid, owner.st_gid)
            else:
                draft.chmod(0o644)
            drafts[target] = draft
        subprocess.run(['php', '-l', str(drafts.get(page, page))], check=True)
        if not changes:
            print('El diseño compacto ya estaba instalado.')
            return

        if page.read_bytes() != previous or (release is not None and args.guide.resolve(strict=True) != release):
            raise ValueError('La página activa cambió durante la instalación.')
        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='formula-study-guide-compact-', dir=args.backups))
        for target in drafts:
            if target.is_file():
                shutil.copy2(target, backup / target.name)
        installed = []
        try:
            for target, draft in drafts.items():
                os.replace(draft, target)
                installed.append(target)
        except OSError:
            for target in reversed(installed):
                saved = backup / target.name
                if saved.is_file():
                    shutil.copy2(saved, target)
                else:
                    target.unlink()
            raise
    if single_herbs:
        print('Espaciado compacto instalado. El panel de lectura empieza plegado.')
    else:
        print('Instalado. El título, el audio y los enlaces de la guía comparten una cabecera compacta.')
    print(f'Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-url')
    parser.set_defaults(page='formulas-study-guide.php')
    pages = parser.add_mutually_exclusive_group()
    pages.add_argument('--single-herbs', dest='page', action='store_const', const='single-herbs-study-guide.php',
                       help='Aplicar el diseño a la guía de hierbas individuales.')
    pages.add_argument('--single-herbs-list', dest='page', action='store_const', const='single-herbs-list.php',
                       help='Aplicar el diseño a la lista de hierbas individuales.')
    parser.add_argument('--moodle', type=Path, default='/var/www/html/moodle')
    parser.add_argument('--guide', type=Path, default='/var/www/acupuncturetests-study-guide/current')
    parser.add_argument('--backups', type=Path, default='/var/backups/acupuncturetests')
    try:
        install(parser.parse_args())
    except (ValueError, OSError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo instalar el diseño compacto. {error}') from error

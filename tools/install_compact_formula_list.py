#!/usr/bin/env python3
"""Compact the Moodle Formula List and update its bilingual audio review."""

import argparse
import hashlib
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path
from urllib.request import urlopen

MEDIA = 'formula-list-compact'
DIGESTS = {
    'en': 'bb49df7b83ccc51feba0a65497dc41532f612734efbc3860a5cab1628da55023',
    'es': '7c5c40a54e9b9029d3066e2201dd2c82b2a3c47e415c7e6e3b58d8871f51b8b7',
}
LEGACY = re.compile(
    r"""echo[ \t]+'<script defer src="/study-guide/comparisons/study-guide-audio-review\.js"""
    r"""(?:\?v=[^"\s]+)?" data-study-guide-review="formula-list"></script>';"""
)

PAGE = """
?>
<style>
.formula-list-compact-hero {
    padding: 14px 20px !important;
    margin-bottom: 10px !important;
}
.formula-list-compact-hero > :is(h1,h2) {
    font-size: clamp(1.65rem, 3vw, 2.1rem);
    margin: 0 0 4px !important;
}
.formula-list-compact-hero > p { margin: 0 0 8px !important; }
.formula-list-compact-review {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 12px;
    margin: 0;
}
.formula-list-compact-review audio { width: min(320px, 100%); height: 42px; }
.formula-list-compact-controls {
    padding: 10px 14px !important;
    margin-top: 0 !important;
    margin-bottom: 10px !important;
}
</style>
<script data-formula-list-compact>
document.addEventListener('DOMContentLoaded', () => {
    const main = document.querySelector('#region-main, main');
    if (!main) return;

    const normalize = value => value.normalize('NFD').replace(/[\\u0300-\\u036f]/g, '')
        .toLowerCase().replace(/[^a-z]+/g, ' ').trim();
    const headings = [...main.querySelectorAll('h1, h2')].filter(element =>
        /^(?:formula list|lista (?:de )?formulas)$/.test(normalize(element.textContent))
    );
    const heading = headings.find(element => element.nextElementSibling?.matches('p')) || headings[0];
    if (heading) {
        const params = new URLSearchParams(location.search);
        const language = params.get('ui') || params.get('lang') || document.documentElement.lang;
        const spanish = normalize(heading.textContent).startsWith('lista') || /^es(?:[-_]|$)/i.test(language);
        const title = spanish ? 'Repaso en audio' : 'Audio Review';
        const review = document.createElement('div');
        review.className = 'formula-list-compact-review';
        review.dataset.studyGuideAudio = 'formula-list';
        const label = document.createElement('strong');
        label.textContent = title;
        const audio = document.createElement('audio');
        audio.controls = true;
        audio.preload = 'metadata';
        audio.setAttribute('aria-label', title);
        audio.src = <?php echo json_encode((new moodle_url('/blocks/myprogress/formula-list-compact-en.mp3'))->out(false), JSON_HEX_TAG); ?>
            .replace(/-en\\.mp3$/, spanish ? '-es.mp3' : '-en.mp3');
        review.append(label, audio);

        const intro = heading.nextElementSibling;
        if (intro?.matches('p') && !heading.parentElement.querySelector('form, table')) {
            heading.parentElement.classList.add('formula-list-compact-hero');
            if (/appendix c|apendice c/.test(normalize(intro.textContent))) {
                intro.textContent = spanish ? 'Busca por nombre, patrón o acción, o explora por capítulo.'
                    : 'Search by name, pattern, or action, or browse by chapter.';
            }
            intro.after(review);
        } else {
            heading.after(review);
        }
    }

    const labels = [
        /^(?:guideline|guia(?: oficial)?|(?:en la )?guia|oficial(?:es)?)(?: formulas)?$/,
        /^(?:displayed|mostrad[ao]s?|visibles?|resultados|en pantalla|formulas (?:mostradas|visibles))$/,
        /^(?:bensky chapters|chapters of bensky|capitulos(?: de)? bensky)$/,
    ];
    const counters = [...main.querySelectorAll('div, section, ul, dl')].find(group => {
        const cards = [...group.children];
        return cards.length === labels.length &&
            !group.querySelector('a, button, input, select, [tabindex]') &&
            cards.every(card => /\\d/.test(card.textContent)) &&
            labels.every(label => cards.some(card => label.test(normalize(card.textContent))));
    });
    if (counters) {
        const controls = counters.parentElement;
        if (controls.matches('form') || controls.querySelector('form')) {
            controls.classList.add('formula-list-compact-controls');
        }
        counters.remove();
    }
}, {once: true});
</script>
<?php
"""


def update_page(original):
    source = original.decode('utf-8')
    if '<script data-formula-list-compact>' in source:
        return original
    matches = list(LEGACY.finditer(source))
    if len(matches) != 1:
        raise ValueError('No se identificó el reproductor instalado de Formula List.')
    block = PAGE.replace('\n', '\r\n') if b'\r\n' in original else PAGE
    match = matches[0]
    return (source[:match.start()] + block + source[match.end():]).encode('utf-8')


def load_audio(name, digest, args):
    if args.audio_dir is not None:
        data = (args.audio_dir / name).read_bytes()
    else:
        with urlopen(args.audio_url.rstrip('/') + '/' + name, timeout=30) as response:
            data = response.read(2 * 1024 * 1024)
    if hashlib.sha256(data).hexdigest() != digest:
        raise ValueError(f'La grabación {name} no coincide con la versión esperada.')
    return data


def install(args):
    plugin = args.root / 'blocks' / 'myprogress'
    page = plugin / 'formula-list.php'
    original = page.read_bytes()
    updated = update_page(original)
    audio = {}
    for language, digest in DIGESTS.items():
        dest = plugin / f'{MEDIA}-{language}.mp3'
        if not dest.exists():
            audio[dest] = load_audio(dest.name, digest, args)
        elif hashlib.sha256(dest.read_bytes()).hexdigest() != digest:
            raise ValueError(f'Ya existe una grabación diferente en {dest.name}.')
    if original == updated and not audio:
        print('YA INSTALADO. Formula List tiene el diseño compacto y el audio actualizado.')
        return

    with tempfile.TemporaryDirectory(prefix='.formula-list-compact-', dir=plugin) as directory:
        stage = Path(directory)
        draft = stage / page.name
        draft.write_bytes(updated)
        subprocess.run(['php', '-l', str(draft)], check=True)
        metadata = page.stat()
        os.chown(draft, metadata.st_uid, metadata.st_gid)
        shutil.copymode(page, draft)
        for path, data in audio.items():
            asset = stage / path.name
            asset.write_bytes(data)
            asset.chmod(0o644)
        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='formula-list-compact-', dir=args.backups)) / page.name
        shutil.copy2(page, backup)
        if page.read_bytes() != original:
            raise ValueError('Formula List cambió durante la preparación.')
        for path in audio:
            os.link(stage / path.name, path)
        if updated != original:
            os.replace(draft, page)
    print('INSTALADO. Formula List tiene el diseño compacto y el audio actualizado.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    source = parser.add_mutually_exclusive_group(required=True)
    source.add_argument('--audio-dir', type=Path)
    source.add_argument('--audio-url')
    try:
        install(parser.parse_args())
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo completar la instalación. {error}')

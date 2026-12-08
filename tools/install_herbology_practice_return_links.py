#!/usr/bin/env python3
"""Add a link back to each Herbology Practice audio review."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

PHP = r'<\?(?:php|=)[\s\S]*?\?>'
ANCHOR = re.compile(rf'<a\b(?P<attributes>(?:{PHP}|[^<>])*?)>(?P<label>(?:{PHP}|[^<>])*)</a>', re.I)
MARKER = 'data-herbology-practice-audio-return'
LINK = """<?php
$practiceAudioLessons = [
    'herbs' => 'single-herbs-practice',
    'formulas' => 'study-formulas-practice',
    'domains' => 'herbology-domains-and-exams',
];
if (isset($practiceAudioLessons[$track])):
    $practiceAudioLesson = $practiceAudioLessons[$track];
    $practiceAudioReturn = new moodle_url('/blocks/myprogress/herbology-audio-review.php', [
        'topic' => 'herbology-practice',
        'lang' => $ises ? 'es' : 'en',
        'return' => '/blocks/myprogress/study-guide.php?area=herbology&view=library',
        'lesson' => $practiceAudioLesson,
    ]);
    $practiceAudioReturn->set_anchor($practiceAudioLesson);
    ?>
    <a class="btn btn-outline-secondary ml-2" data-herbology-practice-audio-return
        href="<?php echo $practiceAudioReturn->out(); ?>"><?php echo $ises
            ? '← Volver al repaso en audio' : '← Back to Audio Review'; ?></a>
<?php endif; ?>"""


def add_link(original):
    source = original.decode('utf-8')
    if MARKER in source:
        return original
    links = [
        link for link in ANCHOR.finditer(source)
        if re.search(r"(?:←|&larr;|&#8592;)\s*(?:Back to )?Study Guide\b", link['label'])
    ]
    if not links:
        links = [
            link for link in ANCHOR.finditer(source)
            if re.search(r'\bStudy Guide\b', link['label'])
            and re.search(r'\bGuía de estudio\b', link['label'], re.I)
        ]
    if len(links) != 1:
        raise ValueError('No se identificó un único enlace Study Guide en Herbology Practice.')
    offset = links[0].end()
    newline = '\r\n' if '\r\n' in source else '\n'
    block = newline + LINK.replace('\n', newline)
    return (source[:offset] + block + source[offset:]).encode('utf-8')


def install(page, backups):
    original = page.read_bytes()
    updated = add_link(original)
    if updated == original:
        print('YA INSTALADO. Las páginas de práctica tienen su enlace de regreso.')
        return
    with tempfile.TemporaryDirectory(prefix='.regreso-audio-practica-', dir=page.parent) as directory:
        draft = Path(directory) / page.name
        draft.write_bytes(updated)
        subprocess.run(['php', '-l', str(draft)], check=True)
        metadata = page.stat()
        os.chown(draft, metadata.st_uid, metadata.st_gid)
        shutil.copymode(page, draft)
        backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='regreso-audio-practica-', dir=backups)) / page.name
        shutil.copy2(page, backup)
        if page.read_bytes() != original:
            raise ValueError('La página cambió durante la preparación.')
        os.replace(draft, page)
    print('INSTALADO. Los enlaces vuelven al repaso correspondiente en Audio Review.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--page', type=Path, default=Path('/var/www/html/moodle/blocks/menu/herbology-board.php'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    args = parser.parse_args()
    try:
        install(args.page.resolve(strict=True), args.backups)
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'SIN CAMBIOS EN MOODLE. {error}')

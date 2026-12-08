#!/usr/bin/env python3
"""Add the bilingual Audio Review to Moodle's Study Formulas card."""

import argparse
import hashlib
import os
import re
import shutil
import subprocess
import tempfile
from html import escape
from pathlib import Path
from urllib.request import urlopen

SLUG = 'study-formulas-practice'
DIGESTS = {'en': '51859e3421ccd5f054096408d5cb1d000f16bf69983a4fbfaf04faf856b399b0', 'es': 'a3e4819e3df3b3cf0c62e23397eadd1de28132d9a4b349f906be3d727244f29c'}
TRANSCRIPTS = {
    'en': [
        'Start your formula practice with one category. For example, choose Release the Exterior. As you read each question, decide which clue points to the answer before checking the explanation.',
        'Compare two formulas from the same category. Say what they have in common, then name the difference that would make you choose one over the other. Pay attention to the action, the pattern, or the key ingredient the question asks about.',
        'Then open Study Questions and Flashcards. In flashcard mode, say the formula and your reason before revealing the answer. Revisit the ones you missed. When you can explain your choices from memory, mix categories to practice choosing a formula without a category hint.',
    ],
    'es': [
        'Empieza a practicar con una categoría de fórmulas. Por ejemplo, elige Liberar el Exterior. Al leer cada pregunta, identifica la pista que te lleva a la respuesta antes de consultar la explicación.',
        'Compara dos fórmulas de la misma categoría. Di qué tienen en común y explica qué diferencia te haría elegir una u otra. Fíjate en la acción, el patrón o el ingrediente clave que te pide la pregunta.',
        'Después abre Preguntas de estudio y flashcards. En el modo de tarjetas, di el nombre de la fórmula y por qué la elegiste antes de revelar la respuesta. Vuelve a las que fallaste. Cuando puedas explicar tus elecciones de memoria, mezcla categorías para practicar sin esa pista.',
    ],
}

LAUNCH = re.compile(
    r'(?m)^(?P<indent>[ \t]*)<div class="herb-board__launches herb-board__launches--single">[ \t]*\r?\n'
    r'[ \t]*<a class="herb-board__launch" href="<\?php echo \$formulaquestionbankurl->out\(false\); \?>">'
)
PLAYER = """<?php $formulaReviewAudio = new moodle_url('/blocks/myprogress/study-formulas-practice-' . ($ises ? 'es' : 'en') . '.mp3'); ?>
<section class="border rounded p-3 mb-3" aria-labelledby="study-formulas-practice-audio">
    <h4 class="h6 mb-2" id="study-formulas-practice-audio"><?php echo $ises ? 'Repaso en audio' : 'Audio Review'; ?></h4>
    <audio controls preload="none" class="mw-100" src="<?php echo $formulaReviewAudio->out(); ?>"
        aria-labelledby="study-formulas-practice-audio">
        <a href="<?php echo $formulaReviewAudio->out(); ?>"><?php echo $ises ? 'Abrir el audio' : 'Open audio'; ?></a>
    </audio>
    <details class="mt-2">
        <summary><?php echo $ises ? 'Leer repaso' : 'Read review'; ?></summary>
        <?php if ($ises): ?>
SPANISH
        <?php else: ?>
ENGLISH
        <?php endif; ?>
    </details>
</section>
"""


def add_player(original):
    source = original.decode('utf-8')
    anchors = list(LAUNCH.finditer(source))
    if len(anchors) != 1:
        raise ValueError('No se encontró el botón de preguntas y flashcards de Study Formulas.')
    anchor = anchors[0]
    player = PLAYER
    for tag, language in [('SPANISH', 'es'), ('ENGLISH', 'en')]:
        player = player.replace(tag, '\n'.join(
            f'            <p class="mt-2">{escape(paragraph)}</p>' for paragraph in TRANSCRIPTS[language]
        ))
    newline = '\r\n' if '\r\n' in anchor.group() else '\n'
    block = newline.join(anchor['indent'] + line for line in player.splitlines()) + newline
    if source[:anchor.start()].endswith(block):
        return original
    if SLUG in source:
        raise ValueError('Ya hay otra versión del repaso en Study Formulas.')
    return (source[:anchor.start()] + block + source[anchor.start():]).encode('utf-8')


def recording(name, digest, args):
    if args.audio_dir:
        data = (args.audio_dir / name).read_bytes()
    else:
        with urlopen(args.audio_url.rstrip('/') + '/' + name, timeout=30) as response:
            data = response.read(2 * 1024 * 1024)
    if hashlib.sha256(data).hexdigest() != digest:
        raise ValueError(f'La grabación {name} no coincide con la versión esperada.')
    return data


def install(args):
    blocks = args.root / 'blocks'
    page = blocks / 'menu' / 'herbology-board.php'
    original = page.read_bytes()
    updated = add_player(original)
    plugin = blocks / 'myprogress'
    recordings = {}
    for language, digest in DIGESTS.items():
        target = plugin / f'{SLUG}-{language}.mp3'
        if target.exists():
            if hashlib.sha256(target.read_bytes()).hexdigest() != digest:
                raise ValueError(f'Ya existe otra grabación en {target.name}.')
        else:
            recordings[target] = recording(target.name, digest, args)
    if updated == original and not recordings:
        print('YA INSTALADO. Study Formulas tiene su repaso en audio.')
        return

    with tempfile.TemporaryDirectory(prefix='.audio-estudio-formulas-', dir=blocks) as directory:
        staged = Path(directory)
        draft = staged / page.name
        draft.write_bytes(updated)
        subprocess.run(['php', '-l', str(draft)], check=True)
        owner = page.stat()
        os.chown(draft, owner.st_uid, owner.st_gid)
        shutil.copymode(page, draft)
        for target, data in recordings.items():
            asset = staged / target.name
            asset.write_bytes(data)
            asset.chmod(0o644)
        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='audio-estudio-formulas-', dir=args.backups)) / page.name
        shutil.copy2(page, backup)
        if page.read_bytes() != original:
            raise ValueError('La página cambió durante la preparación.')
        # Keep the new player unpublished until its recordings exist.
        for target in recordings:
            os.link(staged / target.name, target)
        if updated != original:
            os.replace(draft, page)
    print('INSTALADO. El Audio Review aparece en Study Formulas.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    assets = parser.add_mutually_exclusive_group(required=True)
    assets.add_argument('--audio-dir', type=Path)
    assets.add_argument('--audio-url')
    try:
        install(parser.parse_args())
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo completar la instalación. {error}')

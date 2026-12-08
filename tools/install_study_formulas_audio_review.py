#!/usr/bin/env python3
"""Add the bilingual formula review to the board and Herbology Practice catalog."""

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
TRANSCRIPT_NAME = 'herbology-audio-study-formulas-practice.php'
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

CATALOG_ORDER = """
if ($audiotopic === 'herbology-practice') {
    $lessons['single-herbs-practice']['title'] = $spanish ? 'Práctica de hierbas individuales' : 'Single Herbs Practice';
    $lessons['herbology-domains-and-exams']['title'] = $spanish ? 'Práctica por dominios' : 'Domains Practice';
    $lessons['study-formulas-practice'] = [
        'title' => $spanish ? 'Práctica de fórmulas' : 'Formulas Practice',
        'transcript' => 'herbology-audio-study-formulas-practice.php',
        'resource' => '/blocks/menu/herbology-board.php?track=formulas&lang=' . $language,
    ];
    $reviewpurposes['study-formulas-practice'] = $spanish
        ? 'Compara fórmulas por categoría y comprueba lo que recuerdas con las tarjetas.'
        : 'Compare formulas by category and check your recall with flashcards.';
    $lessons = array_replace(array_fill_keys([
        'single-herbs-practice', 'study-formulas-practice', 'herbology-domains-and-exams',
    ], []), $lessons);
}
"""

CATALOG_AUDIO = """                <?php if ($id === 'study-formulas-practice'):
                    $formulaReviewAudio = new moodle_url('/blocks/myprogress/study-formulas-practice-' . $language . '.mp3');
                    ?>
                    <audio controls preload="metadata" class="mw-100" style="grid-area:playback"
                        src="<?php echo $formulaReviewAudio->out(); ?>"
                        aria-label="<?php echo $spanish ? 'Escuchar repaso' : 'Listen to review'; ?>">
                        <a href="<?php echo $formulaReviewAudio->out(); ?>"><?php echo $spanish ? 'Abrir el audio' : 'Open audio'; ?></a>
                    </audio>
                <?php else: ?>
"""


def add_catalog(original):
    source = original.decode('utf-8').replace('\r\n', '\n')
    if CATALOG_ORDER in source and CATALOG_AUDIO in source:
        return original
    order = re.search(
        r"(?m)^    \$reviewpurposes\['herbology-domains-and-exams'\] = \$spanish\n"
        r"        \? [^\n]+\n        : [^\n]+;\n^\}\n", source,
    )
    audio = re.search(
        r"(?ms)^[ \t]*<\?php if \(\$id === 'herbology-domains-and-exams'\):\n.*?"
        r'(?=^[ \t]*<details class="herbology-audio-transcript" data-review-reading )', source,
    )
    if not order or not audio or "$lessons['single-herbs-practice']" not in source or SLUG in source:
        raise ValueError('No se identificaron los repasos de hierbas individuales y dominios en Audio Review.')
    source = source[:audio.start()] + CATALOG_AUDIO + audio.group() + '                <?php endif; ?>\n' + source[audio.end():]
    source = source[:order.end()] + CATALOG_ORDER + source[order.end():]
    if b'\r\n' in original:
        source = source.replace('\n', '\r\n')
    return source.encode('utf-8')


def catalog_transcript():
    lines = ['<?php', "defined('MOODLE_INTERNAL') || die();", '', 'return [']
    for language, paragraphs in TRANSCRIPTS.items():
        lines.append(f"    '{language}' => [")
        for paragraph in paragraphs:
            literal = paragraph.replace('\\', '\\\\').replace("'", "\\'")
            lines.append(f"        '{literal}',")
        lines.append('    ],')
    return '\n'.join([*lines, '];', '']).encode('utf-8')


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
    plugin = blocks / 'myprogress'
    catalog = plugin / 'herbology-audio-layout.php'
    transcript = plugin / TRANSCRIPT_NAME
    originals = {path: path.read_bytes() for path in (page, catalog)}
    support_files = {}
    if transcript.exists():
        if transcript.read_bytes() != catalog_transcript():
            raise ValueError(f'Ya existe otra versión de {TRANSCRIPT_NAME}.')
    else:
        support_files[transcript] = catalog_transcript()
    pages = {page: add_player(originals[page]), catalog: add_catalog(originals[catalog])}
    changes = {path: value for path, value in pages.items() if value != originals[path]}
    for language, digest in DIGESTS.items():
        target = plugin / f'{SLUG}-{language}.mp3'
        if target.exists():
            if hashlib.sha256(target.read_bytes()).hexdigest() != digest:
                raise ValueError(f'Ya existe otra grabación en {target.name}.')
        else:
            support_files[target] = recording(target.name, digest, args)
    if not changes and not support_files:
        print('YA INSTALADO. Herbology Practice muestra los tres repasos.')
        return

    with tempfile.TemporaryDirectory(prefix='.audio-estudio-formulas-', dir=blocks) as directory:
        staged = Path(directory)
        owners = {}
        for target, data in {**support_files, **changes}.items():
            draft = staged / target.name
            draft.write_bytes(data)
            if target.suffix == '.php':
                subprocess.run(['php', '-l', str(draft)], check=True)
            if target in changes:
                owner = target.stat()
                owners[target] = (owner.st_uid, owner.st_gid)
                os.chown(draft, *owners[target])
                shutil.copymode(target, draft)
            else:
                draft.chmod(0o644)
        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='audio-estudio-formulas-', dir=args.backups))
        for target in changes:
            shutil.copy2(target, backup / target.name)
        if any(path.read_bytes() != original for path, original in originals.items()):
            raise ValueError('Una página cambió durante la preparación.')
        for target in support_files:
            os.link(staged / target.name, target)
        installed = []
        try:
            for target in changes:
                os.replace(staged / target.name, target)
                installed.append(target)
        except OSError:
            for target in reversed(installed):
                draft = staged / target.name
                shutil.copy2(backup / target.name, draft)
                os.chown(draft, *owners[target])
                os.replace(draft, target)
            raise
    print('INSTALADO. Herbology Practice muestra los tres repasos.')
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

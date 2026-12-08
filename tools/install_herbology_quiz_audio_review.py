#!/usr/bin/env python3
"""Add the bilingual Herbology Quiz introduction to Moodle Audio Review."""

import argparse
import hashlib
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path
from urllib.request import urlopen

SLUG = 'herbology-quiz'
DIGESTS = {'en': 'a7898588a7eae50fc103b07806468d0eca7f1a031d3545dd4ce51ab551b49d3b', 'es': 'a9bd34283ddd021d8b5ace9868f7cd5b2879ceb7478a46515a296650dfe545ab'}
TRANSCRIPTS = {
    'en': [
        'Use Quiz to check what you can recall on your own. Start with one topic, choose your answer before looking at the feedback, and pay attention to the clue that decides the question.',
        'Single Herbs Quiz and Formula Quiz give you immediate feedback. For a single herb, recall its action or the clue that sets it apart. For a formula, explain why it fits the pattern. In Dui Yao Quiz, work through the fifty-one official pairs and recall what each herb contributes.',
        'Use Formula Modifications Quiz to practice why an ingredient was added, removed, or replaced. Miscellaneous Quiz lets you test what you learned from the supplemental resources.',
        'Finish with Clinical Cases. Read a case, pick out the clues that support your answer, and check the feedback. Choose one quiz now. Afterward, revisit a question you missed and explain the answer without looking.',
    ],
    'es': [
        'Usa los cuestionarios para comprobar qué recuerdas por tu cuenta. Empieza por un tema, elige tu respuesta antes de mirar la retroalimentación y fíjate en la pista que decide la pregunta.',
        'Los cuestionarios de hierbas individuales y de fórmulas te dan retroalimentación inmediata. Para una hierba, recuerda su acción o la pista que la distingue. Para una fórmula, explica por qué encaja con el patrón. En el cuestionario de Dui Yao, practica con los cincuenta y un pares oficiales y recuerda qué aporta cada hierba.',
        'Usa el cuestionario de modificaciones de fórmulas para practicar por qué se añade, se elimina o se sustituye un ingrediente. En el cuestionario de temas variados puedes comprobar lo que aprendiste con los recursos complementarios.',
        'Termina con los casos clínicos. Lee un caso, identifica las pistas que respaldan tu respuesta y consulta la retroalimentación. Elige un cuestionario ahora. Al terminar, vuelve a una pregunta que fallaste y explica la respuesta de memoria.',
    ],
}

LESSON = """
if ($audiotopic === 'quiz') {
    $lessons['herbology-quiz'] = [
        'title' => $spanish ? 'Cómo aprovechar los cuestionarios' : 'How to Use the Herbology Quizzes',
        'transcript' => 'herbology-audio-quiz.php',
        'resource' => '/blocks/menu/herbology-board.php?track=quiz&lang=' . $language,
    ];
    $reviewpurposes['herbology-quiz'] = $spanish
        ? 'Elige un cuestionario y usa la retroalimentación para orientar tu próximo repaso.'
        : 'Choose a quiz and use the feedback to guide your next review.';
}

"""
NATIVE_PLAYER = """                <?php if ($id === 'herbology-quiz'):
                    $quizReviewAudio = new moodle_url('/blocks/myprogress/herbology-quiz-' . $language . '.mp3');
                    ?>
                    <audio controls preload="metadata" class="mw-100" style="grid-area:playback"
                        src="<?php echo $quizReviewAudio->out(); ?>"
                        aria-label="<?php echo $spanish ? 'Escuchar repaso' : 'Listen to review'; ?>">
                        <a href="<?php echo $quizReviewAudio->out(); ?>"><?php echo $spanish ? 'Abrir el audio' : 'Open audio'; ?></a>
                    </audio>
                <?php else: ?>
"""
PLAYER = re.compile(
    r'(?ms)^[ \t]*<div class="mt-2" data-category-player .*?</div>\n'
    r'(?=^[ \t]*(?:<\?php endif; \?>|<details class="herbology-audio-transcript"))'
)


def add_quiz(original):
    source = original.decode('utf-8').replace('\r\n', '\n')
    if LESSON in source and NATIVE_PLAYER in source:
        return original
    players = list(PLAYER.finditer(source))
    boundaries = list(re.finditer(r'(?m)^\?>\n<style>', source))
    if SLUG in source or len(players) != 1 or len(boundaries) != 1:
        raise ValueError('No se identificó la estructura de Audio Review.')
    player = players[0]
    point = boundaries[0].start()
    if point >= player.start():
        raise ValueError('No se encontró el registro de repasos.')
    source = (source[:point] + LESSON + source[point:player.start()] + NATIVE_PLAYER
              + player.group() + '                <?php endif; ?>\n' + source[player.end():])
    return (source.replace('\n', '\r\n') if b'\r\n' in original else source).encode('utf-8')


def transcript():
    lines = ['<?php', "defined('MOODLE_INTERNAL') || die();", '', 'return [']
    for language, paragraphs in TRANSCRIPTS.items():
        lines.append(f"    '{language}' => [")
        for paragraph in paragraphs:
            literal = paragraph.replace('\\', '\\\\').replace("'", "\\'")
            lines.append(f"        '{literal}',")
        lines.append('    ],')
    return '\n'.join([*lines, '];', '']).encode('utf-8')


def recording(name, digest, args):
    if args.audio_dir:
        audio = (args.audio_dir / name).read_bytes()
    else:
        with urlopen(args.audio_url.rstrip('/') + '/' + name, timeout=30) as response:
            audio = response.read(2 * 1024 * 1024)
    if hashlib.sha256(audio).hexdigest() != digest:
        raise ValueError(f'La grabación {name} no coincide con la versión esperada.')
    return audio


def install(args):
    plugin = args.root / 'blocks' / 'myprogress'
    layout = plugin / 'herbology-audio-layout.php'
    original = layout.read_bytes()
    updated = add_quiz(original)
    reading = plugin / 'herbology-audio-quiz.php'
    files = {}
    if reading.exists():
        if reading.read_bytes() != transcript():
            raise ValueError('Ya existe otra transcripción para Quiz.')
    else:
        files[reading] = transcript()
    for language, digest in DIGESTS.items():
        target = plugin / f'{SLUG}-{language}.mp3'
        if target.exists():
            if hashlib.sha256(target.read_bytes()).hexdigest() != digest:
                raise ValueError(f'Ya existe otra grabación en {target.name}.')
        else:
            files[target] = recording(target.name, digest, args)
    if updated == original and not files:
        print('YA INSTALADO. Quiz tiene su repaso en audio.')
        return
    with tempfile.TemporaryDirectory(prefix='.audio-quiz-', dir=plugin) as directory:
        staged = Path(directory)
        for target, contents in {**files, layout: updated}.items():
            draft = staged / target.name
            draft.write_bytes(contents)
            if target.suffix == '.php':
                subprocess.run(['php', '-l', str(draft)], check=True)
            draft.chmod(0o644)
        owner = layout.stat()
        os.chown(staged / layout.name, owner.st_uid, owner.st_gid)
        shutil.copymode(layout, staged / layout.name)
        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='audio-quiz-', dir=args.backups)) / layout.name
        shutil.copy2(layout, backup)
        if layout.read_bytes() != original:
            raise ValueError('Audio Review cambió durante la preparación.')
        for target in files:
            os.link(staged / target.name, target)
        if updated != original:
            os.replace(staged / layout.name, layout)
    print('INSTALADO. El repaso está disponible en Audio Review → Quiz.')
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

#!/usr/bin/env python3
"""Install the bilingual Quiz or Mock Exam audio in Moodle."""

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

MOCK_DIGESTS = {'en': '120e9cbe442ca4e1f16fb43d1c18d076331b355e61eff8c70049dc037de1778a', 'es': 'ac8c55264f2dc00a37a46cf7348d8f001bfee0465a0fc4d54a8764c4553c1900'}
MOCK_TRANSCRIPTS = {
    'en': [
        'Use Mock Exam to practice a topic and get feedback after each answer. Open Mock Exam, choose a category, and select the number of questions you want to try.',
        'For example, if you keep confusing similar formulas, start with formula selection and differentiation. Read the question stem first. Choose an answer, then read the feedback and identify the clue that supports the correct choice. If you were between two options, explain what makes the other one less suitable.',
        'Flag anything you got right by guessing. At the end of the set, revisit your guesses and mistakes. Then try another set in the same category and see whether you can identify the deciding clues on your own.',
    ],
    'es': [
        'Usa Exámenes de práctica para trabajar un tema y recibir retroalimentación después de cada respuesta. Abre la sección, elige una categoría y selecciona cuántas preguntas quieres intentar.',
        'Por ejemplo, si sueles confundir fórmulas parecidas, empieza por selección y diferenciación de fórmulas. Lee primero el enunciado. Elige una respuesta y luego revisa la retroalimentación para identificar la pista que respalda la opción correcta. Si dudaste entre dos opciones, explica por qué la otra encaja menos.',
        'Anota las preguntas que acertaste por casualidad. Al terminar, vuelve a las que dudaste o fallaste. Después haz otro bloque de la misma categoría y comprueba si puedes reconocer por tu cuenta las pistas que deciden la respuesta.',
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
MOCK_LESSON = """
if ($audiotopic === 'mock-exam') {
    $lessons['herbology-mock-exam'] = [
        'title' => $spanish ? 'Cómo practicar con Mock Exam' : 'How to Use Mock Exam',
        'transcript' => 'herbology-audio-mock-exam.php',
        'resource' => '/blocks/menu/herbology-board.php?track=mock&lang=' . $language,
    ];
    $reviewpurposes['herbology-mock-exam'] = $spanish
        ? 'Elige una categoría, responde y usa la retroalimentación para reconocer las pistas.'
        : 'Choose a category, answer the questions, and use the feedback to recognize the deciding clues.';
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


def add_review(original, slug, lesson):
    player_markup = NATIVE_PLAYER.replace(SLUG, slug)
    source = original.decode('utf-8').replace('\r\n', '\n')
    if lesson in source and player_markup in source:
        return original
    players = list(PLAYER.finditer(source))
    boundaries = list(re.finditer(r'(?m)^\?>\n<style>', source))
    if slug in source or len(players) != 1 or len(boundaries) != 1:
        raise ValueError('No se identificó la estructura de Audio Review.')
    player = players[0]
    point = boundaries[0].start()
    if point >= player.start():
        raise ValueError('No se encontró el registro de repasos.')
    source = (source[:point] + lesson + source[point:player.start()] + player_markup
              + player.group() + '                <?php endif; ?>\n' + source[player.end():])
    return (source.replace('\n', '\r\n') if b'\r\n' in original else source).encode('utf-8')


def transcript(paragraphs_by_language):
    lines = ['<?php', "defined('MOODLE_INTERNAL') || die();", '', 'return [']
    for language, paragraphs in paragraphs_by_language.items():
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
    mock = args.review == 'mock-exam'
    label = 'Mock Exam' if mock else 'Quiz'
    slug = 'herbology-mock-exam' if mock else SLUG
    lesson = MOCK_LESSON if mock else LESSON
    updated = add_review(original, slug, lesson)
    reading = plugin / ('herbology-audio-mock-exam.php' if mock else 'herbology-audio-quiz.php')
    reading_text = transcript(MOCK_TRANSCRIPTS if mock else TRANSCRIPTS)
    files = {}
    if reading.exists():
        if reading.read_bytes() != reading_text:
            raise ValueError(f'Ya existe otra transcripción para {label}.')
    else:
        files[reading] = reading_text
    for language, digest in (MOCK_DIGESTS if mock else DIGESTS).items():
        target = plugin / f'{slug}-{language}.mp3'
        if target.exists():
            if hashlib.sha256(target.read_bytes()).hexdigest() != digest:
                raise ValueError(f'Ya existe otra grabación en {target.name}.')
        else:
            files[target] = recording(target.name, digest, args)
    if updated == original and not files:
        print(f'YA INSTALADO. {label} tiene su repaso en audio.')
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
    print(f'INSTALADO. El repaso está disponible en Audio Review → {label}.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    parser.add_argument('--review', choices=['quiz', 'mock-exam'], default='quiz')
    assets = parser.add_mutually_exclusive_group(required=True)
    assets.add_argument('--audio-dir', type=Path)
    assets.add_argument('--audio-url')
    try:
        install(parser.parse_args())
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo completar la instalación. {error}')

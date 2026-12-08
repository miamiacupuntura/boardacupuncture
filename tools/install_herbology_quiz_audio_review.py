#!/usr/bin/env python3
"""Install bilingual Herbology audio for quizzes and exams."""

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
EXAMS_DIGESTS = {'en': 'e56d4722f3103940f33b1023101ae5b7f3a5e433256401e665a42eda04167410', 'es': '64a6df7bcc2f9b679a8fc8e6086b9b888c5c92fa5072d500c2d65852971e72c6'}
EXAMS_TRANSCRIPTS = {
    'en': [
        'When you are ready to practice across domains, open Exams and choose an available exam. Set aside enough time to complete all one hundred questions in one sitting.',
        'Read each question before you look at the options. Identify what it is asking you to decide, then use the strongest clue to narrow your choices. Make a note of questions you answer by guessing so you can review those topics afterward.',
        'When you finish, open the results. Look at correct, incorrect, and unanswered questions by topic and domain. Review what you missed, then choose one weak domain and work on it before trying another full exam. Use your next report to see whether that focused practice helped.',
    ],
    'es': [
        'Cuando estés listo para practicar con preguntas de varios dominios, entra en Exámenes y elige uno de los disponibles. Reserva tiempo para completar las cien preguntas en una sola sesión.',
        'Lee cada pregunta antes de mirar las opciones. Identifica qué decisión te pide tomar y usa la pista más importante para reducir las opciones. Anota las preguntas que respondiste por intuición para poder repasar esos temas después.',
        'Al terminar, abre el informe de resultados. Revisa los aciertos, los errores y las preguntas sin responder por tema y dominio. Repasa tus errores, elige un dominio que te costó y trabaja en él antes de hacer otro examen completo. Usa el siguiente informe para comprobar si ese repaso te ayudó.',
    ],
}
EXAMS_LESSON = """
if ($audiotopic === 'exams') {
    $lessons['herbology-exams'] = [
        'title' => $spanish ? 'Cómo aprovechar un examen completo' : 'How to Use Full Exams',
        'transcript' => 'herbology-audio-exams.php',
        'resource' => '/blocks/menu/herbology-board.php?track=exams&lang=' . $language,
    ];
    $reviewpurposes['herbology-exams'] = $spanish
        ? 'Completa un examen y usa el informe por dominio para decidir qué repasar.'
        : 'Complete a full exam and use the domain report to guide your next review.';
}

"""
SIMULATION_MEDIA = 'herbology-simulation-audit'
SIMULATION_DIGESTS = {'en': 'f23b0ac567e044728321a7105b929fa46094715b7d798d91560b83876b61339c', 'es': 'f21ac644c32ae06e180dfbcfff8b4915d10f197c676bbc6e9dfaf36ce8770b98'}
SIMULATION_TRANSCRIPTS = {
    'en': [
        'In Simulation, both the linear and adaptive exams contain one hundred questions. Before you choose an exam, open Exam Profiles and Audit below the exam options.',
        'Compare the published exams by topic and by the number of clinical cases. Open View All Topics to find the content you most need to practice. If your last report showed trouble with formula modifications, for example, look for an exam with more questions on that topic. The counts describe what each exam covers. If you study in Spanish, you can also check how many questions are fully translated.',
        'In the linear exam, the sequence is set when you begin and stays the same as you answer. Use this mode to practice keeping a steady pace through a fixed sequence of questions.',
        'In the adaptive exam, the simulator chooses the next question as the attempt progresses, so the order can vary. Use this mode to practice responding to a changing sequence. Focus on the question in front of you and check how much time you have left as you go.',
        'Check the time limit before you begin. After submitting, read the report by domain and use it with the audit to choose your next exam.',
    ],
    'es': [
        'En Simulación, tanto el examen lineal como el adaptativo tienen cien preguntas. Antes de elegir, abre Perfil y auditoría de cada examen, debajo de las opciones de examen.',
        'Compara los exámenes publicados por tema y por cantidad de casos clínicos. Abre Ver todos los temas para localizar lo que más necesitas practicar. Si tu último informe mostró dificultades con las modificaciones de fórmulas, por ejemplo, busca un examen con más preguntas de ese tema. Los recuentos indican qué contenido cubre cada examen. Si estudias en español, también puedes comprobar cuántas preguntas están completamente traducidas.',
        'En el examen lineal, el orden de las preguntas queda fijado al empezar y se mantiene mientras respondes. Usa esta modalidad para practicar un ritmo constante con una secuencia fija.',
        'En el examen adaptativo, el simulador selecciona la siguiente pregunta a medida que avanza el intento, por lo que el orden puede variar. Usa esta modalidad para practicar con una secuencia que puede cambiar. Concéntrate en la pregunta que tienes delante y revisa cuánto tiempo te queda.',
        'Comprueba el tiempo límite antes de empezar. Al terminar, revisa el informe por dominio y úsalo junto con la auditoría para elegir tu próximo examen.',
    ],
}
PREVIOUS_SIMULATION_LESSON = """
if ($audiotopic === 'simulation') {
    $lessons['herbology-simulation'] = [
        'title' => $spanish ? 'Cómo practicar con tiempo límite' : 'How to Practice Under a Time Limit',
        'transcript' => 'herbology-audio-simulation.php',
        'resource' => '/blocks/menu/herbology-board.php?track=simulation&lang=' . $language,
    ];
    $reviewpurposes['herbology-simulation'] = $spanish
        ? 'Practica con el cronómetro y revisa tu ritmo y desempeño por dominio.'
        : 'Practice with the clock and review your pacing and results by domain.';
}

"""
SIMULATION_MODES_LESSON = (PREVIOUS_SIMULATION_LESSON
    .replace('Cómo practicar con tiempo límite', 'Simulación lineal y adaptativa')
    .replace('How to Practice Under a Time Limit', 'Linear and Adaptive Simulation')
    .replace('herbology-audio-simulation.php', 'herbology-audio-simulation-modes.php')
    .replace('Practica con el cronómetro y revisa tu ritmo y desempeño por dominio.',
             'Elige entre una secuencia fija y una selección que puede variar durante el examen.')
    .replace('Practice with the clock and review your pacing and results by domain.',
             'Choose between a fixed sequence and one that can vary during the exam.'))
SIMULATION_LESSON = (SIMULATION_MODES_LESSON
    .replace('herbology-audio-simulation-modes.php', 'herbology-audio-simulation-audit.php')
    .replace('Elige entre una secuencia fija y una selección que puede variar durante el examen.',
             'Compara los modos y usa la auditoría para elegir qué examen practicar.')
    .replace('Choose between a fixed sequence and one that can vary during the exam.',
             'Compare the modes and use the exam audit to choose what to practice.'))
REVIEWS = {
    'quiz': ('Quiz', SLUG, 'herbology-audio-quiz.php', LESSON, TRANSCRIPTS, DIGESTS),
    'mock-exam': ('Mock Exam', 'herbology-mock-exam', 'herbology-audio-mock-exam.php', MOCK_LESSON,
                 MOCK_TRANSCRIPTS, MOCK_DIGESTS),
    'exams': ('Exams', 'herbology-exams', 'herbology-audio-exams.php', EXAMS_LESSON, EXAMS_TRANSCRIPTS, EXAMS_DIGESTS),
    'simulation': ('Simulation', 'herbology-simulation', 'herbology-audio-simulation-audit.php', SIMULATION_LESSON,
                   SIMULATION_TRANSCRIPTS, SIMULATION_DIGESTS),
}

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
SIMULATION_SELECTOR = re.compile(
    r"(?m)^[ \t]*<\?php \} else if \(\$track === 'simulation'\) \{ \?>[ \t]*(?=\r?$)"
)
SIMULATION_SELECTOR_PLAYER = """
        <?php if (!$mixdomains):
            $simulationModeAudio = new moodle_url('/blocks/myprogress/herbology-simulation-audit-' . ($ises ? 'es' : 'en') . '.mp3');
            ?>
            <section class="border rounded p-3 mb-3" aria-labelledby="simulation-mode-audio-review">
                <h4 class="h6 mb-2" id="simulation-mode-audio-review"><?php echo $ises
                    ? 'Repaso en audio · Simulación lineal y adaptativa'
                    : 'Audio Review · Linear and Adaptive Simulation'; ?></h4>
                <audio controls preload="metadata" class="mw-100" src="<?php echo $simulationModeAudio->out(); ?>"
                    aria-labelledby="simulation-mode-audio-review">
                    <a href="<?php echo $simulationModeAudio->out(); ?>"><?php echo $ises ? 'Abrir el audio' : 'Open audio'; ?></a>
                </audio>
            </section>
        <?php endif; ?>
"""


def add_simulation_selector_player(original):
    source = original.decode('utf-8')
    newline = '\r\n' if '\r\n' in source else '\n'
    block = SIMULATION_SELECTOR_PLAYER.rstrip('\n').replace('\n', newline)
    if block in source:
        return original
    previous_block = block.replace(SIMULATION_MEDIA, 'herbology-simulation-modes')
    if previous_block in source:
        return source.replace(previous_block, block, 1).encode('utf-8')
    matches = list(SIMULATION_SELECTOR.finditer(source))
    if len(matches) != 1 or 'simulation-mode-audio-review' in source:
        raise ValueError('No se identificó un selector único en la página de Simulation.')
    point = matches[0].end()
    return (source[:point] + block + source[point:]).encode('utf-8')


def add_review(original, slug, lesson, media_slug=None, previous_versions=()):
    previous_player = NATIVE_PLAYER.replace(SLUG, slug)
    player_markup = previous_player.replace(f'/myprogress/{slug}-', f'/myprogress/{media_slug or slug}-')
    source = original.decode('utf-8').replace('\r\n', '\n')
    if lesson in source and player_markup in source:
        return original
    for previous_lesson, previous_media in previous_versions:
        old_player = previous_player.replace(f'/myprogress/{slug}-', f'/myprogress/{previous_media}-')
        if previous_lesson in source and old_player in source:
            updated = source.replace(previous_lesson, lesson, 1).replace(old_player, player_markup, 1)
            return (updated.replace('\n', '\r\n') if b'\r\n' in original else updated).encode('utf-8')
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
    blocks = args.root / 'blocks'
    plugin = blocks / 'myprogress'
    layout = plugin / 'herbology-audio-layout.php'
    original = layout.read_bytes()
    label, slug, transcript_name, lesson, paragraphs, digests = REVIEWS[args.review]
    media_slug = SIMULATION_MEDIA if args.review == 'simulation' else slug
    previous = (
        (PREVIOUS_SIMULATION_LESSON, slug),
        (SIMULATION_MODES_LESSON, 'herbology-simulation-modes'),
    ) if args.review == 'simulation' else ()
    updated = add_review(original, slug, lesson, media_slug, previous)
    pages = {layout: original}
    changes = {layout: updated} if updated != original else {}
    if args.review == 'simulation':
        board = blocks / 'menu' / 'herbology-board.php'
        pages[board] = board.read_bytes()
        board_updated = add_simulation_selector_player(pages[board])
        if board_updated != pages[board]:
            changes[board] = board_updated
    reading = plugin / transcript_name
    reading_text = transcript(paragraphs)
    files = {}
    if reading.exists():
        if reading.read_bytes() != reading_text:
            raise ValueError(f'Ya existe otra transcripción para {label}.')
    else:
        files[reading] = reading_text
    for language, digest in digests.items():
        target = plugin / f'{media_slug}-{language}.mp3'
        if target.exists():
            if hashlib.sha256(target.read_bytes()).hexdigest() != digest:
                raise ValueError(f'Ya existe otra grabación en {target.name}.')
        else:
            files[target] = recording(target.name, digest, args)
    if not changes and not files:
        print(f'YA INSTALADO. {label} tiene su repaso en audio.')
        return
    with tempfile.TemporaryDirectory(prefix='.audio-quiz-', dir=blocks) as directory:
        staged = Path(directory)
        owners = {}
        for target, contents in {**files, **changes}.items():
            draft = staged / target.name
            draft.write_bytes(contents)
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
        backup = Path(tempfile.mkdtemp(prefix='audio-quiz-', dir=args.backups))
        for target in changes:
            shutil.copy2(target, backup / target.name)
        if any(page.read_bytes() != contents for page, contents in pages.items()):
            raise ValueError('Una página cambió durante la preparación.')
        for target in files:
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
    print(f'INSTALADO. El repaso está disponible en Audio Review → {label}.')
    if args.review == 'simulation':
        print('El mismo audio aparece en el selector de Simulation.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    parser.add_argument('--review', choices=REVIEWS, default='quiz')
    assets = parser.add_mutually_exclusive_group(required=True)
    assets.add_argument('--audio-dir', type=Path)
    assets.add_argument('--audio-url')
    try:
        install(parser.parse_args())
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo completar la instalación. {error}')

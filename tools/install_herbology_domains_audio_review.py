#!/usr/bin/env python3
"""Install the bilingual domains and practice exams audio on Moodle."""

import argparse
import hashlib
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path
from urllib.request import urlopen

SLUG = 'herbology-domains-and-exams'
TRANSCRIPT_NAME = 'herbology-audio-domains-and-exams.php'
RECORDINGS = {
    'en': '47fe30dfd0a9c4c81a3a7b92eb4dd42b1e7a19138ff4d0331b999de7fc8bdcf5',
    'es': '606b32d363636067bd776db5705d7d55cf6fb98750a98902308bcaba0ee98384',
}
TRANSCRIPT = """<?php
defined('MOODLE_INTERNAL') || die();

return [
    'en' => [
        'Make your next study session count. Start with one domain, then put your reasoning to the test with a practice exam.',
        'In Study by Domain, choose one of the six domains. For example, open Formula Selection and Differentiation. Read the question, choose your answer before looking at the explanation, and say which clue ruled out the closest alternative. Make a note of questions you miss or get right by guessing.',
        'Then open Exams and try a full practice exam. It mixes domains, so you have to recognize what the question is testing as you go. When you want to rehearse your pacing, use Simulation Exams and practice with the clock running.',
        'After the exam, use your results by domain to decide what to study next. Go back to the domain that gave you the most trouble, revisit the questions you missed, and try again. Pick a domain now, then set aside time for your first practice exam.',
    ],
    'es' => [
        'Aprovecha tu próxima sesión de estudio. Empieza con un dominio y luego pon a prueba tu razonamiento con un examen de práctica.',
        'En Estudio por dominios, elige uno de los seis dominios. Por ejemplo, abre Selección y diferenciación de fórmulas. Lee la pregunta, elige tu respuesta antes de mirar la explicación y di qué pista te hizo descartar la alternativa más parecida. Anota las preguntas que fallaste o acertaste por casualidad.',
        'Luego abre Exámenes y haz un examen de práctica completo. Las preguntas combinan dominios, así que tendrás que reconocer qué evalúa cada una sobre la marcha. Cuando quieras practicar tu ritmo, entra en Exámenes de simulación y haz el intento con el reloj en marcha.',
        'Al terminar, usa tus resultados por dominio para decidir qué estudiar después. Vuelve al dominio que más te costó, repasa las preguntas que fallaste y vuelve a intentarlo. Elige un dominio ahora y reserva tiempo para tu primer examen de práctica.',
    ],
];
"""

LESSON = """
if ($audiotopic === 'herbology-practice') {
    $lessons = ['herbology-domains-and-exams' => [
        'title' => $spanish ? 'Estudio por dominios y exámenes de práctica' : 'Study by Domain and Practice Exams',
        'transcript' => 'herbology-audio-domains-and-exams.php',
        'resource' => '/blocks/menu/herbology-board.php?track=domains&lang=' . $language,
        'references' => [
            ($spanish ? 'Exámenes de práctica' : 'Practice Exams') =>
                '/blocks/menu/herbology-board.php?track=exams&lang=' . $language,
            ($spanish ? 'Exámenes de simulación' : 'Simulation Exams') =>
                '/blocks/menu/herbology-board.php?track=simulation&lang=' . $language,
        ],
    ]] + $lessons;
    $reviewpurposes['herbology-domains-and-exams'] = $spanish
        ? 'Estudia un dominio, haz un examen de práctica y usa tus resultados para orientar el siguiente repaso.'
        : 'Study one domain, take a practice exam, and use your results to guide your next review.';
}

"""
BOARD = """
                <?php if ($domainkey === ''):
                $domainReviewLang = $ises ? 'es' : 'en';
                $domainReviewAudio = new moodle_url('/blocks/myprogress/herbology-domains-and-exams-' . $domainReviewLang . '.mp3');
                $domainReviewExams = new moodle_url('/blocks/menu/herbology-board.php', [
                    'track' => 'exams', 'lang' => $domainReviewLang,
                ]);
                $domainReviewSimulation = new moodle_url('/blocks/menu/herbology-board.php', [
                    'track' => 'simulation', 'lang' => $domainReviewLang,
                ]);
                $domainReviewTranscript = require(__DIR__ . '/../myprogress/herbology-audio-domains-and-exams.php');
                ?>
                <section class="border rounded p-3 mb-3 mt-3" aria-labelledby="herbology-domains-and-exams">
                    <h4 class="h5" id="herbology-domains-and-exams"><?php echo $ises
                        ? 'Cómo estudiar por dominios y practicar para el examen'
                        : 'How to study by domain and practice for the exam'; ?></h4>
                    <audio controls preload="metadata" class="mw-100" src="<?php echo $domainReviewAudio->out(); ?>"
                        aria-label="<?php echo $ises ? 'Escuchar repaso' : 'Listen to review'; ?>">
                        <a href="<?php echo $domainReviewAudio->out(); ?>"><?php echo $ises ? 'Abrir el audio' : 'Open audio'; ?></a>
                    </audio>
                    <details class="mt-2">
                        <summary><?php echo $ises ? 'Leer repaso' : 'Read review'; ?></summary>
                        <?php foreach ($domainReviewTranscript[$domainReviewLang] as $paragraph): ?>
                            <p class="mt-2"><?php echo s($paragraph); ?></p>
                        <?php endforeach; ?>
                    </details>
                    <div class="d-flex flex-wrap mt-3">
                        <a class="btn btn-primary mr-2 mb-2" href="<?php echo $domainReviewExams->out(); ?>"><?php echo $ises
                            ? 'Exámenes de práctica' : 'Practice Exams'; ?></a>
                        <a class="btn btn-outline-secondary mb-2" href="<?php echo $domainReviewSimulation->out(); ?>"><?php echo $ises
                            ? 'Exámenes de simulación' : 'Simulation Exams'; ?></a>
                    </div>
                </section>
                <?php endif; ?>
"""

DOMAIN_OVERVIEW = re.compile(r"(?m)^[ \t]*<\?php if \(\$track === 'domains'\) \{ \?>$")
CATALOG_PLAYER = re.compile(
    r'(?ms)^[ \t]*<div class="mt-2" data-category-player .*?\n'
    r'(?=^[ \t]*<details class="herbology-audio-transcript" data-review-reading )'
)
NATIVE_PLAYER = """                <?php if ($id === 'herbology-domains-and-exams'):
                    $domainReviewAudio = new moodle_url('/blocks/myprogress/herbology-domains-and-exams-' . $language . '.mp3');
                    ?>
                    <audio controls preload="metadata" class="mw-100" style="grid-area:playback"
                        src="<?php echo $domainReviewAudio->out(); ?>"
                        aria-label="<?php echo $spanish ? 'Escuchar repaso' : 'Listen to review'; ?>">
                        <a href="<?php echo $domainReviewAudio->out(); ?>"><?php echo $spanish ? 'Abrir el audio' : 'Open audio'; ?></a>
                    </audio>
                <?php else: ?>
"""


def add_board_review(source):
    if BOARD in source:
        return source
    previous_board = BOARD.replace('preload="metadata"', 'preload="none"')
    if previous_board in source:
        return source.replace(previous_board, BOARD, 1)
    anchors = list(DOMAIN_OVERVIEW.finditer(source))
    if len(anchors) != 1 or SLUG in source:
        raise ValueError('No se identificó la sección Estudio por dominios.')
    position = anchors[0].end()
    return source[:position] + BOARD.rstrip('\n') + source[position:]


def add_catalog_lesson(source):
    if LESSON in source:
        if NATIVE_PLAYER in source:
            return source
        previous_player = NATIVE_PLAYER.replace('preload="metadata"', 'preload="none"')
        if previous_player in source:
            return source.replace(previous_player, NATIVE_PLAYER, 1)
        raise ValueError('No se identificó el reproductor instalado para dominios y exámenes.')
    if SLUG in source:
        raise ValueError('Ya existe otra versión del repaso en el catálogo.')
    previous = re.search(
        r"(?m)^    \$reviewpurposes\['single-herbs-practice'\] = \$spanish\n"
        r"        \? [^\n]+\n        : [^\n]+;\n^\}\n",
        source,
    )
    if not previous:
        # Older layouts may precede the Single Herbs Practice lesson.
        previous = re.search(
            r"(?m)^    \$reviewpurposes\['formula-actions'\] = \$spanish\n"
            r"        \? [^\n]+\n        : [^\n]+;\n^\}\n",
            source,
        )
    if not previous:
        raise ValueError('No se identificó el registro de repasos en Audio Review.')
    source = source[:previous.end()] + LESSON + source[previous.end():]
    players = list(CATALOG_PLAYER.finditer(source))
    if len(players) != 1 or players[0].group().count('data-category-player') != 1:
        raise ValueError('No se identificó el reproductor en Audio Review.')
    player = players[0]
    return source[:player.start()] + NATIVE_PLAYER + player.group() + '                <?php endif; ?>\n' + source[player.end():]


def recording(name, digest, args):
    if args.audio_dir is not None:
        data = (args.audio_dir / name).read_bytes()
    else:
        with urlopen(args.audio_url.rstrip('/') + '/' + name, timeout=30) as response:
            data = response.read(2 * 1024 * 1024)
    if hashlib.sha256(data).hexdigest() != digest:
        raise ValueError(f'La grabación {name} no coincide con la versión esperada.')
    return data


def install(args):
    blocks = args.root / 'blocks'
    plugin = blocks / 'myprogress'
    board = blocks / 'menu' / 'herbology-board.php'
    catalog = plugin / 'herbology-audio-layout.php'
    originals = {path: path.read_bytes() for path in (board, catalog)}
    updates = {}
    for path, change in ((board, add_board_review), (catalog, add_catalog_lesson)):
        original = originals[path]
        source = original.decode('utf-8').replace('\r\n', '\n')
        updated = change(source)
        updates[path] = (updated.replace('\n', '\r\n') if b'\r\n' in original else updated).encode('utf-8')
    updates[plugin / TRANSCRIPT_NAME] = TRANSCRIPT.encode('utf-8')
    for lang, digest in RECORDINGS.items():
        name = f'{SLUG}-{lang}.mp3'
        path = plugin / name
        existing = path.read_bytes() if path.is_file() else None
        originals[path] = existing
        if existing is None:
            updates[path] = recording(name, digest, args)
        elif hashlib.sha256(existing).hexdigest() == digest:
            updates[path] = existing
        else:
            raise ValueError(f'Ya hay otra versión instalada de {name}.')
    for path in updates:
        if path not in originals:
            originals[path] = path.read_bytes() if path.exists() else None
            if originals[path] not in (None, updates[path]):
                raise ValueError(f'Ya hay otra versión instalada de {path.name}.')

    # Publish the recordings and transcript before any page can reference them.
    files = sorted(
        (path for path in updates if updates[path] != originals[path]),
        key=lambda path: path in (board, catalog),
    )
    if not files:
        print('YA INSTALADO. El repaso de dominios y exámenes está disponible.')
        return

    with tempfile.TemporaryDirectory(prefix='.audio-dominios-', dir=blocks) as temp:
        staged = {}
        owners = {}
        for path in files:
            draft = Path(temp) / path.name
            draft.write_bytes(updates[path])
            if path.suffix == '.php':
                subprocess.run(['php', '-l', str(draft)], check=True)
            metadata = (path if path.exists() else catalog).stat()
            os.chown(draft, metadata.st_uid, metadata.st_gid)
            os.chmod(draft, 0o644 if originals[path] is None else metadata.st_mode & 0o777)
            owners[path] = (metadata.st_uid, metadata.st_gid)
            staged[path] = draft
        if any((path.read_bytes() if path.exists() else None) != data for path, data in originals.items()):
            raise ValueError('Un archivo cambió durante la preparación.')

        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='audio-dominios-', dir=args.backups))
        for path in files:
            if originals[path] is not None:
                shutil.copy2(path, backup / path.name)
        installed = []
        try:
            for path in files:
                os.replace(staged[path], path)
                installed.append(path)
        except OSError:
            for path in reversed(installed):
                if originals[path] is None:
                    path.unlink()
                else:
                    shutil.copy2(backup / path.name, staged[path])
                    os.chown(staged[path], *owners[path])
                    os.replace(staged[path], path)
            raise

    print('INSTALADO. Ver Estudio por dominios y Herbology Practice en Audio Review.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    assets = parser.add_mutually_exclusive_group(required=True)
    assets.add_argument('--audio-dir', type=Path)
    assets.add_argument('--audio-url')
    args = parser.parse_args()
    try:
        install(args)
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo instalar el repaso. {error}')

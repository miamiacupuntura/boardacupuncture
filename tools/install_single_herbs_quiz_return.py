#!/usr/bin/env python3
"""Install the return link used by the Single Herbs Quiz and its existing practice alias."""
import argparse
import os
import re
import subprocess
from pathlib import Path
from html import escape
from tempfile import TemporaryDirectory
from urllib.request import urlopen


FLASHCARD_CATALOG = 'study-guide/foundations/introduction-flashcards.json'
FOUR_SEAS_ASSETS = {
    'study-guide/foundations/four-seas-flashcards.html': b'id="deck-title"',
    'study-guide/foundations/four-seas-flashcards-es.html': b'id="deck-title"',
    'study-guide/foundations/four-seas-illustrations.png': b'\x89PNG\r\n\x1a\n',
}

FILES = {
    'blocks/menu/dashboard-study-actions.php': b'function block_menu_dashboard_study_links',
    'blocks/menu/live-dashboard-study-actions.php': b'function block_menu_extend_live_dashboard',
    'blocks/menu/live-dashboard-study-actions.js': b'data-live-dashboard-study-actions',
    'blocks/myprogress/foundations-study-library.php': b'data-foundations-flashcards',
    'blocks/myprogress/foundations-flashcard-list.php': b'foundations-deck__questions',
    FLASHCARD_CATALOG: b'"yin-yang"',
    'study-guide/foundations/foundations-four-seas.js': b'data-foundations-four-seas',
    **FOUR_SEAS_ASSETS,
    'blocks/myprogress/foundations-quiz.php': b'data-quiz-format-content',
    'blocks/myprogress/foundations-quiz.js': b'initializeFoundationsQuiz',
    'blocks/myprogress/foundations-assessment-formats.php': b'foundations-exams__exam-details',
    'blocks/myprogress/foundations-exam-history.php': b'foundations-student-exam-history',
    'blocks/myprogress/admin-foundations-question-bank.php': b'approveclinicalquestion',
    'blocks/myprogress/foundations-exam-projects.php': b'block_myprogress_foundations_exam_project',
    'blocks/myprogress/foundations-named-exams.php': b'foundations-named-exams',
    'blocks/myprogress/foundations-clinical-lib.php': b'block_myprogress_foundations_clinical_exam_one',
    'blocks/myprogress/foundations-clinical-cases.php': b'FOUNDATIONS_CLINICAL_CASES',
    'blocks/myprogress/foundations-clinical-admin.php': b'publishnumberedcase',
    'blocks/myprogress/foundations-question-card.php': b'foundation-question-',
    'blocks/myprogress/foundations-exam-one.php': b'foundations-case-history',
    'blocks/menu/single-herbs-quiz-return.js': b'data-single-herbs-quiz-return',
    'study-guide/foundations/zang-fu-comparison.js': b'data-foundations-cam',
    'study-guide/comparisons/herbology-quiz-origin.js': b'herbologyQuizOrigin',
    'study-guide/comparisons/herbology-quiz-origin.css': b'.herbology-quiz-back',
    'study-guide/comparisons/single-herb-practice.html': b'single-herb-quiz.js',
    'study-guide/comparisons/single-herb-practice-es.html': b'single-herb-quiz.js',
    'study-guide/comparisons/single-herb-quiz.js': b'herb-comparison-bank-data.json',
    'study-guide/comparisons/single-herb-quiz.css': b'.single-herb-quiz',
    'study-guide/comparisons/herb-comparison-bank-data.json': b'"questions"',
    'study-guide/comparisons/herb-comparison-bank-translations-es.json': b'"questions"',
}
REGISTER = r'''
define('CLI_SCRIPT', true);
require getcwd() . '/config.php';
$script = static function(string $path, int $version): string {
    return '<script defer src="' . (new moodle_url($path, ['v' => $version]))->out() . '"></script>';
};
$tags = [
    $script('/study-guide/comparisons/herbology-quiz-origin.js', 44),
    $script('/blocks/menu/single-herbs-quiz-return.js', 6),
];
$head = (string)($CFG->additionalhtmlhead ?? '');
$updated = preg_replace(
    '~<script defer src="[^"]*(?:/blocks/menu/single-herbs-quiz-return\.js\?v=[1-5]|/study-guide/comparisons/herbology-quiz-origin\.js\?v=(?:[1-9]|1[0-9]|2[0-9]|3[0-9]|4[0-3]))"></script>~',
    '', $head
);
foreach ($tags as $tag) {
    if (!str_contains($updated, $tag)) {
        $updated = rtrim($updated) . PHP_EOL . $tag;
    }
}
if ($updated !== $head && !set_config('additionalhtmlhead', $updated)) {
    throw new RuntimeException('No se pudo activar el enlace de regreso de Single Herbs Quiz.');
}
'''


STATIC_ACTIVITY = re.compile(
    r'(?:formula-practice|maciocia-formula-practice|dui-yao(?:-practice|-quiz)?(?:-v[0-9]+)?|'
    r'formula-modifications?-(?:practice|quiz)|miscellaneous-practice|(?:herbology-)?clinical-cases(?:-quiz)?)(?:-es)?\.html$', re.I
)
ORIGIN_TAG = b'<script defer src="herbology-quiz-origin.js?v=44"></script>'


def update_static_navigation(guide, installed):
    directory = guide / 'comparisons'
    for path in directory.glob('*.html'):
        original = path.read_bytes()
        if b'comparison-topbar' not in original and not STATIC_ACTIVITY.fullmatch(path.name):
            continue
        update_navigation_tag(path, original, reference_tag(path, ORIGIN_TAG), installed)
    tag = ORIGIN_TAG.replace(b'src="', b'src="../comparisons/', 1)
    for path in (guide / 'guidelines').glob('chinese-herbal-medicine*.html'):
        original = path.read_bytes()
        update_navigation_tag(path, original, reference_tag(path, tag), installed)

    redirect = directory / 'formula-modifications-redirect.js'
    if redirect.is_file():
        original = redirect.read_bytes()
        if b"searchParams.get('quizreturn')" not in original:
            anchor = b'  destination.hash = incoming.hash;'
            if anchor not in original:
                raise ValueError('No se reconoció el redireccionamiento de modificaciones de fórmulas.')
            code = (b"  const returnPath = incoming.searchParams.get('quizreturn');\n"
                    b"  if (returnPath) destination.searchParams.set('quizreturn', returnPath);\n")
            replace(redirect, original.replace(anchor, code + anchor, 1))
            installed[redirect] = original
    for name in ('formula-modifications.html', 'formula-modifications-es.html'):
        path = directory / name
        if not path.is_file():
            continue
        original = path.read_bytes()
        updated = original.replace(b'formula-modifications-redirect.js?v=1', b'formula-modifications-redirect.js?v=2')
        if updated != original:
            replace(path, updated)
            installed[path] = original


def update_chapter_navigation(guide, installed, include_point_location=False):
    tag = ORIGIN_TAG.replace(b'src="', b'src="../comparisons/', 1)
    pages = list((guide / 'foundations').glob('*.html'))
    if include_point_location:
        pages.extend(
            path for chapter in ('channel-pathways', 'point-contraindications')
            if (path := guide / chapter / 'index.html').is_file()
        )
    for path in pages:
        original = path.read_bytes()
        update_navigation_tag(path, original, tag, installed)


def reference_tag(path, tag):
    alternate = path.with_name(
        path.stem[:-3] + '.html' if path.stem.endswith('-es') else path.stem + '-es.html'
    )
    if not alternate.is_file():
        return tag
    attribute = f' data-herbology-alternate="{escape(alternate.name, quote=True)}"'.encode()
    return tag.replace(b'></script>', attribute + b'></script>', 1)


def update_navigation_tag(path, original, tag, installed):
    if tag not in original:
        previous_tag = re.escape(tag.split(b'?v=', 1)[0]) + rb'\?v=\d+"(?: data-herbology-alternate="[^"]*")?></script>'
        updated, prior = re.subn(previous_tag, lambda match: tag, original, count=1)
        if not prior:
            updated = re.sub(rb'</head\s*>', lambda end: tag + b'\n' + end.group(), original, count=1, flags=re.I)
        if updated != original:
            replace(path, updated)
            installed.setdefault(path, original)


def install(args):
    guide = args.guide.resolve(strict=True)
    if not (args.moodle / 'blocks/menu/herbology-board.php').is_file():
        raise ValueError('No se encontró Herbology Board en esta instalación de Moodle.')
    installed = {}
    try:
        for relative, marker in FILES.items():
            prefix = 'study-guide/'
            path = guide / relative[len(prefix):] if relative.startswith(prefix) else args.moodle / relative
            if relative == FLASHCARD_CATALOG:
                path = args.moodle / 'blocks/myprogress/foundations-flashcards-default.json'
            old = path.read_bytes() if path.exists() else None
            keep_installed = relative in FOUR_SEAS_ASSETS or (path.suffix == '.json' and relative != FLASHCARD_CATALOG)
            if keep_installed and old is not None and marker in old:
                continue
            with urlopen(f'{args.source_url.rstrip("/")}/{relative}', timeout=30) as response:
                content = response.read()
            if marker not in content:
                raise ValueError(f'Archivo no reconocido: {relative}.')
            if old == content:
                continue
            if path.suffix == '.html' and old is not None and not any(
                known in old for known in (b'single-herb-practice-destination', b'id="single-herb-quiz"')
            ):
                raise ValueError(f'{path.name} tiene una versión distinta del enlace antiguo.')
            replace(path, content, lint_php=path.suffix == '.php')
            installed[path] = old
        update_static_navigation(guide, installed)
        update_chapter_navigation(guide, installed, include_point_location=True)
        libraries = args.moodle / 'blocks/myprogress'
        flash_card = (b'Practice by Flash Card', b'Flash Card')
        comparison_en = ('Zang Fu Patterns · CAM and Maciocia (FCM)'.encode(), b'CAM Vs. Maciocia')
        comparison_es = ('Patrones Zang Fu · CAM y Maciocia (FCM)'.encode(), b'CAM Vs. Maciocia')
        labels = {
            libraries / 'subject-study-library.php': (flash_card,),
            guide / 'foundations/zang-fu-cam-fcm-comparison.html': (comparison_en,),
            guide / 'foundations/zang-fu-cam-fcm-comparison-es.html': (comparison_es,),
        }
        for path, replacements in labels.items():
            if not path.is_file():
                continue
            original = path.read_bytes()
            updated = original
            for old_label, new_label in replacements:
                updated = updated.replace(old_label, new_label)
            if updated != original:
                replace(path, updated)
                installed.setdefault(path, original)
        subprocess.run(['php', '-r', REGISTER], cwd=args.moodle, check=True)
    except (OSError, ValueError, subprocess.CalledProcessError):
        for path, old in reversed(installed.items()):
            if old is None:
                path.unlink()
            else:
                replace(path, old)
        raise
    print('Instalado. Navegación de los módulos actualizada.')

def replace(path, content, lint_php=False):
    with TemporaryDirectory(prefix='.single-herbs-quiz-', dir=path.parent) as temp:
        draft = Path(temp) / path.name
        draft.write_bytes(content)
        if lint_php:
            subprocess.run(['php', '-l', str(draft)], check=True)
        draft.chmod(0o644)
        if path.exists():
            old = path.stat()
            os.chown(draft, old.st_uid, old.st_gid)
            draft.chmod(old.st_mode & 0o777)
        os.replace(draft, path)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--guide', type=Path, default=Path('/var/www/acupuncturetests-study-guide/current'))
    mode = parser.add_mutually_exclusive_group(required=True)
    mode.add_argument('--source-url')
    mode.add_argument('--prepare-foundations', type=Path,
                      help='Add navigation to a staged copy of the static Foundations pages.')
    args = parser.parse_args()
    try:
        if args.prepare_foundations:
            update_chapter_navigation(args.prepare_foundations, {})
        else:
            install(args)
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo instalar el regreso de Single Herbs Quiz. {error}') from error

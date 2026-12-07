"""Install the bilingual Study Single Herbs review in Moodle Audio Review."""

import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

TRANSCRIPT = r"""<?php
defined('MOODLE_INTERNAL') || die();

return [
    'en' => [
        'Practice the kind of comparison the exam asks you to make. This bank gives you two hundred forty-nine questions across seventeen chapters, plus a hundred seventeen comparison charts. Here is how to use it.',
        'Open the chapter on herbs that release the Exterior and find the question comparing Ma Huang and Gui Zhi. Both disperse Wind Cold. When the question describes strong chills without sweating, think Ma Huang. Spontaneous sweating with aversion to wind points toward Gui Zhi.',
        'Now cover the answer. Which herb fits spontaneous sweating and aversion to wind? … Gui Zhi. Say the deciding clue out loud, then check the explanation.',
        'Start with one chapter. Use Study Questions and Flashcards to revisit the items you miss until you can explain your choice from memory.',
    ],
    'es' => [
        'Practica el tipo de comparación que te pide el examen. Este banco reúne doscientas cuarenta y nueve preguntas en diecisiete capítulos y ciento diecisiete tablas comparativas. Así puedes aprovecharlo.',
        'Abre el capítulo de hierbas que liberan el Exterior y busca la pregunta que compara Ma Huang y Gui Zhi. Ambas dispersan Viento-Frío. Si el caso describe escalofríos intensos sin sudoración, piensa en Ma Huang. La sudoración espontánea con aversión al viento apunta a Gui Zhi.',
        'Tapa la respuesta. ¿Qué hierba encaja con sudoración espontánea y aversión al viento? … Gui Zhi. Di en voz alta la pista que decide la respuesta y luego revisa la explicación.',
        'Empieza por un capítulo. Usa las preguntas y las tarjetas de repaso para volver a lo que fallaste hasta que puedas explicar tu respuesta de memoria.',
    ],
];
"""


LESSON = """
if ('herbology-practice' === $audiotopic) {
    $practicelang = $spanish ? '&lang=es' : '&lang=en';
    $lessons['single-herbs-practice'] = [
        'title' => $spanish ? 'Práctica de hierbas individuales' : 'Study Single Herbs',
        'transcript' => 'herbology-audio-single-herbs-practice.php',
        'resource' => '/blocks/menu/herbology-board.php?track=herbs' . $practicelang,
        'references' => [
            'Ma Huang / Gui Zhi' => '/study-guide/comparisons/herb-comparison-bank' . ($spanish ? '-es' : '')
                . '.html?chapter=2&at=2-3&expanded=1#question-2-3',
        ],
    ];
    $reviewpurposes['single-herbs-practice'] = $spanish
        ? 'Practica con 249 preguntas, explica qué pista decide la respuesta y compruébala con las tarjetas.'
        : 'Practice with 249 questions, explain the clue that decides the answer, and check it with flashcards.';
}
"""

NAMES = {
    'Ma Huang': '麻黄',
    'Gui Zhi': '桂枝',
}


PLAYER_SCRIPT = (
    '<script defer src="/study-guide/comparisons/study-guide-audio-review.js?v=1"'
    ' data-study-guide-review="single-herbs-practice" data-review-track="herbs"></script>'
)


def edit_resource(source):
    if PLAYER_SCRIPT in source:
        return source
    headers = list(re.finditer(r'\becho\s+\$OUTPUT->header\(\)\s*;', source))
    if not headers or 'data-study-guide-review="single-herbs-practice"' in source:
        raise SystemExit('SIN CAMBIOS. No se encontró un punto compatible para añadir el audio.')
    insertion = f"\n// Study Single Herbs audio.\necho '{PLAYER_SCRIPT}';\n"
    for header in reversed(headers):
        point = header.end()
        source = source[:point] + insertion + source[point:]
    return source


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-single-herbs-practice.php'
resource = root / 'blocks' / 'menu' / 'herbology-board.php'
for required in (layout, resource):
    if not required.is_file():
        raise SystemExit(f'SIN CAMBIOS. No encontré {required}.')


resource_source = resource.read_text()
resource_updated = edit_resource(resource_source)
source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['single-herbs-practice']" not in source:
    for predecessor in ('formula-actions', 'formula-ingredients', 'chief-herbs-property', 'secondary-actions', 'supplemental-herb-families', 'advanced-name-traps', 'misleading-formula-names', 'formula-name-traps', 'herb-families', 'name-traps'):
        previous_lesson = re.search(
            rf"^    \$reviewpurposes\['{predecessor}'\] = \$spanish\n"
            r"        \? [^\n]+\n        : [^\n]+;\n^\}\n",
            source,
            re.MULTILINE,
        )
        if previous_lesson:
            break
    if not previous_lesson:
        raise SystemExit('SIN CAMBIOS. No encontré los repasos anteriores en la guía secundaria.')
    point = previous_lesson.end()
    updated = source[:point] + lesson + source[point:]
elif lesson not in source:
    raise SystemExit('SIN CAMBIOS. Ya existe otra instalación de este repaso.')

voice_names = re.search(r'(?m)^    const names = \{\n(?P<entries>[\s\S]*?)^    \};', updated)
if not voice_names:
    raise SystemExit('SIN CAMBIOS. No encontré el glosario de pronunciación del reproductor.')
missing = [
    f"        '{name}': '{chinese}',\n"
    for name, chinese in NAMES.items()
    if not re.search(rf"""['"]{re.escape(name)}['"]\s*:""", voice_names['entries'])
]
point = voice_names.start('entries')
updated = updated[:point] + ''.join(missing) + updated[point:]

prior_reading = reading.read_text() if reading.exists() else None
if prior_reading not in (None, TRANSCRIPT):
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Práctica de hierbas individuales.')
if source == updated and prior_reading == TRANSCRIPT and resource_source == resource_updated:
    print('YA INSTALADO. Práctica de hierbas individuales está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-practica-hierbas-', dir=plugin) as temp:
    staged = {}
    originals = {reading: prior_reading, resource: resource_source, layout: source}
    for file, contents in ((reading, TRANSCRIPT), (resource, resource_updated), (layout, updated)):
        if originals[file] == contents:
            continue
        draft = Path(temp) / file.name
        draft.write_text(contents)
        subprocess.run(['php', '-l', str(draft)], check=True)
        original = file if file.exists() else layout
        shutil.copystat(original, draft)
        owner = original.stat()
        os.chown(draft, owner.st_uid, owner.st_gid)
        staged[file] = draft

    if any((file.read_text() if file.exists() else None) != text for file, text in originals.items()):
        raise SystemExit('SIN CAMBIOS. Un archivo cambió durante la comprobación.')

    backups.mkdir(parents=True, exist_ok=True)
    backup = Path(tempfile.mkdtemp(prefix='audio-practica-hierbas-', dir=backups))
    for file in staged:
        if originals[file] is not None:
            shutil.copy2(file, backup / file.name)
    installed = []
    try:
        # Put the reading in place before the layout can reference it.
        for file, draft in staged.items():
            os.replace(draft, file)
            installed.append(file)
    except OSError:
        for file in reversed(installed):
            if originals[file] is None:
                file.unlink()
            else:
                shutil.copy2(backup / file.name, file)
        raise

print('INSTALADO. Práctica de hierbas individuales ya está añadido a Audio Review.')
print('Respaldo:', backup)

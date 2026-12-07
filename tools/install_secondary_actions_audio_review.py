"""Install the bilingual Herbs by Secondary Actions review in Moodle Audio Review."""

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
        'Two medicinals can benefit the eyes and belong to different primary categories. How does that help you on an exam?',
        'Take Sang Ye and Shi Jue Ming. Both appear on the eye action card. Sang Ye is mulberry leaf. Its primary category is dispersing Wind Heat. Think of that category when an exam question mentions an exterior Wind Heat pattern.',
        'Shi Jue Ming is abalone shell. Its primary category is extinguishing Liver Wind. Its action on the eyes is associated with clearing Liver Heat and anchoring rising Liver Yang.',
        'Try it. Which of the two is in the Wind Heat category? … Sang Ye. Use the shared action to find the candidates, then use the primary category and the pattern to narrow the answer.',
    ],
    'es' => [
        'Dos sustancias pueden beneficiar los ojos y pertenecer a categorías principales distintas. ¿Cómo te ayuda eso en un examen?',
        'Compara Sang Ye con Shi Jue Ming. Ambas aparecen en la ficha de los ojos. Sang Ye es la hoja de morera. Su categoría principal es dispersar Viento-Calor. Piensa en esa categoría si la pregunta describe un patrón exterior de Viento-Calor.',
        'Shi Jue Ming es la concha de abulón. Su categoría principal es extinguir el Viento de Hígado. Su acción sobre los ojos se relaciona con aclarar Calor de Hígado y anclar el Yang de Hígado ascendente.',
        'Ponlo en práctica. ¿Cuál de las dos pertenece a la categoría de Viento-Calor? … Sang Ye. Usa la acción compartida para encontrar opciones. Luego, usa la categoría principal y el patrón para elegir.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $secondaryactionsuffix = $spanish ? '-es' : '';
    $lessons['secondary-actions'] = [
        'title' => $spanish ? 'Acciones secundarias de hierbas' : 'Herbs by Secondary Actions',
        'transcript' => 'herbology-audio-secondary-actions.php',
        'resource' => '/study-guide/comparisons/secondary-actions' . $secondaryactionsuffix . '.html',
        'references' => [
            ($spanish ? 'Beneficiar los ojos' : 'Benefit / Brighten Eyes') =>
                '/study-guide/comparisons/secondary-actions-01-benefit-brighten-eyes' . $secondaryactionsuffix . '.html',
        ],
    ];
    $reviewpurposes['secondary-actions'] = $spanish
        ? 'Relaciona una acción compartida con la categoría principal de cada hierba.'
        : 'Connect a shared action to the primary category of each medicinal.';
}
"""

NAMES = {
    'Sang Ye': '桑叶',
    'Shi Jue Ming': '石决明',
}


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-secondary-actions.php'
if not layout.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {layout}.')


source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['secondary-actions']" not in source:
    for predecessor in ('supplemental-herb-families', 'advanced-name-traps', 'misleading-formula-names', 'formula-name-traps', 'herb-families', 'name-traps'):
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Acciones secundarias de hierbas.')
if source == updated and prior_reading == TRANSCRIPT:
    print('YA INSTALADO. Acciones secundarias de hierbas está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-acciones-secundarias-', dir=plugin) as temp:
    staged = {}
    originals = {reading: prior_reading, layout: source}
    for file, contents in ((reading, TRANSCRIPT), (layout, updated)):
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
    backup = Path(tempfile.mkdtemp(prefix='audio-acciones-secundarias-', dir=backups))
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

print('INSTALADO. Acciones secundarias de hierbas ya está añadido a Audio Review.')
print('Respaldo:', backup)

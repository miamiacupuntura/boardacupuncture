"""Install the bilingual Herb Families & Parts review in Moodle Audio Review."""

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
        'One mulberry tree gives you four medicinal parts. How do you tell them apart? Start with the part, then recall its main action.',
        'Sang Ye is the leaf. Think Wind-Heat and the eyes. Sang Zhi is the twig. Think of stiff, painful joints, especially in the upper limbs.',
        'Sang Bai Pi is the root bark. Think Lung Heat with wheezing. Sang Shen is the fruit. Think of nourishing Yin and Blood.',
        'Try it. The exam clue is wheezing with Lung Heat. Which part would you look for on the chart? … The root bark, Sang Bai Pi. Now recall the sequence. Leaf for Wind-Heat and the eyes, twig for the limbs, root bark for Lung Heat, and fruit for Yin and Blood.',
    ],
    'es' => [
        'De una sola morera salen cuatro partes medicinales. ¿Cómo las distingues? Empieza por la parte y recuerda qué acción la diferencia.',
        'Sang Ye es la hoja. Piensa en Viento-Calor y en los ojos. Sang Zhi es la rama. Piensa en dolor y rigidez de las articulaciones, sobre todo de los brazos.',
        'Sang Bai Pi es la corteza de la raíz. Piensa en Calor de Pulmón con sibilancias. Sang Shen es el fruto. Piensa en nutrir el Yin y la Sangre.',
        'Ponlo en práctica. La pista del examen es Calor de Pulmón con sibilancias. ¿Qué parte buscarías en la tabla? … La corteza de la raíz, Sang Bai Pi. Recuerda la secuencia. Hoja para Viento-Calor y los ojos, rama para las extremidades, corteza de raíz para Calor de Pulmón y fruto para Yin y Sangre.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $herbfamilysuffix = $spanish ? '-es' : '';
    $lessons['herb-families'] = [
        'title' => $spanish ? 'Familias y partes de hierbas' : 'Herb Families & Parts',
        'transcript' => 'herbology-audio-herb-families.php',
        'resource' => '/study-guide/comparisons/herb-families' . $herbfamilysuffix . '.html',
        'references' => [
            ($spanish ? 'Morera · cuatro partes' : 'Mulberry · four medicinal parts') =>
                '/study-guide/comparisons/mulberry-herb-family' . $herbfamilysuffix . '.html',
        ],
    ];
    $reviewpurposes['herb-families'] = $spanish
        ? 'Relaciona cada parte medicinal con su función usando la morera como ejemplo.'
        : 'Connect each medicinal part to its function using the mulberry tree as an example.';
}
"""

NAMES = {
    'Sang Ye': '桑叶',
    'Sang Zhi': '桑枝',
    'Sang Bai Pi': '桑白皮',
    'Sang Shen': '桑椹',
}


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-herb-families.php'
if not layout.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {layout}.')


source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['herb-families']" not in source:
    previous_lesson = re.search(
        r"^    \$reviewpurposes\['name-traps'\] = \$spanish\n"
        r"        \? [^\n]+\n        : [^\n]+;\n^\}\n",
        source,
        re.MULTILINE,
    )
    if not previous_lesson:
        raise SystemExit('SIN CAMBIOS. No encontré el repaso de Trampas de nombres.')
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Familias y partes de hierbas.')
if source == updated and prior_reading == TRANSCRIPT:
    print('YA INSTALADO. Familias y partes de hierbas está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-familias-hierbas-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-familias-hierbas-', dir=backups))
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

print('INSTALADO. Familias y partes de hierbas ya está añadido a Audio Review.')
print('Respaldo:', backup)

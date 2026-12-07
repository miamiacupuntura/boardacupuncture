"""Install the bilingual Supplemental Herb Families review in Moodle Audio Review."""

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
        'Both herbs in this card are called Niu Xi, and both guide downward in traditional Chinese medicine. What helps you distinguish them on an exam?',
        'Huai Niu Xi is the root of Achyranthes bidentata. Think of the lower back and knees. The distinguishing action is tonifying Liver and Kidney and strengthening the sinews and bones.',
        'Chuan Niu Xi is the root of Cyathula officinalis. It moves Blood more strongly and unblocks the channels. A question centered on Blood stasis points toward this one.',
        'Try it. The main clue is long-standing weakness of the lower back and knees. Which one fits? … Huai Niu Xi. Remember the two clues. Huai for weakness, Chuan for stasis.',
    ],
    'es' => [
        'Las dos hierbas de esta ficha se llaman Niu Xi y, en medicina china, ambas tienen una acción descendente. ¿Qué pista te ayuda a distinguirlas en el examen?',
        'Huai Niu Xi es la raíz de Achyranthes bidentata. Piensa en la región lumbar y las rodillas. Su acción distintiva es tonificar el Hígado y el Riñón y fortalecer los tendones y los huesos.',
        'Chuan Niu Xi es la raíz de Cyathula officinalis. Moviliza la Sangre con más fuerza y desbloquea los canales. Si en la pregunta predomina la estasis de Sangre, piensa en esta.',
        'Ponlo en práctica. La pista principal es debilidad crónica de la región lumbar y las rodillas. ¿Cuál encaja? … Huai Niu Xi. Recuerda las dos pistas. Huai para debilidad y Chuan para estasis.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $supplementalsuffix = $spanish ? '-es' : '';
    $lessons['supplemental-herb-families'] = [
        'title' => $spanish ? 'Familias suplementarias de hierbas' : 'Supplemental Herb Families',
        'transcript' => 'herbology-audio-supplemental-herb-families.php',
        'resource' => '/study-guide/comparisons/supplemental-herb-families' . $supplementalsuffix . '.html',
        'references' => [
            ($spanish ? 'Los dos Niu Xi' : 'The two Niu Xi') =>
                '/study-guide/comparisons/niu-xi-supplemental-herb-family' . $supplementalsuffix . '.html',
        ],
    ];
    $reviewpurposes['supplemental-herb-families'] = $spanish
        ? 'Distingue los dos Niu Xi por su identidad y su acción principal.'
        : 'Distinguish the two Niu Xi by identity and main action.';
}
"""

NAMES = {
    'Huai Niu Xi': '怀牛膝',
    'Chuan Niu Xi': '川牛膝',
    'Niu Xi': '牛膝',
}


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-supplemental-herb-families.php'
if not layout.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {layout}.')


source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['supplemental-herb-families']" not in source:
    for predecessor in ('advanced-name-traps', 'misleading-formula-names', 'formula-name-traps', 'herb-families', 'name-traps'):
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Familias suplementarias de hierbas.')
if source == updated and prior_reading == TRANSCRIPT:
    print('YA INSTALADO. Familias suplementarias de hierbas está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-familias-suplementarias-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-familias-suplementarias-', dir=backups))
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

print('INSTALADO. Familias suplementarias de hierbas ya está añadido a Audio Review.')
print('Respaldo:', backup)

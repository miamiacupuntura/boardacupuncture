"""Install the bilingual Misleading Formula Names review in Moodle Audio Review."""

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
        'The name Dang Gui Bu Xue Tang tells you the formula tonifies Blood. Which herb would you expect to be present in the greater amount?',
        'The name puts Dang Gui first. In the classical formula, Huang Qi is present in five times the amount of Dang Gui.',
        'Why is that the exam clue? In this formula, Huang Qi tonifies Qi to help generate Blood. Dang Gui directly nourishes Blood. The two herbs work toward the same goal in different ways.',
        'Try it. Which herb predominates in this Blood-tonifying formula? … Huang Qi. Remember the method. Read the name for the goal, then check the ingredients to see how the formula gets there.',
    ],
    'es' => [
        'El nombre Dang Gui Bu Xue Tang te dice que la fórmula tonifica la Sangre. ¿Qué hierba esperarías encontrar en mayor proporción?',
        'El nombre empieza con Dang Gui. En la fórmula clásica, la cantidad de Huang Qi es cinco veces la de Dang Gui.',
        '¿Por qué importa esa proporción para el examen? Huang Qi tonifica el Qi para favorecer la formación de Sangre. Dang Gui nutre la Sangre directamente. Las dos hierbas contribuyen al mismo objetivo de formas distintas.',
        'Ponlo en práctica. ¿Qué hierba predomina en esta fórmula para tonificar la Sangre? … Huang Qi. Recuerda el método. Usa el nombre para identificar el objetivo y revisa la composición para entender cómo se consigue.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $misleadingnamesuffix = $spanish ? '-es' : '';
    $lessons['misleading-formula-names'] = [
        'title' => $spanish ? 'Nombres engañosos de fórmulas' : 'Misleading Formula Names',
        'transcript' => 'herbology-audio-misleading-formula-names.php',
        'resource' => '/study-guide/comparisons/misleading-formula-names' . $misleadingnamesuffix . '.html',
        'references' => [
            'Dang Gui Bu Xue Tang' =>
                '/study-guide/comparisons/dang-gui-bu-xue-misleading-formula-name' . $misleadingnamesuffix . '.html',
        ],
    ];
    $reviewpurposes['misleading-formula-names'] = $spanish
        ? 'Identifica el ingrediente principal de Dang Gui Bu Xue Tang y explica su función.'
        : 'Identify the main ingredient in Dang Gui Bu Xue Tang and explain its role.';
}
"""

NAMES = {
    'Dang Gui Bu Xue Tang': '当归补血汤',
    'Dang Gui': '当归',
    'Huang Qi': '黄芪',
}


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-misleading-formula-names.php'
if not layout.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {layout}.')


source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['misleading-formula-names']" not in source:
    for predecessor in ('formula-name-traps', 'herb-families', 'name-traps'):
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Nombres engañosos de fórmulas.')
if source == updated and prior_reading == TRANSCRIPT:
    print('YA INSTALADO. Nombres engañosos de fórmulas está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-nombres-enganosos-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-nombres-enganosos-', dir=backups))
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

print('INSTALADO. Nombres engañosos de fórmulas ya está añadido a Audio Review.')
print('Respaldo:', backup)

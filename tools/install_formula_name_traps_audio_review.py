"""Install the bilingual Formula Name Traps review in Moodle Audio Review."""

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
        'Three formulas share the name Si Ni. In an exam question, cold hands and feet are the starting clue. What explains the cold?',
        'With Si Ni Tang, look for signs of Yang collapse. Think profound cold and a deep, faint pulse. With Si Ni San, the clue is constrained Qi. Look for tension and a wiry pulse.',
        'Dang Gui Si Ni Tang points to Blood deficiency with Cold in the channels. Here, the cold is most noticeable in the extremities.',
        'Try it. The case describes cold fingers, tension and a wiry pulse. Which formula fits the pattern? … Si Ni San. Remember the three clues. Yang collapse, constrained Qi, and Blood deficiency with Cold in the channels.',
    ],
    'es' => [
        'Tres fórmulas comparten el nombre Si Ni. En una pregunta de examen, las manos y los pies fríos son la primera pista. ¿Qué explica ese frío?',
        'Con Si Ni Tang, busca signos de colapso de Yang. Piensa en frío intenso y un pulso profundo y muy débil. Con Si Ni San, la pista es el estancamiento de Qi. Busca tensión y un pulso en cuerda.',
        'Dang Gui Si Ni Tang apunta a una deficiencia de Sangre con Frío en los canales. Aquí, el frío se nota sobre todo en las extremidades.',
        'Ponlo en práctica. El caso describe dedos fríos, tensión y un pulso en cuerda. ¿Qué fórmula encaja con el patrón? … Si Ni San. Recuerda las tres pistas. Colapso de Yang, estancamiento de Qi y deficiencia de Sangre con Frío en los canales.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $formulatrapsuffix = $spanish ? '-es' : '';
    $lessons['formula-name-traps'] = [
        'title' => $spanish ? 'Trampas en nombres de fórmulas' : 'Formula Name Traps',
        'transcript' => 'herbology-audio-formula-name-traps.php',
        'resource' => '/study-guide/comparisons/formula-name-traps' . $formulatrapsuffix . '.html',
        'references' => [
            ($spanish ? 'Las tres fórmulas Sì Nì' : 'The three Sì Nì formulas') =>
                '/study-guide/comparisons/three-si-ni-formula-trap' . $formulatrapsuffix . '.html',
        ],
    ];
    $reviewpurposes['formula-name-traps'] = $spanish
        ? 'Distingue las tres fórmulas Sì Nì por la causa de las extremidades frías.'
        : 'Distinguish the three Sì Nì formulas by the reason for cold extremities.';
}
"""

NAMES = {
    'Dang Gui Si Ni Tang': '当归四逆汤',
    'Si Ni Tang': '四逆汤',
    'Si Ni San': '四逆散',
    'Si Ni': '四逆',
}


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-formula-name-traps.php'
if not layout.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {layout}.')


source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['formula-name-traps']" not in source:
    for predecessor in ('herb-families', 'name-traps'):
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Trampas en nombres de fórmulas.')
if source == updated and prior_reading == TRANSCRIPT:
    print('YA INSTALADO. Trampas en nombres de fórmulas está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-trampas-formulas-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-trampas-formulas-', dir=backups))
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

print('INSTALADO. Trampas en nombres de fórmulas ya está añadido a Audio Review.')
print('Respaldo:', backup)

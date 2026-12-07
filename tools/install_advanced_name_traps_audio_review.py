"""Install the bilingual Advanced Name Traps review in Moodle Audio Review."""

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
        'In this card, two different plants share the words Hong Hua, or red flower. How do you tell them apart?',
        'Hong Hua is safflower, Carthamus tinctorius. Zang Hong Hua and Xi Hong Hua are names for saffron, Crocus sativus. Listen for that extra syllable at the beginning.',
        'Then confirm the species. Safflower comes from the flower of the Carthamus plant. Saffron comes from the stigmas of the Crocus flower. The shared name can also hide a substitution, such as dyed safflower sold as saffron.',
        'Try it. The label reads Xi Hong Hua, and the botanical name is Crocus sativus. Which one is it? … Saffron. Check the full name, then confirm the species.',
    ],
    'es' => [
        'En esta ficha, dos plantas distintas comparten el nombre Hong Hua, que significa flor roja. ¿Cómo las distingues?',
        'Hong Hua es cártamo, Carthamus tinctorius. Zang Hong Hua y Xi Hong Hua son nombres del azafrán, Crocus sativus. Escucha la sílaba extra al principio.',
        'Después confirma la especie. El cártamo procede de la flor de Carthamus. El azafrán se obtiene de los estigmas de la flor de Crocus. El parecido puede ocultar una sustitución, como el cártamo teñido que se vende como azafrán.',
        'Ponlo en práctica. La etiqueta dice Xi Hong Hua y el nombre botánico es Crocus sativus. ¿Cuál es? … Azafrán. Lee el nombre completo y confirma la especie.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $advancedtrapsuffix = $spanish ? '-es' : '';
    $lessons['advanced-name-traps'] = [
        'title' => $spanish ? 'Trampas avanzadas de nombres' : 'Advanced Name Traps',
        'transcript' => 'herbology-audio-advanced-name-traps.php',
        'resource' => '/study-guide/comparisons/advanced-name-traps' . $advancedtrapsuffix . '.html',
        'references' => [
            ($spanish ? 'Hong Hua · cártamo y azafrán' : 'Hong Hua · safflower and saffron') =>
                '/study-guide/comparisons/hong-hua-vs-saffron-advanced-name-trap' . $advancedtrapsuffix . '.html',
        ],
    ];
    $reviewpurposes['advanced-name-traps'] = $spanish
        ? 'Distingue el cártamo del azafrán por el nombre completo y la especie.'
        : 'Tell safflower from saffron by checking the full name and botanical species.';
}
"""

NAMES = {
    'Zang Hong Hua': '藏红花',
    'Xi Hong Hua': '西红花',
    'Hong Hua': '红花',
}


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-advanced-name-traps.php'
if not layout.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {layout}.')


source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['advanced-name-traps']" not in source:
    for predecessor in ('misleading-formula-names', 'formula-name-traps', 'herb-families', 'name-traps'):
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Trampas avanzadas de nombres.')
if source == updated and prior_reading == TRANSCRIPT:
    print('YA INSTALADO. Trampas avanzadas de nombres está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-trampas-avanzadas-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-trampas-avanzadas-', dir=backups))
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

print('INSTALADO. Trampas avanzadas de nombres ya está añadido a Audio Review.')
print('Respaldo:', backup)

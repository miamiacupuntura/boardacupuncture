"""Install the bilingual Name Traps review in Moodle Audio Review."""

import hashlib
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
        'Three names start with Huang. How do you tell them apart? Listen to the last syllable and connect it to the main action.',
        'Huang Qin, with a final N, is Scutellaria root. The clue is clearing Heat.',
        'Huang Qi is Astragalus root. The clue is tonifying Qi. Huang Jing is Polygonatum rhizome. The distinction is that it tonifies both Qi and Yin.',
        'Try it. Which name fits a question that mentions both Qi and Yin deficiency? … Huang Jing. Now recall the three distinctions. Huang Qin clears Heat. Huang Qi tonifies Qi. Huang Jing tonifies Qi and Yin.',
    ],
    'es' => [
        'Tres nombres empiezan con Huang. ¿Cómo los distingues? Escucha la última sílaba y relaciónala con la acción principal.',
        'Huang Qin, con ene final, es la raíz de escutelaria. La pista es que aclara Calor.',
        'Huang Qi es la raíz de astrágalo. La pista es que tonifica el Qi. Huang Jing es el rizoma de poligonato. Su rasgo distintivo es que tonifica tanto el Qi como el Yin.',
        'Ponlo en práctica. ¿Cuál corresponde a una pregunta que menciona deficiencia de Qi y de Yin? … Huang Jing. Repasa las tres pistas. Huang Qin aclara Calor. Huang Qi tonifica el Qi. Huang Jing tonifica el Qi y el Yin.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $nametrapsuffix = $spanish ? '-es' : '';
    $lessons['name-traps'] = [
        'title' => $spanish ? 'Trampas de nombres' : 'Name Traps',
        'transcript' => 'herbology-audio-name-traps.php',
        'resource' => '/study-guide/comparisons/name-traps' . $nametrapsuffix . '.html',
        'references' => [
            'Huang Qin, Huang Qi, Huang Jing' => '/study-guide/comparisons/huang-name-crowd-name-trap' . $nametrapsuffix . '.html',
        ],
    ];
    $reviewpurposes['name-traps'] = $spanish
        ? 'Distingue nombres parecidos por la sílaba, los caracteres y la identidad de la sustancia.'
        : 'Distinguish similar names by their sound, characters, and medicinal identity.';
}
"""

PRIOR_TRANSCRIPT_SHA256 = 'dbe491381b0cc8c227aaa90ebd771f4dd1d3f07314bc356c44dbbfb9ed90aad6'
PRIOR_REFERENCES = """            'Bai He / Bao He Wan' => '/study-guide/comparisons/bai-he-vs-bao-he-wan-name-trap' . $nametrapsuffix . '.html',
            'Han Fang Ji / Guang Fang Ji' => '/study-guide/comparisons/han-fang-ji-vs-guang-fang-ji-name-trap' . $nametrapsuffix . '.html',
"""

NAMES = {
    'Huang': '黄',
    'Huang Qin': '黄芩',
    'Huang Qi': '黄芪',
    'Huang Jing': '黄精',
}


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-name-traps.php'
if not layout.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {layout}.')


source = layout.read_text()
updated = source
if "$lessons['name-traps']" not in source:
    previous_lesson = re.search(
        r"^    \$reviewpurposes\['families-by-category'\] = \$spanish\n"
        r"        \? [^\n]+\n        : [^\n]+;\n^\}\n",
        source,
        re.MULTILINE,
    )
    if not previous_lesson:
        raise SystemExit('SIN CAMBIOS. No encontré dónde termina el repaso de Familias por categoría.')
    point = previous_lesson.end()
    updated = source[:point] + LESSON.lstrip('\n') + source[point:]
else:
    lesson = LESSON.lstrip('\n')
    if lesson not in updated:
        previous = lesson.replace("        ],\n", PRIOR_REFERENCES + "        ],\n", 1)
        if updated.count(previous) != 1:
            raise SystemExit('SIN CAMBIOS. Encontré otra instalación de este repaso y hace falta revisarla.')
        updated = updated.replace(previous, lesson, 1)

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
if (prior_reading not in (None, TRANSCRIPT) and
        hashlib.sha256(prior_reading.encode()).hexdigest() != PRIOR_TRANSCRIPT_SHA256):
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Trampas de nombres.')
if source == updated and prior_reading == TRANSCRIPT:
    print('YA INSTALADO. Trampas de nombres está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-trampas-nombres-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-trampas-nombres-', dir=backups))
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

print('INSTALADO. Trampas de nombres ya está añadido a Audio Review.')
print('Respaldo:', backup)

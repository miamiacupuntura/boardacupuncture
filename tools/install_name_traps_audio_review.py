"""Install the bilingual Name Traps review in Moodle Audio Review."""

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
        'What do you check when two herb names sound almost the same? Listen for the part of the name that changes, then check the written characters and the identity. Use these three examples to practice.',
        'First, Huang Qin and Huang Qi. Listen for the final N in Qin. Huang Qin clears Heat. Huang Qi tonifies Qi. If the exam clue is Qi deficiency, which one fits? Huang Qi.',
        'Next, Bai He and Bao He Wan. Bai He is lily bulb, a single medicinal. Bao He Wan is a formula for Food Stagnation. If the clue is fullness after overeating, think of Bao He Wan. The similar sound is the trap.',
        'Finally, Han Fang Ji and Guang Fang Ji. The first word changes the plant. Han Fang Ji is Stephania tetrandra. Guang Fang Ji is Aristolochia fangchi, a source of aristolochic acid that can damage the kidneys. Remember the prefix and confirm the botanical name.',
        'Before you finish, name the herb that clears Heat and the formula for Food Stagnation. … Huang Qin clears Heat. Bao He Wan reduces Food Stagnation.',
    ],
    'es' => [
        '¿Qué revisas cuando dos nombres de hierbas suenan casi igual? Escucha qué parte del nombre cambia. Luego comprueba los caracteres y la identidad. Practica con estos tres ejemplos.',
        'Primero, Huang Qin y Huang Qi. Fíjate en la ene final de Qin. Huang Qin aclara Calor. Huang Qi tonifica el Qi. Si la pista del examen es deficiencia de Qi, ¿cuál corresponde? Huang Qi.',
        'Ahora, Bai He y Bao He Wan. Bai He es el bulbo de lirio, una sola sustancia medicinal. Bao He Wan es una fórmula para el estancamiento de alimentos. Si la pista es plenitud después de comer de más, piensa en Bao He Wan. La trampa está en el parecido de los nombres.',
        'Por último, Han Fang Ji y Guang Fang Ji. La primera palabra cambia la planta. Han Fang Ji es Stephania tetrandra. Guang Fang Ji es Aristolochia fangchi, una fuente de ácido aristolóquico que puede dañar los riñones. Fíjate en el prefijo y confirma el nombre botánico.',
        'Antes de terminar, recuerda qué hierba aclara Calor y qué fórmula reduce el estancamiento de alimentos. … Huang Qin aclara Calor. Bao He Wan reduce el estancamiento de alimentos.',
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
            'Bai He / Bao He Wan' => '/study-guide/comparisons/bai-he-vs-bao-he-wan-name-trap' . $nametrapsuffix . '.html',
            'Han Fang Ji / Guang Fang Ji' => '/study-guide/comparisons/han-fang-ji-vs-guang-fang-ji-name-trap' . $nametrapsuffix . '.html',
        ],
    ];
    $reviewpurposes['name-traps'] = $spanish
        ? 'Distingue nombres parecidos por la sílaba, los caracteres y la identidad de la sustancia.'
        : 'Distinguish similar names by their sound, characters, and medicinal identity.';
}
"""

NAMES = {
    'Huang Qin': '黄芩',
    'Huang Qi': '黄芪',
    'Bai He': '百合',
    'Bao He Wan': '保和丸',
    'Han Fang Ji': '汉防己',
    'Guang Fang Ji': '广防己',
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
if LESSON.lstrip('\n') not in updated:
    raise SystemExit('SIN CAMBIOS. Encontré otra instalación de este repaso y hace falta revisarla.')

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

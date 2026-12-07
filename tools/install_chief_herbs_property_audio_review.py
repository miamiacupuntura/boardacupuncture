"""Install the bilingual Chief Herbs and Formula Actions review in Moodle Audio Review."""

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
        'Open the card for Bu Zhong Yi Qi Tang. What does its chief herb tell you about the action of the whole formula?',
        'Huang Qi tonifies Qi and helps raise Yang. Now read the formula action on the card. Bu Zhong Yi Qi Tang tonifies the Qi of the Middle Burner and raises clear Yang.',
        'For an exam question, pay attention when fatigue and poor appetite come with a bearing down sensation. That last clue brings the raising action into focus.',
        'Try it. Which chief herb helps explain why this formula can raise sinking Qi? … Huang Qi. Read the chief herb first, then use the formula action to see how it contributes to the whole strategy.',
    ],
    'es' => [
        'Abre la ficha de Bu Zhong Yi Qi Tang. ¿Qué te dice su hierba principal sobre la acción de toda la fórmula?',
        'Huang Qi tonifica el Qi y ayuda a elevar el Yang. Ahora lee la acción en la ficha. Bu Zhong Yi Qi Tang tonifica el Qi del Calentador Medio y eleva el Yang claro.',
        'En una pregunta de examen, fíjate si el cansancio y el poco apetito se acompañan de una sensación de descenso. Esa última pista te ayuda a recordar la acción de elevar.',
        'Ponlo en práctica. ¿Qué hierba principal ayuda a explicar que esta fórmula eleve el Qi hundido? … Huang Qi. Identifica la hierba principal y luego lee la acción de la fórmula para ver cómo contribuye a la estrategia completa.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $chiefherbsuffix = $spanish ? '-es' : '';
    $lessons['chief-herbs-property'] = [
        'title' => $spanish ? 'Hierbas principales y acciones de fórmulas' : 'Chief Herbs and Formula Actions',
        'transcript' => 'herbology-audio-chief-herbs-property.php',
        'resource' => '/study-guide/comparisons/chief-herbs-property' . $chiefherbsuffix . '.html',
        'references' => [
            'Bu Zhong Yi Qi Tang' =>
                '/study-guide/comparisons/chief-herbs-property' . $chiefherbsuffix . '.html#bu-zhong-yi-qi-tang',
        ],
    ];
    $reviewpurposes['chief-herbs-property'] = $spanish
        ? 'Relaciona la acción de Huang Qi con la estrategia de Bu Zhong Yi Qi Tang.'
        : 'Connect Huang Qi’s action to the strategy of Bu Zhong Yi Qi Tang.';
}
"""

NAMES = {
    'Bu Zhong Yi Qi Tang': '补中益气汤',
    'Huang Qi': '黄芪',
}


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-chief-herbs-property.php'
if not layout.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {layout}.')


source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['chief-herbs-property']" not in source:
    for predecessor in ('secondary-actions', 'supplemental-herb-families', 'advanced-name-traps', 'misleading-formula-names', 'formula-name-traps', 'herb-families', 'name-traps'):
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Hierbas principales y acciones de fórmulas.')
if source == updated and prior_reading == TRANSCRIPT:
    print('YA INSTALADO. Hierbas principales y acciones de fórmulas está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-hierbas-principales-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-hierbas-principales-', dir=backups))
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

print('INSTALADO. Hierbas principales y acciones de fórmulas ya está añadido a Audio Review.')
print('Respaldo:', backup)

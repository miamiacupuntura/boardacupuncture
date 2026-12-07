"""Install the bilingual Formula and Actions review in Moodle Audio Review."""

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
        'Find Ge Gen Tang in the Formula and Actions table. Start with the category, then read the action column for the details that make this formula easier to recognize.',
        'Ge Gen Tang is in Release the Exterior. Its action includes inducing sweating, relaxing the muscle layer, and raising clear Yang.',
        'In an exam question, marked stiffness of the neck and upper back helps you connect the case with the action of relaxing the muscle layer.',
        'Try it. Which action helps you remember that stiffness clue? … Relaxing the muscle layer. Use the category to narrow your options and the specific action to connect the formula to the case.',
    ],
    'es' => [
        'Busca Ge Gen Tang en la tabla de Fórmulas y acciones. Empieza por la categoría y luego lee la columna de acción para encontrar el detalle que te ayuda a reconocerla.',
        'Ge Gen Tang pertenece a Liberar el Exterior. Entre sus acciones están inducir la sudoración, relajar la capa muscular y elevar el Yang claro.',
        'En una pregunta de examen, la rigidez marcada del cuello y de la parte alta de la espalda te ayuda a relacionar el caso con la acción de relajar la capa muscular.',
        'Ponlo en práctica. ¿Qué acción te ayuda a recordar esa pista de rigidez? … Relajar la capa muscular. Usa la categoría para reducir las opciones y la acción específica para relacionar la fórmula con el caso.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $actionslang = $spanish ? '?lang=es' : '?lang=en';
    $lessons['formula-actions'] = [
        'title' => $spanish ? 'Fórmulas y acciones' : 'Formula and Actions',
        'transcript' => 'herbology-audio-formula-actions.php',
        'resource' => '/blocks/myprogress/formula-actions.php' . $actionslang,
    ];
    $reviewpurposes['formula-actions'] = $spanish
        ? 'Distingue la categoría general de las acciones específicas de Ge Gen Tang.'
        : 'Distinguish the category from the specific actions of Ge Gen Tang.';
}
"""

NAMES = {
    'Ge Gen Tang': '葛根汤',
}


PLAYER_SCRIPT = (
    '<script defer src="/study-guide/comparisons/study-guide-audio-review.js?v=1"'
    ' data-study-guide-review="formula-actions"></script>'
)


def edit_resource(source):
    if PLAYER_SCRIPT in source:
        return source
    headers = list(re.finditer(r'\becho\s+\$OUTPUT->header\(\)\s*;', source))
    if len(headers) != 1 or 'data-study-guide-review=' in source:
        raise SystemExit('SIN CAMBIOS. No se pudo identificar un único punto para añadir el audio.')
    point = headers[0].end()
    return source[:point] + f"\n// Study Guide Audio Review player.\necho '{PLAYER_SCRIPT}';\n" + source[point:]


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-formula-actions.php'
resource = plugin / 'formula-actions.php'
for required in (layout, resource):
    if not required.is_file():
        raise SystemExit(f'SIN CAMBIOS. No encontré {required}.')


resource_source = resource.read_text()
resource_updated = edit_resource(resource_source)
source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['formula-actions']" not in source:
    for predecessor in ('formula-ingredients', 'chief-herbs-property', 'secondary-actions', 'supplemental-herb-families', 'advanced-name-traps', 'misleading-formula-names', 'formula-name-traps', 'herb-families', 'name-traps'):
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Fórmulas y acciones.')
if source == updated and prior_reading == TRANSCRIPT and resource_source == resource_updated:
    print('YA INSTALADO. Fórmulas y acciones está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-formulas-acciones-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-formulas-acciones-', dir=backups))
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

print('INSTALADO. Fórmulas y acciones ya está añadido a Audio Review.')
print('Respaldo:', backup)

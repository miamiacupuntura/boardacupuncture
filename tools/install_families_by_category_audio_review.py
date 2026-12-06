"""Install the bilingual Families by Category audio review in Moodle."""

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
        'How can this guide help you review formulas? Start with the category. It tells you what the formulas do. Then look for the family. It helps you recognize the base formula and see what changes in its variations.',
        'First, think of Release the Exterior. This category has two families. The Ma Huang Tang family and the Gui Zhi Tang family. Where does Ge Gen Tang fit? It keeps the structure of Gui Zhi Tang. The absence of sweating gives you a reason to compare it with Ma Huang Tang.',
        'Now follow a branch into a different category. Zeng Ye Tang appears under Treat Dryness. Adding Da Huang and Mang Xiao gives you Zeng Ye Cheng Qi Tang. It keeps the base and appears under Purge.',
        'Finally, connect Harmonize with Regulate Qi. The Si Ni San family starts under Harmonize. Its variation, Chai Hu Shu Gan San, appears under Regulate Qi. One family helps you link the two categories.',
        'Before you finish, test your memory. Which two families appear under Release the Exterior? Which formula under Treat Dryness has a variation under Purge?',
        'The two families are Ma Huang Tang and Gui Zhi Tang. The base formula under Treat Dryness is Zeng Ye Tang. Its variation under Purge is Zeng Ye Cheng Qi Tang.',
    ],
    'es' => [
        '¿Cómo te ayuda esta ficha a repasar las fórmulas? Empieza por la categoría, que te dice qué hacen. Luego busca la familia, que te ayuda a reconocer la fórmula base y lo que cambia en sus variantes.',
        'Primero, piensa en Liberar el Exterior. Aquí aparecen dos familias. La familia Ma Huang Tang y la familia Gui Zhi Tang. ¿Dónde ubicas a Ge Gen Tang? Conserva la estructura de Gui Zhi Tang. La ausencia de sudor te ayuda a compararla con Ma Huang Tang.',
        'Ahora sigue una rama que cambia de categoría. Zeng Ye Tang está en Tratar la Sequedad. Al añadir Da Huang y Mang Xiao, se forma Zeng Ye Cheng Qi Tang. Conserva la base y se estudia en Fórmulas purgantes.',
        'Por último, conecta Armonizar con Regular el Qi. La familia Si Ni San parte de Armonizar. Su variante Chai Hu Shu Gan San aparece en Regular el Qi. Una misma familia te ayuda a relacionar las dos categorías.',
        'Antes de terminar, prueba tu memoria. ¿Cuáles son las dos familias de Liberar el Exterior? ¿Qué fórmula de Sequedad tiene una variante en Fórmulas purgantes?',
        'Las dos familias son Ma Huang Tang y Gui Zhi Tang. La base de Sequedad es Zeng Ye Tang. Su variante purgante es Zeng Ye Cheng Qi Tang.',
    ],
];
"""

LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $lessons['families-by-category'] = [
        'title' => $spanish ? 'Familias por categoría' : 'Families by Category',
        'transcript' => 'herbology-audio-families-by-category.php',
        'resource' => $spanish ? '/study-guide/comparisons/families-by-category-es.html' : '/study-guide/comparisons/families-by-category.html',
    ];
    $reviewpurposes['families-by-category'] = $spanish
        ? 'Identifica las familias dentro de cada categoría y sigue sus ramas de una categoría a otra.'
        : 'Identify the families in each category and follow their branches across categories.';
}
"""

# These names are pronounced by the existing Mandarin voice in Audio Review.
NAMES = {
    'Ma Huang Tang': '麻黄汤',
    'Gui Zhi Tang': '桂枝汤',
    'Ge Gen Tang': '葛根汤',
    'Zeng Ye Tang': '增液汤',
    'Zeng Ye Cheng Qi Tang': '增液承气汤',
    'Da Huang': '大黄',
    'Mang Xiao': '芒硝',
    'Si Ni San': '四逆散',
    'Chai Hu Shu Gan San': '柴胡疏肝散',
}


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-families-by-category.php'
if not layout.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {layout}.')


source = layout.read_text()
updated = source
if "$lessons['families-by-category']" not in source:
    previous_lesson = re.search(
        r"^    \$reviewpurposes\['formula-families-variations'\] = \$spanish\n"
        r"        \? [^\n]+\n        : [^\n]+;\n^\}\n",
        source,
        re.MULTILINE,
    )
    if not previous_lesson:
        raise SystemExit('SIN CAMBIOS. No encontré dónde termina el repaso de Familias y variaciones.')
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Familias por categoría.')
if source == updated and prior_reading == TRANSCRIPT:
    print('YA INSTALADO. Familias por categoría está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-familias-categoria-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-familias-categoria-', dir=backups))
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

print('INSTALADO. Familias por categoría ya está añadido a Audio Review.')
print('Respaldo:', backup)

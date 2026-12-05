"""Update the text and references for Formula Families audio review in Moodle."""

import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-formula-families-variations.php'
if not layout.is_file() or not reading.is_file():
    missing = [str(path) for path in (layout, reading) if not path.is_file()]
    raise SystemExit('SIN CAMBIOS. No encontré: ' + ', '.join(missing))

new_reading = """<?php
defined('MOODLE_INTERNAL') || die();

return [
    'es' => [
        '¿De qué me sirve estudiar fórmulas por familias? Puedes recordar varias fórmulas a partir de una sola base. En estos tres ejemplos, escucha qué se añade y qué pista explica el cambio.',
        'Si Wu Tang nutre y moviliza la Sangre. Si también hay cansancio y poco apetito por deficiencia de Qi, piensa en Ba Zhen Tang. Combina Si Wu Tang con Si Jun Zi Tang. Si además hay frío, Shi Quan Da Bu Tang añade Huang Qi y Rou Gui a Ba Zhen Tang.',
        'Si Jun Zi Tang tonifica el Qi de Bazo. Si aparecen náuseas y plenitud por Flema-Humedad, Liu Jun Zi Tang añade Chen Pi y Ban Xia. Si también hay distensión y eructos por estancamiento de Qi, Xiang Sha Liu Jun Zi Tang añade Mu Xiang y Sha Ren.',
        'Liu Wei Di Huang Wan nutre el Yin de Hígado y Riñón. Si aparece Calor por deficiencia, Zhi Bai Di Huang Wan añade Zhi Mu y Huang Bai. Si predominan los ojos secos y la visión borrosa, Qi Ju Di Huang Wan añade Gou Qi Zi y Ju Hua.',
        'Ahora recuerda una de las tres fórmulas base. ¿Qué síntoma te haría pensar en una variante? Cuando puedas abrir la guía, cada referencia te lleva a su tarjeta.',
    ],
    'en' => [
        'How does studying formula families help me? You can remember several formulas by starting with one shared base. In these three examples, listen for what gets added and which clue explains the change.',
        'Si Wu Tang nourishes and moves Blood. If fatigue and poor appetite also point to Qi deficiency, think of Ba Zhen Tang. It combines Si Wu Tang with Si Jun Zi Tang. If Cold signs appear too, Shi Quan Da Bu Tang adds Huang Qi and Rou Gui to Ba Zhen Tang.',
        'Si Jun Zi Tang tonifies Spleen Qi. When Damp-Phlegm brings nausea and fullness, Liu Jun Zi Tang adds Chen Pi and Ban Xia. If Qi stagnation also brings bloating and belching, Xiang Sha Liu Jun Zi Tang adds Mu Xiang and Sha Ren.',
        'Liu Wei Di Huang Wan nourishes Liver and Kidney Yin. With deficiency Heat, Zhi Bai Di Huang Wan adds Zhi Mu and Huang Bai. When dry eyes and blurred vision stand out, Qi Ju Di Huang Wan adds Gou Qi Zi and Ju Hua.',
        'Now recall one of the three base formulas. Which symptom would make you think of a variation? When you can open the guide, each reference takes you to its card.',
    ],
];
"""

source = layout.read_text()
lesson = re.search(r"(\$lessons\['formula-families-variations'\]\s*=\s*\[)([\s\S]*?)(\n[ \t]*\];)", source)
if not lesson or reading.name not in lesson[2]:
    raise SystemExit('SIN CAMBIOS. No encontré la configuración esperada del repaso.')
updated = lesson[2]
for family in ('si-wu-tang-family', 'si-jun-zi-tang-family', 'liu-wei-di-huang-wan-family'):
    for suffix in ('', '-es'):
        old = f'/study-guide/comparisons/{family}{suffix}.html'
        new = f'/study-guide/comparisons/families{suffix}.html#{family}'
        if updated.count(old) == 1 and new not in updated:
            updated = updated.replace(old,new)
        elif updated.count(new) != 1 or old in updated:
            raise SystemExit(f'SIN CAMBIOS. No pude identificar la referencia a {family}{suffix}.')

new_layout = source[:lesson.start(2)] + updated + source[lesson.end(2):]
changes = {file: text for file, text in ((layout,new_layout),(reading,new_reading))
           if file.read_text() != text}
if not changes:
    print('YA INSTALADO. El guion y las tres referencias están actualizados.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_AUDIO_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.familias-enlaces-', dir=plugin) as staging:
    staged = {}
    for file, text in changes.items():
        temporary = Path(staging) / file.name
        temporary.write_text(text)
        subprocess.run(['php', '-l', str(temporary)], check=True)
        shutil.copystat(file, temporary)
        owner = file.stat()
        os.chown(temporary, owner.st_uid, owner.st_gid)
        staged[file] = temporary
    backups.mkdir(parents=True, exist_ok=True)
    backup = Path(tempfile.mkdtemp(prefix='familias-enlaces-', dir=backups))
    for file in staged:
        shutil.copy2(file, backup / file.name)
    installed = []
    try:
        for file, temporary in staged.items():
            os.replace(temporary, file)
            installed.append(file)
    except OSError:
        for file in installed:
            shutil.copy2(backup / file.name, file)
        raise

print('INSTALADO. Guion y referencias de Familias de fórmulas actualizados.')
print('Respaldo:', backup)

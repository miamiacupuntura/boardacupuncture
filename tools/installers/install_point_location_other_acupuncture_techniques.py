#!/usr/bin/env python3
"""Move four existing Point Location topics into Other Acupuncture Techniques."""
import argparse
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import tempfile

TOPICS = ['auricular', 'electrical', 'scalp', 'guasha']
TITLE = 'Other Acupuncture Techniques'
GROUP = re.compile(r'<section class="group"><h2>([^<]+)</h2><ul>(.*?)</ul></section>', re.S)
CARD = re.compile(r'<li><a class="topic" href="#([^"]+)">.*?</a></li>', re.S)
PAYLOAD = re.compile(r'(<script type="application/json" id="point-location-lecture-content">)(.*?)(</script>)', re.S)
TECHNIQUE_TITLES = {TITLE, 'Acupuncture Techniques', 'Técnicas de acupuntura',
                    'Acupuncture Techniques · Chapter 14', 'Técnicas de acupuntura · Capítulo 14'}


def require(condition):
    if not condition:
        raise SystemExit('No se reconoció el catálogo de Lecture de Point Location. No se cambiaron archivos.')


def update_directory(directory):
    groups = list(GROUP.finditer(directory))
    techniques = [group for group in groups if group[1] in TECHNIQUE_TITLES]
    miscellaneous = [group for group in groups if group[1] in {'Miscellaneous', 'Misceláneos'}]
    require(len(techniques) == 1 and len(miscellaneous) == 1)
    technique, misc = techniques[0], miscellaneous[0]
    technique_cards = list(CARD.finditer(technique[2]))
    miscellaneous_cards = list(CARD.finditer(misc[2]))
    entries = [entry for entry in technique_cards + miscellaneous_cards if entry[1] in TOPICS]
    require(sorted(entry[1] for entry in entries) == sorted(TOPICS))
    topic_cards = {entry[1]: entry[0] for entry in entries}
    existing = [entry for entry in technique_cards if entry[1] not in TOPICS]
    require(bool(existing))
    technique_body = ''.join(entry[0] for entry in existing) + ''.join(topic_cards[key] for key in TOPICS)
    misc_body = CARD.sub(lambda match: '' if match[1] in TOPICS else match[0], misc[2])
    replacements = {
        technique.start(): f'<section class="group"><h2>{TITLE}</h2><ul>{technique_body}</ul></section>',
        misc.start(): f'<section class="group"><h2>{misc[1]}</h2><ul>{misc_body}</ul></section>',
    }
    return GROUP.sub(lambda match: replacements.get(match.start(), match[0]), directory), existing[-1][1]


def update_catalog(original):
    matches = list(PAYLOAD.finditer(original))
    require(len(matches) == 1)
    match = matches[0]
    catalog = json.loads(match[2])
    anchors = []
    for language in ('es', 'en'):
        catalog['directories'][language], anchor = update_directory(catalog['directories'][language])
        anchors.append(anchor)
    require(anchors[0] == anchors[1])
    sequence = catalog['sequence']
    require(sequence.count(anchors[0]) == 1 and all(sequence.count(key) == 1 for key in TOPICS))
    edited = [key for key in sequence if key not in TOPICS]
    insertion = edited.index(anchors[0]) + 1
    catalog['sequence'] = edited[:insertion] + TOPICS + edited[insertion:]
    payload = json.dumps(catalog, ensure_ascii=False).replace('</', '<\\/')
    return original[:match.start(2)] + payload + original[match.end(2):]


def install(moodle, backups):
    target = (moodle / 'blocks/myprogress/point-location-lectures-content.php').resolve()
    if not target.is_file():
        raise SystemExit('No se encontró el contenido de Lecture de Point Location.')
    original = target.read_bytes()
    contents = update_catalog(original.decode('utf-8')).encode('utf-8')
    if contents == original:
        print('Other Acupuncture Techniques ya está actualizado.')
        return
    with tempfile.TemporaryDirectory(dir=target.parent) as staging:
        draft = Path(staging) / target.name
        draft.write_bytes(contents)
        info = target.stat()
        os.chown(draft, info.st_uid, info.st_gid)
        shutil.copymode(target, draft)
        subprocess.run(['php', '-l', str(draft)], check=True)
        if target.read_bytes() != original:
            raise SystemExit('Lecture cambió durante la instalación. Ejecuta el instalador nuevamente.')
        backup = Path(tempfile.mkdtemp(prefix='point-location-other-techniques-', dir=backups))
        shutil.copy2(target, backup / target.name)
        os.replace(draft, target)
    print(f'Other Acupuncture Techniques actualizado. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle, args.backups)

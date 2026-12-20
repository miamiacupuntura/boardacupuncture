"""Show all Foundations Audio Review categories on one page."""

import argparse
from contextlib import ExitStack
from pathlib import Path
import os
import shutil
import subprocess
import tempfile


EDITS = {'foundations-audio.php': [('.foundations-audio__categories{display:grid;gap:7px;margin:0;padding:0;list-style:none}',
                            '.foundations-audio__topics{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:1.25rem}\n'
                            '.foundations-audio__topics a{padding:.35rem .65rem;border:1px solid '
                            '#c9d8e1;border-radius:7px;color:inherit;font-weight:600}\n'
                            '.foundations-audio__category{scroll-margin-top:6rem}\n'
                            '.foundations-audio__category + '
                            '.foundations-audio__category{margin-top:1.5rem;padding-top:1.25rem;border-top:1px '
                            'solid #c9d8e1}\n'
                            '.foundations-audio__category h3{font-size:1.1rem;margin:0 0 .65rem}\n'
                            '.foundations-audio__categories{display:grid;gap:7px;margin:0;padding:0;list-style:none}'),
                           ("'Elige una categoría' : 'Choose a category'",
                            "'Todos los repasos en audio' : 'All Audio Reviews'"),
                           ('$sectionurl = new moodle_url($route, $audioparams);',
                            "$sectionurl = new moodle_url($audiourl, [], 'foundations-audio-' . "
                            '$section);'),
                           ('        <?php elseif ($lessons): ?>\n'
                            '            <ul class="foundations-audio__categories">\n'
                            '                <?php foreach ($lessons as $id => $translations):\n'
                            '                    $review = $translations[$language];\n'
                            "                    $reviewurl = new moodle_url($sectionurl, ['lesson' => "
                            '$id]);\n'
                            '                    ?>\n'
                            '                    <li><a href="<?php echo $reviewurl->out(); ?>">\n'
                            "                        <span><?php echo s($review['title']); "
                            '?><small><?php\n'
                            "                            echo s(gmdate('i:s', $review['duration']) . ' "
                            "· ' . $review['focus']); ?></small></span>\n"
                            '                        <span aria-hidden="true">›</span>\n'
                            '                    </a></li>\n'
                            '                <?php endforeach; ?>\n'
                            '            </ul>\n'
                            '        <?php elseif ($selected): ?>\n'
                            '            <p class="foundations-audio__status"><?php\n'
                            "                echo $spanish ? 'Aún no hay audios publicados en esta "
                            "categoría.'\n"
                            "                    : 'No audio reviews are published in this category "
                            "yet.'; ?></p>\n"
                            '        <?php else: ?>\n'
                            '            <ul class="foundations-audio__categories">\n'
                            '                <?php foreach ($categories as [$label, $url]): ?>\n'
                            '                    <?php $categoryurl = new moodle_url($audiourl, '
                            "['section' => $url->get_param('section')]); ?>\n"
                            '                    <li><a href="<?php echo $categoryurl->out(); ?>"><?php '
                            'echo s($label); ?> <span aria-hidden="true">›</span></a></li>\n'
                            '                <?php endforeach; ?>\n'
                            '            </ul>\n'
                            '        <?php endif; ?>\n',
                            '        <?php else: ?>\n'
                            '            <?php if (!$selected): ?>\n'
                            '                <nav class="foundations-audio__topics" aria-label="<?php '
                            'echo $spanish ? \'Categorías de audio\' : \'Audio categories\'; ?>">\n'
                            '                    <?php foreach ($categories as $id => [$label]): ?>\n'
                            '                        <a href="#foundations-audio-<?php echo s($id); '
                            '?>"><?php echo s($label); ?></a>\n'
                            '                    <?php endforeach; ?>\n'
                            '                </nav>\n'
                            '            <?php endif; ?>\n'
                            '            <?php foreach ($selected ? [$section => $selected] : '
                            '$categories as $id => [$label]):\n'
                            '                $categoryreviews = $reviews[$id] ?? [];\n'
                            '                ?>\n'
                            '                <section class="foundations-audio__category" '
                            'id="foundations-audio-<?php echo s($id); ?>">\n'
                            '                    <?php if (!$selected): ?>\n'
                            '                        <h3><?php echo s($label); ?></h3>\n'
                            '                    <?php endif; ?>\n'
                            '                    <?php if ($categoryreviews): ?>\n'
                            '                        <ul class="foundations-audio__categories">\n'
                            '                            <?php foreach ($categoryreviews as $reviewid '
                            '=> $translations):\n'
                            '                                $review = $translations[$language];\n'
                            '                                $reviewurl = new moodle_url($audiourl, '
                            "['section' => $id, 'lesson' => $reviewid]);\n"
                            '                                ?>\n'
                            '                                <li><a href="<?php echo $reviewurl->out(); '
                            '?>">\n'
                            "                                    <span><?php echo s($review['title']); "
                            '?><small><?php\n'
                            "                                        echo s(gmdate('i:s', "
                            "$review['duration']) . ' · ' . $review['focus']); ?></small></span>\n"
                            '                                    <span aria-hidden="true">›</span>\n'
                            '                                </a></li>\n'
                            '                            <?php endforeach; ?>\n'
                            '                        </ul>\n'
                            '                    <?php else: ?>\n'
                            '                        <p class="foundations-audio__status"><?php\n'
                            "                            echo $spanish ? 'Aún no hay audios publicados "
                            "en esta categoría.'\n"
                            "                                : 'No audio reviews are published in this "
                            "category yet.'; ?></p>\n"
                            '                    <?php endif; ?>\n'
                            '                </section>\n'
                            '            <?php endforeach; ?>\n'
                            '        <?php endif; ?>\n')],
 'foundations-study-library.php': [("                        <?php foreach ($group['links'] as [$label, "
                                    '$description, $url]): ?>\n'
                                    '                            <li>\n',
                                    "                        <?php foreach ($group['links'] as [$label, "
                                    '$description, $url]):\n'
                                    '                            if ($headingid === '
                                    "'foundations-audio') {\n"
                                    '                                $audiosection = '
                                    "$url->get_param('section');\n"
                                    '                                $url = new moodle_url($route, '
                                    "array_replace($params, ['view' => 'audio']),\n"
                                    "                                    'foundations-audio-' . "
                                    '$audiosection);\n'
                                    '                            }\n'
                                    '                            ?>\n'
                                    '                            <li>\n')]}

def install(root, backups):
    changes = {}
    for name, replacements in EDITS.items():
        target = (root / 'blocks/myprogress' / name).resolve()
        original = target.read_bytes()
        newline = '\r\n' if b'\r\n' in original else '\n'
        updated = original.decode('utf-8').replace('\r\n', '\n')
        for old, new in replacements:
            if updated.count(new) == 1:
                continue
            if updated.count(old) != 1:
                raise SystemExit(f'No se pudo reconocer el formato de {name}. No se cambiaron archivos.')
            updated = updated.replace(old, new, 1)
        updated = updated.replace('\n', newline).encode('utf-8')
        if updated != original:
            changes[target] = updated
    if not changes:
        print('El catálogo de audio ya está instalado.')
        return

    with ExitStack() as stack:
        drafts = {}
        for target, content in changes.items():
            folder = Path(stack.enter_context(tempfile.TemporaryDirectory(dir=target.parent)))
            draft = folder / target.name
            draft.write_bytes(content)
            info = target.stat()
            os.chown(draft, info.st_uid, info.st_gid)
            shutil.copymode(target, draft)
            subprocess.run(['php', '-l', str(draft)], check=True)
            drafts[target] = draft
        backup = Path(tempfile.mkdtemp(prefix='foundations-audio-catalog-', dir=backups))
        for target in drafts:
            shutil.copy2(target, backup / target.name)
        replaced = []
        try:
            for target, draft in drafts.items():
                os.replace(draft, target)
                replaced.append(target)
        except OSError:
            for target in reversed(replaced):
                shutil.copy2(backup / target.name, target)
            raise
    print(f'Catálogo de audio instalado. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle.resolve(), args.backups.resolve())

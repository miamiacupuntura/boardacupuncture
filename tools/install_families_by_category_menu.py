"""Render the Families by Category tile directly from Moodle's Herbology library."""

import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
page = root / 'blocks' / 'myprogress' / 'study-guide.php'
marker = '// Menu: Families by Category.'
old = '\n?>\n<script defer src="/study-guide/comparisons/families-by-category-menu.js?v=1"></script>\n<?php\n'
if not page.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {page}.')

source = page.read_text()
if marker in source:
    print('YA INSTALADO. El botón se incorpora al HTML de la guía de Herbología.')
    raise SystemExit(0)

source = source.replace(old, '', 1)
bootstrap = list(re.finditer(r'''\brequire(?:_once)?\s*(?:\([^;\n]+|[^;\n]+)['"]\s*\)?\s*;''', source))
bootstrap = [match for match in bootstrap if 'config.php' in match.group()]
if len(bootstrap) != 1:
    raise SystemExit('SIN CAMBIOS. No pude identificar dónde se inicia Moodle en study-guide.php.')

fragment = r"""
// Menu: Families by Category.
if (optional_param('area', '', PARAM_ALPHA) === 'herbology' && optional_param('view', '', PARAM_ALPHA) === 'library') {
    ob_start(static function (string $html): string {
        $id = 'families-by-category-link';
        if (strpos($html, 'id="' . $id . '"') !== false) {
            return $html;
        }
        $pattern = '~(?P<opening><a\b[^>]*\bhref=(?P<quote>["\x27])(?P<url>[^"\x27]*?/study-guide/comparisons/families(?P<es>-es)?\.html(?:[?\#][^"\x27]*)?)(?P=quote)[^>]*>)(?P<body>(?:(?!</a\s*>).)*)</a\s*>~is';
        return preg_replace_callback($pattern, static function (array $matches) use ($id): string {
            $es = !empty($matches['es']);
            $label = $es ? 'Familias por categoría' : 'Families by Category';
            $caption = $es ? '18 categorías' : '18 categories';
            $newurl = '/study-guide/comparisons/families-by-category' . ($es ? '-es' : '') . '.html';
            $opening = str_replace($matches['quote'] . $matches['url'] . $matches['quote'], '"' . $newurl . '"', $matches['opening']);
            $opening = preg_replace('~\s+(?:id|aria-label|title|target|onclick)=(["\x27]).*?\1~is', '', $opening);
            $opening = substr($opening, 0, -1) . ' id="' . $id . '" aria-label="' . $label . '">';
            $body = preg_replace('~Formula Families\s*/\s*Variations|Familias y vari(?:aciones|antes) de fórmulas~iu', $label, $matches['body'], 1, $renamed);
            $body = $renamed ? preg_replace('~(?:AVAILABLE|DISPONIBLE)\s*·\s*22\s*(?:FAMILIES|FAMILIAS)|22\s*(?:FAMILIES|FAMILIAS)~iu', $caption, $body, 1) : $label;
            return $matches[0] . $opening . $body . '</a>';
        }, $html, 1) ?? $html;
    });
}
"""
point = bootstrap[0].end()
updated = source[:point] + '\n' + fragment + source[point:]

with tempfile.TemporaryDirectory(prefix='.familias-por-categoria-', dir=page.parent) as temporary:
    staged = Path(temporary) / page.name
    staged.write_text(updated)
    subprocess.run(['php', '-l', str(staged)], check=True)
    shutil.copystat(page, staged)
    owner = page.stat()
    os.chown(staged, owner.st_uid, owner.st_gid)
    backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
    backups.mkdir(parents=True, exist_ok=True)
    backup = Path(tempfile.mkdtemp(prefix='familias-por-categoria-', dir=backups)) / page.name
    shutil.copy2(page, backup)
    os.replace(staged, page)
print('INSTALADO. Moodle insertará el botón Familias por categoría junto a Familias y variaciones de fórmulas.')
print('Respaldo:', backup)

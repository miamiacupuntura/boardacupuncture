#!/usr/bin/env python3
"""Reuse Moodle's normalized question bank on Study by Domain pages."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

MARKER = '// Reuse the normalized Study by Domain bank until its inputs change.'
NORMALIZATION = re.compile(
    r"(?m)^(?P<indent>[ \t]+)\$domainbank\['domains'\] = "
    r"block_myprogress_herbology_remove_pinyin_tones_from_domains\([\n \t]*"
    r"\$domainbank\['domains'\][\n \t]*\);$"
)
REPLACEMENT = r"""
// Reuse the normalized Study by Domain bank until its inputs change.
if ($track === 'domains') {
    $domainbank['domains'] = (static function (array $domains, string $cachedir, string $moodle): array {
        $normalize = 'block_myprogress_herbology_remove_pinyin_tones_from_domains';
        $dependencies = [];
        foreach ([
            'herbology-question-overrides.php',
            'single-herb-card-index.json',
            'formula-board-roster-2026.json',
        ] as $filename) {
            $path = $moodle . '/blocks/myprogress/' . $filename;
            if (!file_exists($path) && $filename !== 'herbology-question-overrides.php') {
                $dependencies[] = 'missing';
                continue;
            }
            $digest = is_readable($path) ? @hash_file('sha256', $path) : false;
            if ($digest === false) {
                return $normalize($domains);
            }
            $dependencies[] = $digest;
        }
        // The input is the full bank after merging custom questions and revisions.
        // Use the same localized strings and question order on a cache hit.
        $flags = JSON_PRESERVE_ZERO_FRACTION;
        $input = json_encode($domains, $flags);
        if ($input === false) {
            return $normalize($domains);
        }
        $key = hash('sha256', implode(':', ['v1', PHP_VERSION, PCRE_VERSION, ...$dependencies]) . ':' . $input);
        unset($input);
        $directory = $cachedir . '/acupuncturetests-herbology-domains';
        if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) {
            return $normalize($domains);
        }
        $file = $directory . '/normalized-bank.json';
        if (is_readable($file)) {
            $stored = json_decode((string)@file_get_contents($file), true);
            if (($stored['key'] ?? null) === $key && is_array($stored['domains'] ?? null)) {
                return $stored['domains'];
            }
            unset($stored);
        }

        $normalized = $normalize($domains);
        $contents = json_encode(['key' => $key, 'domains' => $normalized], $flags);
        if ($contents !== false) {
            $temp = @tempnam($directory, '.normalized-');
            if ($temp !== false) {
                if (dirname($temp) === realpath($directory) &&
                        @file_put_contents($temp, $contents) === strlen($contents)) {
                    @rename($temp, $file);
                }
                if (is_file($temp)) {
                    @unlink($temp);
                }
            }
        }
        return $normalized;
    })($domainbank['domains'], $CFG->localcachedir, $CFG->dirroot);
} else {
    ORIGINAL_NORMALIZATION
}
""".strip('\n')


def patch(original):
    source = original.decode('utf-8').replace('\r\n', '\n')
    if MARKER in source:
        return original
    matches = list(NORMALIZATION.finditer(source))
    revisions = source.find('= block_myprogress_herbology_apply_revisions_to_domains(')
    exams = source.find('foreach ($publishedsimulationexams as &$publishedsimulationexam)')
    if len(matches) != 1 or not 0 <= revisions < matches[0].start() < exams:
        raise ValueError('No se encontró la normalización entre las revisiones y los exámenes.')
    match = matches[0]
    indent = match['indent']
    replacement = REPLACEMENT.replace(
        'ORIGINAL_NORMALIZATION',
        '\n'.join(match.group().strip().splitlines()).replace('\n' + indent, '\n'),
    )
    replacement = '\n'.join(indent + line if line else line for line in replacement.splitlines())
    result = source[:match.start()] + replacement + source[match.end():]
    return (result.replace('\n', '\r\n') if b'\r\n' in original else result).encode('utf-8')


def install(page, backup_root):
    original = page.read_bytes()
    updated = patch(original)
    if updated == original:
        print('YA INSTALADO.')
        return

    with tempfile.TemporaryDirectory(prefix='.cache-dominios-', dir=page.parent) as directory:
        draft = Path(directory) / page.name
        draft.write_bytes(updated)
        subprocess.run(['php', '-l', str(draft)], check=True)
        metadata = page.stat()
        os.chown(draft, metadata.st_uid, metadata.st_gid)
        shutil.copymode(page, draft)
        backup_root.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='cache-dominios-', dir=backup_root)) / page.name
        shutil.copy2(page, backup)
        if page.read_bytes() != original:
            raise ValueError('El archivo cambió durante la preparación.')
        os.replace(draft, page)
    print('INSTALADO. La primera visita prepara el banco para las siguientes.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--page', type=Path, default=Path('/var/www/html/moodle/blocks/menu/herbology-board.php'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    args = parser.parse_args()
    try:
        install(args.page.resolve(strict=True), args.backups)
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'SIN CAMBIOS EN MOODLE. {error}')

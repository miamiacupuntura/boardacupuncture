"""Install the bilingual Formula and Ingredients review in Moodle Audio Review."""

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
        'Open the row for Sang Ju Yin. Look at the starred ingredients. Why does this formula have two chief herbs?',
        'Sang Ye and Ju Hua are the chief pair. Sang Ye is mulberry leaf and Ju Hua is chrysanthemum flower. In this formula, they work together to disperse Wind Heat, with a focus on the Lung.',
        'Now find Jie Geng and Xing Ren in the same row. They support the action on Lung Qi and cough. The stars help you distinguish the chief pair from the other ingredients.',
        'Try it. Which two herbs are marked as chief in Sang Ju Yin? … Sang Ye and Ju Hua. When you study the next formula, first find the chief ingredient or pair. Then look at how the other ingredients support it.',
    ],
    'es' => [
        'Abre la fila de Sang Ju Yin. Fíjate en los ingredientes marcados con estrella. ¿Por qué tiene dos hierbas principales?',
        'Sang Ye y Ju Hua forman la pareja principal. Sang Ye es la hoja de morera y Ju Hua es la flor de crisantemo. En esta fórmula actúan juntas para dispersar Viento-Calor, con énfasis en el Pulmón.',
        'Ahora busca Jie Geng y Xing Ren en la misma fila. Apoyan la acción sobre el Qi de Pulmón y la tos. Las estrellas te ayudan a reconocer la pareja principal entre todos los ingredientes.',
        'Ponlo en práctica. ¿Cuáles son las dos hierbas principales de Sang Ju Yin? … Sang Ye y Ju Hua. En la próxima fórmula, identifica primero la hierba o pareja principal. Luego observa cómo la apoyan los demás ingredientes.',
    ],
];
"""


LESSON = """
if ('secondary-study-guide' === $audiotopic) {
    $ingredientslang = $spanish ? '?lang=es' : '?lang=en';
    $lessons['formula-ingredients'] = [
        'title' => $spanish ? 'Fórmulas e ingredientes' : 'Formula and Ingredients',
        'transcript' => 'herbology-audio-formula-ingredients.php',
        'resource' => '/blocks/myprogress/formula-ingredients.php' . $ingredientslang,
        'references' => [
            'Sang Ju Yin' =>
                '/blocks/myprogress/formula-ingredients.php' . $ingredientslang . '&q=Sang+Ju+Yin#sang-ju-yin',
        ],
    ];
    $reviewpurposes['formula-ingredients'] = $spanish
        ? 'Identifica la pareja principal de Sang Ju Yin y cómo la apoyan otros ingredientes.'
        : 'Identify the chief pair in Sang Ju Yin and how other ingredients support it.';
}
"""

NAMES = {
    'Sang Ju Yin': '桑菊饮',
    'Sang Ye': '桑叶',
    'Ju Hua': '菊花',
    'Jie Geng': '桔梗',
    'Xing Ren': '杏仁',
}


PAGE_MARKER = '<!-- Bilingual formula ingredient review -->'
TABLE_START = '        <div class="formula-ingredients__table-wrap">'
TABLE_END = '            </table>\n        </div>'
HERO_LINKS = '        <div class="formula-ingredients__actions">'
HERO_END = '    </header>'
HEADER = 'echo $OUTPUT->header();'
PLAYERS = """<div class="formula-ingredients__audio">
    <strong><?php echo s($ingredientsaudiolabel); ?></strong>
    <audio controls preload="none" aria-label="<?php echo s($ingredientsaudiolabel); ?>">
        <source src="<?php echo s($ingredientstrack); ?>" type="audio/mpeg">
    </audio>
</div>"""
INIT_AUDIO = """$ingredientstrack = '/study-guide/comparisons/audio-reviews/formula-ingredients-' . ($ises ? 'es' : 'en') . '.mp3';
$ingredientsaudiolabel = $ises ? 'Repaso en audio' : 'Audio Review';
$ingredientsaudiourl = new moodle_url('/blocks/myprogress/herbology-audio-review.php', [
    'topic' => 'secondary-study-guide',
    'lesson' => 'formula-ingredients',
    'lang' => $ises ? 'es' : 'en',
    'return' => '/blocks/myprogress/study-guide.php?area=herbology&view=library',
], 'formula-ingredients');

"""
STYLES = """<style>
.formula-ingredients__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:start;gap:8px 12px}
.formula-ingredients__card{min-width:0;border:1px solid #bfd0d9;border-left:3px solid #13705c;border-radius:9px;background:#fff;scroll-margin-top:6rem}
.formula-ingredients__card summary{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 12px;border-radius:6px;cursor:pointer}
.formula-ingredients__card summary::-webkit-details-marker{display:none}
.formula-ingredients__card summary::after{content:'';width:8px;height:8px;flex:0 0 8px;margin-right:2px;border-right:2px solid #13705c;border-bottom:2px solid #13705c;transform:rotate(45deg)}
.formula-ingredients__card[open] summary::after{transform:rotate(225deg)}
.formula-ingredients__card[open] summary,.formula-ingredients__card summary:hover{background:#edf8f6}
.formula-ingredients__card summary:focus-visible{outline:3px solid #185cca;outline-offset:2px}
.formula-ingredients__card h3{display:flex;flex-wrap:wrap;align-items:baseline;gap:3px 10px;min-width:0;margin:0;font-size:.95rem;line-height:1.35}
.formula-ingredients__chief-name{color:#13705c;font-size:.85rem;font-weight:600}
.formula-ingredients__card-body{padding:12px;border-top:1px solid #d5e1e7;overflow-wrap:anywhere}
.formula-ingredients__card-body .formula-ingredients__formula-link{display:inline-block;margin-top:8px}
.formula-ingredients__ingredients{margin:8px 0 0;line-height:1.55}
.formula-ingredients__audio{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin:10px 0}
.formula-ingredients__audio audio{width:min(100%,350px)}
@media(max-width:760px){.formula-ingredients__grid{grid-template-columns:1fr}}
</style>"""
CARDS = """        <div class="formula-ingredients__grid">
            <?php
            $matchlabels = [
                'formula' => $ises ? 'Coincidencia de fórmula' : 'Formula match',
                'chief' => $ises ? 'Coincidencia Chief' : 'Chief match',
                'ingredient' => $ises ? 'Coincidencia de ingrediente' : 'Ingredient match',
            ];
            foreach ($rows as $row) {
                $example = strcasecmp($row['name'], 'Sang Ju Yin') === 0;
            ?>
                <details class="formula-ingredients__card" data-formula-ingredient-row
                    data-formula="<?php echo s($row['name']); ?>" data-chief="<?php echo s($row['chiefs']); ?>"
                    <?php if ($example) { ?>id="sang-ju-yin"<?php } ?>
                    <?php if ($query !== '') { ?>open<?php } ?>>
                    <summary><h3>
                        <span><?php echo s($row['name']); ?></span>
                        <span class="formula-ingredients__chief-name"><?php echo $ises ? 'Hierba principal' : 'Chief herb'; ?> · <?php echo s($row['chiefs']); ?></span>
                    </h3></summary>
                    <div class="formula-ingredients__card-body">
                        <?php if ($row['sourceName'] !== $row['name']) { ?><small class="formula-ingredients__alias"><?php echo s($row['sourceName']); ?></small><?php } ?>
                        <small class="formula-ingredients__category"><?php echo s($row['category']); ?></small>
                        <?php if (isset($matchlabels[$row['matchtype']])) { ?>
                            <small class="formula-ingredients__match is-<?php echo s($row['matchtype']); ?>"><?php echo s($matchlabels[$row['matchtype']]); ?></small>
                        <?php } ?>
                        <p class="formula-ingredients__ingredients"><strong><?php echo $ises ? 'Ingredientes' : 'Ingredients'; ?></strong> · <?php echo $row['ingredients']; ?></p>
                        <?php if ($example) { ?>""" + PLAYERS + """<?php } ?>
                        <a class="formula-ingredients__formula-link" href="<?php echo s($row['formulaUrl']->out(false)); ?>"><?php echo $ises ? 'Abrir ficha de la fórmula' : 'Open formula card'; ?> →</a>
                    </div>
                </details>
            <?php } ?>
        </div>"""
PLAYBACK = """<script>
(() => {
    const page = document.querySelector('.formula-ingredients');
    const players = [...page.querySelectorAll('.formula-ingredients__audio audio')];
    for (const player of players) {
        player.addEventListener('play', () => {
            for (const other of players) {
                if (other !== player) other.pause();
            }
        });
    }
    const example = page.querySelector('#sang-ju-yin');
    example?.addEventListener('toggle', () => {
        if (!example.open) example.querySelector('audio')?.pause();
    });
})();
</script>
"""


def edit_resource(source):
    if PAGE_MARKER in source:
        if not all(fragment in source for fragment in (CARDS, INIT_AUDIO, PLAYBACK)):
            raise SystemExit('SIN CAMBIOS. Encontré otra versión de la vista desplegable.')
        return source
    anchors = (TABLE_START, TABLE_END, HERO_LINKS, HERO_END, HEADER, '<main class="formula-ingredients">', '</main>')
    if any(source.count(anchor) != 1 for anchor in anchors):
        raise SystemExit('SIN CAMBIOS. La plantilla de Fórmulas e ingredientes no coincide con la revisada.')
    start = source.index(TABLE_START)
    end = source.index(TABLE_END, start) + len(TABLE_END)
    source = source[:start] + CARDS + source[end:]
    source = source.replace(HEADER, INIT_AUDIO + HEADER)
    source = source.replace(HERO_LINKS, HERO_LINKS + """
            <a class="formula-ingredients__button" href="<?php echo s($ingredientsaudiourl->out(false)); ?>"><?php echo $ises ? '← Volver al audio' : '← Back to audio'; ?></a>""")
    source = source.replace(HERO_END, HERO_END + '\n' + PLAYERS)
    source = source.replace('<main class="formula-ingredients">', PAGE_MARKER + '\n' + STYLES + '\n<main class="formula-ingredients">')
    return source.replace('</main>', '</main>\n' + PLAYBACK)


root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
plugin = root / 'blocks' / 'myprogress'
layout = plugin / 'herbology-audio-layout.php'
reading = plugin / 'herbology-audio-formula-ingredients.php'
resource = plugin / 'formula-ingredients.php'
for required in (layout, resource):
    if not required.is_file():
        raise SystemExit(f'SIN CAMBIOS. No encontré {required}.')


resource_source = resource.read_text()
resource_updated = edit_resource(resource_source)
source = layout.read_text()
updated = source
lesson = LESSON.lstrip('\n')
if "$lessons['formula-ingredients']" not in source:
    for predecessor in ('chief-herbs-property', 'secondary-actions', 'supplemental-herb-families', 'advanced-name-traps', 'misleading-formula-names', 'formula-name-traps', 'herb-families', 'name-traps'):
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
    raise SystemExit('SIN CAMBIOS. Ya existe otro guion para Fórmulas e ingredientes.')
if source == updated and prior_reading == TRANSCRIPT and resource_source == resource_updated:
    print('YA INSTALADO. Fórmulas e ingredientes está en Audio Review.')
    raise SystemExit(0)

backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
with tempfile.TemporaryDirectory(prefix='.audio-formulas-ingredientes-', dir=plugin) as temp:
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
    backup = Path(tempfile.mkdtemp(prefix='audio-formulas-ingredientes-', dir=backups))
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

print('INSTALADO. Fichas desplegables y Audio Review de Fórmulas e ingredientes.')
print('Respaldo:', backup)

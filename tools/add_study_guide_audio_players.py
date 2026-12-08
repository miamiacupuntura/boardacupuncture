"""Add the existing bilingual Audio Review recordings to the static study pages."""

import argparse
import re
from html import escape, unescape
from pathlib import Path
from install_study_guide_audio_players_moodle import PAGES as MOODLE_PAGES

COMPARISONS = Path(__file__).resolve().parents[1] / 'study-guide' / 'comparisons'
AUDIO_URL = '/study-guide/comparisons/audio-reviews'
RECORDING_VERSIONS = {'name-traps': 2}
STYLESHEET = '<link rel="stylesheet" href="/study-guide/comparisons/study-guide-audio-review.css?v=1">'
PLAYER = re.compile(r'\n<div class="study-guide-audio-review" data-study-guide-audio=.*?</div>\n', re.DOTALL)
INTRO = re.compile(r'</h1>\s*<p\b[^>]*>.*?</p>', re.DOTALL | re.IGNORECASE)

SAFETY_CARD = re.compile(
    r'(<article class="comparison-card" data-type="safety" data-sequence="(\d+)"[^>]*>)'
    r'(.*?)(</article>)',
    re.DOTALL,
)
TOPIC_PLAYER = re.compile(r'\n<audio class="safety-topic-audio".*?</audio>\n', re.DOTALL)
SAFETY_TOPIC_NUMBERS = range(1, 13)


# The public Study Guide lists these pages separately from the menu of audio lessons.
PAGES = {
    'advanced-name-traps': 'advanced-name-traps',
    'cautions-contraindications': 'cautions-contraindications',
    'chief-herbs-property': 'chief-herbs-property',
    'dang-gui-bu-xue-misleading-formula-name': 'misleading-formula-names',
    'dui-yao': 'dui-yao-clinical-blocks',
    'families': 'formula-families-variations',
    'family-catalog': 'formula-families-variations',
    'formula-category-map': 'formula-category-map',
    'formula-name-traps': 'formula-name-traps',
    'formula-navigator': 'formula-comparisons-63',
    'formula-theory': 'formula-theory',
    'formulas': 'formula-comparisons',
    'guideline-herbs-by-origin': 'guideline-medicinals-by-origin',
    'herb-families': 'herb-families',
    'hong-hua-vs-saffron-advanced-name-trap': 'advanced-name-traps',
    'huang-name-crowd-name-trap': 'name-traps',
    'index': 'single-herbs-comparisons',
    'maciocia-formula-tips': 'maciocia-formula-tips',
    'misleading-formula-names': 'misleading-formula-names',
    'most-important-formulas': 'most-important-formulas',
    'mulberry-herb-family': 'herb-families',
    'name-traps': 'name-traps',
    'niu-xi-supplemental-herb-family': 'supplemental-herb-families',
    'pathologies': 'pathology-comparisons',
    'patterns': 'pattern-comparisons',
    'patterns-tips-maciocia': 'pattern-comparison-maciocia',
    'safety': 'safety-library-overview',
    'safety-herb-specific-cautions': 'cautions-contraindications',
    'safety-preparation': 'preparation-decoction',
    'secondary-actions': 'secondary-actions',
    'secondary-actions-01-benefit-brighten-eyes': 'secondary-actions',
    'supplemental-herb-families': 'supplemental-herb-families',
    'three-si-ni-formula-trap': 'formula-name-traps',
}


def player_markup(review, language):
    spanish = language == 'es'
    title = 'Repaso en audio' if spanish else 'Audio Review'
    download = 'Descargar el audio' if spanish else 'Download the audio'
    url = f'{AUDIO_URL}/{review}-{language}.mp3'
    if review in RECORDING_VERSIONS:
        url += f'?v={RECORDING_VERSIONS[review]}'
    return f"""
<div class="study-guide-audio-review" data-study-guide-audio="{review}" role="group" aria-label="{title}">
  <strong>{title}</strong>
  <audio controls preload="none" aria-label="{title}">
    <source src="{url}" type="audio/mpeg">
    <a href="{url}">{download}</a>
  </audio>
</div>
"""


def add_player(html, review, language, filename):
    updated = PLAYER.sub('', html)
    if STYLESHEET not in updated:
        updated, substitutions = re.subn(r'</head>', STYLESHEET + '</head>', updated, flags=re.IGNORECASE)
        if substitutions != 1:
            raise ValueError(f'{filename}: expected one page head')
    intro = INTRO.search(updated)
    if not intro:
        raise ValueError(f'{filename}: expected an introduction after the page title')
    point = intro.end()
    return updated[:point] + player_markup(review, language) + updated[point:]


def add_safety_topic_players(html, language):
    label = 'Escuchar repaso' if language == 'es' else 'Listen to review'

    def update_card(match):
        opening, number, content, closing = match.groups()
        content = TOPIC_PLAYER.sub('', content)
        heading = re.search(r'<h3>([^<]+)</h3>', content)
        link = content.find('<a class="comparison-card__open"')
        if not heading or link < 0:
            raise ValueError(f'Safety topic {number} needs a heading and chapter link')
        title = escape(f'{label} · {unescape(heading.group(1))}', quote=True)
        url = f'{AUDIO_URL}/safety-topic-{int(number):02d}-{language}.mp3'
        player = f"""
<audio class="safety-topic-audio" controls preload="none" aria-label="{title}">
  <source src="{url}" type="audio/mpeg">
</audio>
"""
        return opening + content[:link] + player + content[link:] + closing

    return SAFETY_CARD.sub(update_card, html)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--check', action='store_true', help='Verify the static players and recording files')
    arguments = parser.parse_args()
    updates = {}
    for page, review in PAGES.items():
        for language, suffix in [('en', ''), ('es', '-es')]:
            file = COMPARISONS / f'{page}{suffix}.html'
            html = file.read_text()
            expected = add_player(html, review, language, file.name)
            if page == 'safety':
                expected = add_safety_topic_players(expected, language)
                if arguments.check:
                    numbers = sorted(int(match[2]) for match in SAFETY_CARD.finditer(expected))
                    if numbers != list(SAFETY_TOPIC_NUMBERS):
                        raise SystemExit(f'{file.name}: expected all 12 Safety Library topics')
            if arguments.check:
                if html != expected:
                    raise SystemExit(f'Study page audio needs updating: {file.name}')
            elif html != expected:
                updates[file] = expected
    if arguments.check:
        safety_recordings = {f'safety-topic-{number:02d}' for number in SAFETY_TOPIC_NUMBERS}
        for review in sorted(set(PAGES.values()) | set(MOODLE_PAGES.values()) | safety_recordings):
            for language in ('en', 'es'):
                recording = COMPARISONS / f'audio-reviews/{review}-{language}.mp3'
                if not recording.is_file() or recording.stat().st_size == 0:
                    raise SystemExit(f'Missing recording: {recording.name}')
    for file, html in updates.items():
        file.write_text(html)


if __name__ == '__main__':
    main()

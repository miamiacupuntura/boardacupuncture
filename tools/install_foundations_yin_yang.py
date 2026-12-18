#!/usr/bin/env python3
"""Publish the bilingual Foundations modules and link them from Moodle."""

import argparse
import json
import os
import re
import shutil
import subprocess
import tempfile
import xml.etree.ElementTree as ET
from contextlib import ExitStack
from pathlib import Path
from urllib.request import urlopen

CATALOG = 'blocks/myprogress/study-guide.php'
LIBRARY = 'blocks/myprogress/foundations-study-library.php'
FOUNDATIONS_MOCK = 'blocks/myprogress/foundations-mock.php'
MOCK_EXAM = 'Mock Exam'
FOUNDATIONS_EXAMS = 'blocks/myprogress/foundations-exams.php'
FOUNDATIONS_FORMATS = 'blocks/myprogress/foundations-assessment-formats.php'
EXAMS = 'Exams'
SIMULATION = 'Simulation'
FOUNDATIONS_AUDIO = 'blocks/myprogress/foundations-audio.php'
AUDIO_REVIEW = 'Audio Review'
QUESTION_BANK = 'Question Bank'
QUESTION_BANK_MENU = 'blocks/myprogress/cli/configure_question_bank_menu.php'
CUSTOM_MENU_OUTPUT = 'lib/classes/output/custom_menu.php'
PRIMARY_MENU_OUTPUT = 'lib/classes/navigation/output/primary.php'
HERB_QUESTION_BANK = 'blocks/myprogress/admin-herbology-question-bank.php'
FOUNDATIONS_HISTORY_FILES = (
    ('blocks/myprogress/foundations-attempt-history.php', b'block_myprogress_foundations_record_history'),
    ('blocks/myprogress/foundations-exam-history.php', b'foundations-student-exam-history'),
    ('blocks/myprogress/foundations-exam-profile.php', b'Exam profile and audit'),
    ('blocks/myprogress/cli/install_foundations_attempt_history.php', b'block_myprogress_fom_attempt'),
)
FOUNDATIONS_QUESTION_BANK_FILES = (
    *FOUNDATIONS_HISTORY_FILES,
    ('blocks/myprogress/foundations-exam-chapters.php', b'block_myprogress_foundations_exam_chapters'),
    ('blocks/myprogress/foundations-later-questions.php', b'foundations-later-questions'),
    ('blocks/myprogress/foundations-exam-inventory.php', b'foundations-inventory-comparison'),
    ('blocks/myprogress/foundations-question-drafts.php', b'block_myprogress_foundations_validate_draft'),
    ('blocks/myprogress/cli/create_foundations_exam_projects.php', b'block_myprogress_foundations_create_exam_project'),
    ('blocks/myprogress/foundations-quiz-reserve.php', b'block_myprogress_foundations_quiz_set_reserve'),
    ('blocks/myprogress/foundations-quiz-source.php', b'block_myprogress_foundations_pick_quiz_source'),
    ('blocks/myprogress/foundations-quiz-reviewed-cases.php', b'block_myprogress_foundations_quiz_reviewed_cases'),
    ('blocks/myprogress/foundations-quiz-export.php', b'block_myprogress_foundations_quiz_export'),
    ('blocks/myprogress/foundations-quiz-browser.php', b'foundations-quiz-browser'),
    ('blocks/myprogress/foundations-quiz-review.php', b'block_myprogress_foundations_quiz_review'),
    ('blocks/myprogress/foundations-mock-inference-guide.php', b'How mock feedback is structured'),
    ('blocks/myprogress/admin-foundations-question-bank.php', b'foundations-draft-editor'),
    ('blocks/myprogress/foundations-exam-candidates.php', b'FOUNDATIONS_CANDIDATES'),
    ('blocks/myprogress/foundations-clinical-cases.php', b'FOUNDATIONS_CLINICAL_CASES'),
    ('blocks/myprogress/foundations-clinical-lib.php', b'block_myprogress_foundations_clinical_catalogue'),
    ('blocks/myprogress/foundations-clinical-admin.php', b'foundations-clinical-admin'),
    ('blocks/myprogress/foundations-question-card.php', b'fom-bank__question'),
    ('blocks/myprogress/foundations-exam-one.php', b'foundations_exam_one'),
    (QUESTION_BANK_MENU, b'custommenuitems'),
    ('blocks/myprogress/question-bank-navigation.php', b'block_myprogress_question_bank_navigation'),
)
SUBJECT_LIBRARY = 'blocks/myprogress/subject-study-library.php'
QUIZ = 'blocks/myprogress/foundations-quiz.php'
QUIZ_IMPORT = 'blocks/myprogress/foundations-quiz-import.php'
QUIZ_EDITORIAL = 'blocks/myprogress/foundations-quiz-editorial.php'
QUIZ_BANK = 'blocks/myprogress/foundations-quiz-bank.php'
MATCHING_BANK = 'blocks/myprogress/foundations-matching-bank.php'
MULTIPLE_RESPONSE_BANK = 'blocks/myprogress/foundations-multiple-response-bank.php'
ZANG_FU_TIPS = 'blocks/myprogress/foundations-zang-fu-tips-data.php'
LOGIN = re.compile(r'^require_login\(\);[ \t]*$', re.MULTILINE)
DISPATCH = re.compile(r"(?ms)^if \(optional_param\('area', '', PARAM_ALPHA\) === 'foundations' &&\s*"
                      r"optional_param\('view', '', PARAM_ALPHA\) !== 'construction'\) \{\n"
                      r"    require\(__DIR__ \. '/foundations-study-library\.php'\);\n    return;\n\}")
SUBJECT_DISPATCH = re.compile(
    r"(?m)^if \(in_array\(\$areaid, [^\n]+\n[ \t]+in_array\(optional_param\('view'[^\n]+\n"
    r"    require\(__DIR__ \. '/subject-study-library\.php'\);\n    return;\n\}"
)
CHAPTER_PATH = '/study-guide/foundations/yin-yang.html'
PAGE_FILES = ('yin-yang.html', 'yin-yang-es.html')
POINT_LOCATION_REFERENCE = 'Points by Pattern'
POINT_LOCATION_PATH = '/blocks/myprogress/point-location-reference.php'
POINT_LOCATION_FILES = (
    (POINT_LOCATION_PATH.lstrip('/'), b'point-reference-filters'),
    ('blocks/myprogress/point-location-reference-data.php', b"'patterns' => ["),
)
CASE_HISTORIES_LESSON = 'Case Histories by Chapter'
CASE_HISTORIES_LINK = 'Case Histories navigation'
SECONDARY_STUDY_GUIDE = 'Secondary Study Guide'
FIVE_ELEMENTS_SUMMARY = 'Five Elements Summary'
VITAL_SUBSTANCES_SUMMARY = 'Vital Substances and Qi Transformation Summaries'
ZANG_FU_SUMMARY = 'Zang Fu Theory Summaries'
ETIOLOGY_SUMMARY = 'Ethiology Summary'
OBSERVATION_SUMMARY = 'Observation Summary'
HEARING_AND_SMELLING_SUMMARY = 'Hearing and Smelling Summary'
INTERROGATION_SUMMARY = 'Interrogation Summary'
PALPATION_SUMMARY = 'Palpation Summary'
PATTERN_FOUNDATIONS_SUMMARY = 'Eight Principles and Qi, Blood, and Body Fluids Summaries'
ZANG_FU_DIFFERENTIATION_SUMMARY = 'Zang Fu Differentiation Summary'
PATHOGENIC_FACTORS_SUMMARY = 'Pathogenic Factors Differentiation Summary'
FIVE_ELEMENTS_DIFFERENTIATION_SUMMARY = 'Five Elements Differentiation Summary'
CHANNEL_DIFFERENTIATION_SUMMARY = 'Channel Differentiation Summary'
SHANG_HAN_WEN_BING_SUMMARIES = 'Shang Han Lun and Wen Bing Lun Differentiation Summaries'
THREE_BURNERS_SUMMARY = 'Three Burners Differentiation Summary'
TCM_DISEASES_AND_PATTERNS_SUMMARY = 'TCM Diseases and Patterns Summary'
TREATMENT_PRINCIPLES_SUMMARY = 'Principles of Treatment Summary'
SECONDARY_SUMMARY_SCOPES = (
    SECONDARY_STUDY_GUIDE, FIVE_ELEMENTS_SUMMARY, VITAL_SUBSTANCES_SUMMARY, ZANG_FU_SUMMARY, ETIOLOGY_SUMMARY,
    OBSERVATION_SUMMARY, HEARING_AND_SMELLING_SUMMARY, INTERROGATION_SUMMARY, PALPATION_SUMMARY,
    PATTERN_FOUNDATIONS_SUMMARY, ZANG_FU_DIFFERENTIATION_SUMMARY, PATHOGENIC_FACTORS_SUMMARY,
    FIVE_ELEMENTS_DIFFERENTIATION_SUMMARY, CHANNEL_DIFFERENTIATION_SUMMARY, SHANG_HAN_WEN_BING_SUMMARIES,
    THREE_BURNERS_SUMMARY, TCM_DISEASES_AND_PATTERNS_SUMMARY, TREATMENT_PRINCIPLES_SUMMARY,
)
SECONDARY_SUMMARY_PAGES = tuple(
    (f'foundations/{slug}-summary{suffix}.html', 'summary-title')
    for slug in (
        'yin-yang', 'five-elements', 'vital-substances', 'qi-transformation',
        'zang-fu-organs', 'yin-organ-relationships', 'extraordinary-yang-organs',
        'causes-of-disease', 'diagnosis-by-observation', 'diagnosis-by-hearing-and-smelling',
        'diagnosis-by-interrogation', 'diagnosis-by-palpation',
        'eight-principles', 'patterns-of-qi-blood-and-body-fluids', 'zang-fu-differentiation',
        'pathogenic-factors-patterns', 'five-elements-patterns', 'channel-differentiation',
        'six-stages-patterns', 'four-levels-patterns', 'three-burners-patterns',
        'tcm-diseases-and-patterns', 'principles-of-treatment',
    )
    for suffix in ('', '-es')
)
ZANG_FU_COMPARISON_PAGES = tuple(
    (f'foundations/zang-fu-cam-fcm-comparison{suffix}.html', 'comparison-title') for suffix in ('', '-es')
)
SECONDARY_SUMMARY_IMAGES = (
    'foundations/palpation-radial-wrist.png',
    'foundations/palpation-radial-wrist-right.png',
    'foundations/palpation-pulse-qualities.png',
) + tuple(
    f'foundations/observation-{name}.png'
    for name in ('faces', 'suwen', 'lingshu', 'tongue-map', 'eye', 'finger', 'swelling', 'cracks', 'tip', 'coating')
)
SUBJECT_STUDY_GUIDES = 'Board Study Guides'
FOUNDATION_THEORY_LABEL = 'General Theory'
FOUNDATION_PRACTICE_LABEL = 'Flash Card'
ZANG_FU_THEORY_LINK = 'Zang Fu Theory'
ETIOLOGY_LINK = 'Ethiology'
DIAGNOSTIC_METHODS_LINK = 'Diagnostic Methods'
PATHOLOGY_LINK = 'Pathology shortcut'
PATTERN_IDENTIFICATION_LINK = 'Pattern Identification shortcut'
THEORY_SECTION_PAGES = 'Main Study Guide'
FLASHCARD_SECTION_PAGES = 'Flash Cards'
CASE_HISTORIES_PAGES = tuple(
    (f'foundations/case-histories{suffix}.html', 'case-histories-title') for suffix in ('', '-es')
)
PRACTICE_GROUP = re.compile(
    r"(?ms)^    \[\n        'title' => \$spanish \? 'Práctica(?: con tarjetas| de Foundations)?' : "
    r"'(?:Flash Card|Practice by Flash Card|Practice|Foundation Practice)',\n.*?^    \],"
)
LANDING_LINK = re.compile(r"(?ms)^            \[\n.*?^            \],\n")
MOCK_EXAM_GROUP = re.compile(
    r"(?ms)^    \[\n        'title' => \$spanish \? 'Exámenes de práctica' : 'Mock Exam',\n.*?^    \],"
)
SECONDARY_STUDY_GROUP = re.compile(
    r"(?ms)^    \[\n        'title' => \$spanish \? 'Guía de estudio complementaria'"
    r" : 'Secondary Study Guide',\n.*?^    \],\n"
)
QUIZ_GROUP_START = "    [\n        'title' => $spanish ? 'Cuestionarios' : 'Quiz',\n"
FIVE_ELEMENTS_FILES = ('five-elements.html', 'five-elements-es.html')
VITAL_SUBSTANCES_FILES = ('qi-blood-body-fluids.html', 'qi-blood-body-fluids-es.html')
QI_TRANSFORMATION_FILES = ('qi-transformation.html', 'qi-transformation-es.html')
ZANG_FU_FILES = ('zang-fu.html', 'zang-fu-es.html')
HEART_FILES = ('heart-functions.html', 'heart-functions-es.html')
LIVER_FILES = ('liver-functions.html', 'liver-functions-es.html')
LUNGS_FILES = ('lung-functions.html', 'lung-functions-es.html')
SPLEEN_FILES = ('spleen-functions.html', 'spleen-functions-es.html')
KIDNEYS_FILES = ('kidney-functions.html', 'kidney-functions-es.html')
PERICARDIUM_FILES = ('pericardium-functions.html', 'pericardium-functions-es.html')
YIN_RELATIONSHIPS_FILES = ('yin-organ-relationships.html', 'yin-organ-relationships-es.html')
YANG_INTRO_STOMACH_FILES = (
    'yang-organs-introduction.html', 'yang-organs-introduction-es.html',
    'stomach-functions.html', 'stomach-functions-es.html',
)
SMALL_INTESTINE_FILES = ('small-intestine-functions.html', 'small-intestine-functions-es.html')
LARGE_INTESTINE_FILES = ('large-intestine-functions.html', 'large-intestine-functions-es.html')
GALLBLADDER_FILES = ('gallbladder-functions.html', 'gallbladder-functions-es.html')
BLADDER_FILES = ('bladder-functions.html', 'bladder-functions-es.html')
SAN_JIAO_FILES = ('san-jiao-functions.html', 'san-jiao-functions-es.html')
EXTRAORDINARY_ORGANS_FILES = ('extraordinary-yang-organs.html', 'extraordinary-yang-organs-es.html')
CAUSES_LESSON = 'Causes of Disease'
CAUSES_SLUGS = (
    'causes-of-disease-introduction',
    'internal-causes-of-disease',
    'external-causes-of-disease',
    'miscellaneous-causes-of-disease',
)
CAUSES_FILES = tuple(f'{slug}{suffix}.html' for slug in CAUSES_SLUGS for suffix in ('', '-es'))
OBSERVATION_LESSON = 'Diagnosis by Observation'
OBSERVATION_SLUG = 'diagnosis-by-observation'
OBSERVATION_FILES = (f'{OBSERVATION_SLUG}.html', f'{OBSERVATION_SLUG}-es.html')
INTERROGATION_LESSON = 'Diagnosis by Interrogation'
INTERROGATION_SLUG = 'diagnosis-by-interrogation'
INTERROGATION_FILES = (f'{INTERROGATION_SLUG}.html', f'{INTERROGATION_SLUG}-es.html')
PALPATION_LESSON = 'Diagnosis by Palpation'
PALPATION_SLUG = 'diagnosis-by-palpation'
PALPATION_FILES = (f'{PALPATION_SLUG}.html', f'{PALPATION_SLUG}-es.html')
HEARING_AND_SMELLING_LESSON = 'Diagnosis by Hearing and Smelling'
HEARING_AND_SMELLING_SLUG = 'diagnosis-by-hearing-and-smelling'
HEARING_AND_SMELLING_FILES = (f'{HEARING_AND_SMELLING_SLUG}.html', f'{HEARING_AND_SMELLING_SLUG}-es.html')
EIGHT_PRINCIPLES_LESSON = 'Eight Principles'
EIGHT_PRINCIPLES_SLUG = 'eight-principles'
EIGHT_PRINCIPLES_FILES = (f'{EIGHT_PRINCIPLES_SLUG}.html', f'{EIGHT_PRINCIPLES_SLUG}-es.html')
DIAGNOSTIC_LESSON_SLUGS = {
    EIGHT_PRINCIPLES_LESSON: EIGHT_PRINCIPLES_SLUG,
    OBSERVATION_LESSON: OBSERVATION_SLUG,
    INTERROGATION_LESSON: INTERROGATION_SLUG,
    PALPATION_LESSON: PALPATION_SLUG,
    HEARING_AND_SMELLING_LESSON: HEARING_AND_SMELLING_SLUG,
}
YIN_YANG_IMBALANCE_LESSON = 'The Pathology of Yin–Yang Imbalance'
YIN_YANG_IMBALANCE_SLUG = 'pathology-of-yin-yang-imbalance'
QI_MECHANISM_LESSON = 'Pathology of the Qi Mechanism'
QI_MECHANISM_SLUG = 'pathology-of-the-qi-mechanism'
PATHOLOGY_CHAPTER_SLUGS = {
    YIN_YANG_IMBALANCE_LESSON: YIN_YANG_IMBALANCE_SLUG,
    QI_MECHANISM_LESSON: QI_MECHANISM_SLUG,
}
PATHOLOGY_LESSON = 'Pathology'
PATHOLOGY_SLUGS = (
    'pathology-introduction',
    'pathology-of-full-and-empty-conditions',
    *PATHOLOGY_CHAPTER_SLUGS.values(),
)
PATHOLOGY_FILES = tuple(f'{slug}{suffix}.html' for slug in PATHOLOGY_SLUGS for suffix in ('', '-es'))
PATTERN_IDENTIFICATION_LESSON = 'Introduction to Pattern Identification'
PATTERN_IDENTIFICATION_SLUG = 'pattern-identification-introduction'
QI_BLOOD_FLUID_PATTERNS_LESSON = 'Patterns of Qi, Blood, and Body Fluids'
QI_BLOOD_FLUID_PATTERNS_SLUG = 'patterns-of-qi-blood-and-body-fluids'
INTERNAL_ORGAN_PATTERNS_LESSON = 'Introduction to Internal Organ Patterns'
INTERNAL_ORGAN_PATTERNS_SLUG = 'internal-organ-patterns-introduction'
HEART_PATTERNS_LESSON = 'Heart Patterns'
HEART_PATTERNS_SLUG = 'heart-patterns'
PERICARDIUM_PATTERNS_LESSON = 'Pericardium Patterns'
PERICARDIUM_PATTERNS_SLUG = 'pericardium-patterns'
LIVER_PATTERNS_LESSON = 'Liver Patterns'
LIVER_PATTERNS_SLUG = 'liver-patterns'
LUNG_PATTERNS_LESSON = 'Lung Patterns'
LUNG_PATTERNS_SLUG = 'lung-patterns'
SPLEEN_PATTERNS_LESSON = 'Spleen Patterns'
SPLEEN_PATTERNS_SLUG = 'spleen-patterns'
KIDNEY_PATTERNS_LESSON = 'Kidney Patterns'
KIDNEY_PATTERNS_SLUG = 'kidney-patterns'
STOMACH_PATTERNS_LESSON = 'Stomach Patterns'
STOMACH_PATTERNS_SLUG = 'stomach-patterns'
SMALL_INTESTINE_PATTERNS_LESSON = 'Small Intestine Patterns'
SMALL_INTESTINE_PATTERNS_SLUG = 'small-intestine-patterns'
LARGE_INTESTINE_PATTERNS_LESSON = 'Large Intestine Patterns'
LARGE_INTESTINE_PATTERNS_SLUG = 'large-intestine-patterns'
GALLBLADDER_PATTERNS_LESSON = 'Gall Bladder Patterns'
GALLBLADDER_PATTERNS_SLUG = 'gallbladder-patterns'
BLADDER_PATTERNS_LESSON = 'Bladder Patterns'
BLADDER_PATTERNS_SLUG = 'bladder-patterns'
PATHOGENIC_FACTORS_PATTERNS_LESSON = 'Patterns by Pathogenic Factors'
PATHOGENIC_FACTORS_PATTERNS_SLUG = 'pathogenic-factors-patterns'
SIX_STAGES_PATTERNS_LESSON = 'Patterns by the Six Stages'
SIX_STAGES_PATTERNS_SLUG = 'six-stages-patterns'
FOUR_LEVELS_PATTERNS_LESSON = 'Patterns by the Four Levels'
FOUR_LEVELS_PATTERNS_SLUG = 'four-levels-patterns'
THREE_BURNERS_PATTERNS_LESSON = 'Patterns by the Three Burners'
THREE_BURNERS_PATTERNS_SLUG = 'three-burners-patterns'
TWELVE_CHANNELS_PATTERNS_LESSON = 'Patterns by the 12 Channels'
TWELVE_CHANNELS_PATTERNS_SLUG = 'twelve-channels-patterns'
EIGHT_EXTRAORDINARY_VESSELS_LESSON = 'Patterns by the Eight Extraordinary Vessels'
EIGHT_EXTRAORDINARY_VESSELS_SLUG = 'eight-extraordinary-vessels-patterns'
FIVE_ELEMENTS_PATTERNS_LESSON = 'Patterns by the Five Elements'
FIVE_ELEMENTS_PATTERNS_SLUG = 'five-elements-patterns'
TREATMENT_PRINCIPLES_LESSON = 'Principles of Treatment'
TREATMENT_PRINCIPLES_SLUG = 'principles-of-treatment'
TREATMENT_PRINCIPLES_FILES = (f'{TREATMENT_PRINCIPLES_SLUG}.html', f'{TREATMENT_PRINCIPLES_SLUG}-es.html')
PATTERN_CHAPTER_SLUGS = {
    QI_BLOOD_FLUID_PATTERNS_LESSON: QI_BLOOD_FLUID_PATTERNS_SLUG,
    INTERNAL_ORGAN_PATTERNS_LESSON: INTERNAL_ORGAN_PATTERNS_SLUG,
    HEART_PATTERNS_LESSON: HEART_PATTERNS_SLUG,
    PERICARDIUM_PATTERNS_LESSON: PERICARDIUM_PATTERNS_SLUG,
    LIVER_PATTERNS_LESSON: LIVER_PATTERNS_SLUG,
    LUNG_PATTERNS_LESSON: LUNG_PATTERNS_SLUG,
    SPLEEN_PATTERNS_LESSON: SPLEEN_PATTERNS_SLUG,
    KIDNEY_PATTERNS_LESSON: KIDNEY_PATTERNS_SLUG,
    STOMACH_PATTERNS_LESSON: STOMACH_PATTERNS_SLUG,
    SMALL_INTESTINE_PATTERNS_LESSON: SMALL_INTESTINE_PATTERNS_SLUG,
    LARGE_INTESTINE_PATTERNS_LESSON: LARGE_INTESTINE_PATTERNS_SLUG,
    GALLBLADDER_PATTERNS_LESSON: GALLBLADDER_PATTERNS_SLUG,
    BLADDER_PATTERNS_LESSON: BLADDER_PATTERNS_SLUG,
    PATHOGENIC_FACTORS_PATTERNS_LESSON: PATHOGENIC_FACTORS_PATTERNS_SLUG,
    SIX_STAGES_PATTERNS_LESSON: SIX_STAGES_PATTERNS_SLUG,
    FOUR_LEVELS_PATTERNS_LESSON: FOUR_LEVELS_PATTERNS_SLUG,
    THREE_BURNERS_PATTERNS_LESSON: THREE_BURNERS_PATTERNS_SLUG,
    TWELVE_CHANNELS_PATTERNS_LESSON: TWELVE_CHANNELS_PATTERNS_SLUG,
    EIGHT_EXTRAORDINARY_VESSELS_LESSON: EIGHT_EXTRAORDINARY_VESSELS_SLUG,
    FIVE_ELEMENTS_PATTERNS_LESSON: FIVE_ELEMENTS_PATTERNS_SLUG,
}
PATTERN_IDENTIFICATION_SLUGS = (PATTERN_IDENTIFICATION_SLUG, *PATTERN_CHAPTER_SLUGS.values())
PATTERN_IDENTIFICATION_FILES = tuple(
    f'{slug}{suffix}.html' for slug in PATTERN_IDENTIFICATION_SLUGS for suffix in ('', '-es')
)
INTRO_FLASHCARDS = 'foundations/introduction-flashcards.json'
MOODLE_FLASHCARDS = 'blocks/myprogress/foundations-flashcards-data.php'
FLASHCARD_LIST = 'blocks/myprogress/foundations-flashcard-list.php'
FLASHCARD_RENDER_START = '    <?php if ($flashcards && $readingurl): ?>'
FLASHCARD_RENDER_END = '    <?php elseif ($flashcards): ?>'
DIAGNOSTIC_GROUP = "    ], [\n        'title' => $spanish ? 'Fundamentos del diagnóstico' : 'Diagnostic Foundations',"
CAUSES_GROUP = "    ], [\n        'title' => $spanish ? 'Causas de la enfermedad' : 'Causes of Disease',"
PATHOLOGY_GROUP = "    ], [\n        'title' => $spanish ? 'Patología' : 'Pathology',"
PATTERN_IDENTIFICATION_GROUP = "    ], [\n        'title' => $spanish ? 'Identificación de patrones' : 'Pattern Identification',"
TREATMENT_PRINCIPLES_GROUP = "    ], [\n        'title' => $spanish ? 'Principios de tratamiento' : 'Principles of Treatment',"
INTRODUCTION_GROUPS_END = "    ]];\n\n    foreach ($groups as $index => $group) {"
INTRODUCTION_GROUP_BOUNDARY = re.compile(
    r"(?m)^    \], \[\n        'title' => " + '|' + re.escape(INTRODUCTION_GROUPS_END)
)
LESSON_FILES = {
    'Five Elements': FIVE_ELEMENTS_FILES,
    'The Vital Substances': VITAL_SUBSTANCES_FILES,
    'Qi Transformation': QI_TRANSFORMATION_FILES,
    'Zang Fu Organs': ZANG_FU_FILES,
    'Functions of the Heart': HEART_FILES,
    'Functions of the Liver': LIVER_FILES,
    'Functions of the Lungs': LUNGS_FILES,
    'Functions of the Spleen': SPLEEN_FILES,
    'Functions of the Kidneys': KIDNEYS_FILES,
    'Functions of the Pericardium': PERICARDIUM_FILES,
    'Relationships Between the Yin Organs': YIN_RELATIONSHIPS_FILES,
    'Introduction to the Yang Organs (Fu) / Functions of the Stomach': YANG_INTRO_STOMACH_FILES,
    'Functions of the Small Intestine': SMALL_INTESTINE_FILES,
    'Functions of the Large Intestine': LARGE_INTESTINE_FILES,
    'Functions of the Gallbladder': GALLBLADDER_FILES,
    'Functions of the Bladder': BLADDER_FILES,
    'Functions of the San Jiao': SAN_JIAO_FILES,
    'The Six Extraordinary Yang Organs and the Four Seas': EXTRAORDINARY_ORGANS_FILES,
    CAUSES_LESSON: CAUSES_FILES,
    PATHOLOGY_LESSON: PATHOLOGY_FILES,
    PATTERN_IDENTIFICATION_LESSON: PATTERN_IDENTIFICATION_FILES,
    TREATMENT_PRINCIPLES_LESSON: TREATMENT_PRINCIPLES_FILES,
    EIGHT_PRINCIPLES_LESSON: EIGHT_PRINCIPLES_FILES,
    OBSERVATION_LESSON: OBSERVATION_FILES,
    INTERROGATION_LESSON: INTERROGATION_FILES,
    PALPATION_LESSON: PALPATION_FILES,
    HEARING_AND_SMELLING_LESSON: HEARING_AND_SMELLING_FILES,
}
FOUNDATIONS = re.compile(
    r"(?ms)^(?P<indent>[ \t]+)'foundations'\s*=>\s*\[(?P<area>.*?)^(?P=indent)\],"
)
POINT_LOCATION = re.compile(
    r"(?ms)^(?P<indent>[ \t]+)'pointlocation'\s*=>\s*\[(?P<area>.*?)^(?P=indent)\],"
)
CHAPTERS = re.compile(r"(?m)^([ \t]+)'chapters'\s*=>\s*\[")
CARD = re.compile(r"(?ms)^(?P<indent>[ \t]+)\[\n.*?^(?P=indent)\],")
BOARD_OVERVIEW = re.compile(
    r'(?ms)^([ \t]*)<section\b[^>]*\baria-labelledby="board-preparation-title"[^>]*>'
    r'.*?(?P<closing>^\1</section>)'
)
POINT_LOCATION_LINK = re.compile(
    r'(?ms)^[ \t]*<a\b[^>]*\bid="point-location-reference-link".*?</a>\n'
)


def catalog_area(source, area_pattern):
    areas = list(area_pattern.finditer(source))
    if len(areas) != 1:
        raise ValueError('No se encontró una única sección de la guía en el catálogo.')
    return areas[0]


def insert_chapter(source, template):
    area = catalog_area(source, FOUNDATIONS)
    section = area['area']
    if CHAPTER_PATH in section:
        return source
    cards = [card for card in CARD.finditer(catalog_area(template, FOUNDATIONS)['area']) if CHAPTER_PATH in card[0]]
    chapters = list(CHAPTERS.finditer(section))
    if len(cards) != 1 or len(chapters) != 1:
        raise ValueError('No se identificó la tarjeta o el lugar donde añadirla.')
    card = cards[0]
    chapter = chapters[0]
    lines = [chapter[1] + '    ' + line[len(card['indent']):] for line in card[0].splitlines()]
    newline = '\r\n' if '\r\n' in source else '\n'
    offset = area.start('area') + chapter.end()
    tail = source[offset:]
    if tail.startswith(']'):
        tail = newline + chapter[1] + tail
    return source[:offset] + newline + newline.join(lines) + tail


def add_point_location_link(source, template):
    newline = '\r\n' if '\r\n' in source else '\n'
    normalized = source.replace('\r\n', '\n')
    area = catalog_area(normalized, POINT_LOCATION)
    cards = [card for card in CARD.finditer(area['area']) if POINT_LOCATION_PATH in card[0]]
    if len(cards) > 1:
        raise ValueError('Se encontró más de una tarjeta de Puntos por patrón en el catálogo.')
    if cards:
        card = cards[0]
        start = area.start('area') + card.start()
        end = area.start('area') + card.end()
        if normalized[end:end + 1] == '\n':
            end += 1
        normalized = normalized[:start] + normalized[end:]
    overview = list(BOARD_OVERVIEW.finditer(normalized))
    link = POINT_LOCATION_LINK.search(template)
    if len(overview) != 1 or link is None:
        raise ValueError('No se encontró dónde enlazar Puntos por patrón en Board Preparation Courses.')
    section = overview[0]
    if POINT_LOCATION_LINK.search(section[0]) is None:
        normalized = normalized[:section.start('closing')] + link[0] + normalized[section.start('closing'):]
    return normalized.replace('\n', newline)


def add_library_route(source, template):
    if 'foundations-study-library.php' in source:
        if DISPATCH.search(source.replace('\r\n', '\n')):
            return source
        raise ValueError('El catálogo ya contiene una ruta de biblioteca diferente.')
    route = DISPATCH.search(template)
    login = list(LOGIN.finditer(source.replace('\r\n', '\n')))
    if route is None or len(login) != 1:
        raise ValueError('No se encontró dónde enlazar la biblioteca de Foundations.')
    newline = '\r\n' if '\r\n' in source else '\n'
    lines = source.splitlines(keepends=True)
    index = source.replace('\r\n', '\n').count('\n', 0, login[0].start()) + 1
    lines[index:index] = [newline + route[0].replace('\n', newline) + newline]
    return ''.join(lines)


def download(base, path):
    with urlopen(f'{base.rstrip("/")}/{path}', timeout=40) as response:
        return response.read()


def add_subject_library_route(source, template):
    normalized = source.replace('\r\n', '\n')
    if SUBJECT_DISPATCH.search(normalized):
        return source
    route = SUBJECT_DISPATCH.search(template.replace('\r\n', '\n'))
    anchor = "$showconstruction = optional_param('view', '', PARAM_ALPHA) === 'construction';"
    if not route or normalized.count(anchor) != 1 or 'subject-study-library.php' in source:
        raise ValueError('No se encontró dónde enlazar las bibliotecas de los módulos del Board.')
    newline = '\r\n' if '\r\n' in source else '\n'
    return source.replace(anchor, anchor + newline * 2 + route[0].replace('\n', newline), 1)


def read_quiz_bank(path, mode):
    root = ET.parse(path).getroot()
    groups = {}
    group = None
    if root.tag != 'quiz':
        raise ValueError('El banco debe usar el formato Moodle XML.')
    for question in root.findall('question'):
        if question.get('type') == 'category':
            group = question.findtext('category/text', '').rsplit('/', 1)[-1].strip()
            continue
        prompt = question.findtext('questiontext/text', '').strip()
        if mode == MATCHING_BANK:
            pairs = [[pair.findtext('text', '').strip(), pair.findtext('answer/text', '').strip()]
                     for pair in question.findall('subquestion')]
            if (question.get('type') != 'matching' or not group or not prompt
                    or len(pairs) < 2 or any(not all(pair) for pair in pairs)):
                raise ValueError(f'Pregunta de emparejamiento incompatible: {question.findtext("name/text", prompt)}')
            commentary = question.findtext('generalfeedback/text', '').strip()
            groups.setdefault(group, []).append([prompt, pairs, commentary])
            continue
        answers = question.findall('answer')
        options = [answer.findtext('text', '').strip() for answer in answers]
        if mode == MULTIPLE_RESPONSE_BANK:
            fractions = [float(answer.get('fraction', '0')) for answer in answers]
            correct = [i for i, fraction in enumerate(fractions) if fraction > 0]
            if (question.get('type') != 'multichoice' or question.findtext('single') != 'false'
                    or not group or not prompt or len(options) < 2 or not all(options) or len(correct) < 2
                    or not all(-100 <= fraction <= 100 for fraction in fractions)
                    or abs(sum(fractions[i] for i in correct) - 100) > 0.001):
                raise ValueError(f'Pregunta de respuesta múltiple incompatible: {question.findtext("name/text", prompt)}')
            groups.setdefault(group, []).append([prompt, options, correct])
            continue
        correct = [i for i, answer in enumerate(answers) if float(answer.get('fraction', '0')) == 100]
        if (question.get('type') != 'multichoice' or question.findtext('single') != 'true'
                or not group or not prompt or len(options) < 2 or not all(options) or len(correct) != 1
                or any(float(answer.get('fraction', '0')) not in (0, 100) for answer in answers)):
            raise ValueError(f'Pregunta incompatible con el quiz: {question.findtext("name/text", prompt)}')
        groups.setdefault(group, []).append([prompt, options, correct[0]])
    if not groups:
        raise ValueError('No se encontraron preguntas en el banco.')
    return encode_php_data([{'name': group, 'questions': questions} for group, questions in groups.items()])


def encode_php_data(records):
    data = json.dumps(records, ensure_ascii=True)
    return ("<?php\ndefined('MOODLE_INTERNAL') || die();\nreturn <<<'FOUNDATIONS_BANK'\n"
            + data + '\nFOUNDATIONS_BANK;\n').encode('utf-8')


def read_zang_fu_tips(path):
    def rows(value, length, required):
        return (isinstance(value, list) and len(value) == length
                and all(isinstance(item, str) for item in value)
                and all(item.strip() for item in value[:required]))

    organs = json.loads(path.read_text(encoding='utf-8'))
    if not isinstance(organs, list) or not organs:
        raise ValueError('Se necesita al menos una ficha Zang Fu.')
    for card in organs:
        if (not isinstance(card, dict) or not rows(card.get('organ'), 2, 2)
                or not isinstance(card.get('groups'), list) or not card['groups']):
            raise ValueError('Ficha Zang Fu sin órgano o grupos válidos.')
        for group in card['groups']:
            if (not isinstance(group, dict) or not rows(group.get('name'), 2, 2)
                    or not isinstance(group.get('patterns'), list) or not group['patterns']
                    or not all(rows(pattern, 4, 1) for pattern in group['patterns'])):
                raise ValueError('Grupo Zang Fu sin nombre o patrones válidos.')
    return encode_php_data(organs)


def stage_flashcard_data(args, changes, decks):
    target = args.moodle / MOODLE_FLASHCARDS
    previous = target.read_bytes() if target.is_file() else None
    content = encode_php_data(decks)
    if content != previous:
        changes[target] = content
    return previous


def stage_lesson_navigation(args, release, changes, marker, slugs, *, insert_before=(), landing_section=None):
    library = args.moodle / LIBRARY
    original = library.read_bytes()
    source = original.decode('utf-8')
    newline = '\r\n' if '\r\n' in source else '\n'
    normalized = source.replace('\r\n', '\n')
    if normalized.count(marker) > 1:
        raise ValueError('No se pudo localizar el grupo de lecciones en Introduction.')
    template = download(args.source_url, LIBRARY).decode('utf-8').replace('\r\n', '\n')
    start = template.index(marker)
    template_end = INTRODUCTION_GROUP_BOUNDARY.search(template, start + len(marker))
    if not template_end:
        raise ValueError('No se encontró el final del grupo de lecciones en la plantilla.')
    source_group = template[start:template_end.start()]
    if marker not in normalized:
        boundary = next((candidate for candidate in insert_before if candidate in normalized), None)
        if (not boundary or normalized.count(boundary) != 1
                or any(f"'{slug}'" in normalized for slug in slugs)):
            raise ValueError('No se pudo incorporar el grupo de lecciones en Introduction.')
        updated = normalized.replace(boundary, source_group + boundary, 1)
    else:
        start = normalized.index(marker)
        group_end = INTRODUCTION_GROUP_BOUNDARY.search(normalized, start + len(marker))
        if not group_end:
            raise ValueError('No se encontró el final del grupo de lecciones en Introduction.')
        end = group_end.start()
        group = normalized[start:end]
        closing = '        ],\n'
        if not group.endswith(closing):
            raise ValueError('No se encontró el final de los enlaces del grupo de lecciones.')
        entries = re.findall(r"(?ms)^            \[\n.*?^            \],\n", source_group)
        new_entries = []
        for slug in slugs:
            slug_line = f"                '{slug}',\n"
            if slug_line in group:
                continue
            matches = [entry for entry in entries if slug_line in entry]
            if slug_line in normalized or len(matches) != 1:
                raise ValueError(f'No se pudo añadir el enlace de Introduction: {slug}.')
            new_entries.append(matches[0])
        updated = normalized[:end - len(closing)] + ''.join(new_entries) + normalized[end - len(closing):]
    if landing_section:
        section = f"'section' => '{landing_section}',"
        matches = [entry for entry in LANDING_LINK.findall(template.split('\n$theorylinks = ', 1)[0]) if section in entry]
        previous_entry = "                $patternidentificationurl,\n            ],\n"
        if len(matches) != 1 or updated.count(previous_entry) != 1 or updated.count(section) > 1:
            raise ValueError('No se pudo localizar el acceso de Principios de tratamiento en la guía principal.')
        if section not in updated:
            updated = updated.replace(previous_entry, previous_entry + matches[0], 1)
    start = updated.index(FLASHCARD_RENDER_START)
    end = updated.index(FLASHCARD_RENDER_END, start)
    template_start = template.index(FLASHCARD_RENDER_START)
    template_end = template.index(FLASHCARD_RENDER_END, template_start)
    updated = updated[:start] + template[template_start:template_end] + updated[end:]
    if updated != normalized:
        changes[library] = updated.replace('\n', newline).encode('utf-8')

    flashcards = release / INTRO_FLASHCARDS
    previous = flashcards.read_bytes() if flashcards.is_file() else None
    template = json.loads(download(args.source_url, f'study-guide/{INTRO_FLASHCARDS}'))
    decks = json.loads(previous) if previous is not None else template
    for language in ('en', 'es'):
        localized = decks.setdefault(language, {})
        for slug in slugs:
            localized[slug] = template[language][slug]
    content = (json.dumps(decks, ensure_ascii=False, indent=2) + '\n').encode('utf-8')
    if content != previous:
        changes[flashcards] = content
    moodleprevious = stage_flashcard_data(args, changes, decks)
    cardlist = args.moodle / FLASHCARD_LIST
    oldlist = cardlist.read_bytes() if cardlist.is_file() else None
    content = download(args.source_url, FLASHCARD_LIST)
    if b'foundations-deck__questions' not in content:
        raise ValueError('No se reconoció la plantilla de tarjetas de Foundations.')
    if content != oldlist:
        changes[cardlist] = content
    return {library: original, flashcards: previous, args.moodle / MOODLE_FLASHCARDS: moodleprevious, cardlist: oldlist}


def stage_case_histories_navigation(args, changes):
    library = args.moodle / LIBRARY
    original = library.read_bytes()
    source = changes.get(library, original).decode('utf-8')
    newline = '\r\n' if '\r\n' in source else '\n'
    normalized = source.replace('\r\n', '\n')
    practice = list(PRACTICE_GROUP.finditer(normalized))
    mock_exam = list(MOCK_EXAM_GROUP.finditer(normalized))
    if len(practice) != 1 or len(mock_exam) > 1:
        raise ValueError('No se pudo localizar Práctica en la biblioteca de Foundations.')

    case_path = 'case-histories{$suffix}.html'
    practice_group = practice[0][0]
    practice_entries = LANDING_LINK.findall(practice_group)
    flashcards = [entry for entry in practice_entries if '$practiceurl,' in entry]
    practice_cases = [entry for entry in practice_entries if case_path in entry]
    mock_group = mock_exam[0][0] if mock_exam else ''
    mock_cases = [entry for entry in LANDING_LINK.findall(mock_group) if case_path in entry]
    if len(flashcards) != 1 or len(practice_cases) > 1 or len(mock_cases) > 1:
        raise ValueError('No se pudo localizar el acceso a las tarjetas o a los casos clínicos.')

    case_entries = practice_cases or mock_cases
    if not case_entries:
        template = download(args.source_url, LIBRARY).decode('utf-8').replace('\r\n', '\n')
        published = PRACTICE_GROUP.search(template)
        case_entries = [entry for entry in LANDING_LINK.findall(published[0]) if case_path in entry] if published else []
        if len(case_entries) != 1:
            raise ValueError('La plantilla no contiene el enlace a Casos clínicos en Práctica.')

    if practice_cases:
        practice_group = practice_group.replace(practice_cases[0], '', 1)
    practice_group = practice_group.replace(flashcards[0], flashcards[0] + case_entries[0], 1)
    updated = normalized.replace(practice[0][0], practice_group, 1)
    if mock_cases:
        new_mock_group = mock_group.replace(mock_cases[0], '', 1)
        new_mock_group = new_mock_group.replace("        'links' => [\n        ],", "        'links' => [],", 1)
        updated = updated.replace(mock_group, new_mock_group, 1)
    if updated != normalized:
        changes[library] = updated.replace('\n', newline).encode('utf-8')
    return {library: original}


def stage_question_bank_menu_visibility(args, changes):
    target = args.moodle / CUSTOM_MENU_OUTPUT
    original = target.read_bytes()
    source = original.decode('utf-8')
    newline = '\r\n' if '\r\n' in source else '\n'
    source = source.replace('\r\n', '\n')
    template = download(args.source_url, CUSTOM_MENU_OUTPUT).decode('utf-8').replace('\r\n', '\n')
    guard = re.compile(
        r"(?ms)^            // The board question banks are administration pages\.\n.*?^            \}\n\n"
    )
    anchor = '            // Get depth of new item.\n'
    expected = guard.search(template)
    if not expected or source.count(anchor) != 1 or len(guard.findall(source)) > 1:
        raise ValueError('No se identificó dónde proteger los enlaces de los bancos en el menú de Moodle.')
    updated = guard.sub('', source).replace(anchor, expected[0] + anchor, 1)
    if updated != source:
        changes[target] = updated.replace('\n', newline).encode('utf-8')
    return {target: original}


def stage_question_bank_primary_navigation(args, changes):
    target = args.moodle / PRIMARY_MENU_OUTPUT
    original = target.read_bytes()
    source = original.decode('utf-8')
    newline = '\r\n' if '\r\n' in source else '\n'
    source = source.replace('\r\n', '\n')
    template = download(args.source_url, PRIMARY_MENU_OUTPUT).decode('utf-8').replace('\r\n', '\n')
    hook = re.compile(
        r"(?ms)^        // Keep the board question banks together in the primary navigation\.\n.*?^        \}\n\n"
    )
    anchor = next((line for line in source.splitlines(keepends=True)
                   if line.startswith('        $languagemenu = new ')), None)
    expected = hook.search(template)
    if not expected or not anchor or '$mobileprimarynav = ' not in source or len(hook.findall(source)) > 1:
        raise ValueError('No se identificó dónde colocar los bancos de preguntas en la barra superior.')
    updated = hook.sub('', source).replace(anchor, expected[0] + anchor, 1)
    if updated != source:
        changes[target] = updated.replace('\n', newline).encode('utf-8')
    return {target: original}


def stage_foundations_question_bank(args, changes):
    library = args.moodle / LIBRARY
    original = library.read_bytes()
    source = original.decode('utf-8')
    newline = '\r\n' if '\r\n' in source else '\n'
    source = source.replace('\r\n', '\n')
    link = re.compile(r"(?ms)^            <\?php if \(\$landing && has_capability[^\n]+\n"
                      r"[^\n]+admin-foundations-question-bank\.php[^\n]+\n"
                      r".*?^            <\?php endif; \?>\n")
    updated = link.sub('', source)
    previous = {library: original}
    for filename, marker in (
        *FOUNDATIONS_QUESTION_BANK_FILES,
        (QUIZ, b'foundations-quiz__explanation'),
        (QUIZ_EDITORIAL, b'block_myprogress_format_foundations_question'),
        (FOUNDATIONS_FORMATS, b'/blocks/myprogress/foundations-exam-one.php'),
    ):
        target = args.moodle / filename
        content = download(args.source_url, filename)
        if marker not in content:
            raise ValueError(f'El archivo descargado no contiene el componente esperado: {filename}.')
        previous[target] = target.read_bytes() if target.is_file() else None
        if previous[target] != content:
            changes[target] = content
    if updated != source:
        changes[library] = updated.replace('\n', newline).encode('utf-8')
    herb = args.moodle / HERB_QUESTION_BANK
    if herb.is_file():
        previous[herb] = herb.read_bytes()
        renamed = previous[herb]
        for old, new in (
            (b"set_title('NCBAHM Question Bank')", b"set_title('NCBAHM Herb Question Bank')"),
            (b"set_heading('NCBAHM Question Bank')", b"set_heading('NCBAHM Herb Question Bank')"),
            (b'<h2>NCBAHM Question Bank</h2>', b'<h2>NCBAHM Herb Question Bank</h2>'),
        ):
            renamed = renamed.replace(old, new)
        if renamed != previous[herb]:
            changes[herb] = renamed
    return previous


def stage_foundations_library_view(args, changes):
    if args.lesson == AUDIO_REVIEW:
        view, label = 'audio', 'Repaso en audio'
        files = [(FOUNDATIONS_AUDIO, b'foundations-audio-title')]
        insert_before = re.compile(r"(?m)^\$theorylinks = \$groups\[0\]\['links'\];$")
    elif args.lesson == MOCK_EXAM:
        view, label = 'mock', 'Exámenes de práctica'
        files = [
            (FOUNDATIONS_MOCK, b'foundations-mock-title'),
            ('blocks/myprogress/foundations-exam-chapters.php', b'block_myprogress_foundations_exam_chapters'),
            ('blocks/myprogress/foundations-question-drafts.php', b'block_myprogress_foundations_mock_pool'),
            ('blocks/myprogress/foundations-exam-candidates.php', b'FOUNDATIONS_CANDIDATES'),
            ('blocks/myprogress/foundations-exam-one.php', b'foundations_mock_runs'),
            *FOUNDATIONS_HISTORY_FILES,
        ]
        insert_before = re.compile(r"(?m)^\$chapter = \$view === 'flashcards'.*$")
    else:
        view, label = ('simulation', 'Simulaciones') if args.lesson == SIMULATION else ('exams', 'Exámenes')
        files = [
            (FOUNDATIONS_FORMATS, b'foundations-exams--simulation'),
            ('blocks/myprogress/foundations-exam-one.php', b'foundations_format_attempts'),
            ('blocks/myprogress/foundations-exam-chapters.php', b'block_myprogress_foundations_exam_chapters'),
            ('blocks/myprogress/foundations-question-drafts.php', b'block_myprogress_foundations_adaptive_next'),
            ('blocks/myprogress/foundations-exam-candidates.php', b'FOUNDATIONS_CANDIDATES'),
            *FOUNDATIONS_HISTORY_FILES,
        ]
        if args.lesson == EXAMS:
            files.append((FOUNDATIONS_EXAMS, b'foundations-assessment-formats.php'))
        insert_before = re.compile(r"(?m)^\$theorylinks = \$groups\[0\]\['links'\];$")

    library = args.moodle / LIBRARY
    original = library.read_bytes()
    source = original.decode('utf-8')
    newline = '\r\n' if '\r\n' in source else '\n'
    source = source.replace('\r\n', '\n')
    template = download(args.source_url, LIBRARY).decode('utf-8').replace('\r\n', '\n')
    dispatch = re.compile(rf"(?m)^if \(\$view === '{view}'\) \{{\n[^}}]+^}}\n(?:\n)?")
    group = re.compile(rf"(?ms)^    \[\n        'title' => \$spanish \? '{label}' : '{args.lesson}',\n.*?^    \],\n")
    template_dispatch = dispatch.search(template)
    template_group = group.search(template)
    source_groups = list(group.finditer(source))
    if not template_dispatch or not template_group or len(source_groups) > 1:
        raise ValueError(f'No se identificó la sección {args.lesson} de Foundations.')
    if source_groups:
        updated = group.sub(lambda match: template_group[0], source)
    elif args.lesson == AUDIO_REVIEW:
        simulation_group = re.compile(
            r"(?ms)^    \[\n        'title' => \$spanish \? 'Simulaciones' : 'Simulation',\n.*?^    \],\n"
        )
        updated, count = simulation_group.subn(lambda match: match[0] + template_group[0], source)
        if count != 1:
            raise ValueError('No se identificó dónde insertar Audio Review en la guía de Foundations.')
    else:
        raise ValueError(f'No se identificó la sección {args.lesson} de Foundations.')
    if dispatch.search(updated):
        updated = dispatch.sub(lambda match: template_dispatch[0], updated)
    else:
        updated, count = insert_before.subn(lambda match: template_dispatch[0] + match[0], updated)
        if count != 1:
            raise ValueError(f'No se identificó dónde conectar la vista {args.lesson}.')
    previous = {library: original}
    for filename, marker in files:
        target = args.moodle / filename
        content = download(args.source_url, filename)
        if marker not in content:
            raise ValueError(f'El archivo descargado no contiene el componente esperado: {filename}.')
        previous[target] = target.read_bytes() if target.is_file() else None
        if previous[target] != content:
            changes[target] = content
    if updated != source:
        changes[library] = updated.replace('\n', newline).encode('utf-8')
    return previous


def stage_secondary_study_guide(args, changes):
    library = args.moodle / LIBRARY
    original = library.read_bytes()
    source = original.decode('utf-8')
    newline = '\r\n' if '\r\n' in source else '\n'
    normalized = source.replace('\r\n', '\n')
    updated = normalized
    template = download(args.source_url, LIBRARY).decode('utf-8').replace('\r\n', '\n')
    group = SECONDARY_STUDY_GROUP.search(normalized)
    if group:
        entries = LANDING_LINK.findall(group[0])
        summaries = [entry for entry in entries if '$summariesurl,' in entry]
        if len(summaries) > 1:
            raise ValueError('Se encontró más de un enlace a los resúmenes de introducción.')
        replacement = group[0]
        if summaries:
            replacement = replacement.replace(summaries[0], '', 1)
        replacement = replacement.replace("        'links' => [\n        ],\n", "        'links' => [],\n")
        if "        'id' => 'secondary-study-guide',\n" not in replacement:
            replacement = replacement.replace(
                " : 'Secondary Study Guide',\n", " : 'Secondary Study Guide',\n        'id' => 'secondary-study-guide',\n", 1
            )
        if "        'showemptystatus' => false,\n" not in replacement:
            replacement = replacement.replace("        'links' => ", "        'showemptystatus' => false,\n        'links' => ", 1)
        updated = normalized[:group.start()] + replacement + normalized[group.end():]
    else:
        group = SECONDARY_STUDY_GROUP.search(template)
        if not group or normalized.count(QUIZ_GROUP_START) != 1:
            raise ValueError('No se pudo ubicar Secondary Study Guide antes de Quiz.')
        updated = normalized.replace(QUIZ_GROUP_START, group[0] + QUIZ_GROUP_START, 1)
    if updated.count('$summariesurl') == 1:
        updated = re.sub(r'(?m)^\$summariesurl = new moodle_url\([^\n]+\n', '', updated)
    route_start = "if ($landing) {\n    $comparisonindex ="
    previous_start = "if ($landing) {\n    $secondaryindex ="
    route_end = '$languageurl = new moodle_url'
    template_start = template.index(route_start)
    template_end = template.index(route_end, template_start)
    update_end = updated.index(route_end)
    update_start = next((updated.index(marker) for marker in (route_start, previous_start) if marker in updated), update_end)
    updated = updated[:update_start] + template[template_start:template_end] + updated[update_end:]
    render_group = re.compile(
        r"(?m)^( +)<\?php if \(!\$group\['links'\]\): \?>\n"
        r"( +<p class=\"foundations-library__status\">[^\n]+\n)\1<\?php else: \?>"
    )
    updated = render_group.sub(
        r"\1<?php if (!$group['links'] && ($group['showemptystatus'] ?? true)): ?>\n"
        r"\2\1<?php elseif ($group['links']): ?>",
        updated,
    )
    if updated != normalized:
        changes[library] = updated.replace('\n', newline).encode('utf-8')
    return {library: original}


def stage_theory_shortcuts(args, changes):
    library = args.moodle / LIBRARY
    previous = library.read_bytes()
    original = previous.decode('utf-8')
    updated = original.replace('\r\n', '\n')
    newline = '\r\n' if '\r\n' in original else '\n'
    if "$introductionurl->param('section', 'general-theory');" in updated:
        return {library: previous}
    lesson = (
        PATTERN_IDENTIFICATION_LINK
        if args.lesson in (THEORY_SECTION_PAGES, FLASHCARD_SECTION_PAGES)
        else args.lesson
    )
    patches = (
        (
            '$practiceurl = new moodle_url',
            "$zangfutheoryurl = clone $introductionurl;\n"
            "$zangfutheoryurl->set_anchor('internal-organ-functions');\n$practiceurl = new moodle_url",
        ),
        (
            "                $introductionurl,\n            ],",
            """                $introductionurl,
            ],
            [
                $spanish ? 'Teoría Zang Fu' : 'Zang Fu Theory',
                $spanish ? 'Funciones de los órganos internos' : 'Functions of the Internal Organs',
                $zangfutheoryurl,
            ],""",
        ),
        (
            "        'title' => $spanish ? 'Funciones de los órganos internos' : 'Functions of the Internal Organs',",
            "        'id' => 'internal-organ-functions',\n"
            "        'title' => $spanish ? 'Funciones de los órganos internos' : 'Functions of the Internal Organs',",
        ),
        (
            '.foundations-library__group h3{margin:0 0 10px;font-size:1.05rem}',
            '.foundations-library__group h3{margin:0 0 10px;font-size:1.05rem}\n'
            '#internal-organ-functions{scroll-margin-top:5rem}',
        ),
        (
            """        <?php foreach ($groups as $index => $group): ?>
            <section class="foundations-library__group" aria-labelledby="foundations-group-<?php echo (int) $index; ?>">
                <h3 id="foundations-group-<?php echo (int) $index; ?>"><?php echo s($group['title']); ?></h3>""",
            """        <?php foreach ($groups as $index => $group): ?>
            <?php $headingid = $group['id'] ?? 'foundations-group-' . $index; ?>
            <section class="foundations-library__group" aria-labelledby="<?php echo s($headingid); ?>">
                <h3 id="<?php echo s($headingid); ?>"><?php echo s($group['title']); ?></h3>""",
        ),
    )
    if lesson in (ETIOLOGY_LINK, DIAGNOSTIC_METHODS_LINK, PATHOLOGY_LINK, PATTERN_IDENTIFICATION_LINK):
        practice_url = "$practiceurl = new moodle_url($route, array_replace($params, ['view' => 'practice']));"
        zang_fu_entry_end = "                $zangfutheoryurl,\n            ],"
        scroll_offset = '#internal-organ-functions{scroll-margin-top:5rem}'
        patches += (
            (
                practice_url,
                practice_url + "\n$etiologyurl = clone $introductionurl;\n$etiologyurl->set_anchor('causes-of-disease');",
            ),
            (
                zang_fu_entry_end,
                zang_fu_entry_end + """
            [
                $spanish ? 'Etiología' : 'Ethiology',
                $spanish ? 'Causas de la enfermedad' : 'Causes of Disease',
                $etiologyurl,
            ],""",
            ),
            (CAUSES_GROUP, CAUSES_GROUP + "\n        'id' => 'causes-of-disease',"),
            (scroll_offset, scroll_offset + '\n#causes-of-disease{scroll-margin-top:5rem}'),
        )
    if lesson in (DIAGNOSTIC_METHODS_LINK, PATHOLOGY_LINK, PATTERN_IDENTIFICATION_LINK):
        etiology_anchor = "$etiologyurl->set_anchor('causes-of-disease');"
        etiology_entry_end = "                $etiologyurl,\n            ],"
        scroll_offset = '#causes-of-disease{scroll-margin-top:5rem}'
        patches += (
            (
                etiology_anchor,
                etiology_anchor + "\n$diagnosticurl = clone $introductionurl;\n"
                "$diagnosticurl->set_anchor('diagnostic-foundations');",
            ),
            (
                etiology_entry_end,
                etiology_entry_end + """
            [
                $spanish ? 'Métodos de diagnóstico' : 'Diagnostic Methods',
                $spanish ? 'Fundamentos del diagnóstico' : 'Diagnostic Foundations',
                $diagnosticurl,
            ],""",
            ),
            (DIAGNOSTIC_GROUP, DIAGNOSTIC_GROUP + "\n        'id' => 'diagnostic-foundations',"),
            (scroll_offset, scroll_offset + '\n#diagnostic-foundations{scroll-margin-top:5rem}'),
        )
    if lesson in (PATHOLOGY_LINK, PATTERN_IDENTIFICATION_LINK):
        diagnostic_anchor = "$diagnosticurl->set_anchor('diagnostic-foundations');"
        diagnostic_entry_end = "                $diagnosticurl,\n            ],"
        scroll_offset = '#diagnostic-foundations{scroll-margin-top:5rem}'
        patches += (
            (
                diagnostic_anchor,
                diagnostic_anchor + "\n$pathologyurl = clone $introductionurl;\n$pathologyurl->set_anchor('pathology');",
            ),
            (
                diagnostic_entry_end,
                diagnostic_entry_end + """
            [
                $spanish ? 'Patología' : 'Pathology',
                '',
                $pathologyurl,
            ],""",
            ),
            (PATHOLOGY_GROUP, PATHOLOGY_GROUP + "\n        'id' => 'pathology',"),
            (scroll_offset, scroll_offset + '\n#pathology{scroll-margin-top:5rem}'),
        )
    if lesson == PATTERN_IDENTIFICATION_LINK:
        pathology_anchor = "$pathologyurl->set_anchor('pathology');"
        pathology_entry_end = "                $pathologyurl,\n            ],"
        scroll_offset = '#pathology{scroll-margin-top:5rem}'
        patches += (
            (
                pathology_anchor,
                pathology_anchor + "\n$patternidentificationurl = clone $introductionurl;\n"
                "$patternidentificationurl->set_anchor('pattern-identification');",
            ),
            (
                pathology_entry_end,
                pathology_entry_end + """
            [
                $spanish ? 'Identificación de patrones' : 'Pattern Identification',
                '',
                $patternidentificationurl,
            ],""",
            ),
            (PATTERN_IDENTIFICATION_GROUP, PATTERN_IDENTIFICATION_GROUP + "\n        'id' => 'pattern-identification',"),
            (scroll_offset, scroll_offset + '\n#pattern-identification{scroll-margin-top:5rem}'),
        )
    for old, new in patches:
        if updated.count(new) == 1:
            continue
        if updated.count(old) != 1 or new in updated:
            raise ValueError(f'No se pudo actualizar el acceso a {args.lesson} en la biblioteca.')
        updated = updated.replace(old, new, 1)
    content = updated.replace('\n', newline).encode('utf-8')
    if content != previous:
        changes[library] = content
    return {library: previous}


def stage_theory_section_pages(args, changes):
    original = stage_theory_shortcuts(args, changes)
    library = args.moodle / LIBRARY
    previous = original[library]
    source = changes.get(library, previous).decode('utf-8')
    newline = '\r\n' if '\r\n' in source else '\n'
    updated = source.replace('\r\n', '\n')
    template = download(args.source_url, LIBRARY).decode('utf-8').replace('\r\n', '\n')
    # Copy the navigation and rendering regions while preserving installed lesson lists.
    section_filter = "$theorysection = "
    old_filter = section_filter if section_filter in updated else "$theorycards = [];"
    chapter_loop = "    foreach ($groups as $index => $group) {"
    url_end = "$summariesurl = new moodle_url" if "$summariesurl = new moodle_url" in updated else "if ($flashcards) {"
    regions = (
        ("$introductionurl = new moodle_url", "$introductionurl = new moodle_url", url_end, "if ($flashcards) {"),
        ("\n$theorylinks = " if "\n$theorylinks = " in updated else "\n$readingurl = null;",
         "\n$theorylinks = ", "    $groups = [["),
        (chapter_loop, chapter_loop, old_filter, section_filter),
        (old_filter, section_filter, "if ($summaries) {\n    $theorycards ="),
        ('        <nav class="foundations-library__nav"', '        <nav class="foundations-library__nav"',
         '            <a href="<?php echo $languageurl->out(); ?>'),
        ('    <?php if ($introduction', '    <?php if ($introduction', '    <?php if ($flashcards && $readingurl): ?>'),
        ("            <?php $headingid = $group['id']", "            <?php $headingid = $group['id']",
         '                <?php if (!$group['),
    )
    for old_start, new_start, old_stop, *new_stop in regions:
        start_at = updated.index(old_start)
        end_at = updated.index(old_stop, start_at)
        template_start = template.index(new_start)
        template_end = template.index(new_stop[0] if new_stop else old_stop, template_start)
        updated = updated[:start_at] + template[template_start:template_end] + updated[end_at:]

    general_group = re.compile(r"(?m)^    \$groups = \[\[\n        'title' => [^\n]+,\n(?=        'links' => \[)")
    if "        'id' => 'general-theory'," not in updated:
        updated, count = general_group.subn(r"\g<0>        'id' => 'general-theory',\n", updated)
        if count != 1:
            raise ValueError('No se pudo localizar el contenido de General Theory.')
    content = updated.replace('\n', newline).encode('utf-8')
    if content != previous:
        changes[library] = content
    return original


def lecture_titles(content):
    for title in (
        rb'(<title>)([^<|]+?)(\s*\|[^<]+</title>)',
        rb'(<h1 id="chapter-title">)([^<]+?)(\s*</h1>)',
    ):
        content, count = re.subn(
            title,
            lambda match: match[1] + match[2]
            + (b'' if match[2].endswith(b' Lecture') else b' Lecture') + match[3],
            content,
        )
        if count != 1:
            raise ValueError('No se pudo localizar el título del capítulo.')
    return content


def stage_lecture_titles(args, release, changes, navigation):
    library = args.moodle / LIBRARY
    source = changes.get(library, navigation[library]).decode('utf-8').replace('\r\n', '\n')
    chapters = source.split('    $groups = [[', 1)[1].split(INTRODUCTION_GROUPS_END, 1)[0]
    slugs = re.findall(r"(?m)^                '([a-z0-9-]+)',?$", chapters)
    if not slugs:
        raise ValueError('No se encontraron capítulos en la guía principal.')
    for slug in dict.fromkeys(slugs):
        for suffix in ('', '-es'):
            page = f'foundations/{slug}{suffix}.html'
            target = release / page
            previous = target.read_bytes() if target.is_file() else None
            content = previous if previous is not None else download(args.source_url, f'study-guide/{page}')
            try:
                updated = lecture_titles(content)
            except ValueError as error:
                raise ValueError(f'{error} {page}') from error
            if updated != previous:
                changes[target] = updated
                navigation[target] = previous


def install(args):
    release = args.guide.resolve(strict=True)
    catalog = (args.moodle / CATALOG).resolve(strict=True)
    original = catalog.read_bytes()
    lesson_only = args.lesson is not None
    template = '' if lesson_only else download(args.source_url, CATALOG).decode('utf-8')
    source = original.decode('utf-8')
    changes = {}
    navigation = {}
    chapterfiles = LESSON_FILES.get(args.lesson, PAGE_FILES)
    pathology_chapter = PATHOLOGY_CHAPTER_SLUGS.get(args.lesson)
    if pathology_chapter:
        chapterfiles = (f'{pathology_chapter}.html', f'{pathology_chapter}-es.html')
    pattern_chapter = PATTERN_CHAPTER_SLUGS.get(args.lesson)
    if pattern_chapter:
        chapterfiles = (f'{pattern_chapter}.html', f'{pattern_chapter}-es.html')
    pages = [(f'foundations/{name}', 'chapter-title') for name in chapterfiles]
    publish_cases = args.lesson in (
        CASE_HISTORIES_LESSON, PERICARDIUM_PATTERNS_LESSON, LIVER_PATTERNS_LESSON, LUNG_PATTERNS_LESSON,
        SPLEEN_PATTERNS_LESSON, KIDNEY_PATTERNS_LESSON, STOMACH_PATTERNS_LESSON, LARGE_INTESTINE_PATTERNS_LESSON,
        BLADDER_PATTERNS_LESSON, PATHOGENIC_FACTORS_PATTERNS_LESSON, PATTERN_IDENTIFICATION_LESSON,
    )
    if args.lesson in (CASE_HISTORIES_LESSON, CASE_HISTORIES_LINK, SUBJECT_STUDY_GUIDES, MOCK_EXAM, EXAMS, SIMULATION, AUDIO_REVIEW, QUESTION_BANK, *SECONDARY_SUMMARY_SCOPES):
        pages = []
    if args.lesson == QUESTION_BANK:
        pages.extend([
            ('guidelines/foundations.html', 'exam-domains'),
            ('guidelines/foundations-es.html', 'exam-domains'),
        ])
    if args.lesson in (
        FOUNDATION_THEORY_LABEL, FOUNDATION_PRACTICE_LABEL, ZANG_FU_THEORY_LINK,
        ETIOLOGY_LINK, DIAGNOSTIC_METHODS_LINK, PATHOLOGY_LINK, PATTERN_IDENTIFICATION_LINK, THEORY_SECTION_PAGES, FLASHCARD_SECTION_PAGES,
    ):
        pages = []
    if args.lesson in SECONDARY_SUMMARY_SCOPES or args.library:
        pages.extend(SECONDARY_SUMMARY_PAGES)
        pages.extend(ZANG_FU_COMPARISON_PAGES)
        for image in SECONDARY_SUMMARY_IMAGES:
            content = download(args.source_url, f'study-guide/{image}')
            if not content.startswith(b'\x89PNG\r\n\x1a\n'):
                raise ValueError(f'La ilustración del resumen no es un PNG válido: {image}.')
            target = release / image
            if not target.is_file() or target.read_bytes() != content:
                changes[target] = content
    if args.lesson == SECONDARY_STUDY_GUIDE:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in PAGE_FILES)
    elif args.lesson == FIVE_ELEMENTS_SUMMARY:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in FIVE_ELEMENTS_FILES)
    elif args.lesson == VITAL_SUBSTANCES_SUMMARY:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in VITAL_SUBSTANCES_FILES + QI_TRANSFORMATION_FILES)
    elif args.lesson == ZANG_FU_SUMMARY:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in (
            ZANG_FU_FILES + KIDNEYS_FILES + PERICARDIUM_FILES + EXTRAORDINARY_ORGANS_FILES
        ))
    elif args.lesson == ETIOLOGY_SUMMARY:
        pages.extend(
            (f'foundations/{slug}{suffix}.html', 'chapter-title')
            for slug in ('causes-of-disease-introduction', 'internal-causes-of-disease', 'external-causes-of-disease')
            for suffix in ('', '-es')
        )
    elif args.lesson == OBSERVATION_SUMMARY:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in OBSERVATION_FILES)
    elif args.lesson == HEARING_AND_SMELLING_SUMMARY:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in HEARING_AND_SMELLING_FILES)
    elif args.lesson == INTERROGATION_SUMMARY:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in INTERROGATION_FILES)
    elif args.lesson == PALPATION_SUMMARY:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in PALPATION_FILES)
    elif args.lesson == PATTERN_FOUNDATIONS_SUMMARY:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in EIGHT_PRINCIPLES_FILES)
        pages.extend(
            (f'foundations/{slug}{suffix}.html', 'chapter-title')
            for slug in (PATTERN_IDENTIFICATION_SLUG, QI_BLOOD_FLUID_PATTERNS_SLUG)
            for suffix in ('', '-es')
        )
    elif args.lesson == ZANG_FU_DIFFERENTIATION_SUMMARY:
        pages.extend(
            (f'foundations/{slug}{suffix}.html', 'chapter-title')
            for slug in (
                INTERNAL_ORGAN_PATTERNS_SLUG, LIVER_PATTERNS_SLUG, GALLBLADDER_PATTERNS_SLUG,
                HEART_PATTERNS_SLUG, SMALL_INTESTINE_PATTERNS_SLUG, PERICARDIUM_PATTERNS_SLUG,
                SPLEEN_PATTERNS_SLUG, STOMACH_PATTERNS_SLUG, LUNG_PATTERNS_SLUG,
                LARGE_INTESTINE_PATTERNS_SLUG, KIDNEY_PATTERNS_SLUG, BLADDER_PATTERNS_SLUG,
            )
            for suffix in ('', '-es')
        )
    elif args.lesson == PATHOGENIC_FACTORS_SUMMARY:
        pages.extend(
            (f'foundations/{PATHOGENIC_FACTORS_PATTERNS_SLUG}{suffix}.html', 'chapter-title') for suffix in ('', '-es')
        )
    elif args.lesson == FIVE_ELEMENTS_DIFFERENTIATION_SUMMARY:
        pages.extend(
            (f'foundations/{FIVE_ELEMENTS_PATTERNS_SLUG}{suffix}.html', 'chapter-title') for suffix in ('', '-es')
        )
    elif args.lesson == CHANNEL_DIFFERENTIATION_SUMMARY:
        pages.extend(
            (f'foundations/{slug}{suffix}.html', 'chapter-title')
            for slug in (TWELVE_CHANNELS_PATTERNS_SLUG, EIGHT_EXTRAORDINARY_VESSELS_SLUG)
            for suffix in ('', '-es')
        )
    elif args.lesson == SHANG_HAN_WEN_BING_SUMMARIES:
        pages.extend(
            (f'foundations/{slug}{suffix}.html', 'chapter-title')
            for slug in (SIX_STAGES_PATTERNS_SLUG, FOUR_LEVELS_PATTERNS_SLUG)
            for suffix in ('', '-es')
        )
    elif args.lesson == THREE_BURNERS_SUMMARY:
        pages.extend(
            (f'foundations/{THREE_BURNERS_PATTERNS_SLUG}{suffix}.html', 'chapter-title') for suffix in ('', '-es')
        )
    elif args.lesson == TCM_DISEASES_AND_PATTERNS_SUMMARY:
        pages.extend(
            (f'foundations/{slug}{suffix}.html', 'chapter-title')
            for slug in (INTERROGATION_SLUG, PATTERN_IDENTIFICATION_SLUG, QI_BLOOD_FLUID_PATTERNS_SLUG)
            for suffix in ('', '-es')
        )
    elif args.lesson == TREATMENT_PRINCIPLES_SUMMARY:
        pages.extend((f'foundations/{name}', 'chapter-title') for name in TREATMENT_PRINCIPLES_FILES)
    if publish_cases:
        pages.extend(CASE_HISTORIES_PAGES)
    if args.lesson == POINT_LOCATION_REFERENCE:
        pages = []
    if args.lesson in (
        POINT_LOCATION_REFERENCE, LIVER_PATTERNS_LESSON, LUNG_PATTERNS_LESSON,
        SPLEEN_PATTERNS_LESSON, KIDNEY_PATTERNS_LESSON, STOMACH_PATTERNS_LESSON,
        SMALL_INTESTINE_PATTERNS_LESSON, LARGE_INTESTINE_PATTERNS_LESSON, GALLBLADDER_PATTERNS_LESSON,
        BLADDER_PATTERNS_LESSON, PATHOGENIC_FACTORS_PATTERNS_LESSON, SIX_STAGES_PATTERNS_LESSON,
        FOUR_LEVELS_PATTERNS_LESSON, THREE_BURNERS_PATTERNS_LESSON,
    ):
        template = download(args.source_url, CATALOG).decode('utf-8')
        updated = add_point_location_link(source, template).encode('utf-8')
        for filename, marker in POINT_LOCATION_FILES:
            content = download(args.source_url, filename)
            if marker not in content:
                raise ValueError(f'El archivo descargado no contiene el componente esperado: {filename}.')
            target = args.moodle / filename
            if not target.is_file() or target.read_bytes() != content:
                changes[target] = content
    elif args.lesson == SUBJECT_STUDY_GUIDES:
        template = download(args.source_url, CATALOG).decode('utf-8')
        updated = add_subject_library_route(source, template).encode('utf-8')
        target = args.moodle / SUBJECT_LIBRARY
        previous = target.read_bytes() if target.is_file() else None
        content = download(args.source_url, SUBJECT_LIBRARY)
        if b'module-library-title' not in content:
            raise ValueError('El archivo no contiene la plantilla de Study Guide para los módulos del Board.')
        if content != previous:
            changes[target] = content
            navigation[target] = previous
    elif lesson_only:
        updated = original
    elif args.library:
        updated = add_library_route(source, template).encode('utf-8')
        library = download(args.source_url, LIBRARY)
        if b'foundations-library-title' not in library:
            raise ValueError('El archivo descargado no contiene la biblioteca de Foundations.')
        target = args.moodle / LIBRARY
        if not target.is_file() or target.read_bytes() != library:
            changes[target] = library
        quizfiles = (
            (QUIZ_IMPORT, b'block_myprogress_import_foundations_quiz'),
            (QUIZ_EDITORIAL, b'block_myprogress_format_foundations_question'),
            (QUIZ, b'foundations-quiz-title'),
            ('blocks/myprogress/foundations-quiz.js', b'initializeFoundationsQuiz'),
            (FOUNDATIONS_MOCK, b'foundations-mock-title'),
            (FOUNDATIONS_FORMATS, b'foundations-exams--simulation'),
            (FOUNDATIONS_EXAMS, b'foundations-assessment-formats.php'),
            (FOUNDATIONS_AUDIO, b'foundations-audio-title'),
            (FLASHCARD_LIST, b'foundations-deck__questions'),
            *FOUNDATIONS_QUESTION_BANK_FILES,
        )
        for path, marker in quizfiles:
            quiz = download(args.source_url, path)
            if marker not in quiz:
                raise ValueError(f'El archivo descargado no contiene el componente esperado: {path}.')
            target = args.moodle / path
            if not target.is_file() or target.read_bytes() != quiz:
                changes[target] = quiz
        navigation.update(stage_question_bank_menu_visibility(args, changes))
        navigation.update(stage_question_bank_primary_navigation(args, changes))
        banks = (
            (args.quiz_bank, QUIZ_BANK),
            (args.matching_bank, MATCHING_BANK),
            (args.multiple_response_bank, MULTIPLE_RESPONSE_BANK),
        )
        for path, destination in banks:
            if not path:
                continue
            bank = read_quiz_bank(path, destination)
            target = args.moodle / destination
            if not target.is_file() or target.read_bytes() != bank:
                changes[target] = bank
        if args.zang_fu_tips:
            tips = read_zang_fu_tips(args.zang_fu_tips)
            target = args.moodle / ZANG_FU_TIPS
            if not target.is_file() or target.read_bytes() != tips:
                changes[target] = tips
        pages.extend((f'foundations/{name}', 'chapter-title') for files in LESSON_FILES.values() for name in files)
        pages.extend(CASE_HISTORIES_PAGES)
        pages.extend([
            ('foundations/pericardium-functions.html', 'chapter-title'),
            ('foundations/pericardium-functions-es.html', 'chapter-title'),
            ('foundations/yin-organ-relationships.html', 'chapter-title'),
            ('foundations/yin-organ-relationships-es.html', 'chapter-title'),
            ('foundations/four-seas-flashcards.html', 'deck-title'),
            ('foundations/four-seas-flashcards-es.html', 'deck-title'),
            ('foundations/four-examinations.html', 'chapter-title'),
            ('foundations/four-examinations-es.html', 'chapter-title'),
            ('guidelines/foundations.html', 'exam-domains'),
            ('guidelines/foundations-es.html', 'exam-domains'),
        ])
        fourseas = 'foundations/foundations-four-seas.js'
        content = download(args.source_url, f'study-guide/{fourseas}')
        if b'data-foundations-four-seas' not in content:
            raise ValueError('No se reconoció el acceso a las tarjetas de los Cuatro Mares.')
        target = release / fourseas
        if not target.is_file() or target.read_bytes() != content:
            changes[target] = content
        illustration = 'foundations/four-seas-illustrations.png'
        content = download(args.source_url, f'study-guide/{illustration}')
        if not content.startswith(b'\x89PNG\r\n\x1a\n'):
            raise ValueError('El archivo de ilustraciones de los Cuatro Mares no es un PNG válido.')
        target = release / illustration
        if not target.is_file() or target.read_bytes() != content:
            changes[target] = content
        content = download(args.source_url, f'study-guide/{INTRO_FLASHCARDS}')
        decks = json.loads(content)
        chapters = {
            Path(page).stem
            for page, marker in pages
            if page.startswith('foundations/') and marker == 'chapter-title' and not page.endswith('-es.html')
        }
        for language in ('en', 'es'):
            localized = decks.get(language, {}) if isinstance(decks, dict) else {}
            if not isinstance(localized, dict) or set(localized) != chapters or any(
                not isinstance(cards, list) or not cards or any(
                    not isinstance(card, list) or len(card) not in (2, 3)
                    or not all(isinstance(value, str) and value.strip() for value in card)
                    for card in cards
                )
                for cards in localized.values()
            ):
                raise ValueError(f'El catálogo de tarjetas de Introduction no coincide con los capítulos ({language}).')
        target = release / INTRO_FLASHCARDS
        if not target.is_file() or target.read_bytes() != content:
            changes[target] = content
        navigation[args.moodle / MOODLE_FLASHCARDS] = stage_flashcard_data(args, changes, decks)
    else:
        updated = insert_chapter(source, template).encode('utf-8')
    if not lesson_only:
        body_views = 'foundations/yin-yang-body-views.webp'
        image = download(args.source_url, f'study-guide/{body_views}')
        if not image.startswith(b'RIFF') or image[8:12] != b'WEBP':
            raise ValueError('La ilustración corporal de Yin y Yang no es un WebP válido.')
        target = release / body_views
        if not target.is_file() or target.read_bytes() != image:
            changes[target] = image
    for page, marker in pages:
        language = 'es' if page.endswith('-es.html') else 'en'
        content = download(args.source_url, f'study-guide/{page}')
        if f'<html lang="{language}">'.encode() not in content or f'id="{marker}"'.encode() not in content:
            raise ValueError(f'El archivo descargado no contiene la página esperada: {page}.')
        target = release / page
        if not target.is_file() or target.read_bytes() != content:
            changes[target] = content
    if args.lesson in (FOUNDATION_THEORY_LABEL, FOUNDATION_PRACTICE_LABEL):
        library = args.moodle / LIBRARY
        current = library.read_bytes()
        if args.lesson == FOUNDATION_THEORY_LABEL:
            labels = (
                (("$introduction => $spanish ? 'Introducción' : 'Introduction'", "$introduction => $spanish ? 'Teoría fundamental' : 'Foundation Theory'"),
                 "$introduction => $spanish ? 'Teoría general' : 'General Theory'", (1,)),
                (("                $spanish ? 'Introducción' : 'Introduction',",
                  "                $spanish ? 'Teoría fundamental' : 'Foundation Theory',"),
                 "                $spanish ? 'Teoría general' : 'General Theory',", (1,)),
            )
        else:
            labels = (
                (("'Práctica de Foundations' : 'Foundation Practice'", "'Práctica' : 'Practice'",
                  "'Práctica con tarjetas' : 'Practice by Flash Card'"),
                 "'Práctica con tarjetas' : 'Flash Card'", (1, 2)),
                (("'Práctica de introducción' : 'Introduction Practice'",), "'Tarjetas de estudio' : 'Flash Cards'", (1,)),
                (("'Elige un capítulo en Práctica de introducción.' : 'Choose a chapter in Introduction Practice.'",),
                 "'Elige un capítulo en Tarjetas de estudio.' : 'Choose a chapter in Flash Cards.'", (1,)),
            )
            labels = [
                (tuple("$spanish ? " + label for label in old), "$spanish ? " + new, expected)
                for old, new, expected in labels
            ]
        renamed = current
        for old, new, expected in labels:
            old_labels = [label.encode('utf-8') for label in old]
            new_label = new.encode('utf-8')
            if sum(current.count(label) for label in old_labels) + current.count(new_label) not in expected:
                raise ValueError(f'No se identificaron los textos de {args.lesson} en la biblioteca.')
            for old_label in old_labels:
                renamed = renamed.replace(old_label, new_label)
        if args.lesson == FOUNDATION_PRACTICE_LABEL:
            renamed = renamed.replace(b'Practice by Flash Card', b'Flash Card')
        if renamed != current:
            changes[library] = renamed
            navigation[library] = current
    elif args.lesson in (
        ZANG_FU_THEORY_LINK, ETIOLOGY_LINK, DIAGNOSTIC_METHODS_LINK, PATHOLOGY_LINK, PATTERN_IDENTIFICATION_LINK,
    ):
        navigation = stage_theory_shortcuts(args, changes)
    elif args.lesson == QUESTION_BANK:
        navigation = stage_foundations_question_bank(args, changes)
        navigation.update(stage_question_bank_menu_visibility(args, changes))
        navigation.update(stage_question_bank_primary_navigation(args, changes))
    elif args.lesson in (MOCK_EXAM, EXAMS, SIMULATION, AUDIO_REVIEW):
        navigation = stage_foundations_library_view(args, changes)
    elif args.lesson in SECONDARY_SUMMARY_SCOPES:
        navigation = stage_secondary_study_guide(args, changes)
    elif args.lesson in (THEORY_SECTION_PAGES, FLASHCARD_SECTION_PAGES):
        navigation = stage_theory_section_pages(args, changes)
        if args.lesson == THEORY_SECTION_PAGES:
            stage_lecture_titles(args, release, changes, navigation)
    elif args.lesson == CAUSES_LESSON:
        navigation = stage_lesson_navigation(
            args, release, changes, CAUSES_GROUP, CAUSES_SLUGS, insert_before=(DIAGNOSTIC_GROUP,)
        )
    elif args.lesson == PATHOLOGY_LESSON:
        navigation = stage_lesson_navigation(
            args, release, changes, PATHOLOGY_GROUP, PATHOLOGY_SLUGS,
            insert_before=(PATTERN_IDENTIFICATION_GROUP, INTRODUCTION_GROUPS_END),
        )
    elif args.lesson == PATTERN_IDENTIFICATION_LESSON:
        navigation = stage_lesson_navigation(
            args, release, changes, PATTERN_IDENTIFICATION_GROUP, PATTERN_IDENTIFICATION_SLUGS,
            insert_before=(INTRODUCTION_GROUPS_END,),
        )
    elif args.lesson == TREATMENT_PRINCIPLES_LESSON:
        navigation = stage_lesson_navigation(
            args, release, changes, TREATMENT_PRINCIPLES_GROUP, (TREATMENT_PRINCIPLES_SLUG,),
            insert_before=(INTRODUCTION_GROUPS_END,), landing_section='treatment-principles',
        )
    elif pattern_chapter:
        navigation = stage_lesson_navigation(
            args, release, changes, PATTERN_IDENTIFICATION_GROUP, (pattern_chapter,)
        )
    elif pathology_chapter:
        navigation = stage_lesson_navigation(
            args, release, changes, PATHOLOGY_GROUP, (pathology_chapter,)
        )
    elif args.lesson in DIAGNOSTIC_LESSON_SLUGS:
        slug = DIAGNOSTIC_LESSON_SLUGS[args.lesson]
        navigation = stage_lesson_navigation(
            args, release, changes, DIAGNOSTIC_GROUP, (slug,)
        )
    if publish_cases or args.lesson == CASE_HISTORIES_LINK:
        for target, previous in stage_case_histories_navigation(args, changes).items():
            navigation.setdefault(target, previous)
    if updated != original:
        changes[catalog] = updated
    section = FOUNDATION_THEORY_LABEL if args.library else 'Yin and Yang'
    if args.lesson in (CASE_HISTORIES_LESSON, CASE_HISTORIES_LINK):
        section = f'{FOUNDATION_PRACTICE_LABEL} → {CASE_HISTORIES_LESSON}'
    elif args.lesson in (MOCK_EXAM, EXAMS, SIMULATION, AUDIO_REVIEW, QUESTION_BANK):
        section = args.lesson
    elif args.lesson == FLASHCARD_SECTION_PAGES:
        section = FOUNDATION_PRACTICE_LABEL
    elif args.lesson == THEORY_SECTION_PAGES:
        section = THEORY_SECTION_PAGES
    elif args.lesson in SECONDARY_SUMMARY_SCOPES:
        section = SECONDARY_STUDY_GUIDE
    elif args.lesson in (TWELVE_CHANNELS_PATTERNS_LESSON, EIGHT_EXTRAORDINARY_VESSELS_LESSON, FIVE_ELEMENTS_PATTERNS_LESSON):
        section = f'Main Study Guide → Pattern Identification Lecture → {args.lesson} Lecture'
    elif args.lesson == TREATMENT_PRINCIPLES_LESSON:
        section = f'Main Study Guide → {args.lesson} Lecture'
    elif args.lesson == PATTERN_IDENTIFICATION_LINK:
        section = 'Pattern Identification'
    elif args.lesson == PATHOLOGY_LINK:
        section = 'Pathology'
    elif args.lesson in (FOUNDATION_THEORY_LABEL, FOUNDATION_PRACTICE_LABEL, ZANG_FU_THEORY_LINK, ETIOLOGY_LINK, DIAGNOSTIC_METHODS_LINK):
        section = args.lesson
    elif lesson_only:
        section = f'{FOUNDATION_THEORY_LABEL} → {args.lesson}'
    if args.zang_fu_tips:
        section = 'Comparison → Zang Fu Patterns Tips'
    if args.lesson == POINT_LOCATION_REFERENCE:
        destination = f'Acupuncture & Point Location → Study Guide → {POINT_LOCATION_REFERENCE}'
    elif args.lesson == QUESTION_BANK:
        destination = 'Barra superior de Moodle → NCBAHM Foundations Question Bank'
    elif args.lesson == SUBJECT_STUDY_GUIDES:
        destination = 'Biomedicine, Acupuncture & Point Location o Clean Needle Techniques → Study Guide'
    else:
        destination = f'Foundations → Study Guide → {section}'
    if not changes:
        print(f'La actualización ya está publicada. Abre {destination}.')
        return

    with ExitStack() as stack:
        drafts = {}
        for target, content in changes.items():
            target.parent.mkdir(exist_ok=True)
            workspace = stack.enter_context(tempfile.TemporaryDirectory(prefix='.foundations-', dir=target.parent))
            draft = Path(workspace) / target.name
            draft.write_bytes(content)
            if target.is_file():
                shutil.copystat(target, draft)
                owner = target.stat()
                os.chown(draft, owner.st_uid, owner.st_gid)
            else:
                draft.chmod(0o644)
            drafts[target] = draft
        for target, draft in drafts.items():
            if target.suffix == '.php':
                subprocess.run(['php', '-l', str(draft)], check=True)
        if args.guide.resolve(strict=True) != release or catalog.read_bytes() != original:
            raise ValueError('El catálogo o la publicación activa cambiaron durante la instalación.')
        for target, previous in navigation.items():
            current = target.read_bytes() if target.is_file() else None
            if current != previous:
                raise ValueError(f'Cambió el archivo de navegación durante la instalación: {target.name}.')

        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='foundations-yin-yang-', dir=args.backups))
        for target in drafts:
            if target.is_file():
                shutil.copy2(target, backup / target.name)
        installed = []
        try:
            for target, draft in drafts.items():
                os.replace(draft, target)
                installed.append(target)
        except OSError:
            for target in reversed(installed):
                saved = backup / target.name
                if saved.is_file():
                    shutil.copy2(saved, target)
                else:
                    target.unlink()
            raise
    print(f'Publicado. Abre {destination}.')
    print(f'Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-url', required=True)
    scope = parser.add_mutually_exclusive_group()
    scope.add_argument('--library', action='store_true')
    scope.add_argument('--foundations-mock', dest='lesson', action='store_const', const=MOCK_EXAM,
                       help='Publica el módulo bilingüe de práctica Mock Exam en Foundations.')
    scope.add_argument('--foundations-exams', dest='lesson', action='store_const', const=EXAMS,
                       help='Publica la estructura bilingüe de Exams en Foundations.')
    scope.add_argument('--foundations-simulation', dest='lesson', action='store_const', const=SIMULATION,
                       help='Publica la estructura bilingüe de Simulation en Foundations.')
    scope.add_argument('--foundations-audio', dest='lesson', action='store_const', const=AUDIO_REVIEW,
                       help='Publica la estructura bilingüe de Audio Review en Foundations.')
    scope.add_argument('--foundations-question-bank', dest='lesson', action='store_const', const=QUESTION_BANK,
                       help='Publica el generador y editor de borradores de Foundations.')
    scope.add_argument('--five-elements', dest='lesson', action='store_const', const='Five Elements',
                       help='Publica las dos versiones de Five Elements.')
    scope.add_argument('--vital-substances', dest='lesson', action='store_const', const='The Vital Substances',
                       help='Publica las dos versiones de The Vital Substances.')
    scope.add_argument('--qi-transformation', dest='lesson', action='store_const', const='Qi Transformation',
                       help='Publica las dos versiones de Qi Transformation.')
    scope.add_argument('--zang-fu', dest='lesson', action='store_const', const='Zang Fu Organs',
                       help='Publica las dos versiones de Zang Fu Organs.')
    scope.add_argument('--heart', dest='lesson', action='store_const', const='Functions of the Heart',
                       help='Publica las dos versiones de Functions of the Heart.')
    scope.add_argument('--liver', dest='lesson', action='store_const', const='Functions of the Liver',
                       help='Publica las dos versiones de Functions of the Liver.')
    scope.add_argument('--lungs', dest='lesson', action='store_const', const='Functions of the Lungs',
                       help='Publica las dos versiones de Functions of the Lungs.')
    scope.add_argument('--spleen', dest='lesson', action='store_const', const='Functions of the Spleen',
                       help='Publica las dos versiones de Functions of the Spleen.')
    scope.add_argument('--kidneys', dest='lesson', action='store_const', const='Functions of the Kidneys',
                       help='Publica las dos versiones de Functions of the Kidneys.')
    scope.add_argument('--pericardium', dest='lesson', action='store_const', const='Functions of the Pericardium',
                       help='Publica las dos versiones de Functions of the Pericardium.')
    scope.add_argument('--yin-relationships', dest='lesson', action='store_const',
                       const='Relationships Between the Yin Organs',
                       help='Publica las dos versiones de Relationships Between the Yin Organs.')
    scope.add_argument('--yang-intro-stomach', dest='lesson', action='store_const',
                       const='Introduction to the Yang Organs (Fu) / Functions of the Stomach',
                       help='Publica la introducción a los órganos Yang y las funciones del Estómago en ambos idiomas.')
    scope.add_argument('--small-intestine', dest='lesson', action='store_const', const='Functions of the Small Intestine',
                       help='Publica las dos versiones de Functions of the Small Intestine.')
    scope.add_argument('--large-intestine', dest='lesson', action='store_const', const='Functions of the Large Intestine',
                       help='Publica las dos versiones de Functions of the Large Intestine.')
    scope.add_argument('--gallbladder', dest='lesson', action='store_const', const='Functions of the Gallbladder',
                       help='Publica las dos versiones de Functions of the Gallbladder.')
    scope.add_argument('--bladder', dest='lesson', action='store_const', const='Functions of the Bladder',
                       help='Publica las dos versiones de Functions of the Bladder.')
    scope.add_argument('--san-jiao', dest='lesson', action='store_const', const='Functions of the San Jiao',
                       help='Publica las dos versiones de Functions of the San Jiao.')
    scope.add_argument('--extraordinary-organs', dest='lesson', action='store_const',
                       const='The Six Extraordinary Yang Organs and the Four Seas',
                       help='Publica la lección de los órganos Yang extraordinarios y los Cuatro Mares en ambos idiomas.')
    scope.add_argument('--causes-of-disease', dest='lesson', action='store_const', const=CAUSES_LESSON,
                       help='Publica las lecciones de causas de la enfermedad y actualiza sus enlaces y tarjetas.')
    scope.add_argument('--observation', dest='lesson', action='store_const', const=OBSERVATION_LESSON,
                       help='Publica Diagnóstico por observación en ambos idiomas con su entrada y tarjetas.')
    scope.add_argument('--interrogation', dest='lesson', action='store_const', const=INTERROGATION_LESSON,
                       help='Publica Diagnóstico por interrogatorio en ambos idiomas con su entrada y tarjetas.')
    scope.add_argument('--palpation', dest='lesson', action='store_const', const=PALPATION_LESSON,
                       help='Publica Diagnóstico por palpación en ambos idiomas con su entrada y tarjetas.')
    scope.add_argument('--hearing-and-smelling', dest='lesson', action='store_const', const=HEARING_AND_SMELLING_LESSON,
                       help='Publica Diagnóstico por escucha y olfacción en ambos idiomas con su entrada y tarjetas.')
    scope.add_argument('--pathology', dest='lesson', action='store_const', const=PATHOLOGY_LESSON,
                       help='Publica el bloque completo de Patología con sus tarjetas.')
    scope.add_argument('--yin-yang-imbalance', dest='lesson', action='store_const', const=YIN_YANG_IMBALANCE_LESSON,
                       help='Añade el capítulo sobre el desequilibrio de Yin y Yang al bloque de Patología instalado.')
    scope.add_argument('--qi-mechanism', dest='lesson', action='store_const', const=QI_MECHANISM_LESSON,
                       help='Añade el capítulo sobre el mecanismo del Qi al bloque de Patología instalado.')
    scope.add_argument('--pattern-identification', dest='lesson', action='store_const',
                       const=PATTERN_IDENTIFICATION_LESSON,
                       help='Publica el bloque completo de Identificación de patrones con sus tarjetas.')
    scope.add_argument('--eight-principles', dest='lesson', action='store_const', const=EIGHT_PRINCIPLES_LESSON,
                       help='Actualiza Ocho Principios en ambos idiomas y sus tarjetas del capítulo 30.')
    scope.add_argument('--qi-blood-body-fluids', dest='lesson', action='store_const',
                       const=QI_BLOOD_FLUID_PATTERNS_LESSON,
                       help='Añade el capítulo 31 al bloque de Identificación de patrones instalado.')
    scope.add_argument('--internal-organ-patterns', dest='lesson', action='store_const',
                       const=INTERNAL_ORGAN_PATTERNS_LESSON,
                       help='Añade la introducción a los patrones de Órganos Internos y sus tarjetas.')
    scope.add_argument('--heart-patterns', dest='lesson', action='store_const', const=HEART_PATTERNS_LESSON,
                       help='Añade el capítulo 32 sobre patrones de Corazón y sus tarjetas.')
    scope.add_argument('--case-histories', dest='lesson', action='store_const', const=CASE_HISTORIES_LESSON,
                       help='Publica los casos clínicos por capítulo y su enlace en Práctica.')
    scope.add_argument('--case-histories-link', dest='lesson', action='store_const', const=CASE_HISTORIES_LINK,
                       help='Coloca el enlace a los casos clínicos debajo de las tarjetas en Práctica.')
    scope.add_argument('--secondary-study-guide', '--yin-yang-summary', '--remove-summaries-link',
                       dest='lesson', action='store_const', const=SECONDARY_STUDY_GUIDE,
                       help='Publica los gráficos de Yin y Yang y las incorporaciones a su Lecture.')
    scope.add_argument('--five-elements-summary', dest='lesson', action='store_const', const=FIVE_ELEMENTS_SUMMARY,
                       help='Publica los gráficos de Five Elements y las incorporaciones a su Lecture.')
    scope.add_argument('--vital-substances-summary', dest='lesson', action='store_const', const=VITAL_SUBSTANCES_SUMMARY,
                       help='Publica los gráficos y las incorporaciones a Vital Substances y Qi Transformation.')
    scope.add_argument('--zang-fu-summary', dest='lesson', action='store_const', const=ZANG_FU_SUMMARY,
                       help='Publica los gráficos de Zang Fu y las incorporaciones a sus lecciones.')
    scope.add_argument('--etiology-summary', dest='lesson', action='store_const', const=ETIOLOGY_SUMMARY,
                       help='Publica los gráficos de las causas de enfermedad y las incorporaciones a sus lecciones.')
    scope.add_argument('--observation-summary', dest='lesson', action='store_const', const=OBSERVATION_SUMMARY,
                       help='Publica las ilustraciones de Observación y las incorporaciones a su lección.')
    scope.add_argument('--hearing-and-smelling-summary', dest='lesson', action='store_const', const=HEARING_AND_SMELLING_SUMMARY,
                       help='Publica los gráficos de Escucha y olfacción y las incorporaciones a su lección.')
    scope.add_argument('--interrogation-summary', dest='lesson', action='store_const', const=INTERROGATION_SUMMARY,
                       help='Publica los diagramas de Interrogatorio y las incorporaciones a su lección.')
    scope.add_argument('--palpation-summary', dest='lesson', action='store_const', const=PALPATION_SUMMARY,
                       help='Publica los diagramas de Palpación y las incorporaciones a su lección.')
    scope.add_argument('--pattern-foundations-summary', dest='lesson', action='store_const', const=PATTERN_FOUNDATIONS_SUMMARY,
                       help='Publica los gráficos de Ocho Principios y de Qi, Sangre y Líquidos Corporales y las incorporaciones a sus lecciones.')
    scope.add_argument('--zang-fu-differentiation-summary', dest='lesson', action='store_const',
                       const=ZANG_FU_DIFFERENTIATION_SUMMARY,
                       help='Publica los gráficos, la comparación de fuentes y las incorporaciones a las lecciones de patrones Zang Fu.')
    scope.add_argument('--treatment-principles-summary', dest='lesson', action='store_const', const=TREATMENT_PRINCIPLES_SUMMARY,
                       help='Publica los diagramas de los principios de tratamiento y las incorporaciones a su lección.')
    scope.add_argument('--pathogenic-factors-summary', dest='lesson', action='store_const', const=PATHOGENIC_FACTORS_SUMMARY,
                       help='Publica los diagramas de diferenciación por factores patógenos y las incorporaciones a su lección.')
    scope.add_argument('--five-elements-differentiation-summary', dest='lesson', action='store_const',
                       const=FIVE_ELEMENTS_DIFFERENTIATION_SUMMARY,
                       help='Publica los diagramas de diferenciación por los Cinco Elementos y las incorporaciones a su lección.')
    scope.add_argument('--channel-differentiation-summary', dest='lesson', action='store_const',
                       const=CHANNEL_DIFFERENTIATION_SUMMARY,
                       help='Publica los diagramas de diferenciación por canales y las incorporaciones a sus lecciones.')
    scope.add_argument('--shang-han-wen-bing-summaries', dest='lesson', action='store_const',
                       const=SHANG_HAN_WEN_BING_SUMMARIES,
                       help='Publica los diagramas de Shang Han Lun y Wen Bing Lun y las incorporaciones a sus lecciones.')
    scope.add_argument('--three-burners-summary', dest='lesson', action='store_const', const=THREE_BURNERS_SUMMARY,
                       help='Publica los diagramas de diferenciación por los Tres Jiao y las incorporaciones a su lección.')
    scope.add_argument('--tcm-diseases-and-patterns-summary', dest='lesson', action='store_const',
                       const=TCM_DISEASES_AND_PATTERNS_SUMMARY,
                       help='Publica los 22 diagramas de diferenciación por síntoma y las incorporaciones a sus lecciones.')
    scope.add_argument('--subject-study-guides', dest='lesson', action='store_const', const=SUBJECT_STUDY_GUIDES,
                       help='Publica la estructura de Study Guide para los módulos restantes del Board.')
    scope.add_argument('--foundation-theory-label', dest='lesson', action='store_const', const=FOUNDATION_THEORY_LABEL,
                       help='Actualiza el acceso de la guía principal a General Theory.')
    scope.add_argument('--foundation-practice-label', dest='lesson', action='store_const', const=FOUNDATION_PRACTICE_LABEL,
                       help='Actualiza el encabezado de Práctica a Flash Card.')
    scope.add_argument('--zang-fu-theory-link', dest='lesson', action='store_const', const=ZANG_FU_THEORY_LINK,
                       help='Añade el acceso a las funciones de los órganos internos en la guía principal.')
    scope.add_argument('--etiology-link', dest='lesson', action='store_const', const=ETIOLOGY_LINK,
                       help='Añade el acceso a las causas de la enfermedad en la guía principal.')
    scope.add_argument('--diagnostic-methods-link', dest='lesson', action='store_const', const=DIAGNOSTIC_METHODS_LINK,
                       help='Añade el acceso a los fundamentos del diagnóstico en la guía principal.')
    scope.add_argument('--pathology-link', dest='lesson', action='store_const', const=PATHOLOGY_LINK,
                       help='Añade el acceso a Patología en la guía principal.')
    scope.add_argument('--pattern-identification-link', dest='lesson', action='store_const', const=PATTERN_IDENTIFICATION_LINK,
                       help='Añade el acceso a Identificación de patrones en la guía principal.')
    scope.add_argument('--theory-section-pages', dest='lesson', action='store_const', const=THEORY_SECTION_PAGES,
                       help='Abre cada categoría de la guía principal en su propia página.')
    scope.add_argument('--flashcard-section-pages', dest='lesson', action='store_const', const=FLASHCARD_SECTION_PAGES,
                       help='Muestra las categorías de tarjetas en la guía y abre cada una en su propia página.')
    scope.add_argument('--pericardium-patterns', dest='lesson', action='store_const', const=PERICARDIUM_PATTERNS_LESSON,
                       help='Publica el capítulo 33, sus tarjetas y su caso de repaso.')
    scope.add_argument('--liver-patterns', dest='lesson', action='store_const', const=LIVER_PATTERNS_LESSON,
                       help='Publica el capítulo 34, sus tarjetas, casos clínicos y puntos asociados.')
    scope.add_argument('--lung-patterns', dest='lesson', action='store_const', const=LUNG_PATTERNS_LESSON,
                       help='Publica el capítulo 35, sus tarjetas, casos de repaso y puntos asociados.')
    scope.add_argument('--spleen-patterns', dest='lesson', action='store_const', const=SPLEEN_PATTERNS_LESSON,
                       help='Publica el capítulo 36, sus tarjetas, casos de repaso y puntos asociados.')
    scope.add_argument('--kidney-patterns', dest='lesson', action='store_const', const=KIDNEY_PATTERNS_LESSON,
                       help='Publica el capítulo 37, sus tarjetas, caso clínico y puntos asociados.')
    scope.add_argument('--stomach-patterns', dest='lesson', action='store_const', const=STOMACH_PATTERNS_LESSON,
                       help='Publica el capítulo 38, sus tarjetas, caso clínico y puntos asociados.')
    scope.add_argument('--small-intestine-patterns', dest='lesson', action='store_const', const=SMALL_INTESTINE_PATTERNS_LESSON,
                       help='Publica el capítulo 39, sus tarjetas y puntos asociados.')
    scope.add_argument('--large-intestine-patterns', dest='lesson', action='store_const', const=LARGE_INTESTINE_PATTERNS_LESSON,
                       help='Publica el capítulo 40, sus tarjetas, caso clínico y puntos asociados.')
    scope.add_argument('--gallbladder-patterns', dest='lesson', action='store_const', const=GALLBLADDER_PATTERNS_LESSON,
                       help='Publica el capítulo 41, sus tarjetas y puntos asociados.')
    scope.add_argument('--bladder-patterns', dest='lesson', action='store_const', const=BLADDER_PATTERNS_LESSON,
                       help='Publica el capítulo 42, sus tarjetas, casos clínicos y puntos asociados.')
    scope.add_argument('--pathogenic-factors-patterns', dest='lesson', action='store_const', const=PATHOGENIC_FACTORS_PATTERNS_LESSON,
                       help='Publica el capítulo 43, sus tarjetas, caso clínico y puntos asociados.')
    scope.add_argument('--six-stages-patterns', dest='lesson', action='store_const', const=SIX_STAGES_PATTERNS_LESSON,
                       help='Publica el capítulo 44, sus tarjetas y puntos asociados.')
    scope.add_argument('--four-levels-patterns', dest='lesson', action='store_const', const=FOUR_LEVELS_PATTERNS_LESSON,
                       help='Publica el capítulo 45, sus tarjetas y puntos asociados.')
    scope.add_argument('--three-burners-patterns', dest='lesson', action='store_const', const=THREE_BURNERS_PATTERNS_LESSON,
                       help='Publica el capítulo 46, sus tarjetas y puntos asociados.')
    scope.add_argument('--twelve-channels-patterns', dest='lesson', action='store_const', const=TWELVE_CHANNELS_PATTERNS_LESSON,
                       help='Publica el capítulo 47, sus gráficos y tarjetas.')
    scope.add_argument('--eight-extraordinary-vessels-patterns', dest='lesson', action='store_const',
                       const=EIGHT_EXTRAORDINARY_VESSELS_LESSON, help='Publica el capítulo 48, sus gráficos y tarjetas.')
    scope.add_argument('--five-elements-patterns', dest='lesson', action='store_const', const=FIVE_ELEMENTS_PATTERNS_LESSON,
                       help='Publica el capítulo 49, sus gráficos y tarjetas.')
    scope.add_argument('--treatment-principles', dest='lesson', action='store_const', const=TREATMENT_PRINCIPLES_LESSON,
                       help='Publica el capítulo 69, sus diagramas y tarjetas.')
    scope.add_argument('--point-location-reference', dest='lesson', action='store_const',
                       const=POINT_LOCATION_REFERENCE,
                       help='Publica Puntos por patrón en el catálogo de Point Location.')
    parser.add_argument('--quiz-bank', type=Path, help='Banco de preguntas en formato Moodle XML. Requiere --library.')
    parser.add_argument('--matching-bank', type=Path, help='Banco de emparejamiento Moodle XML. Requiere --library.')
    parser.add_argument('--multiple-response-bank', type=Path, help='Banco de respuesta múltiple Moodle XML. Requiere --library.')
    parser.add_argument('--zang-fu-tips', type=Path, help='Fichas Zang Fu en formato JSON. Requiere --library.')
    parser.add_argument('--moodle', type=Path, default='/var/www/html/moodle')
    parser.add_argument('--guide', type=Path, default='/var/www/acupuncturetests-study-guide/current')
    parser.add_argument('--backups', type=Path, default='/var/backups/acupuncturetests')
    try:
        args = parser.parse_args()
        if (args.quiz_bank or args.matching_bank or args.multiple_response_bank or args.zang_fu_tips) and not args.library:
            parser.error('Los bancos de preguntas y las fichas Zang Fu requieren --library')
        install(args)
    except (OSError, ValueError, ET.ParseError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo publicar la actualización de Foundations. {error}') from error

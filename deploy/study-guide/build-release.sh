#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "${SCRIPT_DIR}/../.." && pwd)"
SOURCE_DIR="${REPO_ROOT}/study-guide"
OUTPUT_DIR="${1:?usage: build-release.sh OUTPUT_DIR RELEASE_ID}"
RELEASE_ID="${2:?usage: build-release.sh OUTPUT_DIR RELEASE_ID}"

if [[ ! "${RELEASE_ID}" =~ ^[0-9a-f]{40}$ ]]; then
    echo "Release ID must be a 40-character Git commit SHA." >&2
    exit 1
fi

if [[ ! -f "${SOURCE_DIR}/index.html" ]]; then
    echo "study-guide/index.html is missing." >&2
    exit 1
fi

if find "${SOURCE_DIR}" -type l -print -quit | grep -q .; then
    echo "Symlinks are not allowed in the Study Guide artifact." >&2
    exit 1
fi

if find "${SOURCE_DIR}" -type f \( -iname '*.php' -o -iname '*.phtml' -o -iname '*.phar' \) -print -quit | grep -q .; then
    echo "Executable PHP content is not allowed in the static Study Guide artifact." >&2
    exit 1
fi

if ! grep -q 'Acupuncture &amp; Point Location' "${SOURCE_DIR}/index.html"; then
    echo "The expected Study Guide heading was not found." >&2
    exit 1
fi

PRACTICE_DIR="${SOURCE_DIR}/comparisons"
for required in \
    guideline-herbs-by-origin.html \
    guideline-herbs-by-origin-es.html \
    guideline-herbs-by-origin.css \
    guideline-herbs-by-origin.js \
    cautions-contraindications.html \
    cautions-contraindications-es.html \
    safety-herb-specific-cautions.html \
    safety-herb-specific-cautions-es.html \
    safety-pregnancy.html \
    safety-pregnancy-es.html \
    chief-herbs-property.html \
    chief-herbs-property-es.html \
    chief-herbs-formula-map.html \
    chief-herbs-formula-map-es.html \
    formula-category-map.html \
    formula-category-map-es.html \
    formula-category-map.css \
    formula-category-map.js \
    formula-modifications.html \
    formula-modifications-es.html \
    formula-modifications-redirect.js \
    single-herb-practice.html \
    single-herb-practice-es.html \
    single-herb-practice-redirect.js \
    single-herb-quiz.js \
    single-herb-quiz.css \
    herbology-quiz-origin.js \
    herbology-quiz-origin.css \
    name-traps.html \
    name-traps-es.html \
    herb-families.html \
    herb-families-es.html \
    formula-name-traps.html \
    formula-name-traps-es.html \
    misleading-formula-names.html \
    misleading-formula-names-es.html \
    advanced-name-traps.html \
    advanced-name-traps-es.html \
    supplemental-herb-families.html \
    supplemental-herb-families-es.html \
    secondary-actions.html \
    secondary-actions-es.html \
    audio-reviews/formula-ingredients-en.mp3 \
    audio-reviews/formula-ingredients-es.mp3 \
    audio-reviews/formula-actions-en.mp3 \
    audio-reviews/formula-actions-es.mp3 \
    audio-reviews/single-herbs-practice-en.mp3 \
    audio-reviews/single-herbs-practice-es.mp3 \
    comparison-accordion.css \
    comparison-accordion.js \
    families-by-category.html \
    families-by-category-es.html \
    families-by-category.css \
    families-by-category-review-en.mp3 \
    families-by-category-review-es.mp3 \
    families-by-category-menu.js \
    maciocia-formula-practice.html \
    maciocia-formula-practice-es.html \
    maciocia-formula-review.html \
    maciocia-formula-review-es.html \
    miscellaneous-practice.html \
    miscellaneous-practice-es.html \
    miscellaneous-practice.js \
    study-guide-audio-review.css \
    study-guide-audio-review.js; do
    if [[ ! -s "${PRACTICE_DIR}/${required}" ]]; then
        echo "Herbology Study Guide artifact is missing: ${required}" >&2
        exit 1
    fi
done
python3 "${REPO_ROOT}/tools/add_study_guide_audio_players.py" --check

for required in \
    formula-practice.html \
    formula-practice-es.html \
    formula-practice.js \
    formula-practice-data.json \
    formula-practice-translations-es.json; do
    if [[ ! -f "${PRACTICE_DIR}/${required}" ]]; then
        echo "Formula practice artifact is missing: ${required}" >&2
        exit 1
    fi
done
node "${REPO_ROOT}/tools/validate_formula_practice.mjs" \
    "${PRACTICE_DIR}/formula-practice-data.json"
if ! grep -q 'formula-practice.html' "${PRACTICE_DIR}/formula-navigator.html"; then
    echo "Formula Navigator does not link to Formula Practice." >&2
    exit 1
fi

for required in \
    herb-comparison-bank.html \
    herb-comparison-bank-es.html \
    herb-comparison-bank.css \
    herb-comparison-bank.js \
    herb-comparison-bank-data.json \
    herb-comparison-bank-translations-es.json; do
    if [[ ! -f "${PRACTICE_DIR}/${required}" ]]; then
        echo "Herbal comparison bank artifact is missing: ${required}" >&2
        exit 1
    fi
done
node "${REPO_ROOT}/tools/validate_herb_comparison_bank.mjs" \
    "${PRACTICE_DIR}/herb-comparison-bank-data.json" \
    "${PRACTICE_DIR}/herb-comparison-bank-translations-es.json"
if ! grep -q 'herb-comparison-bank.html' "${PRACTICE_DIR}/index.html"; then
    echo "Single Herbs Comparisons does not link to the herbal comparison bank." >&2
    exit 1
fi

mkdir -p "${OUTPUT_DIR}"
ARTIFACT="${OUTPUT_DIR}/study-guide-${RELEASE_ID}.tar.gz"

STAGED_FOUNDATIONS="$(mktemp -d)"
trap 'rm -r -- "$STAGED_FOUNDATIONS"' EXIT
cp -a "${SOURCE_DIR}/foundations" "${STAGED_FOUNDATIONS}/foundations"
python3 "${REPO_ROOT}/tools/install_single_herbs_quiz_return.py" --prepare-foundations "${STAGED_FOUNDATIONS}"
mapfile -d '' BASE_ENTRIES < <(find "${SOURCE_DIR}" -mindepth 1 -maxdepth 1 ! -name foundations -printf './%f\0')
tar -czf "${ARTIFACT}" -C "${SOURCE_DIR}" "${BASE_ENTRIES[@]}" -C "${STAGED_FOUNDATIONS}" ./foundations
sha256sum "${ARTIFACT}" > "${ARTIFACT}.sha256"

echo "Built ${ARTIFACT}"
echo "Files: $(find "${SOURCE_DIR}" -type f | wc -l)"
echo "Size: $(du -h "${ARTIFACT}" | awk '{print $1}')"

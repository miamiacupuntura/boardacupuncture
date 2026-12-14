#!/usr/bin/env python3
"""Render a Foundations Quiz export as editable UTF-8 text."""
import argparse
import json
import string
from pathlib import Path

SECTIONS = {
    'single_choice': 'OPCIÓN MÚLTIPLE',
    'matching': 'EMPAREJAMIENTO',
    'multiple_response': 'RESPUESTA MÚLTIPLE',
}


def raw_questions(banks):
    """Read the grouped bank export produced by the basic server command."""
    for kind in SECTIONS:
        for group in banks.get(kind, ()):
            for number, (prompt, answers, key) in enumerate(group['questions'], 1):
                item = {'prompt': prompt}
                if kind == 'matching':
                    item.update(pairs=answers, feedback=key or '')
                else:
                    item.update(options=answers, correctOptionIndices=key if isinstance(key, list) else [key])
                yield {
                    'type': kind, 'sourceTopic': group['name'], 'sourceNumber': number,
                    'formattedEnglish': item,
                }


def choices(lines, options, letters, answer_label):
    lines.extend(f'{letter}. {option}' for letter, option in options)
    lines.extend(('', f'{answer_label}: {", ".join(letters)}'))


def question_text(number, entry):
    kind = entry['type']
    item = entry['formattedEnglish']
    reviewed = entry.get('reviewedVersion')
    label = f'Pregunta {number:04d}'
    if entry.get('sourceId'):
        label += f' · {entry["sourceId"]}'
    lines = [label, '']
    if reviewed:
        lines.append(reviewed['prompt'])
        lines.append('')
        choices(lines, [(option['label'], option['text']) for option in reviewed['options']],
                [reviewed['correctLabel']], 'Correct answer')
        lines.extend(('', 'Explanation:', reviewed['explanation'], '', 'Español', ''))
        spanish = reviewed['translations']['es']
        lines.extend((spanish['prompt'], ''))
        choices(lines, [(option['label'], option['text']) for option in spanish['options']],
                [reviewed['correctLabel']], 'Respuesta correcta')
        lines.extend(('', 'Explicación:', spanish['explanation']))
    else:
        if item.get('context'):
            lines.extend((item['context'], ''))
        lines.extend((item['prompt'], ''))
        if kind == 'matching':
            lines.append('Correspondencias correctas:')
            lines.extend(f'{index}. {left} → {right}' for index, (left, right) in enumerate(item['pairs'], 1))
        else:
            choices(lines, zip(string.ascii_uppercase, item['options']),
                    [string.ascii_uppercase[index] for index in item['correctOptionIndices']],
                    'Correct answer' if kind == 'single_choice' else 'Correct answers')
        if item.get('feedback'):
            lines.extend(('', 'Explanation:', item['feedback']))
        lines.extend(('', 'Feedback tipo mock bilingüe: pendiente.'))
    lines.extend(('', f'Fuente: Foundations Quiz · {entry["sourceTopic"]} · #{entry["sourceNumber"]}'))
    return '\n'.join(lines)


def render(export):
    entries = export.get('questions')
    if entries is None:
        entries = list(raw_questions(export['banks']))
    counts = {kind: sum(entry['type'] == kind for entry in entries) for kind in SECTIONS}
    if sum(counts.values()) != len(entries) or not entries:
        raise ValueError('El archivo no contiene un banco válido de Foundations Quiz.')
    bilingual = sum(bool(entry.get('reviewedVersion')) for entry in entries)
    lines = [
        'FOUNDATIONS QUIZ',
        f'{len(entries):,} preguntas · {bilingual} con feedback tipo mock bilingüe'.replace(',', '.'),
        '',
        'Las claves corresponden a las opciones mostradas. Conserva la letra correcta si editas el enunciado.',
    ]
    number = 0
    for kind, title in SECTIONS.items():
        lines.extend(('', '=' * 72, f'{title} ({counts[kind]})', '=' * 72))
        for entry in entries:
            if entry['type'] == kind:
                number += 1
                lines.extend(('', question_text(number, entry), '', '-' * 72))
    return '\n'.join(lines) + '\n', len(entries)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('json', type=Path, help='Exportación de Foundations Quiz')
    parser.add_argument('output', type=Path, help='Archivo de texto de salida')
    args = parser.parse_args()
    data = json.loads(args.json.read_text(encoding='utf-8-sig'))
    text, count = render(data)
    with args.output.open('x', encoding='utf-8-sig', newline='\n') as output:
        output.write(text)
    print(f'{count} preguntas · {args.output}')


if __name__ == '__main__':
    main()

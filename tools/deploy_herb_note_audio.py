#!/usr/bin/env python3
"""Publish the audio reviews for the Single Herbs Comparisons indexes and reader."""

import argparse
import hashlib
import json
import os
import re
import shutil
import tempfile
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.request import Request, urlopen


PAGES = {'index.html': ('en', 247), 'index-es.html': ('es', 148)}
PLAYER = ('herb-note-audio.css', 'herb-note-audio.js')
READER = ('continuous-reader.js', 'continuous-reader.html')
READER_VERSION = 'herb-prompts-answers-2'
ANSWERS = 'herb-prompt-answers.json'
CORRECTED_RECORDINGS = {
    "herb-prompts-bai-ji-vs-ce-bai-ye-en": "a17cf500c377a19cd54b586f1534d118074db8be7496fcf4f41422affbcc1335",
    "herb-prompts-chen-xiang-vs-rou-gui-en": "136dba450c66e365d460c84addee46c42721121f96a7e7b757bac2fed802be6c",
    "herb-prompts-chuan-xiong-vs-dan-shen-en": "7f6cdf4b879fcd62ba1feaafc39713befdf0bd53ddbb5c357af2b5c7c32c4114",
    "herb-prompts-chuan-xiong-vs-xiang-fu-en": "5d4e1bf4f38880cb01f8ae14557744b8c3232fa2431b1bfe1cc1edc3de155fb9",
    "herb-prompts-chuan-xiong-vs-ze-lan-en": "516b7abb0d79b639bd7ef930d3d9d084e5b0ddc57b3d84e3a6539a98e283a0bd",
    "herb-prompts-da-ji-vs-xiao-ji-en": "aa16c5bf9c2aa41258dc4bd5c213a4672f6960580ca448879edec2e959579ce4",
    "herb-prompts-da-ji-vs-xiao-ji-es": "b8a5acde57719c7e42294e3ceca988e9eff5f3e8dea0b556fc01946571205648",
    "herb-prompts-fu-ling-vs-zhi-ban-xia-en": "d150e9a9e59ce0928ffa20a1f2cf6f3aeb57f18ac949f27a94cad311c96f57af",
    "herb-prompts-gao-ben-vs-chuan-xiong-en": "f60e324c6b6860c6721bd8d71e9b48aaa825cd17d479b7be69ff71b882467c3a",
    "herb-prompts-ge-gen-vs-sheng-ma-vs-chai-hu-en": "971fd2ad7c45ec1135804fd4371daf9bcb2e4ecdd2e13ddfe4d800149d8ba296",
    "herb-prompts-guang-huo-xiang-vs-tu-huo-xiang-en": "09426d952207d008dd90873f7e98c316410e2cf14e53e0a71ebdf59b4aa72fae",
    "herb-prompts-han-fang-ji-vs-mu-tong-en": "f9841a3a40ab13a118dcbd353f54a95132faafa1f064b7317bad26599a305269",
    "herb-prompts-hu-jiao-vs-hua-jiao-en": "81ee83b6d2c9c77949745f1a0d101a1fdd3c89e8e3c45a2a44dce7e878095318",
    "herb-prompts-huai-jiao-vs-huai-mi-en": "f3695006537ccb96e20431379cb46c261050ca62ae7a41a72fda8129f9f608e8",
    "herb-prompts-huang-bai-vs-chun-pi-en": "95a48e4bb248edd02aaab23d8c628af89bd7869727de55c42c5d73c9d007d0f2",
    "herb-prompts-huo-ma-ren-vs-hei-zhi-ma-en": "18e0e87ab9bf050203c5c98027efedb01f52ed6aaad8757ebc63cfb1505465ec",
    "herb-prompts-jiang-huang-vs-yan-hu-suo-en": "c4fc0df9702c78c8d9289f15be32c6a08bc4576bf4b53ebb5ba6fd5f8d594df4",
    "herb-prompts-jiang-huang-vs-yan-hu-suo-es": "6e059c084941e34b956b12e9b512d6ed9e6a1dc5373d8f29cf5edf15f8073f10",
    "herb-prompts-mao-dong-qing-vs-dan-shen-en": "f5791fd3fc30f9ed2b24cdb3a1fadd96841f7e90c46b9855dc36f594248932b9",
    "herb-prompts-mo-han-lian-vs-ce-bai-ye-en": "75942bd362678728e1d202eef3f9ea9346d99e7e16aa1312cfa2a6f975a24e6a",
    "herb-prompts-mu-tong-vs-deng-xin-cao-en": "1166584f3df67220b1c43885938c74edb8656779ddb62020c8a85e748f134101",
    "herb-prompts-pao-jiang-vs-gan-jiang-vs-sheng-jiang-en": "1647c00076917125969731db38008375a3e995c122494aaa4048e5706cce299c",
    "herb-prompts-qing-hao-vs-chai-hu-en": "a2ade3c389c40ad9523d226b42272e69ed2dfc4a7817e6f96f7ca18455edf944",
    "herb-prompts-qing-pi-vs-chen-pi-en": "9bc0c0abf4bfcbfcf9313465d4a015ac42b07e207a1334d8252b819f3f9f9527",
    "herb-prompts-qing-pi-vs-chen-pi-es": "9eddf3d4559a5ce877eb067caf717fc3640040926d5c30a182f65595229b2eab",
    "herb-prompts-shi-liu-pi-vs-chun-pi-en": "e9bbe44bb7e5504b7779a931ab1f2c03ee62248f2285b2aff8e1a5b92d34c46d",
    "herb-prompts-wu-yao-vs-xiao-hui-xiang-en": "a2c38a52145cf4862fff8b38d3a079369b94b55b6c7774d7966325f6a22a0913",
    "herb-prompts-yu-jin-vs-jiang-huang-en": "eaa5b62662ea097ea43541c028ffa17904e6f7858b33697f51a9459ca4045774",
    "herb-prompts-yu-jin-vs-jiang-huang-es": "a72a1167325a371a469b8317c86c392da652fe53d053adbb3e927f16be2e4c52",
    "herb-prompts-yu-jin-vs-yan-hu-suo-en": "bb197ee972c6918b15002211153dc495ddccf5ecbfea2ade5efd0236e43bb535",
    "herb-prompts-yu-jin-vs-yan-hu-suo-es": "053d61dce166325083ac5379a0f6b5d3629a41725accdbe0ed0205f70ff0eeb2",
    "herb-prompts-zhi-ban-xia-vs-xuan-fu-hua-es": "b0330e76533aec0039d1ed6786ee7e998513a65dbec9d98ea1ea88648a2356f6",
    "herb-prompts-zi-su-zi-vs-zi-su-ye-vs-zi-su-geng-en": "4b008db83c2f2113f0151489b5dee4779492c6a41918b32c00ae4128e1e40c6b",
    "herb-prompts-zi-su-zi-vs-zi-su-ye-vs-zi-su-geng-es": "b832c9bc3e4014a48f412d99f535286753c6a2bb3bc05ba89abce6c167757504"
}


def reviews(page, html):
    language, expected = PAGES[page]
    chapters = re.findall(rb'data-chapter-url="([a-z0-9-]+)\.html"', html)
    spanish = language == 'es'
    if len(chapters) != expected or len(set(chapters)) != expected:
        raise ValueError(f'{page} debe contener {expected} fichas únicas.')
    if any(chapter.endswith(b'-es') != spanish for chapter in chapters):
        raise ValueError(f'{page} contiene fichas en otro idioma.')
    slugs = [(chapter[:-3] if spanish else chapter).decode('ascii') for chapter in chapters]
    return [f'audio-reviews/herb-note-{slug}-{language}.mp3' for slug in slugs]


def fetch(base, relative):
    url = f'{base.rstrip("/")}/{relative}'
    try:
        with urlopen(Request(url, headers={'Cache-Control': 'no-cache'}), timeout=45) as response:
            return response.read(2 * 1024 * 1024)
    except OSError as error:
        raise OSError(f'No se pudo descargar {url}. {error}') from error


def has_recording(path):
    if not path.is_file() or path.stat().st_size < 4000:
        return False
    with path.open('rb') as recording:
        return recording.read(3) == b'ID3'


def recording_is_current(destination, relative):
    path = destination / relative
    if not has_recording(path):
        return False
    digest = CORRECTED_RECORDINGS.get(path.stem)
    return digest is None or hashlib.sha256(path.read_bytes()).hexdigest() == digest


def publish(args):
    release = args.guide.resolve(strict=True)
    destination = release / 'comparisons'
    active_pages = {page: (destination / page).read_bytes() for page in PAGES}
    with tempfile.TemporaryDirectory(prefix='.audio-fichas-hierbas-', dir=destination) as temporary:
        stage = Path(temporary)
        (stage / 'audio-reviews').mkdir()
        media = []
        samples = []
        indexes_current = True
        prompt_media = []
        for page in PAGES:
            html = fetch(args.source_url, page)
            if b'data-herb-note-audio' not in html or b'herb-note-audio.js?v=1' not in html:
                raise ValueError(f'No se encontró el reproductor en {page}.')
            records = reviews(page, html)
            if set(records) != set(reviews(page, active_pages[page])):
                raise ValueError(f'Las fichas publicadas en {page} difieren de las de esta versión.')
            media.extend(records)
            samples.extend((records[0], records[len(records) // 2], records[-1]))
            prompts = [relative.replace('herb-note-', 'herb-prompts-', 1) for relative in records]
            prompt_media.extend(prompts)
            samples.extend(f'{relative}?v=2' for relative in (prompts[0], prompts[len(prompts) // 2], prompts[-1]))
            (stage / page).write_bytes(html)
            indexes_current = indexes_current and html == active_pages[page]

        if indexes_current:
            media = [relative for relative in media if not has_recording(destination / relative)]
        active_reader = destination / 'continuous-reader.html'
        active_html = active_reader.read_bytes() if active_reader.is_file() else b''
        existing_prompt_readers = (b'herb-prompts-audio-1', b'herb-prompts-answers-1', READER_VERSION.encode())
        if any(version in active_html for version in existing_prompt_readers):
            media.extend(relative for relative in prompt_media if not recording_is_current(destination, relative))
        else:
            media.extend(prompt_media)

        def download(relative):
            data = fetch(args.source_url, relative)
            if not data or (relative.endswith('.mp3') and (len(data) < 4000 or not data.startswith(b'ID3'))):
                raise ValueError(f'La descarga de {relative} está incompleta.')
            digest = CORRECTED_RECORDINGS.get(Path(relative).stem)
            if digest and hashlib.sha256(data).hexdigest() != digest:
                raise ValueError(f'La grabación de {relative} no coincide con la versión corregida.')
            (stage / relative).write_bytes(data)

        print(f'Descargando el reproductor, el lector y {len(media)} audios.', flush=True)
        with ThreadPoolExecutor(max_workers=8) as executor:
            list(executor.map(download, [*media, *PLAYER, ANSWERS, *READER]))

        answers = json.loads((stage / ANSWERS).read_bytes())
        expected_keys = {Path(relative).stem[len('herb-prompts-'):] for relative in prompt_media}
        if not isinstance(answers, dict) or answers.keys() != expected_keys:
            raise ValueError('Las respuestas escritas no coinciden con las fichas del lector.')

        script, reader = READER
        if (f'{script}?v={READER_VERSION}'.encode() not in (stage / reader).read_bytes() or
                ANSWERS.encode() not in (stage / script).read_bytes()):
            raise ValueError('El lector descargado no contiene el repaso de cada ficha.')

        if (args.guide.resolve(strict=True) != release or
                any((destination / page).read_bytes() != html for page, html in active_pages.items())):
            raise ValueError('La versión activa cambió durante la descarga.')

        files = [*media, *PLAYER, *PAGES, ANSWERS, *READER]
        changed = [relative for relative in files if not (destination / relative).is_file() or
                   (stage / relative).read_bytes() != (destination / relative).read_bytes()]
        if changed:
            args.backups.mkdir(parents=True, exist_ok=True)
            backup = Path(tempfile.mkdtemp(prefix='audio-fichas-hierbas-', dir=args.backups))
            for relative in changed:
                current = destination / relative
                if current.is_file():
                    saved = backup / relative
                    saved.parent.mkdir(parents=True, exist_ok=True)
                    shutil.copy2(current, saved)
            print(f'Respaldo en {backup}', flush=True)

            (destination / 'audio-reviews').mkdir(exist_ok=True)
            for relative in changed:
                staged = stage / relative
                staged.chmod(0o644)
                os.replace(staged, destination / relative)
        else:
            print('Los archivos ya estaban instalados.', flush=True)

    checks = [*PAGES, *(f'{asset}?v=1' for asset in PLAYER), reader, f'{script}?v={READER_VERSION}',
              f'{ANSWERS}?v=2', *samples,
              'audio-reviews/herb-prompts-yu-jin-vs-yan-hu-suo-es.mp3?v=2']
    for relative in checks:
        if fetch(args.public_url, relative) != (destination / relative.split('?')[0]).read_bytes():
            raise ValueError(f'El servidor devuelve otra versión de {relative}.')
    print('Publicado y verificado. Las respuestas escritas se pueden desplegar debajo del audio.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-url', required=True)
    parser.add_argument('--guide', type=Path, default='/var/www/acupuncturetests-study-guide/current')
    parser.add_argument('--backups', type=Path, default='/var/backups/acupuncturetests')
    parser.add_argument('--public-url', default='https://www.acupuncturetests.com/study-guide/comparisons')
    try:
        publish(parser.parse_args())
    except (ValueError, OSError) as error:
        raise SystemExit(f'No se pudo completar la publicación. {error}') from error

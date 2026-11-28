#!/usr/bin/env python3
"""Restore the verified pre-incident store, preserving the current bytes first."""
import datetime,fcntl,hashlib,json,os,tempfile
from pathlib import Path
SOURCE=Path('/var/backups/acupuncturetests/si-shen-wan-feedback-20261128-162346-0811e152/herbology-question-overrides.json')
TARGET=Path('/mnt/volume_nyc1_01/moodledata/board-domain-banks/herbology-question-overrides.json')

def validate(raw):
    d=json.loads(raw)
    for key,count in [('questions',687),('customQuestions',113),('publishedExams',7),('examProjects',6)]:
        if not isinstance(d.get(key),dict) or len(d[key])!=count:
            raise RuntimeError('El respaldo no coincide con el diagnóstico: '+key)
    for n in range(1,8):
        exam=d['publishedExams'].get('simulation_exam_'+str(n),{})
        qs=exam.get('questions',[])
        if exam.get('status')!='published' or len(qs)!=100 or len({q.get('questionId') for q in qs})!=100:
            raise RuntimeError('El respaldo no contiene una versión completa y distinta de Exam '+str(n))
    return d

def atomic(path,raw,st):
    fd,tmp=tempfile.mkstemp(dir=path.parent,prefix='.restore-herbology-')
    try:
        with os.fdopen(fd,'wb') as f:f.write(raw);f.flush();os.fsync(f.fileno())
        os.chmod(tmp,st.st_mode&0o777);os.chown(tmp,st.st_uid,st.st_gid)
        os.replace(tmp,path)
        directory=os.open(path.parent,os.O_DIRECTORY)
        try:os.fsync(directory)
        finally:os.close(directory)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)

def main():
    raw=SOURCE.read_bytes();data=validate(raw)
    with open(str(TARGET)+'.lock','a+') as lock:
        fcntl.flock(lock,fcntl.LOCK_EX)
        old=TARGET.read_bytes();st=TARGET.stat()
        if old==raw:
            print('OK: el almacén ya coincide con el respaldo completo.');return
        current=json.loads(old)
        # Avoid overwriting a store that someone has already recovered or edited substantially.
        if len(current.get('publishedExams',{}))>0 or len(current.get('customQuestions',{}))>0 or len(current.get('questions',{}))>2:
            raise RuntimeError('El almacén actual ya contiene datos adicionales; no se sobrescribió. Comparte esta salida.')
        folder=Path('/var/backups/acupuncturetests')/('restore-herbology-store-'+datetime.datetime.now(datetime.timezone.utc).strftime('%Y%m%d-%H%M%S-%f'))
        folder.mkdir(mode=0o700)
        copy=folder/'estado-antes-de-restaurar.json';copy.write_bytes(old);copy.chmod(0o600)
        (folder/'origen.txt').write_text(str(SOURCE)+'\nSHA256: '+hashlib.sha256(raw).hexdigest()+'\n')
        atomic(TARGET,raw,st)
        try:
            restored=TARGET.read_bytes();validate(restored)
            if restored!=raw:raise RuntimeError('La verificación de bytes no coincide.')
        except BaseException:
            atomic(TARGET,old,st);raise
        print('RESTAURADO Y VERIFICADO: 687 revisiones, 113 preguntas creadas, 7 exámenes publicados y 6 proyectos.')
        print('Exams 1–7: 100 preguntas por versión publicada. Se recuperó el estado del proyecto Exam 8 del respaldo.')
        print('No se modificaron intentos ni archivos de resultados de alumnos.')
        print('Las dos correcciones editoriales posteriores quedan pendientes; no se mezclaron con la restauración.')
        print('COPIA DEL ESTADO ANTERIOR:',folder)
        print('ORIGEN:',SOURCE)
if __name__=='__main__':main()

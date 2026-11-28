#!/usr/bin/env python3
import argparse,datetime,json,os,re,subprocess,tempfile
from pathlib import Path

def patch(s):
    marker='<!-- Folded exam reference sections v1 -->'
    if marker in s:return s
    pattern=r'<\?php\s*// Student exam audit cards v1\s*.*?\?>'
    audits=re.findall(pattern,s,re.S)
    if len(audits)!=2:raise RuntimeError('No se identificaron las dos auditorías; no se cambió nada.')
    s=re.sub(pattern,'',s,flags=re.S)
    inventory='<?php $renderstudentcontentinventory(); ?>'
    if s.count(inventory)!=2:raise RuntimeError('No se identificaron los dos inventarios; no se cambió nada.')
    s=s.replace(inventory,'')
    style='margin:16px 0;border:1px solid #bcd2df;border-radius:8px;padding:14px;background:#fff'
    def section(audit):
        return marker+f'''\n<details class="herb-board__folded-exam-reference" style="{style}">
<summary style="cursor:pointer;font-weight:700"><?php echo $ises ? 'Perfil y auditoría de cada examen' : 'Exam profiles and audit'; ?></summary>
{audit}
</details>
<details class="herb-board__folded-exam-reference" style="{style}">
<summary style="cursor:pointer;font-weight:700"><?php echo $ises ? 'Inventario de contenido de los exámenes' : 'Exam content inventory'; ?></summary>
{inventory}
</details>\n'''
    anchors=["                <?php if ($publishedextraguideline !== null):", "                <p class=\"herb-board__exam-minimum\"><?php echo $ises\n                    ? 'Los exámenes lineal y adaptativo tienen 100 preguntas; Clinical Cases contiene 63 casos.'"]
    for audit,anchor in zip(audits,anchors):
        if s.count(anchor)!=1:raise RuntimeError('No se identificó el final de las modalidades; no se cambió nada.')
        s=s.replace(anchor,section(audit)+anchor,1)
    return s

def main():
    ap=argparse.ArgumentParser();ap.add_argument('--moodle-root',default='/var/www/html/moodle');ap.add_argument('--backup-root',default='/var/backups/acupuncturetests');a=ap.parse_args()
    target=Path(a.moodle_root)/'blocks/menu/herbology-board.php';old=target.read_bytes();new=patch(old.decode()).encode()
    if new==old:print('OK: bloques ya colocados debajo y plegados.');return
    with tempfile.TemporaryDirectory() as td:
        stage=Path(td)/'page.php';stage.write_bytes(new);subprocess.run(['php','-l',str(stage)],check=True)
    backup=Path(a.backup_root)/('folded-exam-sections-'+datetime.datetime.now(datetime.timezone.utc).strftime('%Y%m%d-%H%M%S-%f'));backup.mkdir(parents=True)
    (backup/'herbology-board.php').write_bytes(old)
    if target.read_bytes()!=old:raise RuntimeError('La página cambió durante la preparación; no se instaló nada.')
    st=target.stat();fd,tmp=tempfile.mkstemp(dir=target.parent,prefix='.folded-')
    try:
        with os.fdopen(fd,'wb') as f:f.write(new);f.flush();os.fsync(f.fileno())
        os.chmod(tmp,st.st_mode&0o777);os.chown(tmp,st.st_uid,st.st_gid);os.replace(tmp,target)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
    print('OK: auditorías e inventarios debajo de las modalidades, plegados inicialmente, EN/ES.')
    print('RESPALDO:',backup)
if __name__=='__main__':main()

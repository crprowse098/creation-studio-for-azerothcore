# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import pathlib, subprocess, unittest, json
class FactionTest(unittest.TestCase):
    def test_masks_and_colors(self):
        if not __import__('shutil').which('php'): self.skipTest('PHP CLI unavailable')
        s=(pathlib.Path(__file__).resolve().parents[1]/'source/public/index.php').read_text()
        php=s.split("$row['alignment']='unknown';",1)[1].split('}unset($row);',1)[0]
        php="$row['alignment']='unknown';"+php
        cases=[[3,2,12],[2,2,4],[8,0,1],[4,4,2],[0,1,0],None,[0,0,6]]
        code='$cases=json_decode(\''+json.dumps(cases)+'\',true);foreach($cases as $f){$row=[];'+php+'echo json_encode($row)."\\n";}'
        rows=[json.loads(x) for x in subprocess.check_output(['php','-r',code],text=True).splitlines()]
        self.assertEqual([r['hostility'] for r in rows],['horde','horde','both','alliance','none','unknown','both'])
        js='hostile='+s.split("hostile=x.hostility",1)[1].split('let relation=',1)[0]
        js='hostile=x.hostility'+js[len('hostile='):]
        code='const rows='+json.dumps(rows)+';for(const x of rows){for(const ready of [true,false]){let '+js+'console.log(color);}}'
        colors=subprocess.check_output(['node','-e',code],text=True).splitlines()
        self.assertEqual(colors,['#4ade80','#facc15']*2+['#f87171']*2+['#4ade80','#facc15']*2+['#94a3b8']*2+['#f87171']*2)

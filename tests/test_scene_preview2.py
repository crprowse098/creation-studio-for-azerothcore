"""Preview 2: published revisions and realm phase provisioning."""
from pathlib import Path
import shutil, subprocess, tempfile, struct, unittest
import release, maintenance
ROOT=Path(__file__).resolve().parents[1]
PHP=shutil.which("php")
class PreviewTwo(unittest.TestCase):
    def test_version_and_ui_contract(self):
        self.assertEqual(release.VERSION,'3.3.1')
        self.assertIn('3.3.0-preview1',release.SCENE_VERSIONS)
        self.assertIn('3.3.0-preview2',release.SCENE_VERSIONS)
        index=(ROOT/'source/public/index.php').read_text()
        scene=(ROOT/'source/public/quest-scene.php').read_text()
        placement=(ROOT/'source/public/placement.php').read_text()
        encounter=(ROOT/'source/public/encounters.php').read_text()
        self.assertLess(index.index("require __DIR__.'/creature-discovery.php';"),index.index("try{if($_SERVER['REQUEST_METHOD']==='POST')"))
        for needle in ('csSceneStageQuestRevision($id,$live,$d)','csScenePublishRevision($id,$old,$pending)','scene_move','scene_story_save'):
            self.assertIn(needle,index)
        self.assertIn('completion_radius',scene)
        self.assertIn('Your entered timeline is retained below',scene)
        self.assertIn('save relocation',placement.lower())
        self.assertIn('csPhaseSeedRecipe()',encounter)
        self.assertIn('no rows changed',scene)
        self.assertIn('Preview 1 cannot safely manage scene revisions', (ROOT/'maintenance.py').read_text())
    @unittest.skipUnless(PHP,'PHP CLI unavailable')
    def test_published_revision(self):
        p=subprocess.run([PHP,str(ROOT/'tests/fixtures/scene_revision.php')],cwd=ROOT,capture_output=True,text=True)
        self.assertEqual(p.returncode,0,p.stderr+p.stdout)
        self.assertEqual(p.stdout,'ok')
    @unittest.skipUnless(PHP,'PHP CLI unavailable')
    def test_dbc_seed_inventory(self):
        with tempfile.TemporaryDirectory() as tmp:
            dir=Path(tmp)
            def dbc(name,rows):
                n=len(rows[0]); (dir/name).write_bytes(struct.pack('<4sIIII',b'WDBC',len(rows),n,n*4,1)+b''.join(struct.pack('<'+'I'*n,*r) for r in rows)+b'\0')
            spell=[0]*234;spell[0]=1;spell[95]=261;spell[110]=1<<18;dbc('Spell.dbc',[spell])
            dbc('SpellDuration.dbc',[[21,0xFFFFFFFF,0,0]])
            dbc('SpellCastTimes.dbc',[[1,0,0,0]])
            dbc('SpellRange.dbc',[[1,0,0,0,0]])
            code=r"""
function q($sql,$args=[]){throw new Exception('Unexpected DB query');}
require 'source/public/encounters.php';
if(csPhaseInventory($argv[1])!==(1<<18))throw new Exception('DBC bit scan');
$s=csPhaseSeedRecipe();if(!csPhaseSeedMatches($s)||$s['Attributes']!==448||$s['ImplicitTargetA_1']!==1)throw new Exception('Seed recipe mismatch');
$s['Effect_2']=6;if(csPhaseSeedMatches($s))throw new Exception('Unexpected additional effect accepted');
echo 'ok';
"""
            result=subprocess.run([PHP,'-r',code,tmp],cwd=ROOT,text=True,capture_output=True)
            self.assertEqual(result.returncode,0,result.stderr)
            self.assertEqual(result.stdout,'ok')
            result=subprocess.run([PHP,str(ROOT/'tests/fixtures/phase_seed.php'),tmp],cwd=ROOT,text=True,capture_output=True)
            self.assertEqual(result.returncode,0,result.stderr+result.stdout)
            self.assertEqual(result.stdout,'ok')
            spell[0]=110000;dbc('Spell.dbc',[spell])
            result=subprocess.run([PHP,'-r',code,tmp],cwd=ROOT,text=True,capture_output=True)
            self.assertNotEqual(result.returncode,0)
            self.assertIn('reserved',result.stderr+result.stdout)
if __name__=='__main__':unittest.main()

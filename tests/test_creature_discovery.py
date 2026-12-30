"""Discovery regressions; synthetic DBC data only (no game assets needed)."""
from pathlib import Path
import json
import shutil
import struct
import subprocess
import tempfile
import unittest
import maintenance
import publishing
import release

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'
MODULE=PUBLIC/'creature-discovery.php'
PHP=shutil.which('php')

class Discovery(unittest.TestCase):
    def test_navigation_and_handoff(self):
        index=(PUBLIC/'index.php').read_text()
        wb=(PUBLIC/'worldboss.php').read_text()
        module=MODULE.read_text()
        self.assertIn("require __DIR__.'/creature-discovery.php';",index)
        # Creature creation and scene saving both call discovery helpers in POST dispatch.
        discovery_include="require __DIR__.'/creature-discovery.php';"
        self.assertEqual(index.count(discovery_include),1)
        self.assertLess(index.index(discovery_include),index.index("try{if($_SERVER['REQUEST_METHOD']==='POST')"))
        self.assertIn("'Reference Browser',\n        in_array($view,['browser','spawnexplorer','discovery'],true)",index)
        self.assertIn("elseif($view==='discovery'): cdView();",index)
        self.assertIn('empty($_SESSION[\'admin\'])',module)
        self.assertIn('href="?view=bosses&amp;appearance=',module)
        self.assertIn('href="?view=worldboss&amp;new=1&amp;appearance=',module)
        self.assertIn('href="?view=bosses&amp;discovery_display=',module)
        self.assertIn('cdSingleModel($discoveryDisplay)',index)
        self.assertIn('cdValidatedDisplay($display);',module)
        self.assertIn("'Probability'=>1",module)
        self.assertIn("if(!$edit&&!isset($_GET['duplicate'])&&ctype_digit($term)",wb)
        self.assertIn("if($publish&&($_POST['offline']??'')!=='1')throw new Exception('Stop worldserver before publishing a creature.');",index)
        self.assertNotRegex(module,r"q\(['\"]\s*(INSERT|UPDATE|DELETE|ALTER|DROP|CREATE)\b")
        self.assertIn("TABLE_SCHEMA='acore_world'",module)
        self.assertIn("s.spawnType=0 AND s.entry=t.entry",module)

    def test_upgrade_and_rollback(self):
        for versions in (release.AI_VERSIONS,release.WRITE_VERSIONS,release.LOOT_VERSIONS,release.ITEM_VERSIONS,maintenance.ROLLBACK_VERSIONS):
            self.assertIn('3.1.0',versions)
            self.assertIn('3.2.0-preview1',versions)
            self.assertIn(release.VERSION,versions)
        meta={'world':'sargon_acore_world','database':'sargon_acore_creationstudio','version':'3.1.0','loot_revision':1,'ai_revision':2}
        self.assertEqual(publishing.expected(dict(meta,version=release.VERSION))-publishing.expected(meta),{f'GRANT INSERT, UPDATE, DELETE ON `sargon_acore_world`.`{t}`'+publishing.SUFFIX for t in ('conditions',)+publishing.OBJECT_TABLES+publishing.POI_TABLES+publishing.NPC_SERVICE_TABLES})
        with tempfile.TemporaryDirectory() as tmp:
            old=Path(tmp)
            self.assertTrue(set(maintenance.DISCOVERY_PUBLIC_FILES).isdisjoint(dict(maintenance.backup_public_sources(old,'3.1.0'))))
            self.assertTrue(set(maintenance.DISCOVERY_PUBLIC_FILES).issubset(dict(maintenance.backup_public_sources(old,release.VERSION))))
            self.assertTrue(set(maintenance.DISCOVERY_PUBLIC_FILES).issubset(dict(maintenance.backup_public_sources(old,'3.2.0-preview1'))))

    @unittest.skipUnless(PHP,'PHP CLI unavailable')
    def test_schema_selection_and_dbc(self):
        def dbc(path,rows,strings):
            fields=len(rows[0])
            path.write_bytes(b'WDBC'+struct.pack('<4I',len(rows),fields,fields*4,len(strings))+b''.join(struct.pack('<'+'I'*fields,*r) for r in rows)+strings)
        with tempfile.TemporaryDirectory() as tmp:
            root=Path(tmp)
            dbc(root/'CreatureModelData.dbc',[[77,0,1]],b'\0Creature\\Example\\Example.m2\0')
            dbc(root/'CreatureDisplayInfo.dbc',[[123,77,0,0,0,0,1,0,0],[124,77,0,5,0,0,0,0,0]],b'\0ExampleSkin\0')
            php=r'''
function q($sql,$args=[]){throw new Exception('Unexpected query');}
require $argv[1];
$rows=cdCatalog($argv[2]);
if($rows[123]['path']!=='Creature\\Example\\Example.m2'||$rows[123]['skins']!==['ExampleSkin']||$rows[124]['extra']!==5)throw new Exception('Bad catalog');
$old=['creature'=>['id1'=>true,'id2'=>true,'id3'=>true]];
$new=['creature'=>['id'=>true],'creature_multispawn'=>['entry'=>true]];
$weighted=['creature'=>['id'=>true],'spawn_entry'=>['entry'=>true,'spawntype'=>true],'spawn_group_entry'=>['entry'=>true,'spawntype'=>true]];
if(count(cdSpawnSources($old))!==3||count(cdSpawnSources($new))!==2||substr_count(cdSpawnWhere($weighted),'s.spawnType=0')!==2)throw new Exception('Bad spawn lookup');
if(cdInt(['123'])!==0||cdInt('-1')!==0||cdInt('123')!==123)throw new Exception('Bad ID validation');
try{cdSpawnWhere(['creature'=>['guid'=>true]]);throw new Exception('Unsupported schema accepted');}catch(RuntimeException $expected){}
file_put_contents($argv[2].'/CreatureDisplayInfo.dbc','WDBC');
try{cdCatalog($argv[2]);throw new Exception('Malformed DBC accepted');}catch(RuntimeException $expected){}
echo 'ok';
'''
            result=subprocess.run([PHP,'-r',php,str(MODULE),tmp],check=True,capture_output=True,text=True)
            self.assertEqual(result.stdout,'ok')

    @unittest.skipUnless(PHP,'PHP CLI unavailable')
    def test_php_lint(self):
        for name in ('index.php','worldboss.php','creature-discovery.php'):
            subprocess.run([PHP,'-l',str(PUBLIC/name)],check=True,capture_output=True)

if __name__=='__main__': unittest.main()

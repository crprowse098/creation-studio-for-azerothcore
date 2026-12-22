"""Preview 4.1: browser refresh transaction and read-only template equipment."""
import json, shutil, subprocess, tempfile, unittest
from pathlib import Path
import release, publishing, viewer_refresh
ROOT=Path(__file__).resolve().parents[1]
PHP=shutil.which('php')

class HumanoidPreview(unittest.TestCase):
    def test_grants_preserved(self):
        meta=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.3.0-preview4',ai_revision=2)
        self.assertIn(meta['version'],release.SUPPORTED_VERSIONS)
        self.assertEqual(publishing.expected(meta),publishing.expected(dict(meta,version=release.VERSION)))
    
    def test_bundle_integrity_staging_and_backup_restore(self):
        base=ROOT/'source'
        self.assertTrue((viewer_refresh.validate_bundle(base)/'index.html').is_file())
        with tempfile.TemporaryDirectory() as t:
            root=Path(t); stage=root/'stage'; saved=root/'saved'; stage.mkdir(); saved.mkdir()
            for p in (stage,saved):
                for name in ('viewer','item-viewer'):
                    (p/name).mkdir(); (p/name/'index.html').write_text('previous '+name)
            viewer_refresh.install_bundle(base,stage)
            self.assertEqual((stage/'viewer'/'index.html').read_bytes(),(base/'viewer-preview-dist'/'index.html').read_bytes())
            self.assertEqual((stage/'item-viewer'/'index.html').read_text(),'previous item-viewer')
            viewer_refresh.restore_bundles(saved,stage)
            self.assertEqual((stage/'viewer'/'index.html').read_text(),'previous viewer')
            broken=root/'broken'; broken.mkdir()
            shutil.copytree(base/'viewer-preview-dist',broken/'viewer-preview-dist')
            shutil.copy2(base/'viewer-preview-manifest.json',broken/'viewer-preview-manifest.json')
            (broken/'viewer-preview-dist'/'index.html').write_text('modified')
            with self.assertRaisesRegex(ValueError,'integrity'):
                viewer_refresh.install_bundle(broken,stage)
            self.assertEqual((stage/'viewer'/'index.html').read_text(),'previous viewer')
            self.assertIn('viewer_refresh.install_bundle(s.BASE,stage)',(ROOT/'maintenance.py').read_text())

    @unittest.skipUnless(PHP,'PHP CLI unavailable')
    def test_read_only_equipment_lookup_and_pair_validation(self):
        code=r'''
class Result{
 function __construct(public $row){}
 function fetch($mode=null){return $this->row;}
 function fetchColumn(){return $this->row;}
}
$queries=[];$valid=true;
function q($sql,$args=[]){
 global $queries,$valid;
 if(!str_starts_with($sql,'SELECT'))throw new Exception('unexpected write');
 $queries[]=[$sql,$args];
 if(str_contains($sql,'creature_template_model'))return new Result($valid?1:false);
 if(str_contains($sql,'creature_equip_template'))return new Result(['ID'=>1,'ItemID1'=>101,'ItemID2'=>102,'ItemID3'=>0]);
 if(str_contains($sql,'item_template'))return new Result(['entry'=>$args[0],'displayid'=>$args[0]+1000,'InventoryType'=>13]);
 throw new Exception('Unexpected query');
}
require 'source/public/reference.php';
$r=refCreatureEquipment(103,2073);
if($r['setId']!==1||count($r['items'])!==2||$r['items'][0]['slot']!==15||$r['items'][1]['slot']!==16||$r['items'][0]['displayId']!==1101)throw new Exception('incorrect items');
if(count($queries)!==4)throw new Exception('wrong query count');
$valid=false;$queries=[];
$r=refCreatureEquipment(103,9999);
if($r!==['setId'=>null,'items'=>[]]||count($queries)!==1)throw new Exception('invalid pair did not stop lookup');
echo 'ok';
'''
        r=subprocess.run([PHP,'-r',code],cwd=ROOT,capture_output=True,text=True)
        self.assertEqual(r.returncode,0,r.stderr+r.stdout)
        self.assertEqual(r.stdout,'ok')

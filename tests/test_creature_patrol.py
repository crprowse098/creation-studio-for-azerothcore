"""Per-spawn patrol geometry, publication, portability, and downgrade guards."""
import unittest, pathlib, subprocess, shutil
from unittest.mock import patch
ROOT=pathlib.Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'

class CreaturePatrolTests(unittest.TestCase):
    def test_integrated_actions(self):
        p=(PUBLIC/'placement.php').read_text()
        i=(PUBLIC/'index.php').read_text()
        b=(PUBLIC/'worldboss-movement.php').read_text()
        k=(PUBLIC/'quest-packages.php').read_text()
        self.assertIn('Movement &amp; Patrol',p)
        self.assertIn("if($p['quest'])throw new Exception('Quest actors use Scene Director",p)
        self.assertIn("$p['_pending_movement']=$m",p)
        self.assertIn("wbPatrolApply($guid,$p,$old,false,true)",p)
        self.assertIn("wbPatrolApply($g,$p,$p,true,true)",p)
        self.assertIn('ps_movement_publish',i)
        self.assertIn('wbPatrolVerify((int)$row[\'guid\'],$p,true)',k)
        self.assertIn("wbPatrolApply($guid,$p,[],false,true)",k)
        self.assertIn("creation-studio-creature/3",k)
        self.assertIn("unset($m['path_id'],$m['addon_hash'])",b)
        for f in ('standalone.py','maintenance.py'):
            self.assertIn('creature_patrol_smoke.php',(ROOT/f).read_text())

    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_js_geometry(self):
        code=r"""
const assert=require('node:assert/strict'),p=require('./source/public/worldboss-patrol.js');
const a={x:-9000,y:100},z={x1:-8900,x2:-9100,y1:200,y2:0};
const circle=p.generate('circle',a,20,0,3),back=p.generate('back',a,20,90,4);
assert.equal(circle.length,8);assert.equal(back.length,2);
for(const pt of [...circle,...back]){
 assert(p.fit(pt,a,20,z));const w=p.world(p.uv(pt,z),z);
 assert(Math.abs(w.x-pt.x)<1e-7&&Math.abs(w.y-pt.y)<1e-7);
}
assert.equal(p.route('circle',a,circle).length,9);
assert(!p.route('circle',a,circle).some(q=>p.distance(a,q)<1));
assert.equal(p.route('back',a,back).length,3);
assert.equal(p.route('return',a,circle.slice(0,2)).length,5);
assert.equal(p.route('custom',a,[circle[0]])[0],a);
assert(!p.fit({x:a.x+21,y:a.y},a,20,z));
assert(!p.fit({x:-9200,y:100},a,500,z));
assert.deepEqual(p.route('random',a,circle),[]);
"""
        subprocess.run(['node','-e',code],cwd=ROOT,check=True)
        subprocess.run(['node','--check',str(PUBLIC/'worldboss-patrol.js')],check=True)

    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_compiler(self):
        for f in ('placement.php','index.php','worldboss-movement.php','worldboss.php','quest-packages.php'):
            subprocess.run(['php','-l',str(PUBLIC/f)],check=True)
        subprocess.run(['php',str(ROOT/'tests/fixtures/creature_patrol_smoke.php')],check=True)

    def test_rollback(self):
        import studio_schema
        meta=dict(database='acore_creationstudio',world='acore_world',characters='acore_characters',auth='acore_auth')
        with patch.object(studio_schema.rd,'sql',return_value='1'):
            studio_schema.verify_rollback_public_patrols(meta,PUBLIC)
            with self.assertRaisesRegex(ValueError,'patrol'):
                studio_schema.verify_rollback_public_patrols(meta,ROOT/'missing')
        with patch.object(studio_schema.rd,'sql',return_value='0'):
            studio_schema.verify_rollback_public_patrols(meta,ROOT/'missing')

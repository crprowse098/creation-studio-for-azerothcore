"""Exact GPS movement: local route geometry, UI workflow and compatibility."""
import pathlib, shutil, subprocess, tempfile, unittest
from unittest.mock import patch
ROOT = pathlib.Path(__file__).resolve().parents[1]
PUBLIC = ROOT / 'source/public'

class GpsPatrolTests(unittest.TestCase):
    @unittest.skipUnless(shutil.which('node'), 'Node unavailable')
    def test_scouted_waypoints(self):
        subprocess.run(['node','-e',r"""
const assert=require('node:assert/strict');
const g=require('./source/public/worldboss-patrol.js');
const p=require('./source/public/gps-patrol.js');
const a={map:1,zone:440,area:440,x:-10500,y:-3600,z:25,orientation:1};
const suggestions=p.generateSuggestions('circle',a,30,0,2,g);
assert.equal(suggestions.length,8);
assert(suggestions.every(x=>x.z===null&&x.map===1&&x.zone===440&&x.wait===2));
assert.match(p.routeIssue('circle',suggestions,a,30,g),/Waypoint 1/);
const reviewed=suggestions.map((x,i)=>({...x,z:25+i/4,orientation:i/2}));
assert.equal(p.routeIssue('circle',reviewed,a,30,g),'');
const back=p.generateSuggestions('back',a,15,90,1,g).map(x=>({...x,z:26,orientation:1}));
assert.equal(p.routeIssue('back',back,a,15,g),'');
assert.match(p.routeIssue('back',[back[0],back[0]],a,15,g),/0.25/);
assert.match(p.routeIssue('back',back,a,10,g),/radius/);
assert.match(p.pointIssue({...reviewed[0],zone:14},a,30),/map and zone/);
assert.match(p.pointIssue({...reviewed[0],orientation:7},a,30),/range/);
assert.match(p.pointIssue({...reviewed[0],wait:1.2},a,30),/map and zone/);
assert.equal(p.routeIssue('stationary',[],a,50,g),'');
assert.equal(p.routeIssue('random',[],a,50,g),'');
assert.match(p.routeIssue('custom',[{...a,wait:0}],a,50,g),/0.25/);
require('./source/public/gps-placement.js');
assert.deepEqual(globalThis.CSGpsPlacement.parseGps('Map: 1 Zone: 440 Area: 440 X: -10500 Y: -3600 Z: 25 Orientation: 1'),a);
"""],cwd=ROOT,check=True)
        subprocess.run(['node','--check',str(PUBLIC/'gps-patrol.js')],check=True)

    def test_integration(self):
        movement=(PUBLIC/'worldboss-movement.php').read_text()
        placement=(PUBLIC/'placement.php').read_text()
        packages=(PUBLIC/'quest-packages.php').read_text()
        portals=(PUBLIC/'portal-studio.php').read_text()
        self.assertIn('wbGpsMovementView($p)',movement)
        self.assertIn('gps_patrol_confirm',movement)
        self.assertIn('gps-patrol.js',movement)
        self.assertIn('wbGpsMovement($m,$p);return;',placement)
        self.assertIn('Movement draft awaiting publication.',placement)
        self.assertIn("csNpcStationary($entry)",placement)
        self.assertIn('creation-studio-creature/8',packages)
        self.assertIn('creation-studio-quest/8',packages)
        self.assertIn('cpQuestTitle($quest,true)',portals)
        self.assertIn('cpDependencies($r);',portals)
        self.assertIn("cpDependencies($r,true)",portals)

    def test_rollback_guard(self):
        import studio_schema
        meta=dict(database='acore_creationstudio',world='acore_world',characters='acore_characters',auth='acore_auth')
        with tempfile.TemporaryDirectory() as d:
            p=pathlib.Path(d)
            (p/'worldboss-movement.php').write_text('const CS_PUBLIC_PATROL_FEATURE=1;')
            with patch.object(studio_schema.rd,'sql',return_value='0'):
                studio_schema.verify_rollback_public_patrols(meta,p)
            for counts in [('1','0'),('0','1')]:
                with patch.object(studio_schema.rd,'sql',side_effect=counts):
                    with self.assertRaisesRegex(ValueError,'Exact GPS patrols'):
                        studio_schema.verify_rollback_public_patrols(meta,p)

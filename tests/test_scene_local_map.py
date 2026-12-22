"""Yard-scale map, frontend geometry, and application-only upgrade contracts."""
import shutil, subprocess, unittest
from pathlib import Path
import release, publishing, maintenance
ROOT=Path(__file__).resolve().parents[1]

class SceneLocalMap(unittest.TestCase):
    def test_upgrade_preserves_grants_and_mounted_schema(self):
        self.assertEqual(release.VERSION,'3.3.1')
        self.assertIn('3.3.0',release.LOCAL_SCENE_MAP_VERSIONS)
        self.assertIn('3.3.0',maintenance.ROLLBACK_VERSIONS)
        self.assertIn('3.3.0-preview4.2',release.MOUNTED_SCENE_VERSIONS)
        self.assertIn('3.3.0-preview4.3',release.LOCAL_SCENE_MAP_VERSIONS)
        self.assertIn('3.3.0-preview4.3',release.SUPPORTED_VERSIONS)
        old=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.3.0-preview4.2',ai_revision=2,loot_revision=1)
        self.assertEqual(publishing.expected(old),publishing.expected(dict(old,version=release.VERSION)))
        public=ROOT/'source/public'
        self.assertNotIn('scene-local-map.js',dict(maintenance.backup_public_sources(public,old['version'])))
        self.assertIn('scene-local-map.js',dict(maintenance.backup_public_sources(public,'3.3.0-preview4.3')))
        self.assertIn('scene-local-map.js',dict(maintenance.backup_public_sources(public,release.VERSION)))
        self.assertEqual(publishing.expected(dict(old,version='3.3.0-preview4.3')),publishing.expected(dict(old,version=release.VERSION)))
        self.assertEqual(publishing.expected(dict(old,version='3.3.0')),publishing.expected(dict(old,version=release.VERSION)))
    def test_wiring_and_terrain_authority(self):
        scene=(ROOT/'source/public/quest-scene.php').read_text()
        placement=(ROOT/'source/public/placement.php').read_text()
        editor=(ROOT/'source/public/quest-scene.js').read_text()
        self.assertIn('id="scene-local-map"',scene)
        self.assertLess(scene.index('src="scene-local-map.js'),scene.index('src="quest-scene.js'))
        self.assertIn('csSceneAdvancedPostedPoint',scene)
        self.assertIn('csSceneAdvancedVerify($d[\'_scene\'],$actors)',scene)
        self.assertIn('csSceneView($quest,$rows,$scene,$published,$m)',placement)
        self.assertIn('place(...uv(p));widget.notice',placement)
        self.assertIn('id="ps-local-map"',placement)
        self.assertIn("kind==='depart_pair'?'ride_pair'",editor)
        self.assertIn('currentDelay+extra+20*(legs+extra)+15<=240',editor)
    @unittest.skipUnless(shutil.which('node'),'Node CLI unavailable')
    def test_geometry(self):
        result=subprocess.run(['node',str(ROOT/'tests/fixtures/scene_local_map_geometry.js')],cwd=ROOT,capture_output=True,text=True)
        self.assertEqual(result.returncode,0,result.stdout+result.stderr)

    @unittest.skipUnless(shutil.which('node'),'Node CLI unavailable')
    def test_compact_timeline_state(self):
        result=subprocess.run(['node',str(ROOT/'tests/fixtures/scene_timeline_state.js')],cwd=ROOT,capture_output=True,text=True)
        self.assertEqual(result.returncode,0,result.stdout+result.stderr)

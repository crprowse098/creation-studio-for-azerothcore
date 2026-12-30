"""Preview 7.2 portal editor, package compatibility and staging regression."""
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest
import maintenance as m

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'

class PortalPlacement(unittest.TestCase):
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_editor_state(self):
        subprocess.run(['node',str(ROOT/'tests/fixtures/portal_placement_state.js')],check=True)
    def test_endpoint_controls_and_server_validation(self):
        p=(PUBLIC/'portal-studio.php').read_text()
        for marker in ("cpLocationEditor('from'","cpLocationEditor('to'","cpLocationEditor('arrival_to'",
                       "cpLocationEditor('arrival_from'","data-cp-zone-search","data-cp-canvas",
                       "CS_PORTAL_FORMAT_ARRIVALS='creation-studio-portal/2'",
                       "cpPostedPoint('from_')","cpPostedPoint('to_')","psPoint($p['zone']",
                       "cpDistance($p,$map)>.01","cpDistance($a,$anchor)>50",
                       "cpIsland($a)","return array_intersect_key(csNpcGpsSaved"):
            self.assertIn(marker,p)
        self.assertNotIn("INSERT INTO acore_world",p[:p.index('function cpAction')].split('function cpPostedPoint')[1])
    def test_preview71_legacy_backup_css_not_required(self):
        with tempfile.TemporaryDirectory() as t:
            public=Path(t)/'public'
            shutil.copytree(PUBLIC,public)
            (public/'portal-studio.css').unlink()
            php=public/'portal-studio.php'
            current=php.read_text()
            php.write_text(current.replace('portal-studio.css','legacy-style.css'))
            self.assertNotIn('portal-studio.css',dict(m.backup_public_sources(public,m.i.VERSION)))
            php.write_text(current)
            self.assertIn('portal-studio.css',dict(m.backup_public_sources(public,m.i.VERSION)))
    def test_block_application_only_rollback_to_older_portal_code(self):
        with tempfile.TemporaryDirectory() as t:
            old=Path(t)/'portal-studio.php'
            old.write_text("const CS_PORTAL_FORMAT='creation-studio-portal/1';")
            with self.assertRaisesRegex(ValueError,'custom arrival locations'):
                m.verify_portal_arrival_rollback(PUBLIC/'portal-studio.php',old)
            m.verify_portal_arrival_rollback(PUBLIC/'portal-studio.php',PUBLIC/'portal-studio.php')
            m.verify_portal_arrival_rollback(old,PUBLIC/'portal-studio.php')
    def test_repair_and_fresh_install_use_php_preflight(self):
        for name in ('standalone.py','maintenance.py'):
            self.assertIn('portal_precision_smoke.php',(ROOT/name).read_text())

if __name__=='__main__':
    unittest.main()

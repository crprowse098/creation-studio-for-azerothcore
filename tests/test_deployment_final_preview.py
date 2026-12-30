from pathlib import Path
from unittest.mock import patch
import shutil
import subprocess
import unittest
import standalone
ROOT=Path(__file__).resolve().parents[1]
PUB=ROOT/'source/public'

class DeploymentFinalPreview(unittest.TestCase):
    def test_php_diagnostic(self):
        with patch.object(standalone.subprocess,'run',return_value=subprocess.CompletedProcess(['php','x.php'],255,'','fixture failure')):
            with self.assertRaisesRegex(ValueError,r'x.php failed \(exit 255\): fixture failure'):
                standalone.run(['php','/tmp/x.php'])
    def test_staging_and_publishing_wiring(self):
        portal=(PUB/'portal-studio.php').read_text()
        index=(PUB/'index.php').read_text()
        self.assertIn('Portal Dashboard',portal)
        self.assertIn('Save draft',portal)
        self.assertIn("deployWrite('portal',$id",portal)
        self.assertIn("if($a==='cp_new_publish')",portal)
        self.assertIn("function bossCreate($publish=false",index)
        self.assertIn("deployWrite('creature',$id",index)
        self.assertIn("deployTemplateAction($a)",index)
        self.assertIn("deployWrite('item',$id",(PUB/'item-creator.php').read_text())
        self.assertIn("revWrite('worldboss',$id",(PUB/'worldboss.php').read_text())
        self.assertIn("deployWrite('package',$id",(PUB/'quest-packages.php').read_text())
        self.assertIn("deployment_drafts_smoke.php",(ROOT/'maintenance.py').read_text())
        self.assertIn("deployment_drafts_smoke.php",(ROOT/'standalone.py').read_text())
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_storage(self):
        subprocess.run(['php',str(ROOT/'tests/fixtures/deployment_drafts_smoke.php')],check=True)

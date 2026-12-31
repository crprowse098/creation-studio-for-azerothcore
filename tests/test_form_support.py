"""Final review: verify editor wiring and run PHP fixture when available."""
import pathlib, shutil, subprocess, unittest
ROOT=pathlib.Path(__file__).resolve().parents[1]
PUB=ROOT/'source/public'
class FormSupport(unittest.TestCase):
    def test_public_and_installer_wiring(self):
        php=(PUB/'index.php').read_text()
        for marker in ("require __DIR__.'/form-support.php'",'csSuggestIdApi()', 'csFormReply(', 'csFormRedirect(', 'cs-recovery-scope','field-help.js','form-support.js','form-support.css'):
            self.assertIn(marker,php)
        for name in ('field-help.js','form-support.css'):
            self.assertEqual((ROOT/'installer'/name).read_bytes(),(PUB/name).read_bytes())
            self.assertIn(name,(ROOT/'installer/index.html').read_text())
            self.assertIn(name,(ROOT/'installer-server.py').read_text())
    def test_named_action_control_cannot_clobber_fetch_url(self):
        js=(PUB/'form-support.js').read_text()
        self.assertIn("fetch(s.form.getAttribute('action')||location.href",js)
        self.assertNotIn("fetch(s.form.action",js)
    def test_id_collision_guards(self):
        for name,marker in [('index.php',"csContentIdFree('quest',$id)"),('index.php',"csContentIdFree('creature',$id)"),('item-creator.php',"csContentIdFree('item',$id)"),('worldboss.php',"csContentIdFree('creature',$id)"),('portal-studio.php',"csContentIdFree('portal',$root,$id)")]:
            self.assertIn(marker,(PUB/name).read_text())
        self.assertIn("INSERT INTO drafts(id,payload) VALUES (?,?)",(PUB/'index.php').read_text())
        self.assertIn("fixed_entries",(PUB/'portal-studio.php').read_text())
    def test_recovery_keeps_secret_and_pending_data_separate(self):
        js=(PUB/'form-support.js').read_text()
        for marker in ('new FormData(s.form)','redirect:\'error\'','X-CS-Form','recoveryPending','password|secret|csrf|token','aria-invalid','cs-tab-error','remove(s.key)'):
            self.assertIn(marker,js)
        for name in ('quest-collection.js','quest-poi.js','gps-patrol.js','worldboss-patrol.js'):
            self.assertIn('cs:recover-finish',(PUB/name).read_text())
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_fixture(self):
        subprocess.run(['php',str(ROOT/'tests/fixtures/form_support_smoke.php')],check=True)
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_js_syntax(self):
        for name in ('field-help.js','form-support.js','quest-collection.js','quest-poi.js','gps-patrol.js','worldboss-patrol.js'):
            subprocess.run(['node','--check',str(PUB/name)],check=True)

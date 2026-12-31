"""3.6.1 UI smoke tests with mocked installer APIs; no server/database modifications."""
from pathlib import Path
import re
import shutil
import subprocess
import unittest
import release, publishing

ROOT=Path(__file__).resolve().parents[1]
try:
    from playwright.sync_api import sync_playwright, expect
except ImportError:
    sync_playwright=None


class PreviewCompatibility(unittest.TestCase):
    def test_previous_release_grants(self):
        def grants(version):
            return publishing.expected(dict(world='acore_world',database='acore_creationstudio',version=version,ai_revision=2,loot_revision=1))
        self.assertEqual(release.VERSION,'3.8.0')
        self.assertIn('3.6.0', release.POI_VERSIONS)
        self.assertEqual(grants('3.6.0'),grants('3.6.1'))
        self.assertEqual(grants(release.VERSION)-grants('3.6.1'),{f'GRANT INSERT, UPDATE, DELETE ON `acore_world`.`{t}`'+publishing.SUFFIX for t in publishing.NPC_SERVICE_TABLES})

    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_wizard_state_and_log_controls(self):
        subprocess.run(['node',str(ROOT/'tests/fixtures/preview361_ui.js')],check=True,cwd=ROOT)

    def test_root_guard(self):
        if __import__('os').geteuid()==0:
            self.skipTest('Root user')
        result=subprocess.run(['sh',str(ROOT/'install.sh')],capture_output=True,text=True)
        self.assertNotEqual(result.returncode,0)
        self.assertIn('requires root privileges',result.stderr)
        self.assertNotIn('Private installer URL',result.stdout)


@unittest.skipUnless(sync_playwright and shutil.which('chromium'),'Playwright/Chromium unavailable')
class PreviewBrowser(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        # A chromium shell wrapper alone does not prove that a browser is installed.
        with sync_playwright() as pw:
            try:
                browser=pw.chromium.launch(executable_path=shutil.which('chromium'),args=['--no-sandbox'])
            except Exception as exc:
                raise unittest.SkipTest('Chromium executable unavailable') from exc
            browser.close()

    def test_wizard_and_compact_logs(self):
        html=(ROOT/'installer/index.html').read_text()
        realm=dict(name='Demo',realm_id=2,verified=True,existing_candidate=False,core='/core',worldconf='/core/worldserver.conf',dbc='/core/dbc',terrain='/core/maps',auth='acore_auth',world='demo_world',characters='demo_characters',port=8085,database='demo_creationstudio')
        log='\n'.join('Dependency output line '+str(i) for i in range(150))
        requests=[]
        installed=False
        def route(r):
            nonlocal installed
            req=r.request;path=req.url.split('http://localhost:8080',1)[1]
            if path=='/':return r.fulfill(content_type='text/html',body=html)
            if not path.startswith('/api/'):return r.fulfill(status=404,body='')
            if req.method=='POST':
                requests.append((path,req.post_data_json))
                if path=='/api/workflow':installed=True
            payload={
                '/api/job':dict(status='complete',log='Finished',access={'mode':'local','url':'http://localhost:8088/creationstudio/'}) if installed else dict(status='idle',log='Ready'),
                '/api/recovery':dict(status='none'),
                '/api/installations':dict(blocked=False,lifecycle={}),
                '/api/dependency-job':dict(status='complete',profile='complete',log=log),
                '/api/system':dict(os='Debian 13',architecture='x86_64',cpu=8,free_gib=90,checks=[dict(name='PHP',details='8.4',required='all',ready=True)],azerothcore=['/core']),
                '/api/realms':dict(realms=[realm]),
                '/api/validate':dict(status='valid',assets='reuse'),
                '/api/location':dict(settings={},counts={}),
                '/api/workflow':dict(status='running'),
            }.get(path,{})
            r.fulfill(json=payload)
        with sync_playwright() as pw:
            browser=pw.chromium.launch(executable_path=shutil.which('chromium'),args=['--no-sandbox'])
            page=browser.new_page(viewport={'width':1600,'height':1000})
            errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
            page.route('http://localhost:8080/**',route);page.on('dialog',lambda d:d.accept())
            page.goto('http://localhost:8080/')
            # A completed dependency job resumes directly at System Check.
            expect(page.locator('#livecheck')).to_contain_text('Debian 13')
            self.assertEqual(page.locator('#nav div').count(),7)
            self.assertFalse(page.get_by_text('Installation Type',exact=True).count())
            pane=page.locator('#depslog');expect(pane).to_contain_text('Dependency output line 149')
            self.assertLessEqual(pane.evaluate('(e)=>e.clientHeight'),251)
            self.assertGreater(pane.evaluate('(e)=>e.scrollHeight'),pane.evaluate('(e)=>e.clientHeight'))
            page.evaluate("document.getElementById('depslog').scrollTop=20;updateLog(document.getElementById('depslog'),document.getElementById('depslog').textContent+'\\nNew line')")
            self.assertEqual(pane.evaluate('(e)=>e.scrollTop'),20)
            page.evaluate("const l=document.getElementById('depslog');l.scrollTop=l.scrollHeight;updateLog(l,l.textContent+'\\nAnother line')")
            self.assertLess(pane.evaluate('(e)=>e.scrollHeight-e.scrollTop-e.clientHeight'),2)
            page.get_by_role('button',name='Expand log').click();self.assertGreater(pane.evaluate('(e)=>e.clientHeight'),250)
            page.get_by_role('button',name='Collapse log').click();self.assertLessEqual(pane.evaluate('(e)=>e.clientHeight'),251)
            page.locator('#back').click();expect(page.get_by_role('heading',name='Complete installation')).to_be_visible()
            self.assertEqual(page.locator('[name=profile]').count(),0)
            page.locator('#next').click();expect(page.locator('#next')).to_be_enabled()
            page.locator('#next').click();expect(page.locator('#realmselect')).to_be_visible()
            expect(page.locator('#realmselect option')).to_have_count(2)
            page.locator('#realmselect').select_option('0')
            page.locator('#next').click();page.locator('#adminpass').fill('test-password-123')
            page.locator('[data-key=webmode]').select_option('local')
            page.locator('#next').click();expect(page.locator('#summary')).to_contain_text('"profile": "complete"')
            page.locator('#next').click();page.locator('#runflow').click()
            expect(page.get_by_text('Installation complete',exact=True)).to_be_visible()
            page.locator('#next').click();expect(page.get_by_text('Configuration complete',exact=True)).to_be_visible()
            self.assertTrue(all(cfg['profile']=='complete' for path,cfg in requests if path in ['/api/workflow','/api/validate']))
            self.assertEqual(errors,[])
            browser.close()

    def test_responsive_shell(self):
        public=ROOT/'source/public';index=(public/'index.php').read_text()
        base=re.findall(r'<style>(.*?)</style>',index,re.S)[0]
        css=base+(public/'studio-layout.css').read_text()+(public/'reference.css').read_text()
        script=re.search(r'\(function\(\)\{\n const button=document.getElementById\(\'studio-sidebar-toggle\'\).*?\}\)\(\);',index,re.S)[0]
        fixture=f"""<!DOCTYPE html><meta name="viewport" content="width=device-width,initial-scale=1"><style>{css}</style><div class="shell"><div class="studio-workspace-toolbar"><button id="studio-sidebar-toggle" hidden aria-expanded="true" aria-controls="studio-sidebar">Hide navigation</button></div><aside id="studio-sidebar"><a>Quest Studio</a></aside><main><script>{script}</script><div class="panel"><div class="ref-grid"><div id="ref-results">Results</div><div class="ref-detail"><h2>Model</h2><label class="ref-creature-model-select">Display model</label><iframe class="ref-model ref-creature-model"></iframe><dl class="ref-creature-facts"><div>Facts</div></dl><section class="ref-abilities">Abilities</section></div></div></div></main></div>"""
        with sync_playwright() as pw:
            browser=pw.chromium.launch(executable_path=shutil.which('chromium'),args=['--no-sandbox'])
            page=browser.new_page(viewport={'width':1920,'height':1080})
            page.route('http://localhost:8080/**',lambda r:r.fulfill(content_type='text/html',body=fixture))
            page.goto('http://localhost:8080/')
            main=page.locator('main');toggle=page.locator('#studio-sidebar-toggle')
            self.assertGreater(main.bounding_box()['width'],1600)
            self.assertGreater(page.locator('iframe').bounding_box()['height'],500)
            self.assertEqual(page.locator('.ref-detail').evaluate('(e)=>getComputedStyle(e).display'),'grid')
            before=main.bounding_box()['width'];toggle.click()
            expect(page.locator('#studio-sidebar')).to_be_hidden()
            self.assertGreater(main.bounding_box()['width'],before+200)
            page.reload();expect(toggle).to_have_text('Show navigation')
            toggle.click()
            for w in [1440,1024,390]:
                page.set_viewport_size({'width':w,'height':900})
                self.assertLessEqual(page.evaluate('document.documentElement.scrollWidth'),w+1)
            expect(toggle).to_be_visible()
            self.assertEqual(page.locator('.ref-grid').evaluate('(e)=>getComputedStyle(e).gridTemplateColumns.split(" ").length'),1)
            browser.close()

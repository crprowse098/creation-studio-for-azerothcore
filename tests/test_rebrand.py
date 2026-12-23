"""Checks for independent Creation Studio for AzerothCore branding."""
from pathlib import Path
import unittest
import release

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'
INSTALLER=ROOT/'installer'

class RebrandTests(unittest.TestCase):
    def test_brand_and_version(self):
        self.assertEqual(release.VERSION,'3.5.0')
        for p in (INSTALLER/'index.html', PUBLIC/'index.php'):
            s=p.read_text()
            self.assertIn('Creation Studio for AzerothCore',s)
            self.assertNotIn('AzerothCore Creation Studio',s)
            self.assertNotIn('>AZEROTHCORE</small>',s)
        self.assertIn('Configuration complete</h2><p id="completeaccess"></p>\';break;', (INSTALLER/'index.html').read_text())

    def test_banner_labels(self):
        for name in ('dashboard.php','index.php','worldboss.php','reference.php'):
            with self.subTest(name=name):
                s=(PUBLIC/name).read_text()
                self.assertIn('alt="Creation Studio for AzerothCore — Community Edition"',s)
                self.assertIn('cs-brand-banner',s)
                self.assertNotIn('class="cs-brand-text"',s)

    def test_same_approved_banner(self):
        from PIL import Image
        contents=(PUBLIC/'azerothcore-banner.webp').read_bytes()
        for name in ('quest','creature','reference','worldboss'):
            self.assertEqual(contents,(PUBLIC/(name+'-banner.webp')).read_bytes())
        self.assertEqual(contents,(INSTALLER/'header.webp').read_bytes())
        with Image.open(INSTALLER/'header.webp') as im:
            self.assertEqual((im.width,im.height),(2170,364))
        self.assertNotIn('class="installer-brand-text"',(INSTALLER/'index.html').read_text())

    def test_welcome_art_restored(self):
        from PIL import Image
        self.assertFalse((INSTALLER/'design.webp').exists())
        html=(INSTALLER/'index.html').read_text()
        self.assertIn('src="features.webp"',html)
        self.assertIn('alt="Quest Studio, Creature Studio, World Boss Manager, Reference Browser, Interactive Maps, 3D Viewer and System Overview"',html)
        self.assertIn('Also includes Creature Discovery Explorer.',html)
        self.assertIn('width="870" height="216"',html)
        self.assertNotIn('<ul class="feature-list"',html)
        self.assertIn('alt="Creation Studio for AzerothCore — Community Edition"',html)
        self.assertIn('Community Edition · v3.5.0',html)
        with Image.open(INSTALLER/'features.webp') as im:
            self.assertEqual(im.format,'WEBP')
            self.assertEqual(im.size,(870,216))
            im.load()

    def test_features_authenticated_route(self):
        import importlib.util
        import http.client
        import threading
        spec=importlib.util.spec_from_file_location('installer_feature_route',ROOT/'installer-server.py')
        server=importlib.util.module_from_spec(spec)
        spec.loader.exec_module(server)
        with server.ThreadingHTTPServer(('127.0.0.1',0),server.Handler) as httpd:
            thread=threading.Thread(target=httpd.serve_forever,daemon=True)
            thread.start()
            def get(path,authenticated=True,host=server.HOST):
                headers={'Host':host}
                if authenticated:
                    headers['Cookie']='cs_session='+server.SESSION
                c=http.client.HTTPConnection('127.0.0.1',httpd.server_port,timeout=5)
                try:
                    c.request('GET',path,headers=headers)
                    r=c.getresponse()
                    return r.status,r.getheader('Content-Type'),r.getheader('Cache-Control'),r.read()
                finally:
                    c.close()
            try:
                self.assertEqual(get('/features.webp',False)[0],403)
                self.assertEqual(get('/features.webp',True,'example.invalid')[0],403)
                code,mime,cache,body=get('/features.webp')
                self.assertEqual((code,mime,cache),(200,'image/webp','no-store'))
                self.assertEqual(body,(INSTALLER/'features.webp').read_bytes())
                self.assertEqual(get('/design.webp')[0],404)
                self.assertEqual(get('/features.webp/../NOTICE')[0],404)
                self.assertEqual(get('/')[0],200)
            finally:
                httpd.shutdown()
                thread.join(timeout=5)

    def test_about_independence(self):
        for folder in (PUBLIC,INSTALLER):
            s=(folder/'about.html').read_text()
            self.assertIn('not an official AzerothCore product',s)
            self.assertIn('not affiliated with, sponsored by, or endorsed by',s)
            self.assertIn('Christopher R. Prowse',s)
            self.assertIn('GPL',s)

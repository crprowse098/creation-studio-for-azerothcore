"""Final 3.7 login: preserve authentication and make the approved art portable."""
import tempfile
import unittest
from pathlib import Path
from PIL import Image
import maintenance

PUB=Path(__file__).resolve().parents[1]/'source/public'

class LoginThemeTests(unittest.TestCase):
    def test_login_assets_and_form(self):
        index=(PUB/'index.php').read_text()
        login=index.split('<main class="login login-fantasy">',1)[1].split('</main>',1)[0]
        for marker in ('azerothcore-banner.webp','login-divider.webp','alt=""','<h1>Welcome back</h1>',
                       '<form method="post">','<?php token();?>','name="password"',
                       'autocomplete="current-password"','required autofocus',
                       'name="action" value="login"','type="submit"','<?=h($error)?>','about.html'):
            self.assertIn(marker,login)
        self.assertIn('login-theme.css?v=370',index)
        with Image.open(PUB/'login-landscape.webp') as im:
            im.load()
            self.assertEqual((im.format,im.size),('WEBP',(1024,1024)))
        with Image.open(PUB/'login-divider.webp') as im:
            im.load()
            self.assertEqual((im.format,im.size),('WEBP',(450,75)))
        css=(PUB/'login-theme.css').read_text()
        self.assertIn('body:has(main.login-fantasy)',css)
        self.assertIn('url("login-landscape.webp")',css)
        self.assertIn('@media(max-width:560px)',css)
        self.assertIn(':focus-visible',css)
        self.assertNotIn('https:',css)
        self.assertNotIn('url(http',css)
    def test_rollback_optional_assets(self):
        with tempfile.TemporaryDirectory() as d:
            dest=Path(d)
            index=dest/'index.php'
            index.write_text('<?php // previous preview')
            self.assertNotIn('login-theme.css',dict(maintenance.backup_public_sources(dest,'3.7.0')))
            self.assertNotIn('login-landscape.webp',dict(maintenance.backup_public_sources(dest,'3.7.0')))
            self.assertNotIn('login-divider.webp',dict(maintenance.backup_public_sources(dest,'3.7.0')))
            index.write_text('<link href="login-theme.css"><img src="login-divider.webp">')
            expected=dict(maintenance.backup_public_sources(dest,'3.7.0'))
            self.assertIn('login-theme.css',expected)
            self.assertIn('login-divider.webp',expected)
            (dest/'login-theme.css').write_text('background:url("login-landscape.webp")')
            self.assertIn('login-landscape.webp',dict(maintenance.backup_public_sources(dest,'3.7.0')))

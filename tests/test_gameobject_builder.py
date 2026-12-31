"""Preview 3 object builder and category-only navigation contracts."""
import json
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest
import maintenance
import reset_recovery

ROOT=Path(__file__).resolve().parents[1]
PUB=ROOT/'source/public'

class GameObjectBuilderTests(unittest.TestCase):
    def test_object_drafts_and_publish_routes(self):
        php=(PUB/'gameobject-studio.php').read_text()
        self.assertIn("const CS_OBJECT_BUILDER=0;",php)
        self.assertIn("deployWrite('object',$id",php)
        self.assertIn("goBuilderGuard($id,$rec)",php)
        self.assertIn("CS_COLLECTION_OPEN_LOCK",php)
        self.assertIn("goBuilderDifference",php)
        self.assertIn("wcLock()",php)
        self.assertIn('value="gob_save">Save draft',php)
        self.assertIn("['gob_publish'=>'Publish','gob_discard'=>'Discard draft']",php)
        self.assertIn("'gob_save','gob_publish','gob_discard','gob_unpublish','gob_delete'",(PUB/'index.php').read_text())
        self.assertIn("deployRead('object',$id)",(PUB/'quest-collection.php').read_text())
        self.assertIn("gameobject_builder_smoke.php",(ROOT/'maintenance.py').read_text())
        self.assertIn("gameobject_builder_smoke.php",(ROOT/'standalone.py').read_text())

    def test_rollback_refuses_unsupported_app(self):
        with tempfile.TemporaryDirectory() as folder:
            a,b=Path(folder)/'installed.php',Path(folder)/'backup.php'
            a.write_text('const CS_OBJECT_BUILDER=1;')
            b.write_text('<?php')
            with self.assertRaisesRegex(ValueError,'Older application'):
                maintenance.verify_object_builder_rollback(a,b)
            b.write_text(a.read_text())
            maintenance.verify_object_builder_rollback(a,b)

    def test_release_gates_authoring_but_rejects_old_rollback(self):
        php=(PUB/'gameobject-studio.php').read_text()
        for fn in ('function goBuilderAction($a){','function goBuilderPublish($id,$r,$old=null){'):
            self.assertIn(fn+"\n goBuilderRequireEnabled();",php)
        self.assertIn("if(!goBuilderEnabled()){http_response_code(403)",php)
        self.assertIn("&& !goBuilderEnabled()".replace(" ",""),(PUB/'index.php').read_text().replace(" ",""))
        self.assertIn("function_exists('goBuilderEnabled')&&goBuilderEnabled()",(PUB/'dashboard.php').read_text())
        self.assertIn("if(!wcCanAuthor($kind))continue",(PUB/'world-collections.php').read_text())
        self.assertIn("if(wcCanAuthor($r['kind']))",(PUB/'world-collections.php').read_text())
        self.assertIn("$kind==='object'&&!goBuilderEnabled()",(PUB/'form-support.php').read_text())
        with tempfile.TemporaryDirectory() as folder:
            a,b=Path(folder)/'installed.php',Path(folder)/'backup.php'
            a.write_text('const CS_OBJECT_BUILDER=0;')
            b.write_text('<?php')
            with self.assertRaisesRegex(ValueError,'Older application'):
                maintenance.verify_object_builder_rollback(a,b)
            for flag in (0,1):
                b.write_text(f'const CS_OBJECT_BUILDER={flag};')
                maintenance.verify_object_builder_rollback(a,b)

    def test_reset_tracks_all_object_guids(self):
        line='GO STUDIO 950001 '+json.dumps({'guid':125,'guids':[125,126,127],'builder':True})
        self.assertEqual(reset_recovery.audit_references('studio',lambda _:line.encode().hex()),(set(),{125,126,127},set()))

    def test_category_navigation(self):
        php=(PUB/'world-collections.php').read_text()
        self.assertIn("if($kind!=='quest'){wcTreeCategory(",php)
        self.assertIn("wcTreeCategory($label,wcUrl($url+['wc_kind'=>$kind])",php)
        self.assertIn("'object'=>'Objects'",php)

    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_fixture(self):
        subprocess.run(['php',str(ROOT/'tests/fixtures/gameobject_builder_smoke.php')],check=True)

    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_js_syntax(self):
        for name in ('gameobject-studio.js','portal-studio.js','world-collections.js'):
            subprocess.run(['node','--check',str(PUB/name)],check=True)

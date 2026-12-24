import pathlib, shutil, subprocess, unittest
ROOT=pathlib.Path(__file__).resolve().parents[1]
class CollectionFields(unittest.TestCase):
    def test_php_geometry(self):
        if not shutil.which('php'): self.skipTest('PHP CLI not installed')
        subprocess.run(['php',str(ROOT/'tests/fixtures/quest_collection_smoke.php')],check=True)
    def test_native_schema_and_package_contract(self):
        p=ROOT/'source/public'
        source=(p/'quest-collection.php').read_text()
        self.assertIn("'QuestRequired'=>1",source)
        self.assertIn("'ConditionTypeOrReference'=>9",source)
        self.assertIn("'SourceTypeOrReferenceId'=>4",source)
        self.assertIn("spawntimesecs",source)
        self.assertIn("ccVerify($qid,$old)",source)
        self.assertIn("ccExternal($entry,ccSnapshot($entry))",source)
        self.assertIn("ccReplace($id,$old,$next)",(p/'quest-poi.php').read_text())
        self.assertIn("creation-studio-quest/5",(p/'quest-packages.php').read_text())
        self.assertIn("creation-studio-quest/6",(p/'quest-packages.php').read_text())
        self.assertIn("CS_COLLECTION_OPEN_LOCK=43",source)
        self.assertIn("ccWithLock($s,0)",source)
        self.assertIn("ccRepairOwned($qid,$owned)",source)
        self.assertIn("SET Data0=? WHERE entry=? AND type=3 AND Data0=0",source)
        self.assertIn("CS_COLLECTION_LOCK_FEATURE=1",(ROOT/'studio_schema.py').read_text())
        self.assertIn("ccTerrainValidate($local['collections'])",(p/'quest-packages.php').read_text())
        self.assertIn("verify_rollback_collection",(ROOT/'maintenance.py').read_text())
        self.assertIn("quest_collection_smoke.php",(ROOT/'standalone.py').read_text())
    def test_js_editor(self):
        if not shutil.which('node'): self.skipTest('Node not installed')
        subprocess.run(['node','--check',str(ROOT/'source/public/quest-collection.js')],check=True)
        subprocess.run(['node',str(ROOT/'tests/fixtures/quest_collection_editor_smoke.js')],check=True,cwd=ROOT)

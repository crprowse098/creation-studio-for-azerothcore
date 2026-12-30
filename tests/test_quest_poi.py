import pathlib, shutil, subprocess, unittest
import publishing, release
ROOT=pathlib.Path(__file__).resolve().parents[1]

class QuestMapMarkers(unittest.TestCase):
    def test_upgrade_grants(self):
        m=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.5.0',ai_revision=2)
        old=publishing.expected(m)
        new=publishing.expected(dict(m,version=release.VERSION))
        self.assertEqual(new-old,{f'GRANT INSERT, UPDATE, DELETE ON `maelstrom_acore_world`.`{t}`'+publishing.SUFFIX for t in publishing.POI_TABLES+publishing.NPC_SERVICE_TABLES})
        self.assertEqual(old-new,set())
        grants=set(old)
        def sql(q):
            if q.startswith('SHOW GRANTS'): return '\n'.join(grants)
            if q.startswith('SELECT ENGINE'): return 'InnoDB'
            if q.startswith('GRANT'): grants.add(q)
            if q.startswith('REVOKE'): grants.remove(q.replace('REVOKE ','GRANT ',1).replace(' FROM ',' TO '))
        publishing.apply(dict(m,version=release.VERSION),sql)
        self.assertEqual(grants,new)
        publishing.apply(m,sql)
        self.assertEqual(grants,old)

    def test_php_fixture(self):
        if not shutil.which('php'): self.skipTest('PHP CLI not installed')
        subprocess.run(['php',str(ROOT/'tests/fixtures/quest_poi_smoke.php')],check=True)

    def test_publication_and_packaging_contract(self):
        index=(ROOT/'source/public/index.php').read_text()
        pkg=(ROOT/'source/public/quest-packages.php').read_text()
        poi=(ROOT/'source/public/quest-poi.php').read_text()
        for needle in ['csPoiSave();','csPoiView();','csPoiReplace($id,[],$d)','csPoiReplace($id,$old,$pending)','csPoiReplace($id,$old,[])']:
            self.assertIn(needle,index)
        for needle in ['creation-studio-quest/4','csPoiNormalize','csPoiVerify',"$d['_poi']=$local['markers']"]:
            self.assertIn(needle,pkg)
        self.assertIn("FOR UPDATE",poi)
        self.assertIn('hash_equals',poi)
        self.assertIn('verify_rollback_poi',(ROOT/'maintenance.py').read_text())
        for p in ['maintenance.py','standalone.py']:
            self.assertIn('quest_poi_smoke.php',(ROOT/p).read_text())

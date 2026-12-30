# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
import release, publishing as p, installation_identity as i

class ReleaseCompatibility(unittest.TestCase):
    def test_all_supported_releases_both_realms(self):
        for realm_id, prefix in ((1,'acore'),(2,'sargon_acore'),(3,'maelstrom_acore')):
            r=dict(auth='acore_auth',realm_id=realm_id,world=prefix+'_world',characters=prefix+'_characters',database=prefix+'_creationstudio',verified=True,existing_candidate=True)
            for version in release.SUPPORTED_VERSIONS:
                with self.subTest(realm=realm_id,version=version):
                    m=dict(i.make(r,'complete',lambda q:'server'),version=version)
                    self.assertEqual(i.classify(r,i.TABLES|{'studio_installation_identity'},m,r,m,True,'server'),'registered_local')
                    grants=p.expected(m)
                    self.assertEqual(len(grants),31 if version in release.NPC_SERVICE_VERSIONS else 29 if version in release.POI_VERSIONS else 27 if version in release.OBJECT_VERSIONS else 23 if version in release.SCENE_VERSIONS else 22 if version in release.AI_VERSIONS else 20 if version in release.ITEM_VERSIONS else 19 if version in release.LOOT_VERSIONS else 18 if version in release.WRITE_VERSIONS else 3)
                    p.verify(m,grants)
                    with self.assertRaisesRegex(ValueError,'unexpected:'):
                        p.verify(m,grants|{'GRANT ALL ON *.*'+p.SUFFIX})
            for version in ('3.0.0-rc12-preview5.6','3.0.0-rc12-preview5.7','3.0.0-rc12-preview5.8'):
                m=dict(r,version=version)
                self.assertEqual(p.expected(m),{g for g in p.expected(dict(m,version=release.VERSION)) if '`item_template`' not in g and '`smart_scripts`' not in g and '`conditions`' not in g and not any(f'`{t}`' in g for t in p.OBJECT_TABLES+p.POI_TABLES+p.NPC_SERVICE_TABLES)})
                with self.assertRaisesRegex(ValueError,'creature_loot_template'):
                    p.validate_world(m,lambda q:'MyISAM' if 'creature_loot_template' in q else 'InnoDB')

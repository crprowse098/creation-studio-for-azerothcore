"""Checkpoint migration and backwards-compatible editor safety."""
import shutil
import subprocess
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch
import studio_schema as m

ROOT=Path(__file__).resolve().parents[1]
META=dict(auth='acore_auth',world='maelstrom_acore_world',characters='maelstrom_acore_characters',realm_id=2,database='maelstrom_acore_creationstudio')
def column(kind='text',charset='utf8mb4',collation='utf8mb4_0900_ai_ci'):
    return '\t'.join((kind,'NO',charset,collation,'1','1','1'))

class AuditMigration(unittest.TestCase):
    def test_fresh_and_maintenance_wiring(self):
        schema=(ROOT/'source/database/studio-schema.sql').read_text()
        self.assertIn('`message` mediumtext NOT NULL',schema)
        maint=(ROOT/'maintenance.py').read_text()
        self.assertLess(maint.index('mysqldump'),maint.index('studio_schema.ensure_audit_capacity(meta)'))
        self.assertLess(maint.index('atomic(JOURNAL,j)'),maint.index('studio_schema.ensure_audit_capacity(meta)'))
        self.assertLess(maint.index('studio_schema.ensure_audit_capacity(meta)'),maint.index('public.rename(old); stage.rename(public)'))
        for name in ('standalone.py','maintenance.py'):
            self.assertIn('timeline_48.php',(ROOT/name).read_text())

    def test_widen_preserves_character_metadata_and_scope(self):
        with patch.object(m.rd,'sql',side_effect=[column(),'',column('mediumtext')]) as sql:
            self.assertTrue(m.ensure_audit_capacity(META))
        self.assertEqual(sql.call_count,3)
        self.assertIn("c.TABLE_SCHEMA='maelstrom_acore_creationstudio'",sql.call_args_list[0].args[0])
        self.assertEqual(sql.call_args_list[1].args[0],
            'SET SESSION lock_wait_timeout=15; ALTER TABLE `maelstrom_acore_creationstudio`.`audit` MODIFY COLUMN `message` MEDIUMTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL;')
        self.assertEqual(sql.call_args_list[0],sql.call_args_list[2])

    def test_already_expanded(self):
        for kind in ('mediumtext','longtext'):
            with self.subTest(kind=kind),patch.object(m.rd,'sql',return_value=column(kind)) as sql:
                self.assertFalse(m.ensure_audit_capacity(META))
                self.assertEqual(sql.call_count,1)

    def test_refuses_wrong_database_before_queries(self):
        for name in ('maelstrom_acore_world','acore_auth','maelstrom_acore_characters','other_creationstudio','a;DROP'):
            with self.subTest(name=name),patch.object(m.rd,'sql') as sql:
                with self.assertRaises(ValueError): m.ensure_audit_capacity(dict(META,database=name))
                sql.assert_not_called()

    def test_refuses_unknown_schema(self):
        for row in ('',column('varchar'),column().replace('\tNO\t','\tYES\t'),column().replace('utf8mb4_0900_ai_ci','invalid;collation'),column()[:-1]+'0'):
            with self.subTest(row=row),patch.object(m.rd,'sql',return_value=row) as sql:
                with self.assertRaises(ValueError): m.ensure_audit_capacity(META)
                self.assertEqual(sql.call_count,1)

    def test_verified_after_write(self):
        with patch.object(m.rd,'sql',side_effect=[column(),'',column()]):
            with self.assertRaisesRegex(ValueError,'verification failed'): m.ensure_audit_capacity(META)

    def test_rollback_schema_only_allows_expansion(self):
        old={'audit':('  `id` bigint NOT NULL,\n  `message` text NOT NULL,\n  PRIMARY KEY (`id`)\n','ENGINE=InnoDB'),'drafts':('id int','ENGINE=InnoDB')}
        new=dict(old,audit=(old['audit'][0].replace('message` text','message` mediumtext'),old['audit'][1]))
        self.assertTrue(m.rollback_schema_compatible(old,old))
        self.assertTrue(m.rollback_schema_compatible(old,new))
        self.assertFalse(m.rollback_schema_compatible(new,old))
        self.assertFalse(m.rollback_schema_compatible(old,dict(new,drafts=('id bigint','ENGINE=InnoDB'))))
        self.assertFalse(m.rollback_schema_compatible(old,dict(new,audit=(new['audit'][0].replace('NOT NULL','NULL'),new['audit'][1]))))
        self.assertFalse(m.rollback_schema_compatible(old,dict(new,audit=(new['audit'][0], 'ENGINE=MyISAM'))))

    def test_older_editor_rejected_when_long_scenes_exist(self):
        with tempfile.TemporaryDirectory() as tmp:
            p=Path(tmp);(p/'quest-scene.php').write_text('<?php const CS_SCENE_MAX_LINES=24;')
            with patch.object(m.rd,'sql',return_value='1') as sql:
                with self.assertRaisesRegex(ValueError,'timeline'): m.verify_rollback_timeline(META,p)
                self.assertIn('$._pending_revision._scene.lines',sql.call_args.args[0])
            with patch.object(m.rd,'sql',return_value='0'):
                m.verify_rollback_timeline(META,p)
            (p/'quest-scene.php').write_text('<?php const CS_SCENE_MAX_LINES=48;')
            with patch.object(m.rd,'sql') as sql:
                m.verify_rollback_timeline(META,p);sql.assert_not_called()

    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_48_compiler(self):
        subprocess.run(['php',str(ROOT/'tests/fixtures/timeline_48.php')],check=True)

    @unittest.skipUnless(shutil.which('node'),'Node CLI unavailable')
    def test_48_editor(self):
        subprocess.run(['node','--check',str(ROOT/'source/public/quest-scene.js')],check=True)
        subprocess.run(['node',str(ROOT/'tests/fixtures/scene_timeline_state.js')],check=True)

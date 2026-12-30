# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import json
import sqlite3
import subprocess
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch
import lifecycle as life
import reset_recovery as reset

META = dict(world='maelstrom_acore_world', database='maelstrom_acore_creationstudio',
            auth='acore_auth',characters='maelstrom_acore_characters',
            version='3.6.0',profile='complete',ai_revision=2)
W = META['world']
S = META['database']
# Use actual probe SQL against a small relational fixture. SQLite here
# exercises selection logic; MySQL compatibility still needs a live test.
SCHEMA = {
    'quest_template': ['ID']+[f'RequiredNpcOrGo{i}' for i in range(1,5)]+[f'RequiredItemId{i}' for i in range(1,7)],
    'quest_template_addon': ['ID','NextQuestID','BreadcrumbForQuestId','PrevQuestID'],
    'quest_offer_reward':['ID'],'quest_request_items':['ID'],
    'creature_queststarter':['id','quest'],'creature_questender':['id','quest'],
    'quest_poi':['QuestID'],'quest_poi_points':['QuestID'],
    'creature_template':['entry','lootid','npcflag'],
    'creature_template_model':['CreatureID'],'creature_template_addon':['entry','path_id'],
    'creature':['guid','id'],'creature_loot_template':['Entry','Item'],'creature_text':['CreatureID'],
    'item_template':['entry'],'gameobject_template':['entry','type','Data0','Data1'],
    'gameobject':['guid','id'],'page_text':['ID'],'gameobject_loot_template':['Entry','Item'],
    'spell_dbc':['ID','Name_Lang_enUS','Attributes','CastingTimeIndex','DurationIndex','RangeIndex','EquippedItemClass','Effect_1','EffectAura_1','ImplicitTargetA_1','EffectMiscValue_1','SchoolMask','Effect_2','Effect_3','EffectTriggerSpell_1','EffectAura_2','EffectAura_3'],
    'spell_area':['spell','aura_spell','quest_start','quest_end'],
    'smart_scripts':['source_type','entryorguid'],
    'conditions':['SourceTypeOrReferenceId','SourceGroup','SourceEntry','SourceId','ConditionTypeOrReference','ConditionValue1'],
    'creature_addon':['guid','path_id'],'creature_multispawn':['spawnId'],
    'waypoint_data':['id'],'game_event':['eventEntry'],'game_event_creature':['eventEntry','guid'],
    'gameobject_addon':['guid'],'game_event_gameobject':['guid'],
    'creature_default_trainer':['CreatureId','TrainerId'],'npc_vendor':['entry','item']
}

class ResetWorldChecks(unittest.TestCase):
    def setUp(self):
        self.db=sqlite3.connect(':memory:')
        self.db.execute(f"ATTACH DATABASE ':memory:' AS {W}")
        self.db.execute(f"ATTACH DATABASE ':memory:' AS {S}")
        self.db.create_function('JSON_UNQUOTE',1,lambda x:x)
        for table,cols in SCHEMA.items():
            self.db.execute(f"CREATE TABLE {W}.{table} ("+','.join(c+(' TEXT' if c=='Name_Lang_enUS' else ' INTEGER DEFAULT 0') for c in cols)+')')
        for table in ('placement_drafts','world_bosses'):
            self.db.execute(f"CREATE TABLE {S}.{table}(guid INTEGER, payload TEXT, event_id INTEGER)")
        self.db.execute(f"CREATE TABLE {S}.audit(id INTEGER PRIMARY KEY,message TEXT)")
        for table,col in [('quest_template','ID'),('creature_template','entry'),('item_template','entry'),('gameobject_template','entry')]:
            self.insert(table,**{col:42})
        self.db.execute(f"INSERT INTO {S}.placement_drafts VALUES(5300680,?,NULL)",(json.dumps({'movement':{'path_id':53006800}}),))
        self.db.execute(f"INSERT INTO {S}.world_bosses VALUES(5300681,?,200)",(json.dumps({'movement':{'path_id':53006810},'abilities':[1]}),))
        self.db.execute(f"INSERT INTO {S}.audit(message) VALUES(?)",('NPC 42 quest giver flag enabled; original npcflag=0',))
        self.db.execute(f"INSERT INTO {S}.audit(message) VALUES(?)",('GO STUDIO 900000 {"guid":5714446}',))
    def tearDown(self):self.db.close()
    def insert(self,table,**fields):
        self.db.execute(f"INSERT INTO {W}.{table} ("+','.join(fields)+') VALUES ('+','.join('?' for _ in fields)+')',tuple(fields.values()))
    def sql(self,q):
        self.assertTrue(q.startswith('SELECT '),q)
        return '\n'.join('\t'.join(str(x) for x in row) for row in self.db.execute(q))
    def test_clean_world_with_stale_owners(self):
        reset.verify(META,self.sql)
    def test_portal_orphans_block_reset_purge(self):
        meta=dict(META,version='3.7.0')
        for table,fields in [
            ('smart_scripts',dict(source_type=1,entryorguid=920000)),
            ('conditions',dict(SourceTypeOrReferenceId=22,SourceId=1,SourceEntry=920000))]:
            with self.subTest(table=table):
                self.db.execute('SAVEPOINT portal')
                self.insert(table,**fields)
                with self.assertRaises(ValueError):
                    reset.verify(meta,self.sql)
                self.db.execute('ROLLBACK TO portal')
                self.db.execute('RELEASE portal')
    def test_walk_through_trigger_rows_and_guid_orphans_block(self):
        meta=dict(META,version='3.7.0')
        self.db.execute(f"INSERT INTO {S}.audit(message) VALUES(?)",('GO STUDIO 920000 {"guid":5714447,"trigger":{"entry":1220000,"guid":5300999}}',))
        reset.verify(meta,self.sql)
        for table,fields in [
            ('creature_template',dict(entry=1220000)),
            ('creature',dict(id=1220000)),
            ('creature_template_model',dict(CreatureID=1220000)),
            ('smart_scripts',dict(source_type=0,entryorguid=1220000)),
            ('conditions',dict(SourceTypeOrReferenceId=22,SourceId=0,SourceEntry=1220000)),
            ('creature_addon',dict(guid=5300999)),
            ('smart_scripts',dict(source_type=0,entryorguid=-5300999))]:
            with self.subTest(table=table,fields=fields):
                self.db.execute('SAVEPOINT walk')
                try:
                    self.insert(table,**fields)
                    with self.assertRaisesRegex(ValueError,'portal trigger|Portal trigger'):
                        reset.verify(meta,self.sql)
                finally:
                    self.db.execute('ROLLBACK TO walk')
                    self.db.execute('RELEASE walk')
    def test_orphan_records_block_even_without_primary_quest_or_template(self):
        samples=[
            ('quest_poi_points',dict(QuestID=900012)),('quest_request_items',dict(ID=900012)),
            ('gameobject',dict(id=900000)),('gameobject_loot_template',dict(Entry=900000,Item=13872)),
            ('conditions',dict(SourceTypeOrReferenceId=4,SourceGroup=900000,ConditionTypeOrReference=9,ConditionValue1=900012)),
            ('creature_template_model',dict(CreatureID=900003)),('creature_loot_template',dict(Entry=900003)),
            ('smart_scripts',dict(source_type=9,entryorguid=90000300)),('smart_scripts',dict(source_type=0,entryorguid=-5300680)),
            ('spell_area',dict(spell=110001)),('spell_dbc',dict(ID=110001)),
            ('creature_addon',dict(guid=5300680)),('waypoint_data',dict(id=53006800)),
            ('creature_template_addon',dict(entry=42,path_id=53006810)),
            ('game_event',dict(eventEntry=200)),('game_event_creature',dict(eventEntry=-200)),
            ('gameobject_addon',dict(guid=5714446)),('gameobject',dict(guid=5714446,id=42)),
            ('creature',dict(guid=5300681,id=42)),('item_template',dict(entry=900000)),
            ('quest_template',dict(ID=1,RequiredNpcOrGo1=-900000)),('page_text',dict(ID=900000))]
        for table,fields in samples:
            with self.subTest(table=table,fields=fields):
                self.db.execute('SAVEPOINT probe')
                try:
                    self.insert(table,**fields)
                    with self.assertRaisesRegex(ValueError,'surviving or ambiguous'):reset.verify(META,self.sql)
                finally:
                    self.db.execute('ROLLBACK TO probe');self.db.execute('RELEASE probe')
    def test_npc_flag_blocks(self):
        self.db.execute(f'UPDATE {W}.creature_template SET npcflag=2')
        with self.assertRaisesRegex(ValueError,'NPC quest giver flag'):reset.verify(META,self.sql)
    def test_empty_catalog_blocks(self):
        self.db.execute(f'DELETE FROM {W}.quest_template')
        with self.assertRaisesRegex(ValueError,'empty quest_template'):reset.verify(META,self.sql)
    def test_seed_exact_or_reject(self):
        fields=dict(ID=110000,Name_Lang_enUS='Creation Studio - Phase Template',Attributes=448,CastingTimeIndex=1,DurationIndex=21,RangeIndex=1,EquippedItemClass=-1,Effect_1=6,EffectAura_1=261,ImplicitTargetA_1=1,EffectMiscValue_1=65537,SchoolMask=1)
        self.insert('spell_dbc',**fields);reset.verify(META,self.sql)
        self.db.execute(f'UPDATE {W}.spell_dbc SET EffectAura_1=0')
        with self.assertRaisesRegex(ValueError,'spell_dbc'):reset.verify(META,self.sql)
    def test_unreadable_audit_blocks(self):
        self.db.execute(f"INSERT INTO {S}.audit(message) VALUES('GO STUDIO 900000 truncated')")
        with self.assertRaisesRegex(ValueError,'audit record is ambiguous'):reset.verify(META,self.sql)
    def test_sql_failure_blocks(self):
        with self.assertRaisesRegex(ValueError,'read-only database check failed'):
            reset.verify(META,lambda q: (_ for _ in ()).throw(subprocess.CalledProcessError(1,'mysql')))
    def test_incomplete_results_block(self):
        with self.assertRaisesRegex(ValueError,'incomplete'):reset.verify(META,lambda q:'')
    def test_foreign_realm_rejected(self):
        with self.assertRaisesRegex(ValueError,'Unsafe publishing realm'):
            reset.verify(dict(META,database='acore_world'),self.sql)

class ResetLifecycle(unittest.TestCase):
    def test_reset_requires_all_confirmations_and_normal_block_stays(self):
        with tempfile.TemporaryDirectory() as t, patch.object(life,'ROOT',Path(t)),patch.object(life,'PENDING',Path(t)/'pending'),patch.object(life,'init'),patch.object(life,'read',return_value=None),patch.object(life.os,'geteuid',return_value=0),patch.object(life.d,'state',return_value=None),patch.object(life.i,'DEST',Path(t)),patch.object(life.i,'read_json',return_value=META),patch.object(life,'verify_db'),patch.object(life.d,'verify'),patch.object(life,'account'),patch.object(life.m,'health'),patch.object(life.rd,'sql',return_value='1'),patch.object(reset,'verify',side_effect=ValueError('reset validation sentinel')) as check:
            cfg=dict(operation='PURGE',confirmation='PURGE '+S,delete_confirmation='DELETE DATABASE '+S)
            with self.assertRaisesRegex(ValueError,'Remove published collection fields'):life.run(cfg)
            check.assert_not_called()
            with self.assertRaisesRegex(ValueError,'Incorrect world reset confirmation'):life.run(dict(cfg,reset_confirmation='WORLD RESET other_world'))
            check.assert_not_called()
            with self.assertRaisesRegex(ValueError,'Incorrect confirmation'):life.run(dict(cfg,delete_confirmation='',reset_confirmation='WORLD RESET '+W))
            check.assert_not_called()
            with self.assertRaisesRegex(ValueError,'reset validation sentinel'):life.run(dict(cfg,reset_confirmation='WORLD RESET '+W))
            check.assert_called_once_with(META)
            self.assertFalse((Path(t)/'pending').exists())
    def test_recheck_blocks_before_account_drop_or_database_drop(self):
        j=dict(operation='PURGE',meta=META,binding=META,phase='stopped',world_reset=True,paths=[])
        with patch.object(life,'check_backup'),patch.object(life,'verify_db'),patch.object(life,'account',return_value=True),patch.object(life.rd,'sql',side_effect=['1','0']) as sql,patch.object(reset,'verify',side_effect=ValueError('surviving rows')),patch.object(life,'move') as move:
            with self.assertRaisesRegex(ValueError,'surviving rows'):life.execute(j)
            self.assertEqual(sql.call_count,2);move.assert_not_called();self.assertNotIn('drop_started',j)
    def test_active_sessions_block_before_drop(self):
        j=dict(operation='PURGE',meta=META,binding=META,phase='stopped',world_reset=True,paths=[])
        with patch.object(life,'check_backup'),patch.object(life,'verify_db'),patch.object(life,'account',return_value=True),patch.object(life.rd,'sql',side_effect=['1','1']) as sql,patch.object(reset,'verify') as check:
            with self.assertRaisesRegex(ValueError,'connections remain active'):life.execute(j)
            check.assert_not_called();self.assertEqual(sql.call_count,2)
    def test_verified_reset_only_drops_bound_studio(self):
        with tempfile.TemporaryDirectory() as t:
            root=Path(t); j=dict(operation='PURGE',meta=META,binding=META,phase='stopped',world_reset=True,paths=[],backup=t)
            pending=root/'pending.json';pending.touch()
            with patch.object(life,'ROOT',root),patch.object(life,'PENDING',pending),patch.object(life,'check_backup'),patch.object(life,'verify_db'),patch.object(life,'account',return_value=True),patch.object(life.rd,'sql',side_effect=['1','0','','']) as sql,patch.object(reset,'verify'),patch.object(life,'dump_studio',return_value='checksum') as dump,patch.object(life.d,'command'),patch.object(life,'atomic'):
                result=life.execute(j)
                self.assertIn('reset recovery completed',result['message'])
                self.assertTrue(j['drop_started']);self.assertTrue(j['reset_backup'].startswith('studio-reset-'))
                self.assertEqual(dump.call_args.args[0],S)
                self.assertEqual(sql.call_args_list[-1].args[0],f'DROP DATABASE IF EXISTS `{S}`')
    def test_backup_failure_prevents_purge(self):
        j=dict(operation='PURGE',meta=META,binding=META,phase='stopped',world_reset=True,paths=[],backup='/tmp')
        with patch.object(life,'check_backup'),patch.object(life,'verify_db'),patch.object(life,'account',return_value=True),patch.object(life.rd,'sql',side_effect=['1','0']) as sql,patch.object(reset,'verify'),patch.object(life,'dump_studio',side_effect=ValueError('Empty backup')):
            with self.assertRaisesRegex(ValueError,'Empty backup'):life.execute(j)
            self.assertEqual(sql.call_count,2);self.assertNotIn('drop_started',j)

if __name__=='__main__':unittest.main()

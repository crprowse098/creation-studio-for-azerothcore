# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from unittest.mock import patch
from pathlib import Path
import publishing as p
import standalone as s
import realm_discovery as rd

class CustomRealm(unittest.TestCase):
    def test_invalid_mapping(self):
        for world,db in [('acore_auth','acore_auth_creationstudio'),('custom_world','acore_creationstudio'),('bad;_world','bad;_creationstudio'),('_world','_creationstudio')]:
            with self.subTest(world=world), self.assertRaises(ValueError):
                p.scopes(dict(world=world,database=db))
        with self.assertRaises(ValueError):
            p.scopes(dict(world='custom_world',database='custom_creationstudio',characters='custom_creationstudio'))
    def test_preflight_before_mutation(self):
        with patch.object(s,'preflight',side_effect=ValueError('Unsafe publishing realm')), patch.object(s,'install_dependencies') as deps, patch.object(s.shutil,'copytree') as copy:
            with self.assertRaises(ValueError): s.install({},lambda x:None)
            deps.assert_not_called(); copy.assert_not_called()
    def test_preflight_calls_publishing(self):
        import inspect
        self.assertIn('publishing.validate_world',inspect.getsource(s.preflight))
    def test_custom_discovery(self):
        m=dict(auth='acore_auth',realm_id=2,port=8087,world='maelstrom_acore_world',characters='maelstrom_acore_characters',core='/root/m',worldconf='/conf/m',dbc='/dbc/m',terrain='/maps/m')
        def sql(q):
            if 'TABLE_NAME' in q:return 'acore_auth'
            if 'realmlist' in q:return '2\t4D61656C7374726F6D\t3132372E302E302E31\t8087\t12340'
            return ''
        with patch.object(rd,'sql',side_effect=sql),patch.object(rd,'processes',return_value=[m]):
            r=rd.discover()[0]; self.assertTrue(r['verified']); self.assertEqual(r['database'],'maelstrom_acore_creationstudio'); p.validate_world(r,lambda q:'InnoDB')

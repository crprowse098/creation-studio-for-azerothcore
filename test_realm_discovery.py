# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from unittest.mock import patch
import realm_discovery as r
class Discovery(unittest.TestCase):
 def setUp(self):
  self.m=[dict(auth='acore_auth',realm_id=i,port=p,world=w,characters=c,core='/root/'+str(i),worldconf='/conf/'+str(i),dbc='/dbc/'+str(i),terrain='/maps/'+str(i)) for i,p,w,c in [(1,8085,'acore_world','acore_characters'),(2,8087,'sargon_acore_world','sargon_acore_characters')]]
 def query(self,q):
  if 'TABLE_NAME' in q:return 'acore_auth'
  if 'realmlist' in q:return '1\t417A65726F7468436F7265\t3132372E302E302E31\t8085\t12340\n2\t536172676F6E\t3132372E302E302E31\t8087\t12340'
  return 'acore_creationstudio'
 def test_mapping(self):
  with patch.object(r,'sql',side_effect=self.query),patch.object(r,'processes',return_value=iter(self.m)):
   a,b=r.discover();self.assertTrue(a['existing_candidate']);self.assertEqual(b['database'],'sargon_acore_creationstudio');self.assertTrue(b['verified'])
 def test_shared(self):
  self.m[1]['world']=self.m[0]['world']
  with patch.object(r,'sql',side_effect=self.query),patch.object(r,'processes',return_value=iter(self.m)):
   self.assertFalse(any(x['verified'] for x in r.discover()))
 def test_tamper(self):
  b=dict(self.m[1],verified=True,database='sargon_acore_creationstudio',existing_candidate=False)
  with patch.object(r,'discover',return_value=[b]):
   self.assertEqual(r.validate(b),b)
   with self.assertRaises(ValueError):r.validate(dict(b,world='acore_world'))
   with self.assertRaises(ValueError):r.validate(dict(b,database='acore_world'))
 def test_existing(self):
  b=dict(self.m[1],verified=True,database='sargon_acore_creationstudio',existing_candidate=True)
  with patch.object(r,'discover',return_value=[b]):
   with self.assertRaises(ValueError):r.validate(b)

 def test_launcher_environment(self):
  from pathlib import Path
  conf=Path('/root/core/env/dist/etc/worldserver.conf')
  raw=b'\0'.join(k+b'=metadata' for k in r.LAUNCHER_ENV if k!=b'AC_PATH_CONF')+b'\0AC_PATH_CONF=/root/core/env/dist/etc\0'
  self.assertTrue(r.launcher_environment_ok(raw,conf))
  self.assertFalse(r.launcher_environment_ok(raw+b'AC_REALM_ID=2\0',conf))
  self.assertFalse(r.launcher_environment_ok(b'AC_PATH_CONF=/other\0',conf))

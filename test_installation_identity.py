# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
import installation_identity as i
class Identity(unittest.TestCase):
 def test_states(self):
  r=dict(auth='acore_auth',realm_id=2,world='sargon_acore_world',characters='sargon_acore_characters',database='sargon_acore_creationstudio',verified=True,existing_candidate=True)
  m=i.make(r,'complete',lambda q:'server')
  t=i.TABLES|{'studio_installation_identity'}
  c=lambda tables,meta,binding,local,app:i.classify(r,tables,meta,binding,local,app,'server')
  self.assertEqual(c(i.TABLES,None,r,None,True),'legacy_local')
  self.assertEqual(c(i.TABLES,None,None,None,False),'legacy_database_only')
  self.assertEqual(c(set(),None,r,None,True),'unrecognized_database')
  self.assertEqual(c(t,m,r,m,True),'registered_local')
  self.assertEqual(c(t,m,None,None,False),'registered_database_only')
  self.assertEqual(c(t,m,r,None,True),'identity_conflict')
  r['existing_candidate']=False
  self.assertEqual(c(set(),None,r,None,True),'missing_database')
  self.assertEqual(c(set(),None,None,None,True),'realm_conflict')
  self.assertEqual(c(set(),None,None,None,False),'available')
 def test_rc12_upgrade_compatibility(self):
  r=dict(auth='acore_auth',realm_id=2,world='sargon_acore_world',characters='sargon_acore_characters',database='sargon_acore_creationstudio',verified=True,existing_candidate=True)
  t=i.TABLES|{'studio_installation_identity'}
  for version in ('3.0.0-rc12-preview1','3.0.0-rc12-preview2',i.VERSION):
   m=dict(i.make(r,'complete',lambda q:'server'),version=version)
   self.assertEqual(i.classify(r,t,m,r,m,True,'server'),'registered_local')
   self.assertEqual(i.classify(r,t,m,r,m,True,'other'),'identity_conflict')
   self.assertEqual(i.classify(r,t,m,r,dict(m,installation_uuid='wrong'),True,'server'),'identity_conflict')
  m=dict(m,version='unknown')
  self.assertEqual(i.classify(r,t,m,r,m,True,'server'),'identity_conflict')

# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
import publishing as p
class Publishing(unittest.TestCase):
 def test_scoped(self):
  for w in ('acore_world','sargon_acore_world','maelstrom_acore_world','custom_world'):
   m=dict(world=w,database=w.removesuffix('_world')+'_creationstudio',version=p.VERSION)
   base=p.expected(dict(m,version='legacy')); full=p.expected(m)
   self.assertEqual(len(full-base),23)
   self.assertTrue(all('ON `'+w+'`.`' in g for g in full-base))
   grants=set(base)
   def sql(q):
    if q.startswith('SHOW'): return '\n'.join(grants)
    if q.startswith('SELECT ENGINE'): return 'InnoDB'
    if q.startswith('GRANT'): grants.add(q)
    if q.startswith('REVOKE'): grants.remove(q.replace('REVOKE ','GRANT ',1).replace(' FROM ',' TO '))
   p.apply(m,sql); self.assertEqual(grants,full)
   p.apply(dict(m,version='legacy'),sql); self.assertEqual(grants,base)
 def test_wrong_realm(self):
  with self.assertRaises(ValueError): p.expected(dict(world='acore_auth',database='acore_creationstudio',version=p.VERSION))
 def test_nontransactional(self):
  m=dict(world='acore_world',database='acore_creationstudio',version=p.VERSION)
  base=p.expected(dict(m,version='legacy'))
  def sql(q):
   if q.startswith('SHOW'): return '\n'.join(base)
   if q.startswith('SELECT ENGINE'): return 'MyISAM'
   self.fail('Unexpected grant change')
  with self.assertRaisesRegex(ValueError,'InnoDB'): p.apply(m,sql)

 def test_patrol_read_only_dependency(self):
  m=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version=p.VERSION,ai_revision=2)
  target=p.expected(m)
  self.assertFalse(any('creature_template_addon' in g for g in target))
  def sql(q):
   if "TABLE_NAME='creature_template_addon'" in q: return 'MyISAM'
   return 'InnoDB'
  with self.assertRaisesRegex(ValueError,'creature_template_addon'): p.validate_world(m,sql)
  p.verify(m,target)
  with self.assertRaises(ValueError): p.verify(m,target|{'GRANT UPDATE ON `maelstrom_acore_world`.`creature_template_addon`'+p.SUFFIX})

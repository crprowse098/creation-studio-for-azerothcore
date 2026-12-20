# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import publishing as p, release
class MergeTests(unittest.TestCase):
 def test_historical_item_grants(self):
  for prefix in ('acore','maelstrom_acore','custom'):
   m=dict(world=prefix+'_world',database=prefix+'_creationstudio',version=release.VERSION)
   full=p.expected(m)
   self.assertEqual(len(full),20)
   self.assertEqual(full,p.expected(dict(m,version='3.0.0-rc12-preview5.11')))
   for v in ('3.0.0-rc12-preview5.10','3.0.0-rc12-preview6'):
    self.assertEqual(len(p.expected(dict(m,version=v))),19)
   with self.assertRaisesRegex(ValueError,'item_template'):
    p.validate_world(dict(m,version='3.0.0-rc12-preview5.11'),lambda q:'MyISAM' if 'item_template' in q else 'InnoDB')
 def test_merge_features(self):
  s=Path('source/public/index.php').read_text()
  for token in ('icAction($a)','icView();','item-creator.php','copyProvidedItem()','ProvidedItemCount','questRevisionAction($a)','Publish Changes'):
   self.assertIn(token,s)
  self.assertTrue(Path('source/public/item-creator.php').is_file())

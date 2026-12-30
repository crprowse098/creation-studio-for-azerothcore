# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest, subprocess, shutil
from pathlib import Path
import publishing, installation_identity
class ZoneSorting(unittest.TestCase):
 def test_sort_preserves_keys(self):
  if not shutil.which('php'): self.skipTest('PHP unavailable')
  subprocess.run(['php','-r', '''require 'source/public/worldboss.php'; $z=[12=>['texture'=>'Elwynn'],1=>['texture'=>'DunMorogh'],17=>['texture'=>'barrens'],4=>['texture'=>'Alterac']]; $s=wbSortedZones($z); if(array_keys($s)!==[4,17,1,12] || $s[12]!==$z[12])exit(1);'''],check=True)
 def test_dropdown_and_upgrade(self):
  s=Path('source/public/worldboss.php').read_text(); self.assertIn('$m=wbSortedZones(psManifest());',s); self.assertIn("csZoneOptions($m,$p['zone']??12)",s); picker=Path('source/public/zone-selector.php').read_text(); self.assertIn('natcasesort($rows[$map])',picker); self.assertIn('(string)$id===(string)$selected',picker)
  self.assertIn('3.0.0-rc12-preview5.1',publishing.WRITE_VERSIONS); self.assertEqual(publishing.VERSION,installation_identity.VERSION)

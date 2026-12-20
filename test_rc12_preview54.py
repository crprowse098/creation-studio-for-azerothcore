# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from unittest.mock import patch, Mock
import standalone as s
import publishing as p
import installation_identity as i
class Dependencies(unittest.TestCase):
 def test_missing(self):
  with patch.object(s,'package_installed',return_value=False),patch.object(s,'pillow_version',return_value='11'),patch.object(s,'php_ready',return_value='8.4'),patch.object(s,'dependency_checks',return_value=[]),patch.object(s.node_runtime,'provision',return_value=dict(node='v22.24.0',npm='10.9.9',bin='/opt/private/bin')) as provision,patch.object(s,'run') as run:
   s.install_dependencies(True,Mock())
   provision.assert_called_once()
   self.assertNotIn('nodejs',run.call_args.args[0]); self.assertNotIn('npm',run.call_args.args[0]);self.assertIn('--no-remove',run.call_args.args[0])
 def test_ready(self):
  with patch.object(s,'package_installed',return_value=True),patch.object(s,'pillow_version',return_value='11'),patch.object(s,'php_ready',return_value='8.4'),patch.object(s,'dependency_checks',return_value=[]),patch.object(s.node_runtime,'provision',return_value=dict(node='v22.24.0',npm='10.9.9',bin='/usr/bin')),patch.object(s,'run') as run:
   s.install_dependencies(True,Mock());run.assert_not_called()
 def test_standard(self):
  with patch.object(s,'package_installed',return_value=False),patch.object(s,'pillow_version',return_value='11'),patch.object(s,'php_ready',return_value='8.4'),patch.object(s,'dependency_checks',return_value=[]),patch.object(s.node_runtime,'provision') as provision,patch.object(s,'run') as run:
   s.install_dependencies(False,Mock());provision.assert_not_called();self.assertNotIn('npm',run.call_args.args[0])
 def test_failure(self):
  with patch.object(s,'package_installed',return_value=True),patch.object(s,'pillow_version',return_value='11'),patch.object(s,'php_ready',return_value='8.4'),patch.object(s.node_runtime,'provision',side_effect=ValueError('No Studio database created')),patch.object(s,'run'):
   with self.assertRaisesRegex(ValueError,'No Studio database created'): s.install_dependencies(True,Mock())
 def test_upgrade(self):
  m=dict(world='sargon_acore_world',database='sargon_acore_creationstudio',version=p.VERSION)
  self.assertEqual(p.VERSION,i.VERSION); self.assertIn('3.0.0-rc12-preview5.3',p.WRITE_VERSIONS)
  self.assertEqual({g for g in p.expected(m) if '`item_template`' not in g},p.expected(dict(m,version='3.0.0-rc12-preview5.3')))

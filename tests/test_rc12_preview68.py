# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from unittest.mock import Mock, patch
from pathlib import Path
from tempfile import TemporaryDirectory
import importlib.util
import artwork
import standalone as s
import release, publishing

class Preview68(unittest.TestCase):
    def test_missing_pillow_preflight_is_read_only(self):
        with patch.object(artwork,'pillow_version',return_value=None), patch.object(artwork,'validate_artwork') as validate:
            artwork.validate_artwork_preflight(s.BASE/'public')
            validate.assert_not_called()
            with TemporaryDirectory() as d, self.assertRaisesRegex(ValueError,'Missing bundled banner'):
                artwork.validate_artwork_preflight(d)

    def test_pillow_present_preflight_validates(self):
        with patch.object(artwork,'pillow_version',return_value='11.3.0'), patch.object(artwork,'validate_artwork') as validate:
            artwork.validate_artwork_preflight(s.BASE/'public')
            validate.assert_called_once_with(s.BASE/'public')

    def test_automatic_install_all_profiles(self):
        for maps in (False,True):
            with self.subTest(maps=maps), patch.object(s,'pillow_version',return_value='11.3.0'), patch.object(s,'package_installed',return_value=False),patch.object(s,'php_ready',return_value='8.4'),patch.object(s,'dependency_checks',return_value=[]), patch.object(s,'run') as run, patch.object(s.node_runtime,'provision',return_value=dict(node='v22.24.0',npm='10.9.9',bin='/usr/bin')):
                log=Mock()
                s.install_dependencies(maps,log)
                self.assertEqual(run.call_args_list[0].args[0],['apt-get','update'])
                self.assertIn('python3-pil',run.call_args_list[1].args[0])
                log.assert_any_call('Pillow verified: 11.3.0')

    def test_unusable_after_apt_stops(self):
        with patch.object(s,'pillow_version',return_value=None),patch.object(s,'package_installed',return_value=False), patch.object(s,'run'), patch.object(s.node_runtime,'provision') as node:
            with self.assertRaisesRegex(ValueError,'No Studio database created'):
                s.install_dependencies(True,Mock())
            node.assert_not_called()

    def test_artwork_failure_before_viewer_or_database(self):
        keys='core dbc terrain client locale world database user admin profile maps viewer mode subnet sql reuse'.split()
        values=dict.fromkeys(keys)
        values.update(maps=True,sql=Mock())
        with patch.object(s,'preflight',return_value=values), patch.object(s,'install_dependencies') as deps, patch.object(s,'validate_artwork',side_effect=ValueError('bad image')), patch.object(s,'prepare') as prepare, patch.object(s.shutil,'copytree') as copy:
            with self.assertRaisesRegex(ValueError,'bad image'):
                s.install({},Mock())
            deps.assert_called_once()
            prepare.assert_not_called()
            copy.assert_not_called()
            values['sql'].assert_not_called()

    def test_preflight_exception_is_json_error(self):
        spec=importlib.util.spec_from_file_location('installer_server',Path(__file__).resolve().parents[1]/'installer-server.py')
        server=importlib.util.module_from_spec(spec)
        spec.loader.exec_module(server)
        h=Mock()
        h.authorized.return_value=True
        h.headers={'Origin':'http://localhost:8080','Content-Length':'22'}
        h.rfile.read.return_value=b'{"profile":"complete"}'
        h.path='/api/validate'
        with patch.object(server.detach,'state',return_value=None), patch.object(server.lifecycle,'status',return_value={'pending':None}), patch.object(server,'inspect',return_value={'status':'none'}), patch.object(server,'installation_lock'), patch.object(s,'preflight',side_effect=ModuleNotFoundError('private data')):
            server.Handler.do_POST(h)
        h.reply.assert_called_once_with({'error':'Preflight failed: ModuleNotFoundError; check paths, MySQL and dependencies'},400)

    def test_upgrade_67_grants_unchanged(self):
        old='3.0.0-rc12-preview6.7'
        for versions in (release.WRITE_VERSIONS,release.LOOT_VERSIONS,release.ITEM_VERSIONS,release.SUPPORTED_VERSIONS):
            self.assertIn(old,versions)
        m=dict(world='acore_world',database='acore_creationstudio',version=old)
        self.assertEqual(publishing.expected(m),publishing.expected(dict(m,version='3.0.0')))

# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import hashlib
import importlib.util
import io
from pathlib import Path
import subprocess
import tarfile
import tempfile
import unittest
from unittest.mock import Mock, patch
import node_runtime as n
import standalone as s
import release, publishing

class RuntimeTests(unittest.TestCase):
    def test_versions(self):
        for v in ('v20.19.2','v22.0.0','v22.11.9','invalid',''):
            self.assertFalse(n.node_version_ok(v))
        for v in ('v22.12.0','v22.24.0','v24.1.0'):
            self.assertTrue(n.node_version_ok(v))

    def test_reuse_compatible_system(self):
        good=dict(bin='/usr/bin',node='v22.24.0',npm='10.9.9',npx='10.9.9',ready=True)
        with patch.object(n,'private_probe',return_value=None),patch.object(n,'probe',return_value=good):
            run=Mock()
            self.assertEqual(n.provision(run,Mock()),good)
            run.assert_not_called()

    def test_signed_manifest_hash(self):
        with tempfile.TemporaryDirectory() as tmp:
            p=Path(tmp); archive=p/'node.tar.xz'; manifest=p/'SHASUMS256.txt'
            archive.write_bytes(b'test binary')
            manifest.write_text(hashlib.sha256(archive.read_bytes()).hexdigest()+'  node.tar.xz\n')
            n.verify_manifest(manifest,'node.tar.xz',archive)
            archive.write_bytes(b'modified')
            with self.assertRaisesRegex(ValueError,'checksum mismatch'): n.verify_manifest(manifest,'node.tar.xz',archive)

    def test_signer_pin(self):
        good=next(iter(n.SIGNERS))
        line='[GNUPG:] VALIDSIG '+good+' 2026-12-09 1 0 4 0 22 8 01 '+good
        self.assertTrue(n.trusted_signature(line))
        self.assertFalse(n.trusted_signature(line.replace(good,'0'*40)))
        self.assertFalse(n.trusted_signature('[GNUPG:] GOODSIG '+good))

    def test_provision_from_signed_fixture_and_reuse(self):
        with tempfile.TemporaryDirectory() as tmp:
            root=Path(tmp)/'runtime'; private=root/'nodejs'
            name=f'node-v{n.VERSION}-linux-x64'; archive=name+'.tar.xz'
            payload=io.BytesIO()
            with tarfile.open(fileobj=payload,mode='w:xz') as tf:
                for x in (name,name+'/bin'):
                    t=tarfile.TarInfo(x);t.type=tarfile.DIRTYPE;t.mode=0o755;tf.addfile(t)
                t=tarfile.TarInfo(name+'/bin/node');t.mode=0o755;t.size=1;tf.addfile(t,io.BytesIO(b'x'))
            data=payload.getvalue();fpr=next(iter(n.SIGNERS));calls=[]
            def runner(args,**kwargs):
                calls.append(args)
                if args[0]=='curl':
                    out=Path(args[args.index('--output')+1])
                    out.write_bytes(data if out.name==archive else b'fixture')
                    return subprocess.CompletedProcess(args,0)
                if args[0]=='gpgv':
                    Path(args[args.index('--output')+1]).write_text(hashlib.sha256(data).hexdigest()+'  '+archive+'\n')
                    return subprocess.CompletedProcess(args,0,stdout=f'[GNUPG:] VALIDSIG {fpr} 2026-12-09 1 0 4 0 22 8 01 {fpr}')
                raise AssertionError(args)
            def probe(bin_dir):
                ready=(Path(bin_dir)/'node').is_file()
                return dict(bin=str(bin_dir),node='v'+n.VERSION if ready else 'v20.19.2',npm='10.9.9',npx='10.9.9',ready=ready and str(bin_dir).startswith(str(root)))
            with patch.object(n,'ROOT',root),patch.object(n,'PRIVATE',private),patch.object(n,'secure_directory'),patch.object(n,'verify_runtime_tree'),patch.object(n.platform,'machine',return_value='x86_64'),patch.object(n,'probe',side_effect=probe):
                r=n.provision(runner,Mock())
                self.assertEqual(r['bin'],str(private/'bin'))
                self.assertTrue((private/'bin/node').exists())
                self.assertFalse(any(root.glob('.node-*')))
                self.assertEqual([a[0] for a in calls],['curl','curl','gpgv','curl'])
                n.provision(lambda *a,**kw:self.fail('Already installed'),Mock())

    def test_invalid_signature_does_not_publish(self):
        with tempfile.TemporaryDirectory() as t:
            root=Path(t)/'runtime'; private=root/'nodejs'
            with patch.object(n,'ROOT',root),patch.object(n,'PRIVATE',private),patch.object(n,'secure_directory'),patch.object(n,'select',return_value=None),patch.object(n.platform,'machine',return_value='x86_64'):
                def runner(args,**kw):
                    if args[0]=='gpgv': return subprocess.CompletedProcess(args,0,stdout='[GNUPG:] GOODSIG unknown')
                with self.assertRaisesRegex(ValueError,'not from a pinned'):n.provision(runner,Mock())
                self.assertFalse(private.exists());self.assertFalse(any(root.glob('.node-*')))

    def test_node_commands_keep_runtime_path(self):
        runtime={'bin':'/opt/creationstudio-runtime/nodejs/bin'}
        with patch.object(s,'run') as run:
            s.run_node(runtime,['npm','ci'],cwd=Path('/tmp'))
            self.assertEqual(run.call_args.args[0],[runtime['bin']+'/npm','ci'])
            self.assertEqual(run.call_args.kwargs['env']['PATH'].split(':')[0],runtime['bin'])

class InstallerTests(unittest.TestCase):
    def server(self):
        spec=importlib.util.spec_from_file_location('installer69',Path(__file__).resolve().parents[1]/'installer-server.py')
        m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m);return m

    def test_dependency_job_routes_and_serialization(self):
        m=self.server();h=Mock();h.authorized.return_value=True;h.headers={'Origin':'http://localhost:8080','Content-Length':'22'};h.path='/api/dependencies';h.rfile.read.return_value=b'{"profile":"complete"}'
        with patch.object(m,'inspect',return_value={'status':'none'}),patch.object(m.detach,'state',return_value=None),patch.object(m.lifecycle,'status',return_value={'pending':None}),patch.object(m.installation_identity,'inventory',return_value={'blocked':False}),patch.object(m.threading,'Thread') as thread:
            m.Handler.do_POST(h)
            h.reply.assert_called_once_with({'status':'running'})
            self.assertEqual(m.deps_job['profile'],'complete')
            self.assertEqual(thread.call_args.kwargs['args'],({'profile':'complete'},False,True))
            h.reply.reset_mock();h.path='/api/workflow';m.Handler.do_POST(h)
            h.reply.assert_called_once_with({'error':'Dependency correction is running; wait for it to finish'},409)

    def test_dependency_correction_requires_origin(self):
        m=self.server();h=Mock();h.authorized.return_value=True;h.headers={'Origin':'http://wronghost'};h.path='/api/dependencies'
        m.Handler.do_POST(h);h.reply.assert_called_once_with({'error':'Forbidden'},403)

    def test_version_and_grants(self):
        old='3.0.0-rc12-preview6.8'
        for versions in (release.WRITE_VERSIONS,release.LOOT_VERSIONS,release.ITEM_VERSIONS,release.SUPPORTED_VERSIONS): self.assertIn(old,versions)
        meta=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version=old)
        self.assertEqual(publishing.expected(meta),publishing.expected(dict(meta,version=release.VERSION)))

    def test_failure_stays_visible_on_refresh(self):
        html=Path('installer/index.html').read_text()
        self.assertIn("if(!review&&['running','failed','complete'].includes(j.status)){showInstallJob(j);return;}",html)
        self.assertNotIn("if(j.status==='failed')recoveryScreen()",html)
        self.assertIn('Review recovery / retry',html)
        self.assertIn('Install / Correct Dependencies',html)

if __name__=='__main__':unittest.main()

# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest, importlib.util, json, threading, http.client
from unittest.mock import patch
from standalone import validate_admin
spec=importlib.util.spec_from_file_location('installer_server','installer-server.py'); server=importlib.util.module_from_spec(spec); spec.loader.exec_module(server)
class PasswordTest(unittest.TestCase):
 def test_invalid(self):
  for v in (None,123,'','a'*11,'é'*6,'a'*73,'a'*12+'\0','\ud800'*12):
   with self.assertRaises(ValueError): validate_admin(v)
 def test_valid(self):
  for v in ('a'*12,'a'*72,'é'*12,'😀'*18): self.assertEqual(validate_admin(v),v)
 def test_api_reject_then_retry(self):
  with server.ThreadingHTTPServer(('127.0.0.1',0),server.Handler) as httpd, patch.object(server,'inspect',return_value={'status':'none'}), patch.object(server,'worker') as worker, patch.object(server.standalone,'preflight',side_effect=lambda c: validate_admin(c.get('admin'))), patch.object(server,'installation_lock',side_effect=__import__('contextlib').nullcontext):
   t=threading.Thread(target=httpd.serve_forever,daemon=True); t.start()
   try:
    def post(p,profile="complete"):
     c=http.client.HTTPConnection('127.0.0.1',httpd.server_port); c.request('POST','/api/workflow',json.dumps({'admin':p,'profile':profile}),{'Host':server.HOST,'Origin':'http://'+server.HOST,'Cookie':'cs_session='+server.SESSION}); r=c.getresponse(); result=(r.status,json.loads(r.read())); c.close(); return result
    self.assertEqual(post('a'*12,'standard')[0],400); self.assertEqual(server.job['status'],'idle'); worker.assert_not_called()
    self.assertEqual(post('')[0],400); self.assertEqual(server.job['status'],'idle'); worker.assert_not_called()
    self.assertEqual(post('a'*12)[0],200); self.assertEqual(server.job['status'],'running')
   finally: httpd.shutdown(); t.join(); server.job.update(status='idle')

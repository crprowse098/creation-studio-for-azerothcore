# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import json
import subprocess
import unittest
from unittest.mock import patch
from pathlib import Path
from server_address import completion_access, completion_message

def iface(name, *addresses):
    return {'ifname':name, 'addr_info':[{'local':a} for a in addresses]}

class ServerAddressTest(unittest.TestCase):
    def network(self, subnet, interfaces, routes):
        with patch('server_address._ip_json', side_effect=[interfaces,routes]):
            return completion_access('network',subnet)

    def test_local_tunnel(self):
        with patch('server_address._ip_json') as ip:
            access=completion_access('local')
            self.assertEqual(access['url'],'http://localhost:8088/creationstudio/')
            self.assertIn('SSH tunnel',completion_message(access))
            ip.assert_not_called()

    def test_lan_prefers_client_subnet(self):
        access=self.network('192.168.0.0/24',
            [iface('lo','127.0.0.1'),iface('eth0','10.0.0.2'),iface('eth1','192.168.0.50')],
            [{'dev':'eth0'}])
        self.assertEqual(access['url'],'http://192.168.0.50/creationstudio/')
        self.assertNotIn('SSH tunnel',completion_message(access))

    def test_routed_client_subnet(self):
        access=self.network('172.20.10.0/23',
            [iface('docker0','172.17.0.1'),iface('ens192','172.20.40.28')],
            [{'dev':'ens192','metric':100}])
        self.assertEqual(access['url'],'http://172.20.40.28/creationstudio/')

    def test_ipv6(self):
        access=self.network('fd00::/64',[iface('eth0','fd00::123')],[])
        self.assertEqual(access['url'],'http://[fd00::123]/creationstudio/')

    def test_multiple_without_route(self):
        access=self.network('192.168.0.0/24',[iface('eth0','10.0.0.2'),iface('eth1','10.1.0.2')],[])
        self.assertIsNone(access['url'])
        self.assertIn('SERVER-IP',completion_message(access))

    def test_missing_ip_command_falls_back(self):
        def run(args,**kwargs):
            if args[0]=='ip': raise FileNotFoundError()
            return subprocess.CompletedProcess(args,0,'127.0.0.1 169.254.2.3 192.168.0.50\n','')
        with patch('server_address.subprocess.run', side_effect=run):
            self.assertEqual(completion_access('network','192.168.0.0/24')['url'],
                             'http://192.168.0.50/creationstudio/')

    def test_no_usable_address(self):
        with patch('server_address._ip_json',return_value=[]), patch('server_address.subprocess.run',side_effect=OSError()):
            self.assertIsNone(completion_access('network','192.168.0.0/24')['url'])

    def test_both_completion_views_use_backend_result(self):
        html=Path('installer/index.html').read_text()
        self.assertIn("renderAccess(el('completeaccess'),completedAccess)",html)
        self.assertIn("completedAccess=j.access;renderAccess(add('p',''),completedAccess)",html)
        self.assertNotIn('http://localhost/creationstudio/',html)
        self.assertIn("state['access']=resume(log)",Path('installer-server.py').read_text())
        self.assertIn("state['access']=install(cfg,log)",Path('installer-server.py').read_text())

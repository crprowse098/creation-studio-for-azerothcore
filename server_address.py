# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Detect the installer host's address without contacting external services."""
import ipaddress
import json
import subprocess


def _ip_json(*args):
    try:
        result = subprocess.run(['ip', '-j', *args], capture_output=True,
                                text=True, check=True, timeout=3)
        return json.loads(result.stdout)
    except (OSError, subprocess.SubprocessError, ValueError):
        return []


def _address(value, family):
    try:
        address = ipaddress.ip_address(value)
        if (address.version == family and not address.is_loopback
                and not address.is_link_local and not address.is_unspecified
                and not address.is_multicast):
            return address
    except (ValueError, TypeError):
        pass
    return None


def detect_server_address(subnet):
    """Prefer the allowed clients' subnet, then the default-route interface."""
    network = ipaddress.ip_network(subnet)
    family = network.version
    flag = '-4' if family == 4 else '-6'
    candidates = []
    for interface in _ip_json(flag, 'address', 'show', 'up', 'scope', 'global'):
        for record in interface.get('addr_info', []):
            if set(record.get('flags', [])) & {'tentative', 'dadfailed', 'deprecated'}:
                continue
            address = _address(record.get('local'), family)
            if address is not None:
                candidates.append((address, interface.get('ifname')))
    if not candidates:
        # hostname -I is local-only as well; it is available on Debian even
        # if iproute2 is missing. Never resolve the hostname through DNS.
        try:
            result = subprocess.run(['hostname', '-I'], capture_output=True,
                                    text=True, check=True, timeout=3)
            for value in result.stdout.split():
                address = _address(value, family)
                if address is not None:
                    candidates.append((address, None))
        except (OSError, subprocess.SubprocessError):
            pass
    if not candidates:
        return None
    defaults = sorted(_ip_json(flag, 'route', 'show', 'default'),
                      key=lambda route: route.get('metric', 0))
    for address, _ in candidates:
        if address in network:
            return str(address)
    for route in defaults:
        for address, _ in candidates:
            if str(address) == route.get('prefsrc'):
                return str(address)
        for address, interface in candidates:
            if interface and interface == route.get('dev'):
                return str(address)
    # Do not guess which interface to use on a multi-homed host without a
    # matching network or default route.
    if len({address for address, _ in candidates}) == 1:
        return str(candidates[0][0])
    return None


def completion_access(mode, subnet=''):
    if mode == 'local':
        return {'url': 'http://localhost:8088/creationstudio/', 'mode': 'local'}
    address = detect_server_address(subnet)
    if address:
        host = '[' + address + ']' if ':' in address else address
        return {'url': 'http://' + host + '/creationstudio/', 'mode': 'network'}
    return {'url': None, 'mode': 'network'}


def completion_message(access):
    if not access['url']:
        return 'Server IP could not be determined automatically. Open http://SERVER-IP/creationstudio/ using the server LAN address.'
    suffix = ' through your SSH tunnel.' if access['mode'] == 'local' else '.'
    return 'Open ' + access['url'] + suffix

# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Select a compatible Node/npm pair or provision a signed, private Node release.

Never change system Node packages, apt repositories, or the global PATH.
Official release verification: https://github.com/nodejs/node#verifying-binaries
"""
import hashlib
import os
from pathlib import Path
import platform
import re
import stat
import subprocess
import tarfile
import tempfile

ROOT=Path('/opt/creationstudio-runtime')
PRIVATE=ROOT/'nodejs'
VERSION='22.24.0'
KEYRING='https://github.com/nodejs/release-keys/raw/refs/heads/main/gpg/pubring.kbx'
# Primary fingerprints published by the Node.js project, including recent
# rotated keys. Do not trust an arbitrary signer in a downloaded keyring.
SIGNERS=frozenset('''
5BE8A3F6C8A5C01D106C0AD820B1A390B168D356
DD792F5973C6DE52C432CBDAC77ABFA00DDBF2B7
F97B429D4DB00B9643F6A4C645D265CD0412B8B5
890C08DB8579162FEE0DF9DB8BEAB4DFCF555EF4
C82FA3AE1CBEDC6BE46B9360C43CEC45C17AB93C
108F52B48DB57BB0CC439B2997B01419BD92F80A
655F3B5C1FB3FA8D1A0CA6BDE4A7D232B936D2FD
A363A499291CBBC940DD62E41F10027AF002F8B0
C0D6248439F1D5604AAFFB4021D900FFDB233756
4ED778F539E3634C779C87C6D7062848A1AB005C
CC68F5A3106FF448322E48ED27F5E38D5B0A215F
61FC681DFB92A079F1685E77973F295594EC4689
'''.split())

def node_version_ok(version):
    m=re.fullmatch(r'v?(\d+)\.(\d+)\.(\d+)',version or '')
    return bool(m and tuple(map(int,m.groups())) >= (22,12,0))

def environment(bin_dir):
    # A matching npm/npx and the selected node must remain first, including
    # subprocesses launched by npm's env-node shebangs.
    env=dict(os.environ, PATH=str(bin_dir)+':/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin')
    for name in ('NODE_OPTIONS','NODE_PATH','NPM_CONFIG_PREFIX','npm_config_prefix'):
        env.pop(name,None)
    return env

def probe(bin_dir):
    bin_dir=Path(bin_dir)
    def version(tool):
        try:
            p=subprocess.run([str(bin_dir/tool),'--version'],env=environment(bin_dir),capture_output=True,text=True,timeout=8,check=True)
            return p.stdout.strip()[:80]
        except (OSError,subprocess.SubprocessError): return None
    node=version('node')
    npm=version('npm') if node else None
    npx=version('npx') if node and npm else None
    return dict(bin=str(bin_dir),node=node,npm=npm,npx=npx,ready=node_version_ok(node) and bool(npm and npx))

def secure_directory(p):
    p=Path(p)
    st=p.lstat()
    if not stat.S_ISDIR(st.st_mode) or st.st_uid!=0 or st.st_mode & 0o022:
        raise ValueError('Unsafe runtime directory: '+str(p))

def verify_runtime_tree(root):
    root=Path(root)
    secure_directory(root)
    for p in root.rglob('*'):
        st=p.lstat()
        if st.st_uid!=0:
            raise ValueError('Private runtime contains non-root-owned files')
        if stat.S_ISLNK(st.st_mode):
            if not p.resolve().is_relative_to(root.resolve()):
                raise ValueError('Private runtime link escapes its directory')
        elif not (stat.S_ISREG(st.st_mode) or stat.S_ISDIR(st.st_mode)) or st.st_mode & 0o022:
            raise ValueError('Private runtime contains unsafe permissions or file types')

def private_probe():
    if not os.path.lexists(PRIVATE): return None
    secure_directory(ROOT.parent); secure_directory(ROOT); secure_directory(PRIVATE/'bin'); verify_runtime_tree(PRIVATE)
    return probe(PRIVATE/'bin')

def select():
    p=private_probe()
    if p and p['ready']: return p
    for b in ('/usr/bin','/usr/local/bin'):
        p=probe(b)
        if p['ready']: return p
    return None

def status():
    try:
        p=select()
        if p: return p
        p=probe('/usr/bin')
        if not p['node']: p=probe('/usr/local/bin')
        p['ready']=False
        return p
    except (ValueError,OSError):
        return dict(bin=str(PRIVATE/'bin'),node=None,npm=None,npx=None,ready=False,error='Unsafe private runtime path; inspect it before retrying.')

def trusted_signature(status_text):
    for line in status_text.splitlines():
        fields=line.split()
        if fields[:2]==['[GNUPG:]','VALIDSIG'] and ((len(fields)>=12 and fields[-1] in SIGNERS) or (len(fields)==11 and fields[2] in SIGNERS)):
            return True
    return False

def verify_manifest(path, filename, archive):
    matches=[]
    for line in path.read_text(encoding='ascii').splitlines():
        m=re.fullmatch(r'([a-fA-F0-9]{64}) [ *](\S+)',line)
        if m and m.group(2)==filename: matches.append(m.group(1).lower())
    if len(matches)!=1: raise ValueError('Signed Node.js manifest has no unique archive checksum')
    with archive.open('rb') as f: digest=hashlib.file_digest(f,'sha256').hexdigest()
    if digest!=matches[0]: raise ValueError('Node.js archive checksum mismatch; nothing installed')

def provision(run,log):
    selected=select()
    if selected: return selected
    if os.path.lexists(PRIVATE):
        raise ValueError('Private Node.js runtime is incomplete or incompatible; inspect '+str(PRIVATE)+' before retrying. No Studio database created.')
    arch={'x86_64':'x64','aarch64':'arm64'}.get(platform.machine())
    if not arch: raise ValueError('No private Node.js binary for this CPU architecture')
    secure_directory(ROOT.parent)
    if not os.path.lexists(ROOT): ROOT.mkdir(mode=0o755)
    secure_directory(ROOT)
    name=f'node-v{VERSION}-linux-{arch}'
    filename=name+'.tar.xz'
    url=f'https://nodejs.org/dist/v{VERSION}/'
    log(f'Installing private Node.js {VERSION}; system Node.js and npm packages will not be changed')
    try:
        with tempfile.TemporaryDirectory(prefix='.node-',dir=ROOT) as tmp:
            p=Path(tmp)
            def fetch(src,dst,maxsize):
                run(['curl','--fail','--silent','--show-error','--location','--proto','=https','--proto-redir','=https','--connect-timeout','15','--max-time','600','--max-filesize',str(maxsize),'--output',str(dst),src])
            fetch(KEYRING,p/'nodejs.kbx',8*1024*1024)
            fetch(url+'SHASUMS256.txt.asc',p/'SHASUMS256.txt.asc',1024*1024)
            verify=run(['gpgv','--status-fd','1','--keyring',str(p/'nodejs.kbx'),'--output',str(p/'SHASUMS256.txt'),str(p/'SHASUMS256.txt.asc')],capture_output=True,text=True)
            if not trusted_signature(verify.stdout):
                raise ValueError('Node.js release signature not from a pinned release signer')
            fetch(url+filename,p/filename,100*1024*1024)
            verify_manifest(p/'SHASUMS256.txt',filename,p/filename)
            log('Node.js release signature and SHA-256 archive checksum verified')
            # Python 3.13 data filter rejects escaping paths and unsafe links.
            with tarfile.open(p/filename,'r:xz') as tf:
                if any(m.name.split('/')[0]!=name for m in tf.getmembers()):
                    raise ValueError('Unexpected Node.js archive layout')
                tf.extractall(p,filter='data')
            staged=p/name
            verify_runtime_tree(staged); secure_directory(staged/'bin')
            ready=probe(staged/'bin')
            if not ready['ready'] or ready['node']!='v'+VERSION:
                raise ValueError('Private Node.js runtime failed its version or npm check')
            # Publish only after the complete verified tree is usable.
            os.rename(staged,PRIVATE)
    except (OSError,subprocess.SubprocessError,tarfile.TarError) as e:
        raise ValueError('Private Node.js setup failed ('+type(e).__name__+'); check HTTPS access to nodejs.org and github.com and the release verification log. No Studio database created.') from e
    ready=private_probe()
    if not ready or not ready['ready']: raise ValueError('Private Node.js verification failed')
    return ready

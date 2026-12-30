#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Private, authenticated installation and maintenance wizard."""
import os, secrets, hmac, json, time, platform, shutil, sys
from pathlib import Path
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from http.cookies import SimpleCookie
from backend import detect
import standalone
import location_readiness
import realm_discovery
import installation_identity
import adoption
import maintenance
import detach
import lifecycle
import failed_install
from standalone import install
from recovery import inspect, resume, installation_lock
import threading, subprocess, re
STAGES=["Preflight passed","Validating MPQ archives","Creating dedicated database","Deploying application","Extracting MPQ client assets","Generating terrain maps","Generating map overlays","Importing mount data","Compiling creature","Configuring services","Configuring Apache","Installation complete"]
job={"status":"idle","log":"Ready"}
deps_job={"status":"idle","log":"Ready"}
lock=threading.Lock()
def worker(cfg, recovering=False, dependency_only=False):
    state=deps_job if dependency_only else job
    try:
        with installation_lock():
            original=standalone.run
            logfile=Path('/var/log/creationstudio-install.log')
            fd=os.open(logfile,os.O_WRONLY|os.O_CREAT|os.O_APPEND|os.O_NOFOLLOW,0o600)
            def log(m):
                line=str(m).strip()
                if not line: return
                state['log']=(state['log']+'\n'+line)[-80000:]
                os.write(fd,(time.strftime('%Y-%m-%d %H:%M:%S ')+line+'\n').encode())
                for i,prefix in enumerate(STAGES):
                    if line.startswith(prefix): state['stage']=i
                match=re.search(r'(\d+)/(\d+) archives \| (\d+) files \| (\d+) MB \| (.*)',line)
                if match: state['extract']=dict(zip(('done','total','files','mb','archive'),match.groups()))
            def streaming(args,**kw):
                if any(k in kw for k in ('input','capture_output','stdout','stderr')): return original(args,**kw)
                # Lock descriptor is inherited through the original wrapper for non-streamed calls;
                # streaming children retain it via the lock context's exported descriptor.
                with subprocess.Popen(args,stdout=subprocess.PIPE,stderr=subprocess.STDOUT,text=True,errors='replace',bufsize=1,pass_fds=(standalone.lock_fd,),**kw) as proc:
                    for line in proc.stdout: log(line)
                    if proc.wait(): raise subprocess.CalledProcessError(proc.returncode,args)
            standalone.run=streaming
            try:
                if dependency_only: standalone.install_dependencies(cfg["profile"] in ("maps","complete"),log)
                elif recovering: state['access']=resume(log)
                else: state['access']=install(cfg,log)
            finally:
                standalone.run=original
                os.close(fd)
        state["status"]="complete"
    except Exception as e:
        state.update(status="failed",log=state["log"]+"\nInstallation failed: "+type(e).__name__+(": "+str(e) if isinstance(e, ValueError) else "")+". Inspect terminal output; preserve extracted assets; use documented recovery if applicable.")
        try:
            fd=os.open('/var/log/creationstudio-install.log',os.O_WRONLY|os.O_CREAT|os.O_APPEND|os.O_NOFOLLOW,0o600)
            with os.fdopen(fd,'a') as f:
                f.write(time.strftime('%Y-%m-%d %H:%M:%S ') + state['log'].splitlines()[-1] + '\n')
        except OSError: pass
        import traceback; traceback.print_exc()
    finally:
        cfg.clear()
BASE=Path(__file__).resolve().parent
TOKEN=secrets.token_urlsafe(32)
SESSION=secrets.token_urlsafe(32)
HOST='localhost:8080'
last=time.monotonic()
class Handler(SimpleHTTPRequestHandler):
    def __init__(self,*a,**kw): super().__init__(*a,directory=str(BASE/'installer'),**kw)
    def log_message(self,*args): pass
    def end_headers(self):
        self.send_header('Cache-Control','no-store'); self.send_header('Referrer-Policy','no-referrer'); self.send_header('X-Frame-Options','DENY'); self.send_header('X-Content-Type-Options','nosniff'); super().end_headers()
    def reply(self,data,code=200):
        b=json.dumps(data).encode(); self.send_response(code); self.send_header('Content-Type','application/json'); self.send_header('Content-Length',str(len(b))); self.end_headers(); self.wfile.write(b)
    def authorized(self):
        global last
        if self.headers.get('Host')!=HOST: return False
        try:
            c=SimpleCookie(self.headers.get('Cookie','')); ok=hmac.compare_digest(c['cs_session'].value,SESSION)
        except (KeyError,ValueError): return False
        if ok: last=time.monotonic()
        return ok
    def do_GET(self):
        global last
        if self.headers.get('Host')==HOST and hmac.compare_digest(self.path,'/start/'+TOKEN):
            last=time.monotonic(); self.send_response(303); self.send_header('Location','/'); self.send_header('Set-Cookie',f'cs_session={SESSION}; HttpOnly; SameSite=Strict; Path=/'); self.end_headers(); return
        if not self.authorized(): return self.reply({'error':'Open the private installer URL from your terminal'},403)
        if self.path=='/api/system':
            try:
                return self.reply({'os':platform.freedesktop_os_release().get('PRETTY_NAME','Unknown'),'architecture':platform.machine(),'cpu':os.cpu_count(),'free_gib':round(shutil.disk_usage('/opt').free/2**30,1),'checks':standalone.dependency_checks(),'azerothcore':detect()})
            except Exception as exc:
                return self.reply({'error':'System check failed: '+type(exc).__name__},400)
        if self.path=='/api/dependency-job': return self.reply(dict(deps_job))
        if self.path=='/api/backups':
            try: return self.reply({'backups':maintenance.backup_inventory()})
            except (OSError,ValueError): return self.reply({'error':'Backup inventory failed'},400)
        if self.path=='/api/installations':
            try:
                inv=installation_identity.inventory(); life=lifecycle.status(); detached=detach.state()
                return self.reply(dict(inv, detached=detached, lifecycle=life, failed_cleanup_eligible=failed_install.eligible(inv) and not any(life.values()) and not detached))
            except (OSError,ValueError,subprocess.SubprocessError): return self.reply({'error':'Installation inventory failed; no changes made'},400)
        if self.path=='/api/realms':
            try: return self.reply({'realms':realm_discovery.discover()})
            except (OSError,ValueError,subprocess.SubprocessError): return self.reply({'error':'Local MySQL discovery failed'},400)
        if self.path=='/api/job':
            result=dict(job,stages=STAGES,elapsed=max(0,int(time.monotonic()-job.get('started',time.monotonic()))))
            try:
                d=json.loads(Path(str(standalone.ASSETS)+'.mpq-checkpoint.json').read_text())
                result['checkpoint']=dict(done=d['completed'],total=len(json.loads(d['fingerprint'])))
            except (OSError,ValueError,KeyError,TypeError): pass
            return self.reply(result)
        if self.path=='/api/recovery': return self.reply(inspect() if job['status']!='running' else {'status':'running'})
        if self.path not in ('/','/index.html','/header.webp','/features.webp','/field-help.js','/form-support.css','/about.html','/LICENSE.txt','/NOTICE.txt','/THIRD-PARTY-NOTICES.txt'): return self.reply({'error':'Not found'},404)
        return super().do_GET()
    def do_HEAD(self): self.reply({'error':'Not supported'},405)
    def do_POST(self):
        if not self.authorized() or self.headers.get('Origin')!='http://'+HOST: return self.reply({'error':'Forbidden'},403)
        if self.path not in ('/api/workflow','/api/resume','/api/validate','/api/location','/api/location-enable','/api/adopt','/api/maintenance','/api/dependencies'): return self.reply({'error':'Not found'},404)
        try:
            n=int(self.headers.get('Content-Length','0'))
            if not 0<n<16384: raise ValueError()
            cfg=json.loads(self.rfile.read(n))
            if not isinstance(cfg,dict): raise ValueError()
        except (ValueError,TypeError): return self.reply({'error':'Invalid configuration'},400)
        with lock:
            if deps_job['status']=='running': return self.reply({'error':'Dependency correction is running; wait for it to finish'},409)
            if self.path=='/api/dependencies':
                if job['status'] in ('running','complete'): return self.reply({'error':'Installation active or completed'},409)
                if cfg.get('profile') != 'complete': return self.reply({'error':'New installations use the Complete profile.'},400)
                try:
                    if inspect()['status']!='none' or detach.state() or lifecycle.status()['pending']: raise ValueError('Resolve pending installation or lifecycle recovery first')
                    inv=installation_identity.inventory()
                    if inv['blocked'] and not lifecycle.fresh_allowed(inv): raise ValueError('Existing installation requires maintenance; no dependencies changed')
                except Exception as exc:
                    return self.reply({'error':str(exc) if isinstance(exc,ValueError) else 'Dependency preflight failed: '+type(exc).__name__},400)
                deps_job.update(status='running',log='Checking and correcting dependencies',profile=cfg['profile'],started=time.monotonic())
                threading.Thread(target=worker,args=({'profile':cfg['profile']},False,True),daemon=False).start()
                return self.reply({'status':'running'})
            if self.path!='/api/maintenance' and (detach.state() or lifecycle.status()['pending']): return self.reply({'error':'Reinstall detached application first'},409)
            if self.path=='/api/maintenance':
                if lifecycle.status()["pending"] and cfg.get("operation")!="RECOVER": return self.reply({"error":"Recover pending lifecycle operation first"},409)
                if job['status'] not in ('idle','failed'): return self.reply({'error':'Job active'},409)
                try:
                    if cfg.get('operation')=='RECOVER_FAILED':
                        with installation_lock(): result=failed_install.cleanup(cfg)
                        job.update(status='idle',log='Ready after recovery')
                        return self.reply(result)
                    if job['status']!='idle': return self.reply({'error':'Restart installer before other maintenance'},409)
                    with installation_lock(): result=lifecycle.run(cfg) if cfg.get("operation") in lifecycle.OPS else detach.detach(cfg) if cfg.get("operation") in ("UNINSTALL","REINSTALL") else maintenance.maintain(cfg) if not detach.state() and not lifecycle.status()["pending"] else (_ for _ in ()).throw(ValueError("Reinstall detached application first"))
                    return self.reply(result)
                except Exception as e:
                    return self.reply({'error':str(e) if isinstance(e,ValueError) else ('Maintenance command failed: '+Path(str(e.cmd[0])).name+' (exit '+str(e.returncode)+'). Check installer output and recovery state.' if isinstance(e,subprocess.CalledProcessError) and isinstance(e.cmd,(list,tuple)) else 'Maintenance failed: '+type(e).__name__+'; inspect recovery state')},400)
            if self.path=='/api/adopt':
                if job['status']!='idle': return self.reply({'error':'Job active'},409)
                try:
                    with installation_lock(): result=adoption.adopt(cfg)
                    return self.reply(result)
                except Exception as e:
                    return self.reply({'error':str(e) if isinstance(e,ValueError) else 'Adoption failed; inspect server and preserve pending journal: '+type(e).__name__},400)
            if self.path in ('/api/location','/api/location-enable'):
                if job['status']=='running': return self.reply({'error':'Installation running'},409)
                try:
                    realm_discovery.validate(cfg)
                    message=''
                    if self.path=='/api/location-enable':
                        message=location_readiness.enable(cfg)
                        with open('/var/log/creationstudio-install.log','a') as f: f.write(time.strftime('%Y-%m-%d %H:%M:%S ')+message+'\n')
                    return self.reply(dict(location_readiness.readiness(cfg),message=message))
                except (ValueError,OSError,subprocess.SubprocessError) as e: return self.reply({'error':str(e)},400)
            recovering=self.path=='/api/resume'
            if job['status'] in ('running','complete'): return self.reply({'error':'Job already started'},409)
            info=inspect()
            if recovering and info['status']!='ready': return self.reply({'error':info.get('message','No pending recovery')},409)
            if not recovering and (job['status'] not in ('idle','failed') or info['status']!='none'): return self.reply({'error':'Existing installation or recovery state; restart or resume'},409)
            if not recovering:
                if cfg.get('profile') != 'complete': return self.reply({'error':'New installations use the Complete profile.'},400)
                try:
                    with installation_lock(): result=standalone.preflight(cfg)
                except ValueError as e:
                    return self.reply({'error':str(e)},400)
                except Exception as e:
                    # Return JSON rather than dropping the browser connection.
                    # Do not log configuration values or exception payloads.
                    print('Preflight failed: '+type(e).__name__,file=sys.stderr,flush=True)
                    return self.reply({'error':'Preflight failed: '+type(e).__name__+'; check paths, MySQL and dependencies'},400)
                if self.path=='/api/validate': return self.reply({'status':'valid','assets':result['reuse']})
            job.update(stage=0,extract={},started=time.monotonic(),status='running',log='Resuming installation' if recovering else 'Starting fresh installation')
            threading.Thread(target=worker,args=(cfg,recovering),daemon=False).start()
        return self.reply({'status':'running'})
if __name__=='__main__':
    if os.geteuid()!=0:
        sys.exit('Creation Studio installer requires root privileges. Run sudo ./install.sh or sign in as root and run ./install.sh.')
    os.umask(0o022)
    with ThreadingHTTPServer(('127.0.0.1',8080),Handler) as server:
        server.timeout=1
        print('Private installer URL: http://'+HOST+'/start/'+TOKEN,flush=True)
        while job['status']=='running' or deps_job['status']=='running' or time.monotonic()-last<900: server.handle_request()

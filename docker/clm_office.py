#!/usr/bin/python3 -I
"""Fair TPRM CLM office helper (LibreOffice through UNO).

Author: Tim Rice
Disclaimer: Use this software at your own risk. No warranty provided.

Called only by ContractOffice.php, never from the web. Each call starts its
own LibreOffice in a private, throwaway profile under WORKDIR, does one job,
and kills the whole LibreOffice process group on the way out.

    clm_office.py probe
    clm_office.py pdf     WORKDIR IN.docx OUT.pdf
    clm_office.py compare WORKDIR BASE.docx NEW.docx OUT.docx

Inputs are the flattened copies ContractDocx::flatten() writes (every tracked
change accepted, external references neutralized), never the stored originals.
Macros never run (MacroExecutionMode NEVER, security level very high) and links
are never updated (UpdateDocMode NO_UPDATE). Exit codes: 0 ok, 2 usage,
3 LibreOffice unavailable, 4 document would not open, 5 conversion failed.
"""
import os
import signal
import subprocess
import sys
import time

SOFFICE = '/usr/lib/libreoffice/program/soffice'
XCU = '''<?xml version="1.0" encoding="UTF-8"?>
<oor:items xmlns:oor="http://openoffice.org/2001/registry" xmlns:xs="http://www.w3.org/2001/XMLSchema" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
<item oor:path="/org.openoffice.Office.Common/Security/Scripting"><prop oor:name="MacroSecurityLevel" oor:op="fuse"><value>3</value></prop></item>
<item oor:path="/org.openoffice.Office.Common/Security/Scripting"><prop oor:name="DisableMacrosExecution" oor:op="fuse"><value>true</value></prop></item>
<item oor:path="/org.openoffice.Office.Common/Security/Scripting"><prop oor:name="BlockUntrustedRefererLinks" oor:op="fuse"><value>true</value></prop></item>
<item oor:path="/org.openoffice.Office.Writer/Content/Update"><prop oor:name="Link" oor:op="fuse"><value>2</value></prop></item>
<item oor:path="/org.openoffice.Office.Common/Misc"><prop oor:name="UseOpenCL" oor:op="fuse"><value>false</value></prop></item>
<item oor:path="/org.openoffice.Office.Common/Misc"><prop oor:name="FirstRun" oor:op="fuse"><value>false</value></prop></item>
<item oor:path="/org.openoffice.UserProfile/Data"><prop oor:name="givenname" oor:op="fuse"><value>FairTPRM</value></prop></item>
</oor:items>
'''


def fail(code, msg):
    sys.stderr.write(msg + '\n')
    sys.exit(code)


def main():
    if len(sys.argv) == 2 and sys.argv[1] == 'probe':
        if not os.access(SOFFICE, os.X_OK):
            fail(3, 'soffice missing')
        try:
            import uno  # noqa: F401
        except ImportError:
            fail(3, 'python3-uno missing')
        print('ok')
        return
    if len(sys.argv) < 5 or sys.argv[1] not in ('pdf', 'compare'):
        fail(2, 'usage')
    job, work = sys.argv[1], os.path.realpath(sys.argv[2])
    paths = [os.path.realpath(p) for p in sys.argv[3:]]
    if job == 'compare' and len(paths) != 3 or job == 'pdf' and len(paths) != 2:
        fail(2, 'usage')
    for p in paths:
        if not p.startswith(work + os.sep):
            fail(2, 'paths must be inside WORKDIR')
    try:
        import uno
        import unohelper
        from com.sun.star.beans import PropertyValue
        from com.sun.star.task import XInteractionHandler
    except ImportError:
        fail(3, 'python3-uno missing')

    class Approver(unohelper.Base, XInteractionHandler):
        # Without a handler a headless load returns nothing on any question;
        # approve only (repair a slightly broken package), never abort.
        def handle(self, req):
            for c in req.getContinuations():
                if c.queryInterface(uno.getTypeByName('com.sun.star.task.XInteractionApprove')):
                    c.select()
                    return

    def pv(n, v):
        p = PropertyValue()
        p.Name = n
        p.Value = v
        return p

    # LibreOffice's launcher forks soffice.bin and may exit first; as a child
    # subreaper this helper inherits those orphans and reaps them in stop(),
    # so no LibreOffice process outlives the job.
    try:
        import ctypes
        ctypes.CDLL(None, use_errno=True).prctl(36, 1, 0, 0, 0)  # PR_SET_CHILD_SUBREAPER
    except Exception:
        pass

    profile = os.path.join(work, 'profile')
    os.makedirs(os.path.join(profile, 'user'), mode=0o700, exist_ok=True)
    with open(os.path.join(profile, 'user', 'registrymodifications.xcu'), 'w') as f:
        f.write(XCU)
    pipe = 'fairtprm_clm_%d_%d' % (os.getpid(), int(time.time() * 1000) % 1000000)
    env = {'HOME': work, 'PATH': '/usr/bin:/bin', 'SAL_USE_VCLPLUGIN': 'svp', 'LANG': 'C.UTF-8', 'TMPDIR': work}
    proc = subprocess.Popen(
        [SOFFICE, '--headless', '--invisible', '--norestore', '--nologo', '--nodefault', '--nolockcheck',
         '-env:UserInstallation=' + uno.systemPathToFileUrl(profile),
         '--accept=pipe,name=%s;urp;' % pipe],
        env=env, stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
        start_new_session=True)

    def stop(*_):
        try:
            os.killpg(proc.pid, signal.SIGKILL)
        except OSError:
            pass
        try:
            proc.wait(timeout=10)
        except Exception:
            pass
        deadline = time.time() + 10
        while time.time() < deadline:
            try:
                pid, _ = os.waitpid(-1, os.WNOHANG)
            except ChildProcessError:
                break
            if pid == 0:
                time.sleep(0.05)
    signal.signal(signal.SIGTERM, lambda *_: (stop(), sys.exit(5)))
    try:
        local = uno.getComponentContext()
        resolver = local.ServiceManager.createInstanceWithContext('com.sun.star.bridge.UnoUrlResolver', local)
        ctx = None
        for _ in range(150):
            try:
                ctx = resolver.resolve('uno:pipe,name=%s;urp;StarOffice.ComponentContext' % pipe)
                break
            except Exception:
                if proc.poll() is not None:
                    break
                time.sleep(0.2)
        if ctx is None:
            fail(3, 'LibreOffice did not start')
        smgr = ctx.ServiceManager
        desktop = smgr.createInstanceWithContext('com.sun.star.frame.Desktop', ctx)
        url = uno.systemPathToFileUrl
        props = (pv('Hidden', True), pv('ReadOnly', False), pv('MacroExecutionMode', 0),
                 pv('UpdateDocMode', 0), pv('InteractionHandler', Approver()))

        def load(p):
            d = desktop.loadComponentFromURL(url(p), '_blank', 0, props)
            if d is None:
                fail(4, 'could not open document')
            return d

        if job == 'pdf':
            d = load(paths[0])
            d.storeToURL(url(paths[1]), (pv('FilterName', 'writer_pdf_Export'),))
            d.close(True)
        else:
            base, new, out = paths
            d = load(new)
            d.setPropertyValue('RecordChanges', False)
            disp = smgr.createInstanceWithContext('com.sun.star.frame.DispatchHelper', ctx)
            r = disp.executeDispatch(d.getCurrentController().getFrame(), '.uno:CompareDocuments', '', 0,
                                     (pv('URL', url(base)), pv('NoAcceptDialog', True)))
            if r is None or not r.State:
                fail(5, 'compare failed')
            d.storeToURL(url(out), (pv('FilterName', 'MS Word 2007 XML'),))
            d.close(True)
        try:
            desktop.terminate()
        except Exception:
            pass
    except SystemExit:
        raise
    except Exception as e:
        fail(5, type(e).__name__)
    finally:
        stop()


if __name__ == '__main__':
    main()

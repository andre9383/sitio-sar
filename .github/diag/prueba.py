import subprocess as s, time, re, os, shutil
P = "co.edu.institutosar.administrador"; os.makedirs("salida", exist_ok=True)
sh = lambda *a: s.run(["adb", *a], capture_output=True, text=True, timeout=120)
def dump():
    for _ in range(6):
        sh("shell", "uiautomator", "dump", "/sdcard/d.xml"); x = sh("shell", "cat", "/sdcard/d.xml").stdout
        if "<node" in x: return x
        time.sleep(3)
    return ""
def nodo(x, pat):
    for n in re.findall(r"<node[^>]*>", x):
        if re.search(pat, n):
            a = list(map(int, re.findall(r"\d+", re.search(r'bounds="([^"]+)"', n)[1]))); return str((a[0]+a[2])//2), str((a[1]+a[3])//2)
def foto(n):
    with open(f"salida/{n}.png", "wb") as f: f.write(s.run(["adb", "exec-out", "screencap", "-p"], capture_output=True).stdout)
def frente(): return sh("shell", "dumpsys", "activity", "activities").stdout.split("ResumedActivity", 1)[-1][:120]
def espera(pat, n=15):
    for _ in range(n):
        x = dump()
        if re.search(pat, x): return x
        for b in ("Use without an account", "Accept &amp; continue", "No thanks", "No, thanks", "Got it", "Not now", "Dismiss"):
            p = nodo(x, f'text="{b}"')
            if p: sh("shell", "input", "tap", *p); break
        time.sleep(3)
    return ""
W = "/tmp/web"; os.makedirs(W, exist_ok=True)
shutil.copy(".github/diag/index.html", W); shutil.copy("wordpress/sar-plataforma/assets/campus.js", W)
srv = s.Popen(["python3", "-m", "http.server", "8000", "-d", W]); sh("reverse", "tcp:8000", "tcp:8000")
sh("shell", "echo '_ --disable-fre --no-first-run --no-default-browser-check' > /data/local/tmp/chrome-command-line")
def pagina(): sh("shell", "am", "start", "-n", "com.android.chrome/com.google.android.apps.chrome.Main", "-a", "android.intent.action.VIEW", "-d", "http://localhost:8000/?vista=app")
ok = True
try:
    pagina(); x = espera("PAGINA INICIAL", 25); foto("1-pagina"); b = nodo(x, "Abrir la app"); print("BOTON", b)
    sh("shell", "input", "tap", *b); x = espera("PAGINA DE DESCARGA", 8); foto("2-sin-app"); a = "PAGINA DE DESCARGA" in x
    print("SIN APP va a la descarga:", a, frente()); ok &= a
    print(sh("install", "-r", "SAR-Administrador.apk").stdout)
    pagina(); x = espera("PAGINA INICIAL"); b = nodo(x, "Abrir la app"); sh("shell", "input", "tap", *b); time.sleep(12); foto("3-con-app")
    f = frente(); print("CON APP se abre:", P in f, f); ok &= P in f
    x = espera("Bienvenido", 20); foto("4-ingreso"); campos = len(re.findall(r'class="android.widget.EditText"', x))
    print("INGRESO enlazado al sitio real:", "Bienvenido" in x, "campos:", campos, "Cambiar:", 'text="Cambiar"' in x); ok &= "Bienvenido" in x and campos == 2 and 'text="Cambiar"' not in x
finally: srv.kill()
raise SystemExit(0 if ok else 1)
# 1.0.17

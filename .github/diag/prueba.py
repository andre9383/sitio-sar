import subprocess as s, time, re, sys, os
apk, api = sys.argv[1], sys.argv[2]
P = "co.edu.institutosar.administrador"
os.makedirs("salida", exist_ok=True)
sh = lambda *a: s.run(["adb", *a], capture_output=True, text=True, timeout=120)
def dump():
    for _ in range(6):
        sh("shell", "uiautomator", "dump", "/sdcard/d.xml")
        x = sh("shell", "cat", "/sdcard/d.xml").stdout
        if "<node" in x: return x
        time.sleep(3)
    return ""
def textos(x): return [t for t in re.findall(r'(?:text|content-desc)="([^"]+)"', x)]
def nodo(x, pat):
    for n in re.findall(r"<node[^>]*>", x):
        if re.search(pat, n):
            a = list(map(int, re.findall(r"\d+", re.search(r'bounds="([^"]+)"', n)[1])))
            return str((a[0]+a[2])//2), str((a[1]+a[3])//2)
def foto(n):
    with open(f"salida/{api}-{n}.png", "wb") as f: f.write(s.run(["adb", "exec-out", "screencap", "-p"], capture_output=True).stdout)
def probar(nombre, texto):
    print(f"\n=== API {api} · {nombre} · {texto!r}", flush=True)
    sh("shell", "pm", "clear", P); sh("logcat", "-c")
    sh("shell", "monkey", "-p", P, "-c", "android.intent.category.LAUNCHER", "1")
    for _ in range(20):
        time.sleep(4); x = dump()
        c = nodo(x, r'class="android.widget.EditText"')
        if c: break
    else:
        print("no apareció el campo", textos(x)); foto(nombre); return
    if texto is not None:
        sh("shell", "input", "tap", *c); time.sleep(2)
        sh("shell", "input", "keycombination", "113", "29")
        sh("shell", "input", "text", texto); time.sleep(2)
        sh("shell", "input", "keyevent", "111"); time.sleep(2)
    x = dump(); b = nodo(x, r"Probar y guardar")
    print("campo/pantalla:", [t for t in textos(x) if "http" in t or "sar" in t.lower()][:6], "botón", b)
    if b: sh("shell", "input", "tap", *b)
    else: sh("shell", "input", "keyevent", "66")
    time.sleep(2); foto(nombre + "-2s"); t1 = textos(dump()); time.sleep(8); foto(nombre + "-fin"); t2 = textos(dump())
    print("tras tocar:", t1); print("al final:", t2, flush=True)
    print("LOG:", "\n".join(l for l in sh("logcat", "-d").stdout.splitlines() if re.search(r"Capacitor|chromium|AndroidRuntime", l))[-3500:], flush=True)
print(sh("install", "-r", apk).stdout)
print(sh("shell", "dumpsys", "package", "com.google.android.webview").stdout.count("versionName"), re.findall(r"versionName=\S+", sh("shell", "dumpsys", "package", "com.google.android.webview").stdout))
def frente(): return P in sh("shell", "dumpsys", "activity", "activities").stdout.split("ResumedActivity", 1)[-1][:300]
def atras(): sh("shell", "input", "keyevent", "4"); time.sleep(3)
sh("shell", "pm", "clear", P)
sh("shell", "monkey", "-p", P, "-c", "android.intent.category.LAUNCHER", "1")
for _ in range(20):
    time.sleep(4); x = dump()
    if "Bienvenido" in x: break
print("INICIO en la app:", frente(), "Bienvenido" in x)
c = nodo(x, r'text="Cambiar"')
sh("shell", "input", "tap", *c); time.sleep(3); x = dump()
print("PANTALLA CAMBIAR:", "Cambiar la plataforma" in x, frente())
atras(); x = dump(); print("ATRAS 1 -> en la app:", frente(), "| ingreso:", "Bienvenido" in x, flush=True)
if frente():
    atras(); print("ATRAS 2 -> en la app:", frente(), [t for t in textos(dump()) if "otra vez" in t])
    sh("shell", "input", "keyevent", "4"); time.sleep(0.4); sh("shell", "input", "keyevent", "4"); time.sleep(3)
    print("ATRAS doble -> en la app:", frente())

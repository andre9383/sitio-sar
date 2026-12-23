import subprocess as s, time, re, os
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
print(sh("install", "-r", "SAR-Administrador.apk").stdout)
sh("shell", "monkey", "-p", P, "-c", "android.intent.category.LAUNCHER", "1")
for _ in range(20):
    time.sleep(4); x = dump()
    if "Bienvenido" in x: break
print("INGRESO visible:", "Bienvenido" in x); foto("1-ingreso")
for _ in range(3): sh("shell", "input", "swipe", "160", "450", "160", "120", "300"); time.sleep(1)
x = dump(); foto("1b-abajo")
b = nodo(x, "Abrir el campus virtual"); print("BOTON:", b)
if not b or b == ("0", "0"): raise SystemExit("sin boton")
sh("logcat", "-c"); sh("shell", "input", "tap", *b); time.sleep(12); foto("2-abierto")
log = sh("logcat", "-d").stdout
print("INTENTOS:", [l[-220:] for l in log.splitlines() if "START u0" in l and "VIEW" in l])
print("AL FRENTE:", sh("shell", "dumpsys", "activity", "activities").stdout.split("ResumedActivity", 1)[-1][:160])
if not re.search(r"VIEW dat=https://www\.institutosar\.edu\.co", log): raise SystemExit("el enlace no salió al navegador")

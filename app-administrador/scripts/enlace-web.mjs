// Permite abrir la app desde el botón «Abrir la app» de la página web (sarapp://abrir). Se ejecuta después de «cap add android».
import { readFileSync, writeFileSync } from "node:fs";
const ruta = new URL("../android/app/src/main/AndroidManifest.xml", import.meta.url);
const xml = readFileSync(ruta, "utf8");
if (!xml.includes('android:scheme="sarapp"')) {
  const filtro = `
            <intent-filter>
                <action android:name="android.intent.action.VIEW" />
                <category android:name="android.intent.category.DEFAULT" />
                <category android:name="android.intent.category.BROWSABLE" />
                <data android:scheme="sarapp" android:host="abrir" />
            </intent-filter>
        </activity>`;
  const nuevo = xml.replace(/\s*<\/activity>/, filtro);
  if (nuevo === xml) throw new Error("No se encontró la actividad principal en AndroidManifest.xml");
  writeFileSync(ruta, nuevo);
}
console.log("✓ enlace sarapp://abrir");

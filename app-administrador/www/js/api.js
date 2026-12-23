/* SAR Administrador — conexión con la plataforma (API REST del plugin «SAR Plataforma», ruta sar/v1).
   La dirección de la plataforma se guarda en el teléfono y se puede cambiar en Ajustes.
   Solo se guarda el token de sesión (nunca la contraseña). Escribiendo «demo» como dirección
   la app funciona sin internet con datos de ejemplo. */
(function (root) {
  "use strict";
  const K = { url: "sar_url", api: "sar_api", token: "sar_token", usuario: "sar_usuario", expira: "sar_expira" };
  const ls = root.localStorage;
  const TIEMPO = 25000;
  /** Plataforma del Instituto: la app se enlaza sola a esta dirección la primera vez que se abre. */
  const PLATAFORMA = "https://www.institutosar.edu.co";

  /** Limpia lo que escribe la persona: quita espacios (el teclado del teléfono los agrega solo), pone siempre
      https://, y quita /wp-admin y la barra final. */
  function normalizarUrl(txt) {
    let u = String(txt || "").replace(/[\s\u200b-\u200f\u2060\ufeff]+/g, "");
    if (!u) return "";
    if (/^demo$/i.test(u)) return "demo";
    u = u.replace(/^(?:https?[:;]?\/+)+/i, "").replace(/^\/+/, "");
    if (!u) return "";
    u = (/^(localhost|127\.0\.0\.1|10\.0\.2\.2)(?=[:/]|$)/i.test(u) ? "http://" : "https://") + u;
    try {
      const x = new URL(u);
      let path = x.pathname.replace(/\/(wp-admin|wp-login\.php|wp-json|campus-virtual|certificados)(\/.*)?$/i, "").replace(/\/+$/, "");
      return (x.protocol + "//" + x.host + path).replace(/\/+$/, "");
    } catch (e) { return ""; }
  }

  function construir(base, ruta, params) {
    const q = new URLSearchParams();
    Object.entries(params || {}).forEach(([k, v]) => { if (v !== undefined && v !== null && v !== "") q.set(k, v); });
    const qs = q.toString();
    if (base.includes("?rest_route=")) return base + ruta + (qs ? "&" + qs : "");
    return base + ruta + (qs ? "?" + qs : "");
  }

  class ErrorApi extends Error {
    constructor(msg, status, code) { super(msg); this.status = status || 0; this.code = code || ""; }
  }

  async function pedir(url, opciones, espera) {
    let r;
    try {
      r = await Promise.race([
        (root.sarEscritorio ? root.sarEscritorio.fetch(url, opciones) : fetch(url, opciones)),
        new Promise((_, no) => setTimeout(() => no(new ErrorApi("La plataforma no respondió a tiempo. Revise su conexión a internet.", 0, "tiempo")), espera || TIEMPO))
      ]);
    } catch (e) {
      if (e instanceof ErrorApi) throw e;
      throw new ErrorApi("No hay conexión con la plataforma. Revise su conexión a internet e intente de nuevo.", 0, "red");
    }
    const txt = await r.text();
    let j = null;
    try { j = txt ? JSON.parse(txt) : null; } catch (e) { /* no es JSON */ }
    if (!r.ok) {
      const msg = (j && j.message) || (r.status === 404 ? "La plataforma no tiene activo el plugin SAR Plataforma 3.2 (o superior) o la dirección no es correcta." : "La plataforma respondió con un error (" + r.status + ").");
      throw new ErrorApi(msg, r.status, j && j.code);
    }
    if (j === null) throw new ErrorApi("La dirección no corresponde a la plataforma SAR (la respuesta no es válida).", r.status, "no_json");
    return j;
  }

  const Api = {
    ErrorApi, normalizarUrl, PLATAFORMA,
    get url() { return ls.getItem(K.url) || ""; },
    get esDemo() { return ls.getItem(K.url) === "demo"; },
    get token() { return ls.getItem(K.token) || ""; },
    get usuario() { try { return JSON.parse(ls.getItem(K.usuario) || "null"); } catch (e) { return null; } },
    get conectado() { return !!ls.getItem(K.api) || this.esDemo; },
    get sesion() { return !!this.token; },

    /** Prueba la dirección, detecta cómo responde la API y la guarda. Devuelve los datos de la plataforma. */
    async conectar(txt) {
      const base = normalizarUrl(txt);
      if (!base) throw new ErrorApi("Escriba la dirección de su plataforma, por ejemplo https://www.institutosar.edu.co");
      if (base === "demo") {
        if (ls.getItem(K.url) !== "demo") this.limpiarSesion();
        ls.setItem(K.url, "demo"); ls.setItem(K.api, "demo");
        return root.SARDemo.estado();
      }
      // Si se pegó el enlace de una página interna, también se prueba la dirección principal del sitio.
      const bases = [base, new URL(base).origin].filter((b, i, a) => a.indexOf(b) === i);
      let error = null, encontrado = null;
      const intentos = ["/wp-json/sar/v1", "/?rest_route=/sar/v1", "/index.php?rest_route=/sar/v1"].flatMap(r => bases.map(b => ({ base: b, api: b + r })));
      for (const { base: b, api } of intentos) {
        try {
          const j = await pedir(construir(api, "/estado"), { method: "GET", headers: { Accept: "application/json" } });
          if (j && j.plataforma === "SAR Plataforma") { encontrado = { base: b, api, j }; break; }
        } catch (e) {
          error = e;
          if (e.code === "red" || e.code === "tiempo") break;
        }
      }
      if (!encontrado) {
        if (error && (error.code === "red" || error.code === "tiempo")) throw error;
        throw new ErrorApi("No se encontró la plataforma SAR en " + base + (error && error.status ? " (respuesta " + error.status + ")" : "") + ". Revise que la dirección esté bien escrita y que el plugin SAR Plataforma esté activo.", error && error.status);
      }
      if (!encontrado.j.api_activa) throw new ErrorApi("La plataforma tiene desactivada la conexión de la app (Campus SAR › Ajustes).");
      const cambia = ls.getItem(K.url) !== encontrado.base;
      ls.setItem(K.url, encontrado.base); ls.setItem(K.api, encontrado.api);
      if (cambia) this.limpiarSesion();
      return encontrado.j;
    },

    limpiarSesion() { [K.token, K.usuario, K.expira].forEach(k => ls.removeItem(k)); },
    olvidarPlataforma() { [K.url, K.api].forEach(k => ls.removeItem(k)); this.limpiarSesion(); },

    async ingresar(usuario, clave) {
      const disp = root.sarEscritorio ? "App de escritorio · " + root.sarEscritorio.plataforma : "App Android · " + (navigator.userAgent.match(/Android [\d.]+; ([^;)]+)/) || [, "teléfono"])[1].trim();
      const j = await this.llamar("POST", "/ingresar", { usuario, clave, dispositivo: disp.slice(0, 100) }, null, true);
      ls.setItem(K.token, j.token); ls.setItem(K.usuario, JSON.stringify(j.usuario)); ls.setItem(K.expira, j.expira);
      return j;
    },
    async salir() {
      try { await this.llamar("POST", "/salir", {}); } catch (e) { /* aunque falle, se cierra en el teléfono */ }
      this.limpiarSesion();
    },

    /** Llamada genérica a la API. */
    async llamar(metodo, ruta, cuerpo, params, sinToken, espera) {
      if (this.esDemo) return root.SARDemo.llamar(metodo, ruta, cuerpo, params);
      const api = ls.getItem(K.api);
      if (!api) throw new ErrorApi("Primero guarde la dirección de la plataforma.", 0, "sin_url");
      const h = { Accept: "application/json" };
      if (cuerpo !== undefined && cuerpo !== null) h["Content-Type"] = "application/json";
      if (!sinToken && this.token) h["X-SAR-Token"] = this.token;
      try {
        return await pedir(construir(api, ruta, params), { method: metodo, headers: h, body: cuerpo ? JSON.stringify(cuerpo) : undefined }, espera);
      } catch (e) {
        if (!sinToken && (e.status === 401 || e.code === "sar_sin_permiso")) { this.limpiarSesion(); root.dispatchEvent(new CustomEvent("sar:sesion-vencida", { detail: e.message })); }
        throw e;
      }
    },
    get: (r, p) => Api.llamar("GET", r, null, p),
    post: (r, c, espera) => Api.llamar("POST", r, c || {}, null, false, espera)
  };
  root.SARApi = Api;
})(window);

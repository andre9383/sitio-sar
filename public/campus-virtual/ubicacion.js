/* SAR Plataforma: departamentos y municipios de Colombia (selectores dependientes) y radicados MinTrabajo.
   Requiere window.SAR_COLOMBIA (assets/colombia-datos.js). Los radicados llegan en window.SARP_RES.
   El mismo archivo lo usa la app Android del administrador. */
(function (root) {
  "use strict";
  const DATOS = () => root.SAR_COLOMBIA || [];
  const sinTildes = s => String(s == null ? "" : s).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/\s+/g, " ").trim();

  const deptos = () => DATOS().map(x => ({ codigo: x.c, nombre: x.d }));
  const municipios = dep => { const x = DATOS().find(d => d.c === String(dep)); return x ? x.m.map(m => ({ codigo: m[0], nombre: m[1] })) : []; };
  const nombreDepto = c => { const x = DATOS().find(d => d.c === String(c)); return x ? x.d : ""; };
  const nombreMunicipio = c => { const m = municipios(String(c).slice(0, 2)).find(m => m.codigo === String(c)); return m ? m.nombre : ""; };
  function deptoCodigo(v) {
    v = String(v == null ? "" : v).trim(); if (!v) return "";
    if (/^\d{1,2}$/.test(v)) { v = v.padStart(2, "0"); return nombreDepto(v) ? v : ""; }
    const n = sinTildes(v);
    const x = DATOS().find(d => { const k = sinTildes(d.d); return k === n || (n === "bogota" && k.startsWith("bogota")) || (n.includes("san andres") && k.startsWith("san andres")); });
    return x ? x.c : "";
  }
  function municipioCodigo(dep, v) {
    v = String(v == null ? "" : v).trim(); if (!v) return "";
    const n = sinTildes(v);
    const m = municipios(dep).find(m => m.codigo === v || sinTildes(m.nombre) === n || sinTildes(m.nombre).startsWith(n + " ("));
    return m ? m.codigo : "";
  }

  /* ---------- Radicados ---------- */
  function tipoPorTexto(t) {
    t = sinTildes(t).toUpperCase();
    if (t.includes("CIELO ABIERTO")) return "mineria_cielo_abierto";
    if (t.includes("SUBTERR")) return "mineria_subterranea";
    if (t.includes("ALTURA")) return "alturas";
    return "otro";
  }
  /** Devuelve { res } con el radicado, { res: null } si el tipo no lleva radicado, o { error }. */
  function resolucionPara(R, tipo, dep) {
    R = R || root.SARP_RES; if (!R || !tipo || tipo === "otro") return { res: null };
    const cand = R.resoluciones.filter(r => r.tipo === tipo);
    const r = cand.find(r => !r.deptos.length || (dep && r.deptos.includes(String(dep))));
    if (r) return { res: r };
    const donde = [...new Set(cand.flatMap(r => r.deptos.map(nombreDepto)))].join(" y ");
    const nom = (R.tipos[tipo] || tipo).toLowerCase();
    return { error: dep ? `El Instituto no tiene radicado de ${nom} para ${nombreDepto(dep)}. Solo aplica en ${donde}.` : `Elija el departamento: ${nom} solo tiene radicado en ${donde}.` };
  }

  /* ---------- Selectores dependientes ---------- */
  function llenarMunicipios(selDep, selMun, valor) {
    const lista = municipios(selDep.value);
    selMun.innerHTML = '<option value="">' + (selDep.value ? "— Municipio —" : "— Primero el departamento —") + "</option>" +
      lista.map(m => `<option value="${m.codigo}">${m.nombre.replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]))}</option>`).join("");
    selMun.disabled = !selDep.value;
    if (valor) selMun.value = valor;
  }
  function enlazar(scope) {
    (scope || document).querySelectorAll("select[data-sar-depto]").forEach(selDep => {
      if (selDep.dataset.sarListo) return; selDep.dataset.sarListo = "1";
      const cont = selDep.parentElement;
      const selMun = cont.querySelector("select[data-sar-municipio]"); if (!selMun) return;
      if (selDep.options.length <= 1) selDep.innerHTML = '<option value="">— Departamento —</option>' + deptos().map(d => `<option value="${d.codigo}">${d.nombre}</option>`).join("");
      llenarMunicipios(selDep, selMun, selMun.dataset.valor || "");
      selDep.addEventListener("change", () => { llenarMunicipios(selDep, selMun, ""); selMun.dispatchEvent(new Event("input", { bubbles: true })); });
    });
  }

  /* Formulario de certificado: radicado automático según tipo de formación y departamento.
     form: contiene [data-campo] tipo_formacion, departamento, mintrabajo, ciudad (y programa); caja: recuadro de aviso. */
  function enlazarCertificado(form, caja, opc) {
    opc = opc || {};
    const q = n => form.querySelector(`[data-campo="${n}"]`);
    const tipo = q("tipo_formacion"), dep = q("departamento"), mint = q("mintrabajo"), ciudad = q("ciudad"), prog = q("programa");
    if (!tipo || !dep || !mint || !ciudad || !caja || !root.SARP_RES) return null;
    let manual = { mint: mint.value, ciudad: ciudad.value };
    const aplicar = ev => {
      const { res, error } = resolucionPara(root.SARP_RES, tipo.value, dep.value);
      caja.className = "sarp-radicado " + (error ? "is-error" : res ? "is-ok" : "is-info");
      if (error) { caja.textContent = "⚠ " + error; mint.readOnly = true; return; }
      if (res) {
        mint.value = res.impreso; ciudad.value = res.sede; mint.readOnly = true; ciudad.readOnly = true;
        // El programa se ajusta solo si está vacío o tiene el de otro radicado / el de Ajustes (no pisa lo escrito a mano).
        const conocidos = root.SARP_RES.resoluciones.map(r => r.programa).concat(root.SARP_RES.defecto.programa || "");
        if (prog && res.programa && (!prog.value || conocidos.includes(prog.value))) { prog.value = res.programa; prog.dispatchEvent(new Event("input", { bubbles: true })); }
        caja.innerHTML = `<b>Radicado aplicado:</b> ${res.radicado} · sede ${res.sede}<br><small>${res.nombre}</small>`;
      } else {
        mint.readOnly = false; ciudad.readOnly = false;
        if (ev && ev.target === tipo) { mint.value = manual.mint || root.SARP_RES.defecto.mintrabajo; ciudad.value = manual.ciudad || root.SARP_RES.defecto.ciudad; }
        caja.textContent = "Este curso no lleva radicado especial: puede escribir el código MINTRABAJO y la ciudad a mano.";
      }
      mint.dispatchEvent(new Event("input", { bubbles: true }));
    };
    mint.addEventListener("change", () => { if (!mint.readOnly) manual.mint = mint.value; });
    ciudad.addEventListener("change", () => { if (!ciudad.readOnly) manual.ciudad = ciudad.value; });
    tipo.addEventListener("change", aplicar); dep.addEventListener("change", aplicar);
    aplicar();
    const error = () => resolucionPara(root.SARP_RES, tipo.value, dep.value).error || "";
    if (opc.bloquear !== false) form.addEventListener("submit", e => {
      const err = error();
      if (err && e.submitter && !["anular", "anulado"].includes(e.submitter.value)) { e.preventDefault(); alert(err); }
    });
    return { aplicar, error };
  }

  const api = { deptos, municipios, nombreDepto, nombreMunicipio, deptoCodigo, municipioCodigo, tipoPorTexto, resolucionPara, enlazar, llenarMunicipios, enlazarCertificado };
  root.SARLugar = api;
  if (typeof document === "undefined") return;
  const iniciar = () => {
    enlazar(document);
    const form = document.getElementById("sarp-cert-form");
    if (form) enlazarCertificado(form, document.getElementById("sarp-radicado"));
  };
  document.readyState === "loading" ? document.addEventListener("DOMContentLoaded", iniciar) : iniciar();
})(typeof window !== "undefined" ? window : globalThis);

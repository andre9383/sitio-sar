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
  /** Curso del catálogo (R.cursos: {id, titulo, nombre_cert, area}) que corresponde a un id o al nombre escrito en el certificado. */
  function cursoPorTexto(R, v) {
    const lista = (R && R.cursos) || [], n = sinTildes(v); if (!n) return null;
    return lista.find(c => String(c.id) === String(v)) || lista.find(c => sinTildes(c.nombre_cert) === n || sinTildes(c.titulo) === n) || null;
  }
  /**
   * Resolución (radicado) que corresponde a un certificado. Orden: 1) la elegida a mano (x.resolucion),
   * 2) la asignada al curso, 3) la asignada al área del curso, 4) la del tipo de formación. En cada paso se
   * respeta el departamento. Devuelve { res, por } con el radicado, { res: null } si no lleva radicado, o { error }.
   * x: { curso (id o nombre), area, resolucion }.
   */
  function resolucionPara(R, tipo, dep, x) {
    R = R || root.SARP_RES; x = x || {}; if (!R) return { res: null };
    dep = String(dep || "");
    const lista = (R.resoluciones || []).filter(r => r.activa !== false);
    const dondeTxt = c => [...new Set(c.flatMap(r => (r.deptos || []).map(nombreDepto)))].filter(Boolean).join(" y ");
    const cabe = r => !(r.deptos || []).length || (dep && r.deptos.includes(dep));
    if (x.resolucion && x.resolucion !== "auto") {
      const r = (R.resoluciones || []).find(r => r.id === x.resolucion);
      if (!r) return { error: "La resolución elegida ya no existe. Elija otra o deje «Automática»." };
      if (cabe(r)) return { res: r, por: "manual" };
      return { error: dep ? `La resolución «${r.nombre}» no aplica en ${nombreDepto(dep)}. Solo aplica en ${dondeTxt([r])}.` : `Elija el departamento: la resolución «${r.nombre}» solo aplica en ${dondeTxt([r])}.` };
    }
    const curso = cursoPorTexto(R, x.curso), area = x.area || (curso && curso.area) || "";
    const idc = curso ? String(curso.id) : "";
    const niveles = [
      ["curso", idc ? lista.filter(r => (r.cursos || []).map(String).includes(idc)) : [], curso ? "el curso «" + (curso.titulo || curso.nombre_cert) + "»" : ""],
      ["area", area ? lista.filter(r => (r.areas || []).some(a => sinTildes(a) === sinTildes(area))) : [], "el área «" + area + "»"],
      ["tipo", tipo && tipo !== "otro" ? lista.filter(r => r.tipo === tipo) : [], ((R.tipos && R.tipos[tipo]) || tipo || "").toLowerCase()]
    ];
    for (const [por, cand, nom] of niveles) {
      if (!cand.length) continue;
      const r = cand.find(cabe);
      if (r) return { res: r, por };
      const donde = dondeTxt(cand);
      const que = por === "tipo" ? "de " + nom : "para " + nom;
      return { error: dep ? `El Instituto no tiene radicado ${que} en ${nombreDepto(dep)}. Solo aplica en ${donde}.` : `Elija el departamento: el radicado ${que} solo aplica en ${donde}.` };
    }
    return { res: null };
  }

  const esc = t => String(t == null ? "" : t).replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const POR = { manual: "elegida a mano", curso: "asignada a este curso", area: "asignada al área del curso", tipo: "según el tipo de formación" };
  /** Opciones para el selector «Resolución»: Automática + cada resolución activa. */
  function opcionesResolucion(R, valor) {
    R = R || root.SARP_RES; const l = ((R && R.resoluciones) || []).filter(r => r.activa !== false || r.id === valor);
    return `<option value="">Automática (según curso, área o tipo)</option>` + l.map(r => `<option value="${esc(r.id)}"${r.id === valor ? " selected" : ""}>${esc(r.nombre)}</option>`).join("");
  }
  /** Radicado tal como se imprime: «08SE 2025 220000 0000 11365» → «-08SE20252200000000-11365». */
  function impreso(radicado) {
    const g = String(radicado || "").trim().split(/\s+/).filter(Boolean); if (!g.length) return "";
    if (g.length < 2) return "-" + g[0].replace(/^-+/, "");
    const u = g.pop(); return "-" + g.join("").replace(/^-+/, "") + "-" + u;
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
    const tipo = q("tipo_formacion"), dep = q("departamento"), mint = q("mintrabajo"), ciudad = q("ciudad"), prog = q("programa"), curso = q("curso"), elegida = q("resolucion");
    const extra = () => ({ curso: curso ? curso.value : "", resolucion: elegida ? elegida.value : "" });
    if (!tipo || !dep || !mint || !ciudad || !caja || !root.SARP_RES) return null;
    let manual = { mint: mint.value, ciudad: ciudad.value };
    const aplicar = ev => {
      const { res, error, por } = resolucionPara(root.SARP_RES, tipo.value, dep.value, extra());
      caja.className = "sarp-radicado " + (error ? "is-error" : res ? "is-ok" : "is-info");
      if (error) { caja.textContent = "⚠ " + error; mint.readOnly = true; return; }
      if (res) {
        mint.value = res.impreso; ciudad.value = res.sede; mint.readOnly = true; ciudad.readOnly = true;
        // El programa se ajusta solo si está vacío o tiene el de otro radicado / el de Ajustes (no pisa lo escrito a mano).
        const conocidos = root.SARP_RES.resoluciones.map(r => r.programa).concat(root.SARP_RES.defecto.programa || "");
        if (prog && res.programa && (!prog.value || conocidos.includes(prog.value))) { prog.value = res.programa; prog.dispatchEvent(new Event("input", { bubbles: true })); }
        caja.innerHTML = `<b>Radicado aplicado:</b> ${esc(res.radicado)} · sede ${esc(res.sede)}<br><small>${esc(res.nombre)}${POR[por] ? " · " + POR[por] : ""}</small>`;
      } else {
        mint.readOnly = false; ciudad.readOnly = false;
        if (ev && (ev.target === tipo || ev.target === elegida || ev.target === curso)) { mint.value = manual.mint || root.SARP_RES.defecto.mintrabajo; ciudad.value = manual.ciudad || root.SARP_RES.defecto.ciudad; }
        caja.textContent = "Este curso no lleva radicado especial: puede escribir el código MINTRABAJO y la ciudad a mano.";
      }
      mint.dispatchEvent(new Event("input", { bubbles: true }));
    };
    mint.addEventListener("change", () => { if (!mint.readOnly) manual.mint = mint.value; });
    ciudad.addEventListener("change", () => { if (!ciudad.readOnly) manual.ciudad = ciudad.value; });
    tipo.addEventListener("change", aplicar); dep.addEventListener("change", aplicar);
    if (elegida) elegida.addEventListener("change", aplicar);
    if (curso) curso.addEventListener("change", aplicar);
    aplicar();
    const error = () => resolucionPara(root.SARP_RES, tipo.value, dep.value, extra()).error || "";
    if (opc.bloquear !== false) form.addEventListener("submit", e => {
      const err = error();
      if (err && e.submitter && !["anular", "anulado"].includes(e.submitter.value)) { e.preventDefault(); alert(err); }
    });
    return { aplicar, error };
  }

  const api = { deptos, municipios, nombreDepto, nombreMunicipio, deptoCodigo, municipioCodigo, tipoPorTexto, resolucionPara, cursoPorTexto, opcionesResolucion, impreso, POR, enlazar, llenarMunicipios, enlazarCertificado };
  root.SARLugar = api;
  if (typeof document === "undefined") return;
  const iniciar = () => {
    enlazar(document);
    const form = document.getElementById("sarp-cert-form");
    if (form) enlazarCertificado(form, document.getElementById("sarp-radicado"));
  };
  document.readyState === "loading" ? document.addEventListener("DOMContentLoaded", iniciar) : iniciar();
})(typeof window !== "undefined" ? window : globalThis);

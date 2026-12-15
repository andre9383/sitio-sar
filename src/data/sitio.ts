import catalogoCampus from "./catalogo-campus.json";

// Toda la información del sitio en un solo lugar.
// Fuente: contenido publicado en institutosar.edu.co (revisado el 13-nov-2026).
// Los datos marcados como `porConfirmar` no aparecen en el sitio actual y el instituto debe validarlos.

export const contacto = {
  telefono: "316 618 8769",
  whatsapp: "573166188769",
  correo: "itdh.sar@gmail.com",
  horario: "Lunes a domingo, 8:00 a. m. a 6:00 p. m.",
  campus: "/campus-virtual/",
  certificados: "/certificados/",
  pqrsd: "/pqrsd/",
  contactanos: "/contactanos/",
  institucion: "/institucion/",
  cursos: "/cursos-virtuales/",
  plataforma: "/plataforma/",
};

export function enlaceWhatsApp(mensaje: string) {
  return `https://wa.me/${contacto.whatsapp}?text=${encodeURIComponent(mensaje)}`;
}

export const resoluciones = [
  "Resolución 1503 de 2016",
  "Resolución 0959 de 2021",
];

export type AreaId =
  | "tecnicos"
  | "mineria"
  | "alturas"
  | "emergencias"
  | "vial"
  | "gas"
  | "industria"
  | "gestion"
  | "servicios";

export const areas: { id: AreaId; nombre: string; descripcion: string }[] = [
  { id: "tecnicos", nombre: "Técnicos laborales", descripcion: "Programas largos que forman para ejercer un oficio completo." },
  { id: "mineria", nombre: "Minería", descripcion: "Seguridad para trabajar bajo tierra y en explotaciones a cielo abierto." },
  { id: "alturas", nombre: "Alturas y espacios confinados", descripcion: "Trabajo seguro en torres, postes, andamios y espacios cerrados." },
  { id: "emergencias", nombre: "Emergencias y salud", descripcion: "Primeros auxilios, control de incendios, brigadas y manejo de residuos." },
  { id: "vial", nombre: "Transporte y seguridad vial", descripcion: "Conducción segura y transporte de mercancías peligrosas." },
  { id: "gas", nombre: "Gas domiciliario", descripcion: "Instalación, reparación y ventilación de equipos a gas en viviendas." },
  { id: "industria", nombre: "Maquinaria e industria", descripcion: "Operación de maquinaria amarilla, mecánica y dibujo industrial." },
  { id: "gestion", nombre: "Gestión y calidad", descripcion: "Auditoría ISO, talento humano, nómina y atención al cliente." },
  { id: "servicios", nombre: "Belleza y servicios", descripcion: "Oficios de servicio con salida laboral inmediata." },
];

export const areaPorId = Object.fromEntries(areas.map((a) => [a.id, a])) as Record<AreaId, (typeof areas)[number]>;

export const programaPorId = (id: string) => programas.find((p) => p.id === id);

export type Tipo = "Técnico laboral" | "Certificación MinTrabajo" | "Curso" | "Diplomado";

export type Programa = {
  id: string;
  nombre: string;
  area: AreaId;
  tipo: Tipo;
  duracion?: string;
  norma?: string;
  detalle?: string;
};

export const programas: Programa[] = [
  { id: "sst", nombre: "Técnico en Seguridad Ocupacional y Laboral", area: "tecnicos", tipo: "Técnico laboral", duracion: "18 meses", detalle: "Sede Yopal, vía Sirivana km 3, casa campestre n.º 14." },
  { id: "construccion", nombre: "Técnico Oficial en Construcción", area: "tecnicos", tipo: "Técnico laboral", duracion: "12 meses" },

  { id: "mineria-subterranea", nombre: "Minería subterránea", area: "mineria", tipo: "Certificación MinTrabajo", duracion: "Básico 16 h, avanzado 40 h", norma: "Decreto 944 de 2022" },
  { id: "mineria-cielo-abierto", nombre: "Minería a cielo abierto", area: "mineria", tipo: "Certificación MinTrabajo", duracion: "Básico 16 h, avanzado 40 h", norma: "Decreto 539 de 2022" },

  { id: "alturas", nombre: "Trabajo en alturas y rescate (poste, escalera, torre de comunicaciones)", area: "alturas", tipo: "Curso", norma: "Resolución 4272 de 2021" },
  { id: "inspeccion-alturas", nombre: "Inspección de equipos para alturas", area: "alturas", tipo: "Curso" },
  { id: "andamios", nombre: "Armado y desarmado de andamios", area: "alturas", tipo: "Curso" },
  { id: "autocontenido", nombre: "Manejo de equipos de autocontenido en espacios confinados", area: "alturas", tipo: "Curso", detalle: "Con entrenadores certificados en espacios confinados." },
  { id: "atmosferas", nombre: "Manejo de medidor de atmósferas y de gases", area: "alturas", tipo: "Curso" },
  { id: "diplomado-confinados", nombre: "Diplomado en administración, diseño e implementación del programa de espacios confinados", area: "alturas", tipo: "Diplomado" },

  { id: "primer-respondiente", nombre: "Primer respondiente: SVB/BLS y ACLS", area: "emergencias", tipo: "Curso" },
  { id: "extintores", nombre: "Manejo de extintores y control de incendios incipientes", area: "emergencias", tipo: "Curso" },
  { id: "brigadas", nombre: "Brigadas de emergencia integrales", area: "emergencias", tipo: "Curso" },
  { id: "residuos", nombre: "Manejo de residuos sólidos, peligrosos y biológicos", area: "emergencias", tipo: "Curso" },
  { id: "bioseguridad", nombre: "Bioseguridad en salas de belleza", area: "emergencias", tipo: "Curso" },

  { id: "mercancias", nombre: "Transporte de mercancías peligrosas", area: "vial", tipo: "Curso", duracion: "20 a 60 h; diplomado de 120 h", norma: "Avalado ante MinTransporte" },
  { id: "manejo-defensivo", nombre: "Manejo defensivo", area: "vial", tipo: "Curso" },
  { id: "trafico", nombre: "Operador de tráfico vial", area: "vial", tipo: "Curso" },
  { id: "senales", nombre: "Seguridad vial y señales de tránsito", area: "vial", tipo: "Curso" },

  { id: "lineas-gas", nombre: "Instalación de líneas de gas domiciliario", area: "gas", tipo: "Curso" },
  { id: "equipos-gas", nombre: "Reparación de equipos a gas domiciliarios", area: "gas", tipo: "Curso" },
  { id: "ventilacion", nombre: "Ventilación en cocinas a gas", area: "gas", tipo: "Curso" },

  { id: "maquinaria", nombre: "Manejo de maquinaria amarilla", area: "industria", tipo: "Curso" },
  { id: "mecanica", nombre: "Mecánica básica", area: "industria", tipo: "Curso" },
  { id: "dibujo", nombre: "Dibujo industrial", area: "industria", tipo: "Curso" },
  { id: "piscinas", nombre: "Operación y mantenimiento de piscinas", area: "industria", tipo: "Curso" },

  { id: "auditor", nombre: "Auditor interno ISO 9001, ISO 14001, ISO 45001 y NORSOK", area: "gestion", tipo: "Curso" },
  { id: "talento", nombre: "Talento humano", area: "gestion", tipo: "Curso" },
  { id: "nomina", nombre: "Liquidación de nómina", area: "gestion", tipo: "Curso" },
  { id: "atencion", nombre: "Atención al cliente", area: "gestion", tipo: "Curso" },
  { id: "web", nombre: "Elaboración de páginas web", area: "gestion", tipo: "Curso", duracion: "100 h" },

  { id: "manicure", nombre: "Manicure y pedicure", area: "servicios", tipo: "Curso", detalle: "Todos los horarios." },
  { id: "cortes", nombre: "Cortes americanos", area: "servicios", tipo: "Curso" },
  { id: "infancia", nombre: "Cuidado de la primera infancia", area: "servicios", tipo: "Curso" },
];

/** Los 50 cursos del campus original (institutosar.edu.co/campus), agrupados por área. */
export const catalogo = catalogoCampus as Record<string, string[]>;
export const cursosVirtuales = Object.values(catalogo).flat();

const fotoPorClave: [string, string][] = [
  ["quimico", "derrame"], ["orden y aseo", "limpieza"], ["almacenamiento", "bodega"], ["proteccion", "epp"], ["epi", "epp"],
  ["energias", "aislamiento"], ["maquinaria", "montacargas"], ["mecanico", "guarda"], ["alturas", "caida"],
  ["inspecciones", "medicion"], ["fisico", "ventilacion"], ["mercancias", "cisterna"], ["electrico", "cortina"],
  ["locativo", "pared"], ["alto riesgo", "confinamiento"], ["contingencias", "senales"], ["emergencias", "senales"],
];
const fotoPorArea: Record<string, string> = {
  "Riesgos laborales por fuente": "aislamiento",
  "Tareas de alto riesgo y operación segura": "caida",
  "Gestión del SG-SST": "admin",
  "Seguridad vial": "montacargas",
  "Emergencias y primeros auxilios": "senales",
  "Bienestar, psicosocial y ética": "office",
};

const sinTildes = (t: string) => t.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");

/** Foto alusiva al tema del curso (misma regla que el plugin de WordPress). */
export function fotoCurso(titulo: string, area: string) {
  const t = sinTildes(titulo);
  const clave = fotoPorClave.find(([k]) => t.includes(k));
  return `/cursos/${clave ? clave[1] : fotoPorArea[area] ?? "portada-generica"}.jpg`;
}

export function idCurso(titulo: string) {
  return sinTildes(titulo).replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
}

export const sedes = [
  { ciudad: "Yopal", region: "Casanare", direccion: "Vía Sirivana km 3, casa campestre n.º 14", principal: true },
  { ciudad: "Ubaté y Cucunubá", region: "Cundinamarca", direccion: "Dirección por confirmar", principal: false },
  { ciudad: "Paipa y Duitama", region: "Boyacá", direccion: "Dirección por confirmar", principal: false },
];

export const pasos = [
  { titulo: "Elige tu programa", texto: "Filtra por área o busca por nombre. Cada programa indica duración y norma." },
  { titulo: "Escríbenos por WhatsApp", texto: "Te confirmamos fechas, sede, horario y valor el mismo día." },
  { titulo: "Matricúlate", texto: "Envías tus documentos y reservas tu cupo en el horario de mañana, tarde o noche." },
  { titulo: "Recibe tu certificado", texto: "Al aprobar, tu certificado queda disponible para consulta con tu cédula." },
];

export const preguntas = [
  { p: "¿Los certificados de minería son válidos ante el Ministerio de Trabajo?", r: "Sí. SAR está autorizado por MinTrabajo como oferente de formación en minería subterránea (Decreto 944 de 2022) y a cielo abierto (Decreto 539 de 2022), en nivel básico de 16 horas y avanzado de 40 horas." },
  { p: "¿Qué diferencia hay entre el nivel básico y el avanzado?", r: "El básico (16 horas) está dirigido a personal administrativo y operarios. El avanzado (40 horas) es para personal operativo y profesional que trabaja directamente en la operación minera." },
  { p: "¿En qué horarios puedo estudiar?", r: "Hay formación todos los días, en jornadas de mañana, tarde y noche." },
  { p: "¿Cómo verifico un certificado?", r: "En la pestaña Certificados escribe el código impreso en el certificado o escanea su código QR." },
  { p: "¿Tienen cursos virtuales?", r: "Sí. El campus virtual tiene 50 cursos de seguridad y salud en el trabajo. El instituto aprueba tu usuario y te matricula en el curso, de forma individual o por tu empresa." },
];

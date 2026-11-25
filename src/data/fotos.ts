// Fotografías reales con licencia libre de Wikimedia Commons (se requiere atribución).
// Provisionales: solo "mina-cargador" está en alta resolución; el resto son miniaturas de 500 px.
// Se reemplazarán por fotografías propias del instituto.
import type { AreaId } from "./sitio";

export type Foto = { src: string; ancho: number; alt: string; autor: string; licencia: string; fuente: string };

/** Solo las fotos de 1600 px o más se usan a pantalla completa; las demás, en tamaños donde se ven nítidas. */
export const esAltaResolucion = (f?: Foto) => !!f && f.ancho >= 1600;

export const fotosArea: Partial<Record<AreaId, Foto>> = {
  tecnicos: { src: "/fotos/obrero-casco.webp", ancho: 500, alt: "Trabajador de la construcción con casco de seguridad", autor: "Saad Akhtar", licencia: "CC BY 2.0", fuente: "https://commons.wikimedia.org/wiki/File:Construction_Worker_-_Flickr_-_Saad.Akhtar.jpg" },
  mineria: { src: "/fotos/mina-cargador.webp", ancho: 1920, alt: "Cargador trabajando en una mina de carbón a cielo abierto", autor: "Carol M. Highsmith", licencia: "Dominio público", fuente: "https://commons.wikimedia.org/wiki/File:Massive_machinery_at_work_in_the_open-pit_Wyodak_coal_mine_in_the_coal-rich_Powder_River_Basin_outside_Gillette,_Wyoming_LCCN2015634181.tif" },
  emergencias: { src: "/fotos/extintor.webp", ancho: 500, alt: "Práctica de control de incendios con extintor", autor: "Departamento de Defensa de EE. UU.", licencia: "Dominio público", fuente: "https://commons.wikimedia.org/wiki/File:A_Korean_firefighter_uses_a_fire_extinguisher_to_put_out_a_fire_during_training_at_Camp_Humphreys,_Korea,_on_Nov.,_18,_2004._Camp_Humphreys_is_a_major_U.S._Army_base_near_metropolit_-_DPLA_-_977f23fc7d097b703cf0ae29d9b36be3.jpeg" },
  industria: { src: "/fotos/excavadoras.webp", ancho: 500, alt: "Operadores de retroexcavadoras en una obra", autor: "JFVelasquez Floro", licencia: "CC0", fuente: "https://commons.wikimedia.org/wiki/File:006Heavy_equipment_operators_on_Caterpillar_314C_CR_excavators_01.jpg" },
  servicios: { src: "/fotos/barberia.webp", ancho: 500, alt: "Barbero haciendo un corte de cabello", autor: "Gkbediako", licencia: "CC BY-SA 4.0", fuente: "https://commons.wikimedia.org/wiki/File:A_Ghanaian_Barber_giving_a_client_a_haircut.jpg" },
  gestion: { src: "/fotos/oficina.webp", ancho: 500, alt: "Capacitación en oficina con computador portátil", autor: "Ejército de EE. UU., Pfc. Kaden Pitt", licencia: "Dominio público", fuente: "https://commons.wikimedia.org/wiki/File:Wiesbaden_High_School_Begins_Digital_Learning_(6144582).jpg" },
};

export const fotosPortada: Foto[] = [
  { src: "/fotos/mina-cargador.webp", ancho: 1920, alt: "Cargador trabajando en una mina de carbón a cielo abierto", autor: "Carol M. Highsmith", licencia: "Dominio público", fuente: "https://commons.wikimedia.org/wiki/File:Massive_machinery_at_work_in_the_open-pit_Wyodak_coal_mine_in_the_coal-rich_Powder_River_Basin_outside_Gillette,_Wyoming_LCCN2015634181.tif" },
  { src: "/fotos/extintor.webp", ancho: 500, alt: "Práctica de control de incendios con extintor", autor: "Departamento de Defensa de EE. UU.", licencia: "Dominio público", fuente: "https://commons.wikimedia.org/wiki/File:A_Korean_firefighter_uses_a_fire_extinguisher_to_put_out_a_fire_during_training_at_Camp_Humphreys,_Korea,_on_Nov.,_18,_2004._Camp_Humphreys_is_a_major_U.S._Army_base_near_metropolit_-_DPLA_-_977f23fc7d097b703cf0ae29d9b36be3.jpeg" },
  { src: "/fotos/obra-epp.webp", ancho: 500, alt: "Trabajadores con casco y chaleco en una obra de demolición", autor: "Grand Canyon National Park", licencia: "CC BY 2.0", fuente: "https://commons.wikimedia.org/wiki/File:Grand_Canyon_NP-_Demolition_of_Maswik_South_Lodging_Complex_1165_-_47990656061.jpg" },
  { src: "/fotos/tajo.webp", ancho: 500, alt: "Bancos escalonados de una mina a cielo abierto", autor: "Rob y Stephanie Levy", licencia: "CC BY 2.0", fuente: "https://commons.wikimedia.org/wiki/File:Big_truck_looks_small_in_an_open_pit_mine.jpg" },
];

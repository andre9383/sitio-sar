<?php
/**
 * Textos revisados del rediseño: dicen lo mismo que los originales, con mejor redacción y datos al día.
 * Reemplazan los de datos-iniciales.php (que se genera solo). Las preguntas también se pueden cambiar en
 * Apariencia › Personalizar › Instituto SAR, y ese cambio manda sobre este archivo.
 */

defined('ABSPATH') || exit;

return [
	'pasos' => [
		['titulo' => 'Elige tu programa', 'texto' => 'Filtra por área o busca por nombre. En cada programa ves la duración y la norma que aplica.'],
		['titulo' => 'Escríbenos por WhatsApp', 'texto' => 'El mismo día te confirmamos fechas, sede, horario y valor.'],
		['titulo' => 'Matricúlate', 'texto' => 'Envías tus documentos y reservas tu cupo en la jornada de mañana, tarde o noche.'],
		['titulo' => 'Recibe tu certificado', 'texto' => 'Cuando apruebas, tu certificado queda disponible y cualquier empresa puede verificarlo en línea con su código.'],
	],
	'preguntas' => [
		['p' => '¿Los certificados de minería son válidos ante el Ministerio de Trabajo?', 'r' => 'Sí. SAR está autorizado por el Ministerio de Trabajo como oferente de formación en minería subterránea (Decreto 944 de 2022) y a cielo abierto (Decreto 539 de 2022), en nivel básico de 16 horas y avanzado de 40 horas.'],
		['p' => '¿Qué diferencia hay entre el nivel básico y el avanzado?', 'r' => 'El básico (16 horas) está dirigido a personal administrativo y operarios. El avanzado (40 horas) es para el personal operativo y profesional que trabaja directamente en la operación minera.'],
		['p' => '¿En qué horarios puedo estudiar?', 'r' => 'Hay formación todos los días, en jornadas de mañana, tarde y noche.'],
		['p' => '¿Cómo verifico un certificado?', 'r' => 'Escanea el código QR impreso en el certificado o escribe su código en la sección Certificados. Verás el nombre, el curso, las fechas y si sigue vigente.'],
		['p' => '¿Tienen cursos virtuales?', 'r' => 'Sí. En el campus virtual encuentras más de 50 cursos de seguridad y salud en el trabajo para estudiar a tu ritmo.'],
	],
];

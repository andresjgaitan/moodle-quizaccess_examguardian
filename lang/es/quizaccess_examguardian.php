<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Spanish language strings for quizaccess_examguardian.
 *
 * @package    quizaccess_examguardian
 * @copyright  2026 Andrés Gaitán <andresjgaitan@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'ExamGuardian';

// Capabilities (docente / administración).
$string['examguardian:configure'] = 'Configurar los ajustes de ExamGuardian en un cuestionario';
$string['examguardian:manageincidents'] = 'Cancelar incidencias y borrar registros de incidencias de ExamGuardian';
$string['examguardian:receivenotifications'] = 'Recibir notificaciones de ExamGuardian cuando un alumno alcanza el límite de incidencias';
$string['examguardian:viewreports'] = 'Ver y exportar el panel de incidencias de ExamGuardian';

// Proveedor de mensajes.
$string['messageprovider:limit_reached'] = 'Notificación cuando un alumno alcanza el límite de incidencias de ExamGuardian';

// Administración global.
$string['admin_default_mode_desc'] = 'Modo rápido preseleccionado al crear un nuevo cuestionario. El docente mantiene libertad total para modificar cualquier ajuste en cada cuestionario.';
$string['admin_defaults_desc'] = 'Los valores configurados aquí sirven únicamente como valores por defecto iniciales para cuestionarios nuevos. Cada docente puede modificarlos libremente en sus cuestionarios.';
$string['admin_defaults_heading'] = 'Valores por defecto para nuevos cuestionarios';
$string['admin_messages_bilingual_note'] = 'Deja cualquier mensaje vacío para utilizar automáticamente el texto predeterminado en el idioma activo del alumno (Inglés / Español).';
$string['admin_retention_heading'] = 'Retención y limpieza automática de datos (RGPD)';
$string['admin_retention_desc'] = 'Configura el plazo máximo de conservación de los registros de incidencias. La tarea programada de Moodle eliminará automáticamente por lotes los registros que superen este plazo.';
$string['retentiondays'] = 'Conservar registros de incidencias durante (días)';
$string['retentiondays_help'] = 'Número de días tras los cuales se eliminarán automáticamente los registros de incidencias y estados de intentos finalizados. Indica 0 para desactivar el borrado automático por antigüedad (los datos seguirán borrándose al eliminar el intento o el examen). Valor por defecto: 180 días.';
$string['task_cleanup_incidents'] = 'Limpiar registros antiguos de incidencias de ExamGuardian';

// Formulario del cuestionario: cabecera, introducción, interruptor maestro y modos (docente).
$string['section_header'] = 'Detectores de incidencias en examen - integridad académica (ExamGuardian)';
$string['section_intro'] = 'En este apartado puedes activar funciones de detección automáticas para prevenir trampas durante el examen, como detectar intentos de copiar preguntas a una IA, cambiar de pestaña o ventana, imprimir el cuestionario o realizar capturas de pantalla.';

$string['enabled'] = 'Activar detectores de incidencias e integridad académica en este cuestionario';
$string['enabled_help'] = 'Si activas esta opción, el sistema detectará posibles acciones que un alumno puede realizar para intentar hacer trampas durante el examen.';

$string['mode_intro'] = 'Las siguientes opciones te permiten configurar qué métodos de detección deseas activar. Puedes elegir uno de los tres modos predefinidos o ajustarlos manualmente.';
$string['mode_selector_label'] = 'Modo de supervisión';
$string['mode_recommended_badge'] = 'Recomendado';
$string['mode_custom'] = 'Personalizado';

$string['mode_deterrent'] = 'Modo Disuasorio';
$string['mode_deterrent_short'] = 'Solo avisos en pantalla, sin penalizaciones';
$string['mode_deterrent_help'] = "Este modo mostrará mensajes al alumno cuando se detecte algún intento de hacer trampa.\n\nAlgunos detectores avanzados están desactivados.\n\nNo aplicará ninguna penalización, solo mostrará los mensajes.";

$string['mode_balanced'] = 'Modo Equilibrado';
$string['mode_balanced_short'] = 'Detectores principales con margen y notificación al docente al superar el límite';
$string['mode_balanced_help'] = "Este modo incluye los detectores principales y configuraciones que permiten al alumno tener cierto margen.\n\nAl alcanzar el límite de incidencias permitidas, el alumno puede continuar con el examen pero se envía una notificación automática al docente.";

$string['mode_strict'] = 'Modo Estricto';
$string['mode_strict_short'] = 'Todos los detectores, notificación al docente y entrega automática al superar el límite';
$string['mode_strict_help'] = "Se aplican todas las detecciones.\n\nSi el alumno alcanza el límite de intentos de hacer trampa, se notifica al docente y el intento finaliza automáticamente entregando las preguntas contestadas.";

$string['overwrite_confirm_title'] = '¿Sobrescribir ajustes personalizados?';
$string['overwrite_confirm_body'] = 'Has modificado manualmente una o varias opciones de ExamGuardian. Cambiar de modo sobrescribirá esos ajustes personalizados con los valores del modo seleccionado. ¿Deseas continuar?';
$string['overwrite_confirm_yes'] = 'Aplicar modo';

$string['logincidents'] = 'Guardar registro de incidencias cometidas por los alumnos durante un intento.';
$string['logincidents_help'] = "Guarda un registro mínimo de cada incidencia (fecha y hora, tipo de evento, tiempo fuera y la breve nota opcional del alumno) para consultarlo después en el panel docente.\n\nSi se desactiva, los mensajes seguirán mostrándose durante el examen, pero no se guardará ningún dato ni habrá informe disponible.";
$string['warning_volatile_autoclose'] = 'Aviso: El registro de incidencias está desactivado mientras la entrega automática está activada. Al no guardarse datos en la base de datos, el contador de incidencias funcionará únicamente en la sesión actual del navegador y no aparecerá en el panel docente.';

// Cabeceras de acordeones de ajuste fino.
$string['group_content_prevention'] = '1. Protección del contenido';
$string['group_environment_focus'] = '2. Entorno del examen (ventanas y pantalla completa)';
$string['group_limits_consequences'] = '3. Límite de incidencias y consecuencias';
$string['group_custom_messages'] = '4. Mensajes personalizables';

// Grupo 1: etiquetas amigables y ayudas con saltos de línea y frase final unificada.
$string['detectrightclick'] = 'Bloquear clic derecho';
$string['detectrightclick_help'] = "Impide abrir el menú contextual con el botón derecho durante el examen y muestra un aviso breve.\n\nNo se contabiliza como incidencia grave.";

$string['detectselection'] = 'Impedir seleccionar texto o arrastrar contenido';
$string['detectselection_help'] = "Impide que el alumno seleccione el texto de las preguntas, así como arrastrar imágenes u otro contenido a otra ventana.\n\nNo aplica a preguntas de escritura o de arrastrar.\n\nNo se contabiliza como incidencia grave.";

$string['detectpaste'] = 'Impedir pegar texto en respuestas abiertas';
$string['detectpaste_help'] = "Impide pegar texto externo dentro de las cajas de respuesta del alumno mostrando un aviso breve.\n\nNo se contabiliza como incidencia grave.";

$string['detectcopycut'] = 'Detectar copiar o cortar (Ctrl+C / Ctrl+X)';
$string['detectcopycut_help'] = "Impide que el alumno pueda copiar o cortar contenido de la pregunta.\n\nNo aplica a texto de preguntas con campos de escritura.\n\nIncumplir esto se contabiliza como incidencia grave.";

$string['detectprint'] = 'Bloquear impresión o guardar la página';
$string['detectprint_help'] = "Oculta el contenido del examen en vista de impresión y detecta Ctrl+P o los intentos de imprimir o guardar la página.\n\nIncumplir esto se contabiliza como incidencia grave.";

$string['detectprintscreen'] = 'Detectar capturas de pantalla (tecla Impr Pant)';
$string['detectprintscreen_help'] = "Difumina al instante el contenido del examen y muestra un aviso modal cuando el navegador detecta la tecla Impr Pant.\n\nNota: Las herramientas de captura del sistema operativo no pueden detectarse desde un navegador estándar.\n\nSe recomienda esta opción junto con la opción de detectar cambio de pestaña o ventana.\n\nIncumplir esto se contabiliza como incidencia grave.";

$string['detectdevtools'] = 'Bloquear herramientas de inspección del código';
$string['detectdevtools_help'] = "Bloquea los atajos habituales de inspección (F12, Ctrl+Shift+I/J/C, Ctrl+U) e imprime un aviso respetuoso de integridad académica en la consola del navegador.\n\nIncumplir esto se contabiliza como incidencia grave.";

$string['detectoverlays'] = 'Detectar paneles flotantes de extensiones (p. ej., asistentes de IA)';
$string['detectoverlays_help'] = "Oculta y avisa ante paneles flotantes grandes inyectados en la página por extensiones externas (como asistentes de IA).\n\nNo recopila nombres de extensiones ni volcados de la página.\n\nIncumplir esto se contabiliza como incidencia grave.";

$string['detectagents'] = 'Detectar navegadores automatizados y agentes de IA';
$string['detectagents_help'] = "Detecta señales técnicas de navegadores automatizados (WebDriver, Playwright, Puppeteer, Selenium), agentes autónomos de IA en el navegador o manipulación de funciones del examen durante el intento.\n\nNo recoge huellas del dispositivo, dirección IP ni listado de extensiones personales.\n\nIncumplir esto se contabiliza como incidencia grave.";

// Grupo 2: etiquetas amigables y ayudas con saltos de línea.
$string['requirefullscreen'] = 'Exigir pantalla completa durante el examen';
$string['requirefullscreen_help'] = "Solo disponible cuando el Esquema del examen muestra todas las preguntas en una página.\n\nSolicita al alumno activar pantalla completa al entrar al examen y mantenerla durante todo el intento.\n\nIncumplir esto se contabiliza como incidencia grave.";
$string['requirefullscreen_singlepage_note'] = 'Solo disponible si el examen está configurado en Esquema para mostrar todas las preguntas en una página.';

$string['detectfocus'] = 'Detectar si el alumno cambia de ventana o pestaña';
$string['detectfocus_help'] = "Esta opción obliga al alumno a permanecer con la ventana del examen activa.\n\nUn alumno podría intentar usar otro programa para hacer capturas o consultar información en internet.\n\nIncumplir esto se contabiliza como incidencia grave.";

$string['focusgrace'] = 'Tiempo de cortesía antes de emitir mensaje (segundos)';
$string['focusgrace_help'] = "Tiempo que pasa desde que se detecta un cambio de pestaña y se muestra el mensaje y se guarda la incidencia.\n\nEste margen puede ser necesario si por ejemplo el alumno cierra una notificación inesperada de otro programa.\n\nIncumplir esto se contabiliza como incidencia grave.";

$string['detectinactivity'] = 'Detectar inactividad prolongada';
$string['detectinactivity_help'] = "Un alumno podría estar usando otro dispositivo para hacer trampas, como otro ordenador para escribir preguntas, o tomando una foto con el móvil. Esto puede suponer una sospecha de trampa.\n\nEl sistema emite un mensaje amistoso.\n\nNo se contabiliza como incidencia grave ni se guarda en el registro.";

$string['inactivityseconds'] = 'Tiempo de inactividad (segundos)';
$string['inactivityseconds_help'] = "Segundos sin interacción antes de mostrar el mensaje amistoso de inactividad.\n\nValor por defecto: 15 segundos (rango: 5 a 300 segundos).";

$string['detectsession'] = 'Impedir abrir el examen en varias pestañas, ventanas o dispositivos a la vez';
$string['detectsession_help'] = "Verifica en el servidor que el alumno no abra el mismo intento del examen en varias pestañas, ventanas o dispositivos a la vez.\n\nRequiere que el registro de incidencias esté activado.\n\nIncumplir esto se contabiliza como incidencia grave.";

$string['heartbeatinterval'] = 'Comprobación periódica de conexión (segundos)';
$string['heartbeatinterval_help'] = "Frecuencia con la que se comprueba la conexión con el servidor (rango: 10 a 60 segundos).\n\nUn corte prolongado genera una alerta técnica para el docente sin expulsar nunca al alumno.";

// Grupo 3: etiquetas amigables y ayudas con saltos de línea.
$string['initialgrace'] = 'Primera incidencia sin penalización';
$string['initialgrace_help'] = "El primer mensaje cuando se detecta alguna incidencia no suma en el recuento de incidencias.\n\nFunciona como aviso de gracia.";

$string['maxwarnings'] = 'Máximo de incidencias permitidas';
$string['maxwarnings_help'] = "Número máximo de incidencias activas permitidas por intento (0 = sin límite).\n\nEl contador es independiente para cada intento y arranca en 0 en un nuevo intento.";

$string['notifyteacher'] = 'Enviar una notificación al docente al alcanzar el límite de incidencias permitidas';
$string['notifyteacher_help'] = "Envía una única notificación automática a los docentes del curso (en Moodle y/o por correo electrónico según sus preferencias) cuando un alumno alcanza el límite de incidencias permitidas en un intento.\n\nEl aviso incluye un enlace directo al panel de incidencias sin exponer datos sensibles.";

$string['autoclose'] = 'Entregar el examen automáticamente al alcanzar el límite de incidencias permitidas';
$string['autoclose_help'] = "Cuando está activo y las incidencias alcanzan el límite máximo permitido, el servidor entrega el intento calificando las respuestas guardadas y redirige a la revisión según la configuración de Moodle.\n\nNunca fuerza calificación 0.\n\nSi no se activa esta opción, el alumno podrá terminar el examen con normalidad.";

// Grupo 4: 4 mensajes personalizables.
$string['preflightmessage'] = 'Mensaje de la pantalla previa';
$string['preflightmessage_help'] = "Texto mostrado antes de iniciar el intento (se reutiliza también en la consola del navegador).\n\nSi lo dejas sin cambios (o vacío), se mostrará automáticamente el texto predeterminado en el idioma de cada alumno (Inglés / Español). Compatible con filtros Multi-idioma de Moodle.";

$string['modalmessage'] = 'Mensaje del modal de incidencia';
$string['modalmessage_help'] = "Texto mostrado en los modales de incidencias graves.\n\nSi lo dejas sin cambios (o vacío), se usará automáticamente el mensaje predeterminado en el idioma de cada alumno.";

$string['inactivitymessage'] = 'Mensaje de aviso por inactividad';
$string['inactivitymessage_help'] = "Texto mostrado cuando se detecta inactividad prolongada.\n\nSi lo dejas sin cambios (o vacío), se usará automáticamente el texto predeterminado en el idioma de cada alumno.";

$string['closedmessage'] = 'Mensaje al agotar el límite de incidencias';
$string['closedmessage_help'] = "Texto mostrado cuando se alcanza el máximo de incidencias permitidas y el intento se entrega automáticamente.\n\nSi lo dejas sin cambios (o vacío), se usará automáticamente el texto predeterminado en el idioma de cada alumno.";

$string['consolemessage'] = 'Mensaje en la consola del navegador';
$string['consolemessage_help'] = "Aviso de integridad académica impreso en la consola de herramientas de desarrollo.";

$string['technical_honesty_note'] = "Nota técnica: Las detecciones en navegador son medidas orientativas diseñadas para navegadores de escritorio modernos (Chrome, Edge, Firefox, etc.). En teléfonos móviles y tabletas el funcionamiento puede ser parcial (por ejemplo, la pantalla completa no está soportada en iPhone/iOS).\n\nNo detectan dispositivos externos ni herramientas de captura del sistema operativo y no sustituyen a un entorno supervisado ni a navegadores de quiosco como Safe Exam Browser (SEB).\n\nEste plugin no graba la pantalla ni captura audio del micrófono ni vídeo de la cámara del usuario.";
$string['validation_range'] = 'El valor debe estar comprendido entre {$a->min} y {$a->max}.';

// Vista del examen y navegación (textos de alumno 100 % neutros sin marca del plugin).
$string['nav_report'] = 'ExamGuardian';
$string['quiz_view_description'] = 'Este examen aplica normas de supervisión. Antes de comenzar revisarás las condiciones activas y se realizará una breve comprobación automática.';
$string['view_report_link'] = 'Ver panel de incidencias de ExamGuardian';
$string['view_historical_report_link'] = 'Ver datos históricos de incidencias de ExamGuardian';

// Resumen dinámico de normas (vista alumno, sin marca).
$string['rule_summary_fullscreen'] = 'Al entrar al examen se te pedirá activar pantalla completa en un clic y mantenerla activa durante todo el intento.';
$string['rule_summary_focus'] = 'Permanecer en la pestaña y ventana del examen. Abrir otra aplicación o cambiar de ventana durante el examen contará como una incidencia grave.';
$string['rule_summary_content'] = 'No copiar, cortar, abrir el menú contextual ni arrastrar enunciados.';
$string['rule_summary_paste'] = 'No pegar texto externo en campos de respuesta abierta.';
$string['rule_summary_print'] = 'No imprimir ni guardar la página.';
$string['rule_summary_printscreen'] = 'No realizar capturas de pantalla.';
$string['rule_summary_devtools'] = 'No utilizar herramientas de inspección del código.';
$string['rule_summary_overlays'] = 'No utilizar extensiones externas como asistentes de IA.';
$string['rule_summary_agents'] = 'No utilizar navegadores automatizados ni agentes de IA autónomos para realizar el examen.';
$string['rule_summary_inactivity'] = 'Existen detectores de inactividad; permanece activo en el examen.';
$string['rule_summary_session'] = 'No abras el examen en varias pestañas, ventanas o dispositivos a la vez.';

// Mensajes predeterminados bilingües (vista alumno, 100 % sin marca).
$string['default_preflightmessage'] = "Importante: este examen incluye técnicas para detectar posibles trampas y garantizar condiciones justas para todos los alumnos.\n\nAl realizar este examen, te comprometes a actuar con honestidad e integridad profesional, completando el trabajo por ti mismo sin recurrir a ayudas no autorizadas.\n\nRevisa las normas activas antes de comenzar:";
$string['default_modalmessage'] = 'Por favor, permanece dentro del entorno del examen y respeta las normas activas para continuar tu intento con normalidad.';
$string['default_inactivitymessage'] = 'Se ha detectado una inactividad durante la realización de este examen que podría considerarse sospechosa. Por favor, retoma la actividad cuanto antes.';
$string['default_closedmessage'] = "Se ha alcanzado el límite de incidencias de integridad académica detectadas para este examen.\n\nTu intento se ha entregado automáticamente conservando todas las respuestas guardadas.\n\nPulsa «Continuar» para ir a la revisión del intento.";
$string['default_consolemessage'] = "Importante: este examen incluye técnicas para detectar posibles trampas y garantizar condiciones justas para todos los alumnos.\n\nAl realizar este examen, te comprometes a actuar con honestidad e integridad profesional, completando el trabajo por ti mismo sin recurrir a ayudas no autorizadas.";
$string['console_warning_title'] = 'Aviso de supervisión del examen';

// Pantalla previa (vista alumno, 100 % sin marca salvo aviso de vista previa docente).
$string['preflight_title'] = 'Condiciones de supervisión del examen';
$string['preflight_attention_title'] = 'Atención:';
$string['preflight_limit_none'] = 'En este examen las incidencias no acumulan penalizaciones ni cierran el intento automáticamente.';
$string['preflight_limit_warning_only'] = 'Si cometes {$a} incidencias de las listadas previamente, podrás continuar el examen, pero quedará registrado para revisión docente.';
$string['preflight_limit_autoclose'] = 'Si cometes {$a} incidencias de las listadas previamente, el intento de examen se entregará automáticamente, conservando todas tus respuestas guardadas.';
$string['preflight_initial_grace_note'] = 'Primera incidencia sin penalización activa: el primer mensaje funciona como aviso de gracia sin contar para el límite.';
$string['preflight_privacy_logging_on'] = 'Aviso de privacidad: Se guardarán las incidencias detectadas con la fecha y hora, el tipo de evento y el tiempo fuera (si aplica). No se guardan huellas ni datos del dispositivo.';
$string['preflight_privacy_logging_off'] = 'Aviso de privacidad: El registro de incidencias está desactivado en este examen. No se guarda ningún dato personal de incidencias en la base de datos de Moodle.';
$string['preflight_check_js'] = 'JavaScript y conexión preparados';
$string['preflight_check_focus'] = 'Ventana del examen activa en primer plano';
$string['preflight_check_agents'] = 'Navegador estándar sin automatización ni agentes de IA';
$string['preflight_status_ok'] = 'Correcto';
$string['preflight_status_failed'] = 'Incorrecto';
$string['preflight_status_pending'] = 'Pendiente';
$string['preflight_ack_checkbox'] = 'He leído y comprendido las normas de supervisión y el aviso de privacidad de este examen.';
$string['preflight_ack_required'] = 'Debes confirmar que has leído las condiciones del examen antes de comenzar.';
$string['noscript_warning'] = 'JavaScript está desactivado o bloqueado en tu navegador. Activa JavaScript y recarga la página para realizar este examen supervisado.';
$string['preview_mode_badge'] = 'Modo vista previa docente: las restricciones y el registro de ExamGuardian quedan desactivados durante la vista previa.';
$string['preview_mode_notice'] = 'Modo vista previa docente: las restricciones y el registro de incidencias de ExamGuardian están desactivados para tu rol durante la vista previa. Para probar los bloqueos y modales, accede con un usuario alumno.';

// Avisos y modales durante el intento y revisión (vista alumno, 100 % sin marca).
$string['minor_notice_title'] = 'Acción no permitida';
$string['minor_nocount_badge'] = 'Aviso';
$string['minor_nocount_note'] = 'Este aviso no contabiliza como incidencia.';
$string['minor_msg_right_click'] = 'El menú contextual con clic derecho está desactivado durante este examen.';
$string['minor_msg_selection'] = 'La selección de texto o el arrastre de contenido están desactivados durante este examen.';
$string['minor_msg_paste'] = 'Pegar texto externo en las cajas de respuesta está desactivado durante este examen.';
$string['review_copy_blocked'] = 'No puedes copiar esta información.';
$string['btn_understood'] = 'Entendido';

$string['modal_title_warning'] = 'Incidencia detectada';
$string['modal_title_grace'] = 'Primera incidencia (aviso de gracia)';
$string['modal_title_deterrent'] = 'Recordatorio de normas';
$string['modal_title_closed'] = 'Intento entregado automáticamente — límite de incidencias alcanzado';
$string['modal_title_inactivity'] = 'Aviso de inactividad';
$string['modal_title_fullscreen_reentry'] = 'Pantalla completa requerida';
$string['modal_title_network'] = 'Interrupción de conexión detectada';

$string['modal_badge_grace'] = 'Aviso de gracia · 0 contabilizadas';
$string['modal_badge_deterrent'] = 'Informativo';
$string['modal_badge_closed'] = 'Límite alcanzado';
$string['modal_badge_inactivity'] = 'No contabiliza';
$string['modal_badge_reentry'] = 'Sin penalización';
$string['modal_badge_network'] = 'Aviso técnico';
$string['modal_badge_counter'] = 'Incidencia {$a->current} de {$a->max}';
$string['modal_badge_limit_exceeded'] = 'Máximo de incidencias';

$string['modal_body_grace'] = 'Hemos detectado una acción fuera de las normas del examen. Esta primera incidencia funciona como aviso de gracia y no cuenta para el límite. Pulsa «Volver al examen» para continuar.';
$string['modal_body_deterrent'] = 'Recuerda respetar las normas del examen. Este recordatorio no penaliza ni cierra tu intento.';
$string['modal_body_remaining'] = 'Se ha registrado la incidencia {$a->current} de {$a->max}. Te queda(n) {$a->remaining} oportunidad(es) antes de que el intento se entregue automáticamente conservando tus respuestas guardadas.';
$string['modal_body_no_autoclose'] = 'Se ha registrado la incidencia {$a->current} de {$a->max}. Tu intento continúa abierto y los docentes podrán revisar esta incidencia.';
$string['modal_body_limit_reached_no_autoclose'] = 'Has alcanzado el máximo permitido de incidencias. Tu intento continúa abierto, pero el docente podrá revisar el registro de incidencias cometidas para tomar una decisión sobre tu examen.';
$string['modal_body_closed'] = "Se ha alcanzado el límite de incidencias de integridad académica detectadas para este examen.\n\nTu intento se ha entregado automáticamente conservando todas las respuestas guardadas.\n\nPulsa «Continuar» para ir a la revisión del intento.";
$string['modal_body_reentry'] = 'Para ver las preguntas del examen, activa el modo de pantalla completa. Iniciar el examen o cambiar de página no cuenta como incidencia.';
$string['modal_body_network'] = 'No se ha podido comunicar momentáneamente con el servidor de Moodle. Tu intento NO se ha cerrado; comprueba tu conexión y pulsa «Volver al examen».';

$string['btn_return_test'] = 'Volver al examen';
$string['btn_continue_review'] = 'Continuar';
$string['btn_enter_fullscreen_continue'] = 'Activar pantalla completa y continuar';
$string['btn_submit_and_return'] = 'Enviar justificación y volver al examen';

$string['justification_link'] = '¿Consideras que esto es un error?';
$string['justification_label'] = 'Nota breve opcional para tu docente';
$string['justification_placeholder'] = 'Describe brevemente el motivo técnico o del entorno (p. ej., notificación del sistema)...';
$string['justification_timer_note'] = 'Si el examen tiene un temporizador, el tiempo seguirá corriendo mientras escribes. Puedes volver al examen ahora y comentarlo con tu docente después si lo prefieres.';
$string['justification_art9_note'] = 'Describe únicamente el motivo técnico o del entorno. No incluyas datos médicos, de salud ni información personal sensible; utiliza los canales oficiales del centro si lo necesitas.';

// Tipos de eventos y estados.
$string['event_focus_loss'] = 'Cambio de pestaña / pérdida de foco';
$string['event_fullscreen_exit'] = 'Salida de pantalla completa';
$string['event_copy_cut'] = 'Copiar / Cortar fuera de respuestas';
$string['event_print'] = 'Intento de impresión o guardado de página';
$string['event_printscreen'] = 'Tecla Impr Pant detectada';
$string['event_devtools'] = 'Atajo de inspección del código';
$string['event_overlay'] = 'Panel flotante externo detectado';
$string['event_automation_agent'] = 'Navegador automatizado o agente de IA detectado';
$string['event_duplicate_session'] = 'Sesión duplicada simultánea';
$string['event_inactivity'] = 'Inactividad prolongada';
$string['event_right_click'] = 'Clic derecho bloqueado';
$string['event_selection'] = 'Selección / arrastre bloqueado';
$string['event_paste'] = 'Pegado bloqueado';
$string['event_heartbeat_lost'] = 'Corte de conexión / script (alerta técnica)';

$string['status_active'] = 'Activa';
$string['status_grace'] = 'Aviso de gracia';
$string['status_cancelled'] = 'Cancelada por el docente';
$string['status_info'] = 'Informativo';
$string['status_technical'] = 'Alerta técnica';

// Panel docente de incidencias.
$string['report_title'] = 'Panel de incidencias — ExamGuardian';
$string['report_current_config'] = 'Configuración actual';
$string['report_limit_label'] = 'Límite: {$a}';
$string['report_limit_none'] = 'Sin límite automático';
$string['report_autoclose_on'] = 'Entrega automática ACTIVA';
$string['report_disabled_notice'] = 'ExamGuardian está actualmente desactivado en este cuestionario. Los datos históricos mostrados siguen disponibles para consulta, exportación CSV o borrado.';
$string['report_logging_off_notice'] = 'El registro de incidencias está desactivado actualmente en este cuestionario. Los registros previos siguen visibles abajo, pero los nuevos intentos no guardarán incidencias en la base de datos.';
$string['report_empty'] = 'No se han registrado incidencias en este cuestionario.';

$string['col_details'] = 'Detalles';
$string['col_student'] = 'Alumno';
$string['col_violations'] = 'Incidencias activas';
$string['col_attempt'] = 'Intento';
$string['col_last_incident'] = 'Última incidencia';
$string['col_datetime'] = 'Fecha y hora';
$string['col_event'] = 'Evento detectado';
$string['col_duration'] = 'Tiempo fuera';
$string['col_status'] = 'Estado';
$string['col_justification'] = 'Justificación del alumno';
$string['col_action'] = 'Acción';
$string['col_cancelled_by'] = 'Cancelada por';

$string['level_limit_reached'] = 'Límite alcanzado';
$string['level_near_limit'] = 'Próximo al límite';
$string['level_low_info'] = 'Bajo / Informativo';
$string['badge_autoclosed'] = 'Entrega automática';
$string['attempt_number'] = 'Intento {$a}';
$string['duration_seconds'] = '{$a} s';
$string['toggle_details'] = 'Mostrar u ocultar detalle de incidencias';
$string['cancel_incident_btn'] = 'Descontar / Cancelar incidencia';
$string['cancelledby_anonymised'] = 'Docente anterior (anonimizado)';

$string['export_csv'] = 'Exportar CSV';
$string['purge_all_data'] = 'Borrar todos los datos';
$string['purge_confirm_title'] = '¿Borrar todos los datos de incidencias?';
$string['purge_confirm_body'] = 'Esta acción eliminará permanentemente todos los registros de incidencias y estados de supervisión almacenados para este cuestionario. La configuración del cuestionario se conservará. Esta acción no se puede deshacer.';
$string['purge_confirm_yes'] = 'Borrar todos los datos';

$string['autoclosenotenabled'] = 'La entrega automática del intento no está habilitada para este cuestionario.';

// Notificaciones al docente (Moodle Message API — minimizadas RGPD, nunca incluyen justificaciones del alumno).
$string['notification_limit_subject'] = 'ExamGuardian: Límite de incidencias alcanzado en «{$a->quizname}»';
$string['notification_limit_small'] = '{$a->studentname} alcanzó {$a->activecount}/{$a->maxwarnings} incidencias en «{$a->quizname}» (Intento {$a->attemptnumber}).';
$string['notification_limit_body'] = "Hola,\n\nEl alumno {\$a->studentname} ha alcanzado el límite de incidencias configurado ({\$a->activecount} / {\$a->maxwarnings}) en el examen «{\$a->quizname}» (Intento {\$a->attemptnumber}).\n\nEstado del intento: {\$a->status}\n\nPuedes revisar el panel de incidencias aquí:\n{\$a->reporturl}";
$string['notification_contexturlname'] = 'Abrir panel de incidencias de ExamGuardian';
$string['notification_status_autoclosed'] = 'Entregado automáticamente';
$string['notification_status_inprogress'] = 'Continúa en curso (el alumno puede finalizar con normalidad)';

// Cadenas de Moodle Privacy API.
$string['privacy:metadata:quizaccess_examguardian'] = 'Almacena la configuración de ExamGuardian por cuestionario, incluyendo el ID del usuario que la modificó por última vez.';
$string['privacy:metadata:quizaccess_examguardian:quizid'] = 'El ID del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian:usermodified'] = 'El ID del docente que modificó por última vez la configuración de ExamGuardian.';
$string['privacy:metadata:quizaccess_examguardian:timemodified'] = 'La fecha y hora de la última modificación de la configuración.';

$string['privacy:metadata:quizaccess_examguardian_att'] = 'Almacena el estado técnico mínimo de supervisión por intento cuando el registro de incidencias está activado.';
$string['privacy:metadata:quizaccess_examguardian_att:quizid'] = 'El ID del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian_att:attemptid'] = 'El ID del intento del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian_att:userid'] = 'El ID del alumno que realiza el intento.';
$string['privacy:metadata:quizaccess_examguardian_att:lastheartbeat'] = 'La marca temporal del último heartbeat de integridad recibido.';
$string['privacy:metadata:quizaccess_examguardian_att:autoclosed'] = 'Indica si el intento fue entregado automáticamente al alcanzar el límite de incidencias.';
$string['privacy:metadata:quizaccess_examguardian_att:teachernotified'] = 'Indica si ya se ha enviado la notificación automática a los docentes al alcanzar el límite de incidencias en este intento.';
$string['privacy:metadata:quizaccess_examguardian_att:timecreated'] = 'La fecha y hora de inicio de la supervisión del intento.';
$string['privacy:metadata:quizaccess_examguardian_att:timemodified'] = 'La fecha y hora de la última actualización del estado de supervisión.';

$string['privacy:metadata:quizaccess_examguardian_log'] = 'Almacena el registro mínimo de incidencias de supervisión por intento cuando el registro de incidencias está activado.';
$string['privacy:metadata:quizaccess_examguardian_log:quizid'] = 'El ID del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian_log:attemptid'] = 'El ID del intento del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian_log:userid'] = 'El ID del alumno asociado a la incidencia.';
$string['privacy:metadata:quizaccess_examguardian_log:eventtype'] = 'El código tipificado del evento de supervisión detectado.';
$string['privacy:metadata:quizaccess_examguardian_log:severity'] = 'El nivel de severidad del evento (minor, major o technical).';
$string['privacy:metadata:quizaccess_examguardian_log:status'] = 'El estado de la incidencia (activa, aviso de gracia, cancelada por el docente, informativo o alerta técnica).';
$string['privacy:metadata:quizaccess_examguardian_log:duration'] = 'Duración opcional en segundos fuera de foco.';
$string['privacy:metadata:quizaccess_examguardian_log:justification'] = 'Nota breve opcional en texto plano enviada por el alumno (máximo 300 caracteres).';
$string['privacy:metadata:quizaccess_examguardian_log:cancelledby'] = 'El ID del docente que canceló o descontó la incidencia (se anonimiza a 0 si se elimina la cuenta del docente).';
$string['privacy:metadata:quizaccess_examguardian_log:timecancelled'] = 'La fecha y hora en la que un docente canceló la incidencia.';
$string['privacy:metadata:quizaccess_examguardian_log:timecreated'] = 'La fecha y hora exacta en que se registró la incidencia.';

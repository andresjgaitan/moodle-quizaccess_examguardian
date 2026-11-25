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

// Capabilities.
$string['examguardian:configure'] = 'Configurar los ajustes de ExamGuardian en un cuestionario';
$string['examguardian:manageincidents'] = 'Cancelar faltas y borrar registros de incidencias de ExamGuardian';
$string['examguardian:viewreports'] = 'Ver y exportar el panel de incidencias de ExamGuardian';

// Administración global.
$string['admin_default_mode_desc'] = 'Modo rápido preseleccionado al crear un nuevo cuestionario. El docente mantiene libertad total para modificar cualquier ajuste en cada cuestionario.';
$string['admin_defaults_desc'] = 'Los valores configurados aquí sirven únicamente como valores por defecto iniciales para cuestionarios nuevos. Cada docente puede modificarlos libremente en sus cuestionarios.';
$string['admin_defaults_heading'] = 'Valores por defecto para nuevos cuestionarios';
$string['admin_messages_bilingual_note'] = 'Deja cualquier mensaje vacío para utilizar automáticamente el texto predeterminado en el idioma activo del alumno (Inglés / Español).';

// Formulario del cuestionario: modos, grupos y opciones.
$string['enabled'] = 'Activar ExamGuardian';
$string['enabled_desc'] = 'Activar supervisión activa del navegador y pantalla previa de normas en este cuestionario';
$string['enabled_help'] = 'Activa las medidas de supervisión de ExamGuardian, la pantalla previa con normas y lista de chequeo automática, y los avisos en tiempo real durante el cuestionario.';

$string['mode_selector_label'] = 'Modo de supervisión';
$string['mode_recommended_badge'] = 'Recomendado';
$string['mode_custom'] = 'Personalizado';

$string['mode_deterrent'] = 'Modo Disuasorio';
$string['mode_deterrent_short'] = 'Aviso suave sin penalizar';
$string['mode_deterrent_help'] = 'Pensado para autoevaluaciones y pruebas formativas. Muestra pantalla previa y avisos recordatorios sin sumar faltas ni cerrar el intento. El registro de incidencias viene desactivado por defecto, pero puede activarse si se desea.';

$string['mode_balanced'] = 'Modo Equilibrado';
$string['mode_balanced_short'] = 'Control activo con margen';
$string['mode_balanced_help'] = 'Recomendado para parciales y evaluación continua. Exige pantalla completa con reentrada guiada entre páginas, aplica margen de 5 segundos al cambio de foco, gracia inicial educativa y un límite orientativo de 5 faltas sin cierre automático por defecto.';

$string['mode_strict'] = 'Modo Estricto';
$string['mode_strict_short'] = 'Entrega automática al límite';
$string['mode_strict_help'] = 'Pensado para exámenes sumativos. Exige pantalla completa, aplica margen de 3 segundos al cambio de foco y entrega automáticamente el intento conservando las respuestas guardadas (nunca asigna un 0 automático) al alcanzar 3 faltas activas.';

$string['overwrite_confirm_title'] = '¿Sobrescribir ajustes personalizados?';
$string['overwrite_confirm_body'] = 'Has modificado manualmente una o varias opciones de ExamGuardian. Cambiar de modo sobrescribirá esos ajustes personalizados con los valores del modo seleccionado. ¿Deseas continuar?';
$string['overwrite_confirm_yes'] = 'Aplicar modo';

$string['logincidents'] = 'Guardar registro de incidencias';
$string['logincidents_desc'] = 'Almacenar registros mínimos de incidencias en la base de datos para revisión docente';
$string['logincidents_help'] = 'Cuando está activo, ExamGuardian guarda registros mínimos por intento (fecha/hora, tipo de evento, duración y justificación opcional) para el panel docente. Cuando está desactivado, NO se escribe ningún dato personal de incidencias en la base de datos y el conteo funciona únicamente de forma volátil en la sesión del navegador.';
$string['warning_volatile_autoclose'] = 'Aviso: «Guardar registro de incidencias» está desactivado mientras el cierre automático está activado. Al no guardarse datos en la base de datos, el contador de faltas funcionará únicamente de forma volátil en la sesión actual del navegador y no aparecerá en el panel docente.';

// Cabeceras de acordeones de ajuste fino.
$string['group_content_prevention'] = '1. Bloqueos preventivos de contenido';
$string['group_environment_focus'] = '2. Control del entorno y foco';
$string['group_limits_consequences'] = '3. Límite de incidencias y consecuencias';
$string['group_custom_messages'] = '4. Mensajes personalizables';

// Grupo 1: opciones y ayudas.
$string['detectrightclick'] = 'Bloquear clic derecho';
$string['detectrightclick_desc'] = 'Desactivar el menú contextual durante el examen (aviso leve, no suma falta)';
$string['detectrightclick_help'] = 'Impide abrir el menú contextual con el botón derecho durante el intento. Muestra un aviso breve sin descontar oportunidades.';

$string['detectselection'] = 'Bloquear selección y arrastre de texto';
$string['detectselection_desc'] = 'Impedir seleccionar o arrastrar enunciados fuera de cajas de respuesta y preguntas de arrastrar y soltar (aviso leve)';
$string['detectselection_help'] = 'Bloquea la selección y el arrastre sobre los enunciados respetando la escritura normal en cajas de respuesta (ensayo/respuesta corta) y las preguntas interactivas de arrastrar y soltar de Moodle (ddwtos, ddimageortext, ddmarker, ordering). Nunca suma falta.';

$string['detectpaste'] = 'Bloquear pegado en respuestas';
$string['detectpaste_desc'] = 'Impedir pegar texto externo en campos de respuesta abierta (aviso leve, no suma falta)';
$string['detectpaste_help'] = 'Bloquea la acción de pegar dentro de las cajas de respuesta del alumno mostrando un aviso breve sin contabilizar falta.';

$string['detectcopycut'] = 'Bloquear Copiar / Cortar fuera de respuestas';
$string['detectcopycut_desc'] = 'Detectar Ctrl+C / Ctrl+X fuera de las cajas de respuesta del alumno (evento grave)';
$string['detectcopycut_help'] = 'Bloquea copiar o cortar enunciados del examen (Ctrl+C / Ctrl+X), permitiendo editar con normalidad dentro de las cajas de respuesta del alumno. Cuenta como evento grave fuera del Modo Disuasorio.';

$string['detectprint'] = 'Bloquear impresión y guardado en PDF';
$string['detectprint_desc'] = 'Ocultar el examen en vista de impresión y detectar Ctrl+P / intentos de impresión (evento grave)';
$string['detectprint_help'] = 'Aplica CSS anti-impresión ocultando las preguntas si se intenta imprimir y detecta Ctrl+P o la orden de impresión del navegador como evento grave.';

$string['detectprintscreen'] = 'Detectar tecla Imprimir Pantalla (PrintScreen)';
$string['detectprintscreen_desc'] = 'Difuminar inmediatamente las preguntas y avisar al pulsar PrintScreen (evento grave)';
$string['detectprintscreen_help'] = 'Difumina al instante el contenido del examen y muestra un aviso modal cuando el navegador detecta la tecla PrintScreen. Nota: las herramientas de captura del sistema operativo no pueden detectarse desde un navegador estándar.';

$string['detectdevtools'] = 'Detectar atajos de inspección y mostrar aviso en consola';
$string['detectdevtools_desc'] = 'Bloquear F12 / atajos de herramientas de desarrollo e imprimir un mensaje disuasorio en la consola (evento grave)';
$string['detectdevtools_help'] = 'Bloquea los atajos habituales de inspección (F12, Ctrl+Shift+I/J/C, Ctrl+U) e imprime un aviso respetuoso de integridad académica estilizado en la consola del navegador.';

$string['detectoverlays'] = 'Detectar paneles flotantes inyectados por extensiones';
$string['detectoverlays_desc'] = 'Vigilar paneles fijos sospechosos inyectados en el DOM de la página (evento grave)';
$string['detectoverlays_help'] = 'Aplica una heurística ligera sobre el DOM para ocultar y avisar ante paneles flotantes grandes inyectados por extensiones externas (como asistentes de IA). No recopila nombres de extensiones ni volcados del DOM.';

// Grupo 2: opciones y ayudas.
$string['requirefullscreen'] = 'Exigir pantalla completa';
$string['requirefullscreen_desc'] = 'Requerir pantalla completa durante todo el intento con reentrada guiada entre páginas';
$string['requirefullscreen_help'] = 'Exige activar pantalla completa antes de comenzar y mantenerla durante el intento. Al cambiar de página en un cuestionario multipágina se ofrece una reentrada guiada en un clic sin penalización.';

$string['detectfocus'] = 'Detectar cambio de pestaña o pérdida de foco';
$string['detectfocus_desc'] = 'Avisar cuando el alumno abandona la pestaña o ventana del examen superando el margen (evento grave)';
$string['detectfocus_help'] = 'Detecta cuando la pestaña del examen pasa a segundo plano o pierde el foco durante más segundos que el margen configurado. Las notificaciones fugaces del sistema por debajo del margen se ignoran.';

$string['focusgrace'] = 'Margen de pérdida de foco (segundos)';
$string['focusgrace_help'] = 'Segundos de margen antes de contabilizar una pérdida de foco (útil para absorber notificaciones fugaces del sistema operativo). Rango permitido: 0 a 60 segundos.';

$string['detectinactivity'] = 'Detectar inactividad prolongada';
$string['detectinactivity_desc'] = 'Mostrar aviso calmado si no se detecta interacción de teclado, ratón o desplazamiento (informativo, no suma falta)';
$string['detectinactivity_help'] = 'Muestra un aviso recordatorio si no hay actividad durante el tiempo configurado. Nunca suma falta ni penaliza; se registra como informativo si el registro está activado.';

$string['inactivityseconds'] = 'Umbral de inactividad (segundos)';
$string['inactivityseconds_help'] = 'Segundos sin interacción antes de mostrar el aviso de inactividad. Valor por defecto: 15 segundos (rango: 5 a 300 segundos).';

$string['detectsession'] = 'Detectar sesión duplicada simultánea';
$string['detectsession_desc'] = 'Verificar en servidor que solo haya una pestaña/sesión activa abierta sobre el mismo intento (evento grave)';
$string['detectsession_help'] = 'Valida un token único por pestaña en el servidor para detectar si el mismo intento activo se abre simultáneamente en dos pestañas o navegadores. Requiere que el registro de incidencias esté activado.';

$string['heartbeatinterval'] = 'Intervalo de heartbeat en servidor (segundos)';
$string['heartbeatinterval_help'] = 'Frecuencia con la que se comprueba la conexión con el servidor (rango: 10 a 60 segundos). Un corte prolongado genera una alerta técnica en el panel docente sin expulsar nunca al alumno.';

// Grupo 3: opciones y ayudas.
$string['initialgrace'] = 'Gracia inicial educativa';
$string['initialgrace_desc'] = 'La primera detección grave avisa y se registra sin descontar oportunidad';
$string['initialgrace_help'] = 'Cuando está activa, la primera incidencia grave muestra un aviso claro y queda registrada como «Gracia inicial» sin sumar al contador efectivo. A partir de la segunda incidencia grave cuenta con normalidad.';

$string['maxwarnings'] = 'Límite máximo de faltas activas';
$string['maxwarnings_help'] = 'Número máximo de faltas activas permitidas por intento (0 = sin límite). El contador es independiente para cada intento y arranca en 0 en un nuevo intento.';

$string['autoclose'] = 'Entregar intento automáticamente al agotar el límite';
$string['autoclose_desc'] = 'Enviar y calificar en servidor las respuestas ya guardadas (nunca fuerza un 0 automático)';
$string['autoclose_help'] = 'Cuando está activo y las faltas activas alcanzan el límite máximo, el servidor entrega el intento calificando las respuestas ya guardadas y redirige a la pantalla de revisión según las opciones del cuestionario. Nunca fuerza calificación 0.';

// Grupo 4: opciones y ayudas.
$string['message_empty_placeholder'] = 'Dejar vacío para usar el texto predeterminado automático (EN/ES)';

$string['preflightmessage'] = 'Mensaje de la pantalla previa';
$string['preflightmessage_help'] = 'Texto opcional personalizado antes de iniciar el intento. Déjalo vacío para mostrar automáticamente el texto predeterminado en el idioma del alumno. Compatible con filtros Multi-idioma de Moodle.';

$string['modalmessage'] = 'Mensaje del modal de aviso';
$string['modalmessage_help'] = 'Texto opcional personalizado mostrado en los modales de incidencias graves. Déjalo vacío para usar el mensaje calmado predeterminado en el idioma del alumno.';

$string['inactivitymessage'] = 'Mensaje de aviso por inactividad';
$string['inactivitymessage_help'] = 'Texto opcional personalizado cuando se detecta inactividad prolongada. Déjalo vacío para usar el texto predeterminado traducido.';

$string['consolemessage'] = 'Mensaje en la consola del navegador';
$string['consolemessage_help'] = 'Texto opcional disuasorio impreso en la consola de herramientas de desarrollo. Déjalo vacío para usar el texto predeterminado traducido.';

$string['technical_honesty_note'] = 'Nota técnica: Las detecciones en navegador son indicios orientativos diseñados para disuadir el uso indebido en Chrome estándar y no detectan dispositivos externos ni capturas del sistema operativo; no sustituyen a un entorno supervisado ni a soluciones de quiosco como Safe Exam Browser (SEB).';
$string['validation_range'] = 'El valor debe estar comprendido entre {$a->min} y {$a->max}.';

// Vista del cuestionario y navegación.
$string['nav_report'] = 'ExamGuardian';
$string['quiz_view_description'] = 'Este cuestionario utiliza medidas de supervisión ExamGuardian. Antes de comenzar verás las normas activas y una comprobación técnica automática.';
$string['view_report_link'] = 'Ver panel de incidencias de ExamGuardian';
$string['view_historical_report_link'] = 'Ver datos históricos de incidencias de ExamGuardian';

// Resumen dinámico de normas (preflight y recordatorio del modal).
$string['rule_summary_fullscreen'] = 'Mantener pantalla completa durante todo el intento (con reentrada guiada entre páginas).';
$string['rule_summary_focus'] = 'Permanecer en la pestaña y ventana del examen (margen de {$a} s para notificaciones breves).';
$string['rule_summary_content'] = 'No copiar, cortar, abrir menú contextual ni extraer enunciados (las cajas de respuesta y preguntas de arrastrar y soltar funcionan con normalidad).';
$string['rule_summary_paste'] = 'No pegar texto externo en campos de respuesta abierta.';
$string['rule_summary_print_capture'] = 'Impresión, guardado en PDF y tecla de captura de pantalla restringidos.';
$string['rule_summary_devtools'] = 'Herramientas de desarrollo y atajos de inspección restringidos.';
$string['rule_summary_overlays'] = 'Paneles flotantes inyectados por extensiones externas restringidos.';
$string['rule_summary_inactivity'] = 'Aviso informativo si se superan {$a} s de inactividad (no suma falta).';
$string['rule_summary_session'] = 'Solo se permite una pestaña/sesión activa simultánea por intento.';

// Mensajes predeterminados bilingües.
$string['default_preflightmessage'] = 'Esta evaluación aplica medidas de integridad académica de ExamGuardian para garantizar condiciones justas para todo el alumnado. Revisa las normas activas antes de comenzar:';
$string['default_modalmessage'] = 'Por favor, permanece dentro del entorno de la evaluación y respeta las normas activas para continuar tu intento con normalidad.';
$string['default_inactivitymessage'] = 'Se ha detectado una inactividad durante la realización de esta prueba que podría considerarse sospechosa. Por favor, retome la actividad cuanto antes.';
$string['default_consolemessage'] = 'Estás realizando una evaluación supervisada en Moodle. El uso de las herramientas de desarrollo durante este cuestionario está desaconsejado por las normas de integridad académica del curso y puede quedar registrado para su revisión docente.';

// Pantalla previa (preflight).
$string['preflight_title'] = 'Condiciones de supervisión — ExamGuardian';
$string['preflight_limit_none'] = 'En este cuestionario los avisos no acumulan faltas ni cierran el intento automáticamente.';
$string['preflight_limit_warning_only'] = 'Límite orientativo configurado: {$a} avisos activos (tu intento no se cerrará automáticamente, pero el profesorado podrá revisar las incidencias).';
$string['preflight_limit_autoclose'] = 'Límite configurado: {$a} avisos activos. Si se alcanza este límite, el intento se enviará automáticamente conservando todas tus respuestas guardadas.';
$string['preflight_initial_grace_note'] = 'Gracia inicial educativa activa: el primer aviso informa sin descontar oportunidades.';
$string['preflight_privacy_logging_on'] = 'Aviso de privacidad: Si se produce un evento supervisado, se guardarán únicamente la fecha y hora, el tipo de evento, el tiempo fuera (si aplica) y la nota opcional que envíes para revisión docente. No se guardan huellas del dispositivo, portapapeles ni nombres de extensiones. Los registros se borran automáticamente al eliminar el intento o el cuestionario.';
$string['preflight_privacy_logging_off'] = 'Aviso de privacidad: El registro de incidencias está desactivado en este cuestionario. No se guarda ningún dato personal de incidencias en la base de datos de Moodle.';
$string['preflight_check_js'] = 'JavaScript y conexión preparados';
$string['preflight_check_focus'] = 'Ventana del examen activa en primer plano';
$string['preflight_check_fullscreen'] = 'Modo de pantalla completa activo';
$string['preflight_enable_fullscreen'] = 'Activar pantalla completa';
$string['preflight_status_ok'] = 'Correcto';
$string['preflight_status_pending'] = 'Pendiente';
$string['preflight_ack_checkbox'] = 'He leído y comprendido las normas de supervisión y el aviso de información de esta evaluación.';
$string['preflight_ack_required'] = 'Debes confirmar que has leído las condiciones de la evaluación antes de comenzar.';
$string['noscript_warning'] = 'JavaScript está desactivado o bloqueado en tu navegador. Activa JavaScript y recarga la página para realizar esta evaluación supervisada.';
$string['preview_mode_badge'] = 'Modo vista previa docente: las restricciones y el registro de ExamGuardian quedan desactivados durante la vista previa.';

// Avisos y modales durante el intento.
$string['minor_notice_title'] = 'Acción no permitida';
$string['minor_nocount_badge'] = 'Aviso';
$string['minor_nocount_note'] = 'Este aviso no descuenta oportunidades.';
$string['minor_msg_right_click'] = 'El menú contextual con clic derecho está desactivado durante esta evaluación.';
$string['minor_msg_selection'] = 'La selección o arrastre de enunciados está desactivada durante esta evaluación.';
$string['minor_msg_paste'] = 'Pegar texto externo en las cajas de respuesta está desactivado durante esta evaluación.';
$string['btn_understood'] = 'Entendido';

$string['modal_title_warning'] = 'Aviso de supervisión';
$string['modal_title_grace'] = 'Primer aviso (gracia inicial)';
$string['modal_title_deterrent'] = 'Recordatorio de normas';
$string['modal_title_closed'] = 'Intento enviado automáticamente';
$string['modal_title_inactivity'] = 'Aviso de inactividad';
$string['modal_title_fullscreen_reentry'] = 'Pantalla completa requerida';
$string['modal_title_network'] = 'Interrupción de conexión detectada';

$string['modal_badge_grace'] = 'Gracia inicial · 0 descontadas';
$string['modal_badge_deterrent'] = 'Informativo';
$string['modal_badge_closed'] = 'Límite alcanzado';
$string['modal_badge_inactivity'] = 'No descuenta';
$string['modal_badge_reentry'] = 'Sin penalización';
$string['modal_badge_network'] = 'Aviso técnico';
$string['modal_badge_counter'] = 'Aviso {$a->current} de {$a->max}';

$string['modal_body_grace'] = 'Hemos detectado una acción fuera de las normas de la evaluación. Este primer aviso no descuenta oportunidades. Pulsa «Volver al test» para continuar.';
$string['modal_body_deterrent'] = 'Recuerda respetar las normas de la evaluación. Este recordatorio no penaliza ni cierra tu intento.';
$string['modal_body_remaining'] = 'Se ha registrado el aviso {$a->current} de {$a->max}. Te queda(n) {$a->remaining} oportunidad(es) antes de que el intento se envíe automáticamente conservando tus respuestas guardadas.';
$string['modal_body_no_autoclose'] = 'Se ha registrado el aviso {$a->current} de {$a->max}. Tu intento continúa abierto y el profesorado podrá revisar este aviso.';
$string['modal_body_closed'] = 'Se ha alcanzado el límite de avisos configurado por el docente. Tu intento se ha enviado automáticamente conservando todas las respuestas guardadas. Pulsa «Continuar» para ir a la revisión del intento.';
$string['modal_body_reentry'] = 'Para continuar viendo esta página del cuestionario, vuelve a activar pantalla completa. Cambiar de página no cuenta como falta.';
$string['modal_body_network'] = 'No se ha podido comunicar momentáneamente con el servidor de Moodle. Tu intento NO se ha cerrado; comprueba tu conexión y pulsa «Volver al test».';

$string['btn_return_test'] = 'Volver al test';
$string['btn_continue_review'] = 'Continuar';
$string['btn_reenter_fullscreen'] = 'Volver a pantalla completa';
$string['btn_submit_and_return'] = 'Enviar justificación y volver al test';

$string['justification_link'] = '¿Consideras que esto es un error?';
$string['justification_label'] = 'Nota breve opcional para tu docente';
$string['justification_placeholder'] = 'Describe brevemente el motivo técnico o del entorno (p. ej., notificación del sistema)...';
$string['justification_timer_note'] = 'El temporizador del examen sigue corriendo mientras escribes. Puedes volver al test ahora y comentarlo con tu docente después si lo prefieres.';
$string['justification_art9_note'] = 'Describe únicamente el motivo técnico o del entorno. No incluyas datos médicos, de salud ni información personal sensible; utiliza los canales oficiales del centro si lo necesitas.';

// Tipos de eventos y estados.
$string['event_focus_loss'] = 'Cambio de pestaña / pérdida de foco';
$string['event_fullscreen_exit'] = 'Salida de pantalla completa';
$string['event_copy_cut'] = 'Copiar / Cortar fuera de respuestas';
$string['event_print'] = 'Intento de impresión / guardar PDF';
$string['event_printscreen'] = 'Tecla PrintScreen detectada';
$string['event_devtools'] = 'Atajo de herramientas de desarrollo';
$string['event_overlay'] = 'Panel flotante externo detectado';
$string['event_duplicate_session'] = 'Sesión duplicada simultánea';
$string['event_inactivity'] = 'Inactividad prolongada';
$string['event_right_click'] = 'Clic derecho bloqueado';
$string['event_selection'] = 'Selección / arrastre bloqueado';
$string['event_paste'] = 'Pegado bloqueado';
$string['event_heartbeat_lost'] = 'Corte de heartbeat / script (alerta técnica)';

$string['status_active'] = 'Activa';
$string['status_grace'] = 'Gracia inicial';
$string['status_cancelled'] = 'Cancelada por el profesor';
$string['status_info'] = 'Informativo';
$string['status_technical'] = 'Alerta técnica';

// Panel docente de incidencias.
$string['report_title'] = 'Panel de incidencias — ExamGuardian';
$string['report_current_config'] = 'Configuración actual';
$string['report_limit_label'] = 'Límite: {$a}';
$string['report_limit_none'] = 'Sin límite automático';
$string['report_autoclose_on'] = 'Cierre automático ACTIVO';
$string['report_disabled_notice'] = 'ExamGuardian está actualmente desactivado en este cuestionario. Los datos históricos mostrados siguen disponibles para consulta, exportación CSV o borrado.';
$string['report_logging_off_notice'] = 'El registro de incidencias está desactivado actualmente en este cuestionario. Los registros previos siguen visibles abajo, pero los nuevos intentos no guardarán incidencias en la base de datos.';
$string['report_empty'] = 'No se han registrado incidencias en este cuestionario.';

$string['col_details'] = 'Detalles';
$string['col_student'] = 'Alumno';
$string['col_violations'] = 'Faltas activas';
$string['col_attempt'] = 'Intento';
$string['col_last_incident'] = 'Última falta';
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
$string['cancel_incident_btn'] = 'Descontar / Cancelar falta';
$string['cancelledby_anonymised'] = 'Docente anterior (anonimizado)';

$string['export_csv'] = 'Exportar CSV';
$string['purge_all_data'] = 'Borrar todos los datos';
$string['purge_confirm_title'] = '¿Borrar todos los datos de incidencias?';
$string['purge_confirm_body'] = 'Esta acción eliminará permanentemente todos los registros de incidencias y estados de supervisión almacenados para este cuestionario. La configuración del cuestionario se conservará. Esta acción no se puede deshacer.';
$string['purge_confirm_yes'] = 'Borrar todos los datos';

$string['autoclosenotenabled'] = 'La entrega automática del intento no está habilitada para este cuestionario.';

// Cadenas de Moodle Privacy API.
$string['privacy:metadata:quizaccess_examguardian'] = 'Almacena la configuración de ExamGuardian por cuestionario, incluyendo el ID del usuario que la modificó por última vez.';
$string['privacy:metadata:quizaccess_examguardian:quizid'] = 'El ID del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian:usermodified'] = 'El ID del docente que modificó por última vez la configuración de ExamGuardian.';
$string['privacy:metadata:quizaccess_examguardian:timemodified'] = 'La fecha y hora de la última modificación de la configuración.';

$string['privacy:metadata:quizaccess_examguardian_att'] = 'Almacena el estado técnico mínimo de supervisión por intento cuando el registro de incidencias está activado.';
$string['privacy:metadata:quizaccess_examguardian_att:quizid'] = 'El ID del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian_att:attemptid'] = 'El ID del intento del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian_att:userid'] = 'El ID del estudiante que realiza el intento.';
$string['privacy:metadata:quizaccess_examguardian_att:lastheartbeat'] = 'La marca temporal del último heartbeat de integridad recibido.';
$string['privacy:metadata:quizaccess_examguardian_att:autoclosed'] = 'Indica si el intento fue enviado automáticamente al alcanzar el límite de faltas.';
$string['privacy:metadata:quizaccess_examguardian_att:timecreated'] = 'La fecha y hora de inicio de la supervisión del intento.';
$string['privacy:metadata:quizaccess_examguardian_att:timemodified'] = 'La fecha y hora de la última actualización del estado de supervisión.';

$string['privacy:metadata:quizaccess_examguardian_log'] = 'Almacena el registro mínimo de incidencias de supervisión por intento cuando el registro de incidencias está activado.';
$string['privacy:metadata:quizaccess_examguardian_log:quizid'] = 'El ID del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian_log:attemptid'] = 'El ID del intento del cuestionario.';
$string['privacy:metadata:quizaccess_examguardian_log:userid'] = 'El ID del estudiante asociado a la incidencia.';
$string['privacy:metadata:quizaccess_examguardian_log:eventtype'] = 'El código tipificado del evento de supervisión detectado.';
$string['privacy:metadata:quizaccess_examguardian_log:severity'] = 'El nivel de severidad del evento (minor, major o technical).';
$string['privacy:metadata:quizaccess_examguardian_log:status'] = 'El estado de la incidencia (activa, gracia inicial, cancelada por el profesor, informativo o alerta técnica).';
$string['privacy:metadata:quizaccess_examguardian_log:duration'] = 'Duración opcional en segundos fuera de foco o en inactividad.';
$string['privacy:metadata:quizaccess_examguardian_log:justification'] = 'Nota breve opcional en texto plano enviada por el estudiante (máximo 300 caracteres).';
$string['privacy:metadata:quizaccess_examguardian_log:cancelledby'] = 'El ID del docente que canceló o descontó la falta (se anonimiza a 0 si se elimina la cuenta del docente).';
$string['privacy:metadata:quizaccess_examguardian_log:timecancelled'] = 'La fecha y hora en la que un docente canceló la falta.';
$string['privacy:metadata:quizaccess_examguardian_log:timecreated'] = 'La fecha y hora exacta en que se registró la incidencia.';

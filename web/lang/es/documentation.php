
                <!-- Print-only: Cover Page -->
                <div class="print-cover">
                    <img class="cover-logo" src="<?php echo e($logoUrl); ?>" alt="Logo">
                    <div class="cover-rule"></div>
                    <h1>Documentación de la Plataforma</h1>
                    <div class="cover-edition">Gobernanza, Riesgo &amp; Cumplimiento &bull; Gestión de Riesgos de Terceros</div>
                    <div class="cover-version">Versión 3.1.0</div>
                    <div class="cover-rule-bottom"></div>
                    <div class="cover-meta">
                        <strong>Fecha:</strong> <?php echo date('F j, Y'); ?><br>
                        <strong>Clasificación:</strong> Solo para uso interno<br>
                        <strong>Preparado por:</strong> Equipo de Administración GRC
                    </div>
                </div>

                <!-- Print-only: Introduction & Purpose -->
                <div class="print-intro">
                    <h2>Introducción</h2>

                    <h3>Propósito</h3>
                    <p>Este documento proporciona documentación completa para la Plataforma Fair TPRM &amp; GRC. Sirve tanto como guía de usuario como manual de referencia para todo el personal involucrado en la gestión de riesgos de terceros, gobernanza, evaluación de riesgos y operaciones de cumplimiento.</p>
                    <p>El público destinatario incluye analistas de GRC, responsables de cumplimiento, auditores, personal de seguridad de TI, equipos de compras y administradores de sistemas. Ya sea que esté realizando su primera evaluación de cumplimiento o gestionando un programa de auditoría continuo, esta guía proporciona las instrucciones paso a paso que necesita.</p>

                    <h3>Alcance</h3>
                    <p>Esta documentación cubre los siguientes módulos y capacidades de la plataforma:</p>
                    <ul>
                        <li><strong>Módulo TPRM</strong>: incorporación de proveedores externos, clasificación por nivel de riesgo, evaluaciones de seguridad, análisis cuantitativo de riesgos (FAIR), puntuación de seguridad externa, alertas de brechas, riesgo de cuartas partes y descubrimiento de Shadow SaaS</li>
                        <li><strong>Legal</strong>: determinación del alcance de los proveedores según la privacidad de California (CCPA) y Gestión del Ciclo de Vida de Contratos (CLM), desde el primer borrador hasta la firma, la renovación y la rescisión</li>
                        <li><strong>Módulo GRC</strong>: evaluaciones de cumplimiento unificadas en múltiples marcos (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, NIST 800-171), controles internos, evidencias, políticas, auditorías, registro de riesgos, monitoreo continuo y puntuación de madurez</li>
                        <li><strong>Portal de Administración</strong>: configuración del sistema, usuarios y grupos, marca, correo electrónico, inicio de sesión único, integraciones e IA</li>
                    </ul>

                    <h3>Cómo usar esta guía</h3>
                    <p>Esta guía sigue la lista de contenidos. <strong>Primeros Pasos</strong> cubre la navegación, los roles de usuario y su primer inicio de sesión. <strong>GRC</strong> recorre una evaluación de cumplimiento desde su creación hasta el informe. <strong>Módulo TPRM</strong> e <strong>Incorporación y Compras</strong> cubren la gestión de riesgos de proveedores. <strong>Legal</strong> cubre la CCPA y los contratos (CLM). <strong>Portal de Administración</strong> cubre la administración del sistema.</p>
                    <p>Si es nuevo en la plataforma, comience por la sección <em>Primeros Pasos</em> y luego siga la Guía de Inicio Rápido de GRC de cinco pasos. Cada paso incluye instrucciones exactas, clic a clic.</p>

                    <h3>Convenciones del documento</h3>
                    <p>A lo largo de este documento se utilizan las siguientes convenciones:</p>
                    <ul>
                        <li><strong>Texto en negrita</strong> indica conceptos importantes o énfasis</li>
                        <li><code>Formato de código</code> indica valores que usted escribe o referencias generadas por el sistema</li>
                        <li>Las listas de pasos numerados indican procedimientos secuenciales que se deben seguir en orden</li>
                        <li>Los cuadros de llamada proporcionan sugerencias, advertencias e información importante de contexto</li>
                    </ul>
                </div>

                <!-- Print-only: Table of Contents (populated by JS) -->
                <div class="print-toc">
                    <h2>Tabla de Contenidos</h2>
                    <div id="tocBody"></div>
                </div>

                <!-- Main content body -->
                <div class="doc-body">

                <h1>Documentación de la Plataforma</h1>
                <p class="doc-subtitle">Fair TPRM &amp; GRC Platform &mdash; Version 3.1.0 &mdash; Última actualización: <?php echo date('F j, Y'); ?></p>

                <div style="margin-bottom:20px;">
                    <button class="btn-doc" id="printBtn">Descargar PDF</button>
                </div>

<!-- old doc-toc removed — print-toc above now serves as the on-screen TOC -->


<!-- ================================================================
     GETTING STARTED
     ================================================================ -->
<div class="doc-section" id="overview">
    <h2>Descripción General de la Plataforma</h2>
    <p>Esta plataforma reúne en un solo lugar el riesgo de proveedores, los contratos y el cumplimiento:</p>
    <ul>
        <li><strong>TPRM (Gestión de Riesgos de Terceros)</strong> &mdash; Rastree, evalúe y puntúe a sus proveedores y suministradores. Comprenda el riesgo de seguridad que cada proveedor representa para su organización.</li>
        <li><strong>GRC (Gobernanza, Riesgo &amp; Cumplimiento)</strong> &mdash; Gestione marcos de cumplimiento (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls y más), responda un único cuestionario unificado que cubre todos los marcos simultáneamente, realice seguimiento de controles internos, cargue evidencias, gestione políticas y ejecute auditorías.</li>
        <li><strong>Legal (CCPA y CLM)</strong>: dos módulos opcionales dentro de TPRM. El módulo CCPA encuentra los proveedores que tratan información personal de residentes de California y hace seguimiento de sus brechas de privacidad. La Gestión del Ciclo de Vida de Contratos (CLM) conserva los contratos, las versiones, las aprobaciones, las firmas y las renovaciones. Un administrador los activa en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span>. Consulte <a href="#legal-overview">La sección Legal</a>.</li>
    </ul>
    <p>Los administradores también tienen acceso al <strong>Portal de Administración</strong> para la configuración del sistema, gestión de usuarios, integraciones y mantenimiento.</p>

    <div class="callout callout-success">
        <strong>Concepto Clave &mdash; Una Evaluación, Muchos Marcos:</strong> El módulo GRC utiliza un <em>cuestionario de evaluación unificado</em> con 173 preguntas en 15 dominios de seguridad. Cuando responde estas preguntas una vez, la plataforma calcula automáticamente su porcentaje de cumplimiento frente a cada marco compatible (SOC 2, ISO 27001, PCI DSS, etc.) &mdash; sin trabajo duplicado.
    </div>
</div>

<div class="doc-section" id="navigation">
    <h2>Navegación por la Barra Lateral</h2>
    <p>La barra lateral izquierda es su herramienta de navegación principal. Está organizada en módulos y secciones contraíbles:</p>
    <ol class="steps">
        <li>En la parte superior están el logotipo de su empresa y un botón <span class="btn-label">Buscar</span>. Este abre el cuadro <strong>Ir a</strong>, que encuentra cualquier página o ajuste por su nombre. También puede pulsar <code>/</code> o <code>Ctrl+K</code> en cualquier lugar.</li>
        <li>Si firma contratos en nombre de su empresa, a continuación aparece <span class="menu-label">Firmas pendientes</span>, con el número de contratos que esperan su firma.</li>
        <li>Debajo hay dos encabezados de módulo plegables: <span class="menu-label">Módulo TPRM</span> y <span class="menu-label">Módulo GRC</span>. Haga clic en un encabezado para desplegarlo o plegarlo. Su navegador recuerda qué módulos están abiertos.</li>
        <li>Dentro de cada módulo hay <strong>Secciones</strong> plegables (por ejemplo, "Partes Interesadas", "Legal" o "Cumplimiento"). Haga clic en el título de una sección para ver los enlaces que contiene. Los administradores ven un engranaje en algunos títulos de sección; abre la configuración de esa área.</li>
        <li>En la parte inferior están <span class="menu-label">Panel</span>, <span class="menu-label">Perfil</span>, <span class="menu-label">Documentación</span> (esta página, solo administradores) y <span class="menu-label">Administración</span> (solo administradores).</li>
    </ol>
    <p>Usted ve únicamente las páginas que sus grupos permiten, por lo que su barra lateral puede ser más corta que las tablas siguientes.</p>

    <h3>Estructura de la barra lateral del Módulo TPRM</h3>
    <table class="doc-table">
        <tr><th>Sección</th><th>Páginas que incluye</th><th>Qué contiene</th></tr>
        <tr><td><strong>Brechas / Alertas Cibernéticas</strong></td><td>Alertas de Brechas</td><td>Señales de brechas y amenazas sobre sus proveedores</td></tr>
        <tr><td><strong>Partes Interesadas</strong></td><td>Incorporación de Proveedores, Nueva Solicitud</td><td>La lista de proveedores y el formulario para un proveedor nuevo</td></tr>
        <tr><td><strong>Revisiones Anuales</strong></td><td>Revisiones de Proveedores</td><td>Proveedores cuya revisión anual está próxima, vencida o completada</td></tr>
        <tr><td><strong>Gestión de Casos</strong></td><td>Casos Abiertos, Asignados a Mí, Casos Cerrados, Contratos por Vencer, Tareas de Ciberseguridad</td><td>Trabajo de seguimiento sobre proveedores, contratos a punto de vencer y la lista de tareas del equipo de ciberseguridad</td></tr>
        <tr><td><strong>Compras</strong></td><td>Contratos, Estado Cibernético</td><td>Documentos de contrato archivados con los proveedores y en qué punto está cada revisión de ciberseguridad</td></tr>
        <tr><td><strong>Legal</strong></td><td>Contratos (CLM), Panel de contratos, Proveedores CCPA</td><td>Se muestra solo cuando un administrador ha activado los módulos. Consulte <a href="#legal-overview">La sección Legal</a></td></tr>
        <tr><td><strong>Módulos</strong></td><td>Análisis FAIR, Puntuación SRS, Riesgo de Cuartas Partes, Búsqueda de CVE, Subprocesadores, Shadow SaaS</td><td>Análisis de riesgos, calificaciones de seguridad, riesgo de la cadena de suministro y aplicaciones SaaS descubiertas. Aparecen más páginas de Shadow SaaS cuando Grip está conectado</td></tr>
        <tr><td><strong>Evaluaciones de Proveedores</strong></td><td>Todas las Evaluaciones, Pendientes, En Progreso</td><td>Los cuestionarios enviados a los proveedores</td></tr>
    </table>
    <p>Un usuario cuyo único grupo es Parte interesada ve un menú más corto: Panel, Mis Proveedores, Tareas de Proveedor, Revisión Anual Requerida y Nueva Solicitud.</p>

    <h3>Estructura de la barra lateral del Módulo GRC</h3>
    <p>Cuando despliegue <span class="menu-label">Módulo GRC</span>, verá estas secciones:</p>
    <table class="doc-table">
        <tr><th>Sección</th><th>Páginas que incluye</th><th>Qué contiene</th></tr>
        <tr><td><strong>Cumplimiento</strong></td><td>Panel GRC, Marcos, Controles Internos, Correlación de Marcos</td><td>Resumen de su postura de cumplimiento, gestión de marcos, biblioteca de controles y correlación entre marcos</td></tr>
        <tr><td><strong>Evidencias y Monitoreo</strong></td><td>Biblioteca de Evidencias, Monitores Continuos</td><td>Suba y gestione evidencias de cumplimiento; configure comprobaciones automáticas de cumplimiento</td></tr>
        <tr><td><strong>Gestión de Políticas</strong></td><td>Políticas</td><td>Cree, versione, apruebe y publique políticas de la organización</td></tr>
        <tr><td><strong>Evaluación y Auditoría</strong></td><td>Puntuación de Madurez CSF, Cuestionario de Evaluación, Bandeja de Tareas, Auditorías, Registro de Riesgos, Brechas</td><td>El cuestionario de evaluación unificado, paneles de madurez, auditorías con sus hallazgos, riesgos y brechas</td></tr>
    </table>
    <p>Para las páginas del Portal de Administración, consulte <a href="#admin-pages">Cómo orientarse en el Portal de Administración</a>.</p>
</div>

<div class="doc-section" id="roles">
    <h2>Roles y Permisos de Usuario</h2>
    <p>Los usuarios son asignados a uno o más <strong>Grupos ACL</strong> que determinan qué pueden ver y hacer. Un administrador asigna grupos a través de <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuarios</span> &rarr; botón <span class="btn-label">Grupos</span>.</p>
    <table class="doc-table">
        <tr><th>Grupo</th><th>Qué Puede Hacer</th></tr>
        <tr><td><strong>Administrador</strong></td><td>Todos los módulos, la configuración de administración y la gestión de usuarios. Algunas páginas están reservadas a los superadministradores; consulte <a href="#admin-super-admin">Nivel de cuenta de superadministrador</a></td></tr>
        <tr><td><strong>Cyber TPRM</strong></td><td>Acceso completo al riesgo de proveedores: crear y editar proveedores, ejecutar evaluaciones, análisis FAIR y puntuación. Lee y comenta los contratos. En el Portal de Administración: Reglas de flujo de trabajo, Creador de plantillas y Referencia de campos</td></tr>
        <tr><td><strong>Cyber GRC</strong></td><td>Acceso completo al módulo GRC &mdash; gestionar marcos, ejecutar evaluaciones, cargar evidencias, gestionar políticas, ejecutar auditorías, gestionar riesgos</td></tr>
        <tr><td><strong>GRC Contributors</strong></td><td>Acceso limitado a GRC &mdash; completar tareas asignadas, proporcionar evidencias, responder preguntas de evaluación asignadas, y ver los planes de corrección y los riesgos que tiene asignados</td></tr>
        <tr><td><strong>Auditor</strong></td><td><strong>Acceso de solo lectura</strong> a los módulos TPRM y GRC &mdash; puede ver todo, descargar evidencias y generar informes, pero no puede crear, editar ni eliminar. En la página de un proveedor esto incluye los documentos, las evaluaciones y la gestión de casos; cada descarga queda registrada.</td></tr>
        <tr><td><strong>Compras</strong></td><td>Crear y gestionar solicitudes de incorporación de proveedores, subir documentos de proveedores, seguir la revisión de ciberseguridad y presentar solicitudes de contrato para Legal</td></tr>
        <tr><td><strong>Legal</strong></td><td>El acceso a proveedores de Compras, además de los proveedores CCPA, el envío de evaluaciones legales y la revisión de sus brechas, la gestión de contratos (CLM) la lectura de los datos FAIR y SRS de un proveedor para las negociaciones y la realización de análisis FAIR de proveedores (cada persona edita solo los suyos)</td></tr>
        <tr><td><strong>Autoridades de firma</strong></td><td>Solo mientras CLM está activado: firmar contratos en nombre de la empresa en la aplicación cuando Legal se los asigne. Consulte <a href="#legal-clm-signing-authorities">Autoridades de firma</a></td></tr>
        <tr><td><strong>Stakeholder</strong></td><td>Ver sus propias solicitudes de proveedores y responder a tareas que les hayan sido asignadas. En la página de un proveedor no tienen las pestañas Evaluaciones, Riesgos, Documentos ni Subprocesadores.</td></tr>
        <tr><td><strong>Posture Management</strong></td><td>Solo mientras Grip esté conectado: ve la <strong>Gestión de postura</strong> y el <strong>ITDR</strong> de Shadow SaaS para los tenants SaaS conectados que le conceda un administrador, y puede <strong>solicitar</strong> exoneraciones para sus hallazgos. Consulte <a href="#posture-management-role">Rol de Gestión de Postura</a>.</td></tr>
    </table>

    <div class="callout callout-info">
        <strong>Para ver el módulo GRC en la barra lateral:</strong> Debe pertenecer al grupo <strong>Administrador</strong>, <strong>Cyber GRC</strong> o <strong>Auditor</strong>. Si no ve el Módulo GRC en la barra lateral, pida a su administrador que lo agregue a uno de estos grupos. Los GRC Contributors ven un menú GRC más corto: bandeja de tareas, cuestionario de evaluación y registro de riesgos.
    </div>
</div>

<div class="doc-section" id="first-login">
    <h2>Su Primer Inicio de Sesión</h2>
    <ol class="steps">
        <li>Abra su navegador web y navegue a la URL de su plataforma (p. ej., <code>https://tprm.yourcompany.com</code>).</li>
        <li>Ingrese su <span class="field-label">Nombre de usuario</span> y <span class="field-label">Contraseña</span> proporcionados por su administrador.</li>
        <li>Si la autenticación de dos factores (TOTP) está habilitada para su cuenta, abra su aplicación de autenticación (Google Authenticator, Microsoft Authenticator, etc.) e ingrese el código de 6 dígitos cuando se le solicite.</li>
        <li>Llegará al <strong>Panel</strong>. La barra superior muestra "Bienvenido, [Su Nombre]" con enlaces a Admin (si es administrador), Perfil y Cerrar sesión.</li>
        <li>Observe la barra lateral izquierda. Si pertenece al grupo <strong>Administrador</strong>, <strong>Cyber GRC</strong> o <strong>Auditor</strong>, verá <span class="menu-label">Módulo GRC</span> en la barra lateral. Haga clic para expandir la navegación GRC. Los GRC Contributors también lo ven, con una lista de páginas más corta.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/dashboard.png" alt="The platform dashboard after logging in" loading="lazy">
        <figcaption><strong>El Panel.</strong> Después de iniciar sesión llegará aquí. La barra superior (parte superior derecha) tiene <strong>Perfil</strong> y <strong>Cerrar sesión</strong>, además de <strong>Admin</strong> si usted es administrador. La barra lateral izquierda es su menú principal, y las tarjetas muestran los módulos que sus grupos pueden abrir.</figcaption>
    </figure>
</div>


<!-- ================================================================
     NOVEDADES DE LA VERSIÓN 3.1.0
     ================================================================ -->
<div class="doc-section" id="whats-new">
    <h2>Novedades de la versión 3.1.0</h2>
    <p>La versión 3.1.0 traslada la plataforma a un nuevo sistema operativo y servidor de base de datos y amplía la <strong>gestión de contratos (CLM)</strong>. Cada elemento enlaza con su recorrido completo en esta guía.</p>
    <table class="doc-table">
        <tr><th>Nueva función</th><th>Qué hace</th><th>Para quién es</th></tr>
        <tr><td><strong><a href="#admin-updates">Ubuntu 26.04 LTS y MariaDB 11.8</a></strong></td><td>Un nuevo sistema operativo y servidor de base de datos. Actualice en el host y haga primero una copia de seguridad: la actualización de la base de datos no se puede revertir.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Política de acceso a los contratos</a></strong></td><td>Una sola política decide quién lee, revisa y gestiona los contratos: Small team o Enterprise, contratos restringidos con una lista de acceso nominal y acceso excepcional con un motivo y la revisión de una segunda persona.</td><td>Legal, Administradores</td></tr>
        <tr><td><strong><a href="#legal-clm-account-changes">Tareas de contratos cuando cambia una cuenta</a></strong></td><td>Cuando una persona se desactiva, se elimina o pierde un rol, sus aprobaciones, responsabilidades y firmas pasan a una cola para Legal; nada se reasigna automáticamente.</td><td>Legal, Administradores</td></tr>
        <tr><td><strong><a href="#legal-clm-approval-rules">Reglas y pasos de aprobación</a></strong></td><td>Reglas por tipo y valor del contrato indican quién debe aprobar, en hasta cinco pasos ordenados, antes de que una versión se bloquee o se envíe para firma.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-clm-execution-evidence">Evidencia de firma y correcciones</a></strong></td><td>Registre una copia firmada encontrada más tarde, corrija los datos de la firma con un motivo o rescinda un registro erróneo con la confirmación de una segunda persona.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-clm-docusign">Conector de DocuSign</a></strong></td><td>Envíe la versión bloqueada a través de su propia cuenta de DocuSign; el PDF completado se descarga, se comprueba y se archiva, y el contrato pasa a Firmado.</td><td>Legal, Administradores</td></tr>
        <tr><td><strong><a href="#legal-clm-acrobat-sign">Conector de Adobe Acrobat Sign</a></strong></td><td>Envíe la versión bloqueada a través de su propia cuenta de Acrobat Sign; la copia firmada y su informe de auditoría vuelven al contrato.</td><td>Legal, Administradores</td></tr>
        <tr><td><strong><a href="#legal-clm-import">Importar contratos firmados</a></strong></td><td>Traiga contratos firmados desde otro sistema con un archivo ZIP o CSV, revise una vista previa y después actívelos.</td><td>Legal, Administradores</td></tr>
        <tr><td><strong><a href="#legal-clm-terms">Términos vigentes</a></strong></td><td>Vea qué término de qué acuerdo rige un contrato en un día elegido, con el pasaje citado.</td><td>Legal, Compras</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Acceso temporal de lectura</a></strong></td><td>Permita que una persona lea un contrato hasta una fecha, como máximo a 30 días.</td><td>Legal, Compras, Administradores</td></tr>
        <tr><td><strong><a href="#legal-clm-delete">Eliminación de un contrato</a></strong></td><td>Dos personas deben estar de acuerdo, y se conserva un registro de la eliminación.</td><td>Legal, Administradores</td></tr>
        <tr><td><strong><a href="#admin-users">Usuarios dados de baja</a></strong></td><td>Cuando se quita a una persona, se enumera todo aquello de lo que era responsable y se puede traspasar a otra persona.</td><td>Administradores</td></tr>
    </table>

    <h3>Añadido en 2.6.2 y 3.0.1</h3>
    <table class="doc-table">
        <tr><th>Nueva función</th><th>Qué hace</th><th>Para quién es</th></tr>
        <tr><td><strong><a href="#legal-ccpa">Proveedores CCPA</a></strong></td><td>Encuentre los proveedores dentro del alcance de la California Consumer Privacy Act, envíe el cuestionario CCPA y haga seguimiento de las brechas.</td><td>Legal, Cyber TPRM, Administradores</td></tr>
        <tr><td><strong><a href="#legal-contracts">Contratos (CLM)</a></strong></td><td>Estados de contrato desde Recepción hasta Firmado, cada versión conservada exactamente, comparaciones de Word con control de cambios, detección de cambios hechos sin control de cambios, aprobar o rechazar las ediciones de la contraparte, comentarios internos, revisión opcional con IA y un registro a prueba de manipulaciones.</td><td>Legal, Compras</td></tr>
        <tr><td><strong><a href="#legal-contract-portal">Enlace seguro para la contraparte</a></strong></td><td>Comparta una versión del contrato mediante un enlace con caducidad protegido por un código enviado por correo; la contraparte descarga, sube su respuesta, le envía mensajes o confirma que está de acuerdo.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-contract-signature">Firma electrónica</a></strong></td><td>Envíe la versión bloqueada para firma: código por correo, consentimiento, apertura del PDF y nombre escrito; se añade un certificado de finalización y se sella el PDF, con un sello de tiempo de confianza opcional.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#admin-super-admin">Nivel de superadministrador</a></strong></td><td>Solo los Superadministradores pueden crear, editar o eliminar otras cuentas de administrador.</td><td>Superadministradores</td></tr>
        <tr><td><strong><a href="#legal-clm-renewals">Renovaciones y avisos</a></strong></td><td>Plazos de preaviso, decisiones de renovación, alertas por correo electrónico, cartas de aviso y prueba de que se envió un aviso.</td><td>Legal, Compras</td></tr>
        <tr><td><strong><a href="#legal-clm-ai">Playbook, revisión con IA y runbooks</a></strong></td><td>Contraste un contrato con las posiciones propias de Legal, haga preguntas sobre él y añada las protecciones que falten como cambios controlados.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-clm-insurance">Certificados de seguro</a></strong></td><td>Solicite a los proveedores su certificado y compárelo con la cobertura que exige el contrato.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#tprm-srs">Más fuentes de calificaciones de seguridad</a></strong></td><td>Bitsight, SecurityScorecard y Black Kite pueden proporcionar las puntuaciones de los proveedores.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#navigation">Cuadro de búsqueda e inicio de la configuración</a></strong></td><td>Pulse <code>/</code> o <code>Ctrl+K</code> para encontrar cualquier página. La configuración de administración está agrupada por áreas.</td><td>Todos</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Modo oscuro</a></strong></td><td>Claro, oscuro o igual que su dispositivo.</td><td>Todos</td></tr>
        <tr><td><strong><a href="#language">Configuración de idioma</a></strong></td><td>Use la plataforma en 8 idiomas. Cada persona elige su propio idioma; los administradores deciden qué idiomas están disponibles.</td><td>Todos</td></tr>
        <tr><td><strong><a href="#onboarding-workflow">Incorporación de Compras y ID de Proveedor</a></strong></td><td>El botón Enviar para Revisión de un proveedor exige la incorporación de compras en Sí y un ID de Proveedor (VID) válido. Una solicitud enviada con el formulario de incorporación no necesita ninguno de los dos.</td><td>Compras, Partes Interesadas</td></tr>
        <tr><td><strong><a href="#ai-review">Revisión de IA para proveedores</a></strong></td><td>Un estado de revisión dedicado para proveedores cuyos servicios usan IA, además de una acción "Forzar Revisión de IA".</td><td>Cyber TPRM, Administradores</td></tr>
        <tr><td><strong><a href="#procurement-cyber-status">Estado Cibernético de Compras</a></strong></td><td>Una página en vivo que muestra proveedores en revisión, con un historial de actualizaciones que el equipo de ciberseguridad comparte con compras, más un resumen semanal por correo electrónico.</td><td>Compras, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#shadow-saas-grip">Integración Grip Shadow SaaS</a></strong></td><td>Descubra automáticamente aplicaciones SaaS utilizadas en toda su organización e impórtelas a la lista de Shadow SaaS.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#posture-management-role">Rol de Gestión de postura (Grip)</a></strong></td><td>Conceda a un usuario Posture Management e ITDR de Shadow SaaS solo para los tenants SaaS conectados que se elijan, con solicitudes de exoneración que aprueba un administrador.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#shadow-saas-hero">Integración Hero Shadow SaaS</a></strong></td><td>Un proveedor alternativo de Shadow SaaS: descubra proveedores y problemas de seguridad desde HERO Security e impórtelos a la misma lista de Shadow SaaS. Grip y Hero son mutuamente excluyentes &mdash; use uno u otro.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#zscaler">Bloqueo con Zscaler</a></strong></td><td>Bloquee el dominio web de una aplicación no autorizada directamente en Zscaler con un clic.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#admin-updates">Actualizaciones desde la aplicación</a></strong></td><td>Compruebe en su registro si hay una versión más reciente desde el Portal de Administración y vea los pasos de actualización.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#question-types">Tipos de pregunta de teléfono y VAT</a></strong></td><td>Nuevos tipos de campo de evaluación/incorporación: un número de teléfono con selector de código de país y bandera (con formato automático), y un número de IVA de la UE con doble entrada y validación en vivo contra el servicio oficial EU VIES.</td><td>Todos</td></tr>
        <tr><td><strong><a href="#question-types">Datos de proveedor y mejoras en la búsqueda</a></strong></td><td>Almacene un número de IVA en cada proveedor (mostrado en la página del proveedor con un acceso directo "Agregar IVA"), encuentre proveedores por número de IVA en la búsqueda rápida y un banner de puntuación de Incorporación de Compras más claro.</td><td>Compras, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-backup">Copias de seguridad de bases de datos grandes</a></strong></td><td>Las copias de seguridad y restauración ahora admiten bases de datos de varios gigabytes y registros muy grandes sin tiempos de espera.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#assessment-forms">Formularios de evaluación y Autorrelleno con IA</a></strong></td><td>Descargue una evaluación como PDF rellenable o libro de Excel, vuelva a importar un archivo completado y &mdash; con un proveedor de IA &mdash; rellene automáticamente las respuestas a partir de los certificados actuales del proveedor.</td><td>Cyber TPRM, Administradores</td></tr>
        <tr><td><strong><a href="#tprm-action-plan">Plan de Acción del Proveedor</a></strong></td><td>Programe acciones de seguimiento para un proveedor (contactar, enviar evaluación, forzar revisión anual) con fechas de vencimiento, responsables, alertas por correo electrónico y notas de estado.</td><td>Cyber TPRM, Administradores</td></tr>
        <tr><td><strong><a href="#custom-onboarding">Campos de incorporación personalizados y Datos Personalizados</a></strong></td><td>Capture campos adicionales específicos de la organización en un proveedor con visibilidad por rol, edítelos en la pestaña Datos Personalizados y léalos en la exportación CSV y la API.</td><td>Administradores, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#breach-alerts">Alertas de Brechas / Ciberseguridad</a></strong></td><td>Un feed de brechas de la cadena de suministro (incluidos los incidentes de Grip) con un desglose de usuarios afectados y confirmación / falso positivo / eliminación en bloque.</td><td>Cyber TPRM, Administradores</td></tr>
        <tr><td><strong><a href="#admin-acl-groups">Grupos de control de acceso personalizados</a></strong></td><td>Cree sus propios grupos ACL, clone permisos de un grupo existente y establezca Lectura o Lectura/Escritura por módulo. Los grupos incluidos están protegidos.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#admin-templates">Constructor de Plantillas de Evaluación</a></strong></td><td>Nuevos tipos de pregunta (selección múltiple, teléfono, VAT), instrucciones de certificado basadas en plantilla, restricción de campos por rol y plantillas desactivadas ocultas por defecto.</td><td>Administradores, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Puntuación de riesgo personalizable</a></strong></td><td>Renombre las bandas de riesgo, ajuste los umbrales de puntuación, elija colores personalizados y vuelva a etiquetar los cinco niveles de probabilidad, los cinco niveles de impacto y las siete categorías de riesgo para que coincidan con su matriz de riesgo aprobada.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Modelos de madurez configurables (SSE-CMM / CMMI)</a></strong></td><td>Elija una escala de madurez de 4 o 5 niveles, cambie el nombre de cada nivel y aplique un preset SSE-CMM con un clic. La escala predeterminada de 4 niveles no cambia cuando la función está desactivada.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#workflow-rules">Reglas de flujo de trabajo</a></strong></td><td>Cree evaluaciones de seguimiento automáticamente cuando se aprueba un proveedor o este completa una evaluación, siempre o solo ante una respuesta determinada.</td><td>Administradores, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#alternate-stakeholders">Partes interesadas alternativas</a></strong></td><td>Asigne un responsable de respaldo a un proveedor. El alternativo tiene el mismo acceso de vista y tareas que el principal, pero no puede reasignar responsables, transferir el proveedor ni gestionar otros alternativos.</td><td>TPRM Cibernético, Administradores</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Selección de módulos del panel</a></strong></td><td>Personalice qué fichas aparecen en su panel (hasta 10). Los cambios son por usuario.</td><td>Todos los usuarios</td></tr>
        <tr><td><strong><a href="#shadow-saas-requests">Solicitudes de Shadow SaaS</a></strong></td><td>Envíe un correo a las personas que usan una aplicación no aprobada para que expliquen cómo la usan y, después, apruébela, incorpórela o deniéguela.</td><td>Administradores, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#assessment-respondent">Destinatario de evaluación</a></strong></td><td>Establezca un destinatario predeterminado de cuestionarios por proveedor en la pestaña Datos Personalizados.</td><td>Cyber TPRM, Administradores</td></tr>
        <tr><td><strong><a href="#assessment-stakeholder-copy">Enviar la evaluación a la parte interesada</a></strong></td><td>Si lo desea, envíe a la parte interesada y a las alternas una copia del correo de la evaluación.</td><td>Cyber TPRM, Administradores</td></tr>
        <tr><td><strong><a href="#admin-ai-costs">Estimador de costes de IA</a></strong></td><td>Tarifas de coste por plataforma y un límite de gasto mensual que pausa las funciones de IA cuando se alcanza.</td><td>Administradores</td></tr>
        <tr><td><strong><a href="#shadow-saas-privacy-alerts">Alertas de privacidad Shadow SaaS</a></strong></td><td>Alertas por correo electrónico cuando la clasificación de riesgo de privacidad evaluada por IA de una aplicación sube.</td><td>Administradores</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>¿Cómo sé qué versión estoy usando?</strong> Los administradores pueden ir a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Versión</span> para ver la versión instalada. Esta guía describe la <strong>v3.1.0</strong>. Consulte <a href="#admin-updates">Actualización de la plataforma</a>.
    </div>
</div>

<div class="doc-section" id="language">
    <h2>Cambio de Idioma</h2>
    <p>La interfaz de la plataforma puede mostrarse en <strong>8 idiomas</strong>. Cada persona elige su propio idioma &mdash; cambiarlo solo afecta <em>su</em> pantalla, no la de los demás. Su elección se recuerda cada vez que inicia sesión.</p>

    <h3>Idiomas disponibles</h3>
    <table class="doc-table">
        <tr><th>Idioma</th><th>Aparece en el menú como</th></tr>
        <tr><td>Inglés</td><td>English</td></tr>
        <tr><td>Español</td><td>Espa&ntilde;ol (Spanish)</td></tr>
        <tr><td>Italiano</td><td>Italiano (Italian)</td></tr>
        <tr><td>Ucraniano</td><td>&#1059;&#1082;&#1088;&#1072;&#1111;&#1085;&#1089;&#1100;&#1082;&#1072; (Ukrainian)</td></tr>
        <tr><td>Chino (Simplificado)</td><td>&#20013;&#25991; (&#31616;&#20307;), Chinese (Simplified)</td></tr>
        <tr><td>Hindi</td><td>&#2361;&#2367;&#2344;&#2381;&#2342;&#2368; (Hindi)</td></tr>
        <tr><td>Francés</td><td>Fran&ccedil;ais (French)</td></tr>
        <tr><td>Portugués</td><td>Portugu&ecirc;s (Portuguese)</td></tr>
    </table>
    <p class="callout callout-info" style="margin-top:0;"><strong>Solo aparecerán en su lista los idiomas que su administrador haya activado.</strong> El inglés siempre está disponible y no se puede desactivar.</p>

    <h3>Cómo cambiar su idioma (paso a paso)</h3>
    <ol class="steps">
        <li>Haga clic en <span class="menu-label">Perfil</span> en la esquina superior derecha de cualquier página.</li>
        <li>En la página de Perfil, desplácese hacia abajo hasta la tarjeta <span class="field-label">Preferencia de Idioma</span>.</li>
        <li>Haga clic en el menú desplegable <span class="field-label">Idioma</span> y elija su idioma. Para volver al idioma que su administrador ha configurado para todos, elija <strong>Sistema predeterminado</strong>.</li>
        <li>Haga clic en <span class="btn-label">Actualizar Idioma</span>. La página se recarga y los menús, botones y etiquetas ahora aparecen en el idioma elegido.</li>
    </ol>
    <figure class="doc-figure narrow">
        <img src="app/docs/profile-language-card.png" alt="Language Preference card on the Profile page" loading="lazy">
        <figcaption><strong>Perfil &rarr; Preferencia de Idioma.</strong> Elija un idioma y haga clic en <strong>Actualizar Idioma</strong>. Elegir <em>Sistema predeterminado</em> elimina su preferencia personal.</figcaption>
    </figure>

    <h3>Para administradores: elegir qué idiomas están disponibles</h3>
    <p>Los administradores deciden el <strong>idioma predeterminado</strong> (usado para nuevos usuarios y para la página de inicio de sesión antes de que alguien inicie sesión) y qué idiomas puede elegir cada persona.</p>
    <ol class="steps">
        <li>Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">General</span>.</li>
        <li>Busque el menú desplegable <span class="field-label">Idioma Predeterminado</span> y elija el idioma predeterminado para toda la organización.</li>
        <li>En <span class="field-label">Idiomas Habilitados</span>, marque los idiomas que desea poner a disposición. (El inglés siempre está marcado y no se puede deshabilitar.)</li>
        <li>Haga clic en <span class="btn-label">Guardar Configuración</span>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-general-language.png" alt="Default Language and Enabled Languages settings in Admin General" loading="lazy">
        <figcaption><strong>Admin &rarr; General.</strong> Establezca el <strong>Idioma Predeterminado</strong> y marque los <strong>Idiomas Habilitados</strong> entre los que pueden elegir los usuarios.</figcaption>
    </figure>

    <div class="callout callout-warning">
        <strong>Información útil:</strong> La interfaz está traducida siempre que exista una traducción para su idioma; una cadena que aún no se ha traducido recurre al inglés, por lo que es posible que siga viendo alguna etiqueta ocasional en inglés. El contenido que usted o sus proveedores escriben (nombres de proveedores, notas, nombres de archivos cargados, respuestas de texto libre) siempre se muestra exactamente como se ingresó. Las <em>preguntas</em> de la evaluación de proveedores pueden traducirse automáticamente para su visualización cuando se configura un proveedor de IA (consulte <a href="#admin-ai">Integración de IA</a>); sin uno, permanecen en el idioma en que fueron escritas. Los valores de respuesta almacenados siempre permanecen en inglés para que la puntuación y los informes sean coherentes en todos los idiomas.
    </div>
</div>

<div class="doc-section" id="dashboard-modules">
    <h2>Su perfil: módulos del panel y apariencia</h2>
    <p>Abra <span class="menu-label">Perfil</span> en la parte inferior de la barra lateral o en la barra superior. Lo que cambie allí afecta únicamente a su propia cuenta.</p>
    <h3>Módulos del panel</h3>
    <p>En la tarjeta <span class="field-label">Módulos del panel</span>, marque hasta 10 módulos para su panel y haga clic en <span class="btn-label">Guardar módulos</span>. Solo se muestran los módulos a los que tiene acceso:</p>
    <ul>
        <li>Análisis de riesgos FAIR, Puntuación SRS</li>
        <li>Incorporación de Proveedores, Evaluaciones de Proveedores, Revisiones Anuales, Contratos, Tareas de Ciberseguridad</li>
        <li>Cumplimiento GRC</li>
        <li>Gestión de postura (solo cuando Grip está conectado)</li>
        <li>Administración del sistema (administradores)</li>
    </ul>
    <h3>Claro u oscuro</h3>
    <p>En la tarjeta <span class="field-label">Apariencia</span>, elija <span class="field-label">Igual que el sistema</span> (la opción predeterminada, sigue a su dispositivo), <span class="field-label">Claro</span> u <span class="field-label">Oscuro</span>, y haga clic en <span class="btn-label">Guardar apariencia</span>.</p>
    <h3>Foto de perfil</h3>
    <p>En la tarjeta <span class="field-label">Foto de perfil</span> puede añadir una imagen JPEG, PNG o WebP de hasta 10 MB. Se recorta a un cuadrado pequeño, se eliminan los datos ocultos de la foto, como el lugar, y las personas que han iniciado sesión la ven como un círculo junto a su nombre. Puede quitarla en cualquier momento.</p>
</div>


<!-- ================================================================
     PHONE & VAT QUESTION TYPES + VENDOR DATA IMPROVEMENTS
     ================================================================ -->
<div class="doc-section" id="question-types">
    <h2>Tipos de Pregunta de Teléfono y VAT</h2>
    <p>El <strong>Creador de plantillas</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Creador de plantillas</span>) tiene dos tipos de pregunta que recogen datos de contacto y fiscales en un formato claro y uniforme. Pueden usarse en cualquier plantilla de evaluación o de incorporación y, como las demás preguntas, pueden asignarse a un campo de proveedor para que la respuesta pase al registro del proveedor.</p>

    <h3>Teléfono</h3>
    <p>El tipo <strong>Teléfono</strong> muestra un selector de país con una bandera y el código de marcación junto al cuadro de número. Estados Unidos aparece primero; todos los demás países siguen en orden alfabético. Independientemente del formato que escriba la persona &mdash; <code>314-444-5544</code>, <code>(314)&nbsp;444-5544</code> o <code>3144445544</code> &mdash; el número se almacena en un formato internacional uniforme (por ejemplo, seleccionar la bandera de EE.&nbsp;UU. y escribir <code>3144445544</code> almacena <code>+13144445544</code>). El formulario predeterminado de Solicitud de Incorporación de Proveedor ahora usa este tipo para el número de teléfono del contacto principal, y el campo de teléfono de <strong>certificación</strong> de la evaluación también lo utiliza.</p>

    <h3>VAT (número de IVA de la UE)</h3>
    <p>El tipo <strong>VAT</strong> es para números de IVA europeos. Para evitar errores tipográficos, debe <strong>ingresarse dos veces</strong> y las dos entradas deben coincidir antes de guardarse. El número se almacena en una forma coherente (mayúsculas, sin espacios ni signos de puntuación; por ejemplo, <code>DE123456789</code>).</p>
    <ul>
        <li><strong>Validación en vivo gratuita.</strong> Cuando termina de escribir, la plataforma verifica el número contra el servicio oficial <strong>EU VIES</strong> (el Sistema de Intercambio de Información sobre el IVA de la Comisión Europea). VIES es gratuito, no requiere cuenta y refleja el registro en vivo de cada estado miembro.</li>
        <li><strong>Informativo, nunca bloqueante.</strong> Si VIES no puede confirmar el número, igualmente se guarda &mdash; un aviso simplemente le pide que lo verifique. Si VIES está momentáneamente lento o el registro de un país no está disponible temporalmente, el número se guarda y se le indica que lo verifique más tarde.</li>
        <li><strong>Detalles a demanda.</strong> Cuando VIES confirma un número, aparece un botón de información (&#9432;) a su lado. Al hacer clic se abre un panel que muestra el nombre y la dirección de la empresa registrada devueltos por VIES.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Asignación del VAT al registro del proveedor.</strong> Hay disponible un campo dedicado <code>vat_number</code>, por lo que una pregunta de VAT asignada a él almacena el valor en el proveedor. Cuando elige el tipo de pregunta VAT en el Constructor de Plantillas, esta asignación se selecciona automáticamente.
    </div>

    <h3>VAT en la página del proveedor</h3>
    <p>El número de IVA del proveedor se muestra en la tarjeta <strong>Información del Proveedor</strong> en la página del proveedor (titulada Panel de proveedores). Si no hay ningún IVA registrado, aparece un botón <strong>&ldquo;+ Agregar IVA&rdquo;</strong> que accede directamente al modo de edición con el campo IVA enfocado.</p>

    <h3>Búsqueda de proveedores por número de IVA</h3>
    <p>El cuadro de <strong>búsqueda rápida</strong> en la parte superior derecha de la plataforma ahora también busca coincidencias por número de IVA, junto con el nombre del proveedor, dominio y parte interesada. Las coincidencias directas con el nombre propio del proveedor, dominio o número de IVA siempre se muestran primero.</p>

    <h2>Banner de puntuación de Incorporación de Compras</h2>
    <p>Cuando el estado de <strong>Incorporación de Compras</strong> de un proveedor se establece en <strong>No</strong>, ahora aparece un banner que aclara que <em>la puntuación automática del proveedor está deshabilitada hasta que el proveedor complete la Incorporación de Compras</em>. Aparece tanto en la página del proveedor como debajo de la pregunta de evaluación correspondiente, y se actualiza inmediatamente cuando cambia la respuesta.</p>

    <h2>Envío de una evaluación: campos obligatorios verificados primero</h2>
    <p>Cuando un proveedor hace clic en <strong>Enviar</strong> en una evaluación, la plataforma ahora verifica que todas las preguntas obligatorias estén respondidas <em>antes</em> de solicitar los datos de certificación del remitente. Anteriormente, una respuesta faltante solo se informaba después de completar la certificación, lo que obligaba a volver a ingresarla.</p>
</div>


<!-- ================================================================
     GRC MODULE - COMPREHENSIVE DOCUMENTATION
     ================================================================ -->
<div class="doc-section" id="grc-overview">
    <h2>Módulo GRC: ¿Qué es Gobernanza, Riesgo y Cumplimiento?</h2>
    <p><strong>GRC</strong> son las siglas de <strong>Gobernanza, Riesgo y Cumplimiento</strong>. Es la práctica de garantizar que su organización cumpla con los requisitos normativos, siga las mejores prácticas de seguridad, gestione los riesgos y pueda demostrar el cumplimiento a auditores y reguladores.</p>

    <p>El módulo GRC le ayuda a:</p>
    <ul>
        <li><strong>Evaluar su madurez en seguridad</strong> mediante un único cuestionario unificado que se asigna a múltiples marcos de cumplimiento simultáneamente</li>
        <li><strong>Rastrear el cumplimiento</strong> frente a SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls y más</li>
        <li><strong>Gestionar controles internos</strong> &mdash; documentar las medidas de seguridad que ha implementado su organización</li>
        <li><strong>Recopilar y almacenar evidencias</strong> &mdash; cargar capturas de pantalla, exportaciones de configuración, documentos de políticas y certificados que demuestren el cumplimiento</li>
        <li><strong>Gestionar políticas</strong> &mdash; crear, versionar, aprobar y publicar políticas de seguridad organizacionales</li>
        <li><strong>Ejecutar auditorías</strong> &mdash; planificar auditorías, registrar hallazgos, asignar medidas correctivas y hacer seguimiento del cierre</li>
        <li><strong>Rastrear riesgos</strong> &mdash; mantener un registro de riesgos con puntuación de probabilidad/impacto y planes de tratamiento</li>
        <li><strong>Monitorear continuamente</strong> &mdash; configurar verificaciones automáticas que validan los controles de cumplimiento según un calendario</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Concepto Importante &mdash; Preguntas Unificadas:</strong> La plataforma contiene <strong>173 preguntas de seguridad unificadas</strong> organizadas en <strong>15 dominios de seguridad</strong> (Gobernanza, Gestión de Identidad y Acceso, Seguridad de Datos, Seguridad de Red, etc.). Cada pregunta está pre-asignada a requisitos específicos en múltiples marcos de cumplimiento. Cuando responde una pregunta una vez, la respuesta se aplica automáticamente a cada marco al que está asignada. Esto elimina la necesidad de responder la misma pregunta por separado para SOC 2, ISO 27001 y PCI DSS.
    </div>
</div>


<div class="doc-section" id="grc-getting-started">
    <h2>Primeros Pasos con GRC &mdash; Guía de Inicio Rápido</h2>
    <p>Si es completamente nuevo en el módulo GRC, siga estos pasos en orden. Al finalizar, tendrá una evaluación de cumplimiento completada con puntuaciones en todos los marcos.</p>

    <div class="callout callout-info">
        <strong>Requisitos previos:</strong><br>
        &bull; Debe haber iniciado sesión como usuario del grupo <strong>Administrador</strong> o <strong>Cyber GRC</strong><br>
        &bull; Debe poder ver <span class="menu-label">Módulo GRC</span> en la barra lateral izquierda<br>
        &bull; Si no lo ve, pida a su administrador que le asigne al grupo Cyber GRC (Admin &rarr; Usuarios &rarr; haga clic en el botón Grupos junto a su nombre &rarr; marque "Cyber GRC" &rarr; Guardar asignaciones)
    </div>

    <p>El flujo de trabajo recomendado es:</p>
    <ol>
        <li><strong>Crear una Evaluación</strong> &mdash; Define el alcance y el propósito de su revisión de cumplimiento</li>
        <li><strong>Responder las Preguntas</strong> &mdash; Trabaje a través de las 173 preguntas unificadas, calificando su nivel de madurez para cada una</li>
        <li><strong>Cargar Evidencias</strong> &mdash; Adjunte documentos, capturas de pantalla y archivos que demuestren sus respuestas</li>
        <li><strong>Ver Sus Puntuaciones</strong> &mdash; Revise sus porcentajes de cumplimiento en la página de Marcos</li>
        <li><strong>Generar Informes</strong> &mdash; Cree informes detallados de cumplimiento por marco para auditores</li>
    </ol>
    <p>Cada paso se explica en detalle a continuación.</p>
</div>


<div class="doc-section" id="grc-step1">
    <h2>Paso 1: Crear Su Primera Evaluación</h2>
    <p>Una <strong>Evaluación</strong> es una revisión de cumplimiento de su organización. Representa una evaluación en un momento específico donde responde preguntas de seguridad, registra calificaciones de madurez y recopila evidencias. Piense en ella como una "instantánea de cumplimiento".</p>

    <h3>Cómo crear una nueva evaluación</h3>
    <ol class="steps">
        <li>En la barra lateral izquierda, haga clic en <span class="menu-label">Módulo GRC</span> para expandirlo.</li>
        <li>Haga clic en la sección <span class="menu-label">Evaluación y Auditoría</span> para expandirla.</li>
        <li>Haga clic en <span class="menu-label">Cuestionario de Evaluación</span>. Esto abre la página principal de evaluación.</li>
        <li>En la parte superior de la página, verá un botón <span class="btn-label">Nueva Evaluación</span>. Haga clic en él.</li>
        <li>Aparecerá un formulario. Complete los siguientes campos:
            <ul>
                <li><span class="field-label">Título</span> &mdash; Dé a su evaluación un nombre descriptivo. Ejemplo: <code>2026 Annual Security Assessment - ACME Corp</code></li>
                <li><span class="field-label">Descripción</span> &mdash; Opcional. Una nota breve sobre el propósito de esta evaluación.</li><li><span class="field-label">Tipo</span> &mdash; Seleccione el tipo de evaluación:
                    <ul>
                        <li><strong>Inicial</strong> &mdash; Su primera evaluación (recomendado para nuevos usuarios)</li>
                        <li><strong>Periódica</strong> &mdash; Una evaluación recurrente regular (p. ej., revisión anual)</li>
                        <li><strong>Dirigida</strong> &mdash; Una evaluación enfocada en un área específica</li>
                        <li><strong>Pre-Auditoría</strong> &mdash; Preparación antes de una auditoría formal</li>
                        <li><strong>Certificación</strong> &mdash; Evaluación con fines de certificación (p. ej., SOC 2 Tipo II)</li>
                    </ul>
                </li>
                <li><span class="field-label">Alcance</span> &mdash; Seleccione o describa el alcance organizacional. Define qué parte de su organización está siendo evaluada (p. ej., "Todos los sistemas de TI" o "Infraestructura en la nube").</li>
                <li><span class="field-label">Auditor principal</span>: seleccione la persona que dirige esta evaluación. La lista desplegable solo muestra usuarios de los grupos Administrador o Cyber GRC. Un auditor principal cuya cuenta se desactivó sigue seleccionado hasta que elija otro.</li>
                <li><span class="field-label">Inicio planificado</span> y <span class="field-label">Fin planificado</span>: cuándo tiene previsto comenzar y terminar.</li>
            </ul>
        </li>
        <li>Haga clic en <span class="btn-label">Crear Evaluación</span>.</li>
        <li>Su nueva evaluación se crea con estado <span class="status-label">Borrador</span>. Ahora puede comenzar a responder preguntas.</li>
    </ol>

    <div class="example-box">
        <strong>Ejemplo:</strong> Está realizando la primera revisión anual de seguridad de su organización.<br><br>
        &bull; Título: <code>2026 Annual Security Assessment</code><br>
        &bull; Tipo: <code>Initial</code><br>
        &bull; Alcance: <code>All Corporate IT Systems</code><br>
        &bull; Auditor Líder: <code>Jane Smith</code><br>
        &bull; Fecha de Inicio: <code>March 1, 2026</code><br>
        &bull; Fecha de Finalización: <code>April 30, 2026</code>
    </div>

    <h3>Estados de la Evaluación</h3>
    <table class="doc-table">
        <tr><th>Estado</th><th>Significado</th></tr>
        <tr><td><span class="status-label">Borrador</span></td><td>La evaluación ha sido creada pero el trabajo aún no ha comenzado. Se pueden responder preguntas.</td></tr>
        <tr><td><span class="status-label">En Progreso</span></td><td>Evaluación activa &mdash; los miembros del equipo están respondiendo preguntas y cargando evidencias.</td></tr>
        <tr><td><span class="status-label">En Revisión</span></td><td>Todas las preguntas respondidas &mdash; un auditor líder o validador está revisando las respuestas.</td></tr>
        <tr><td><span class="status-label">Completada</span></td><td>La evaluación ha concluido. Una evaluación completada no se puede eliminar.</td></tr>
        <tr><td><span class="status-label">Archivada</span></td><td>Evaluación histórica conservada para los registros. Ya no está activa. Haga clic en <span class="btn-label">Desarchivar</span> para recuperarla con el estado que tenía antes.</td></tr>
    </table>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment.png" alt="Assessment list on the Assessment Questionnaire page" loading="lazy">
        <figcaption><strong>Módulo GRC &rarr; Cuestionario de Evaluación.</strong> Cada evaluación aparece con su referencia, título, tipo, estado, auditor líder, puntuación CSF actual y % de cumplimiento, y fecha planificada. Use <span class="btn-label">Nueva Evaluación</span> para iniciar una, o <span class="btn-label">Abrir</span> para continuar respondiendo una existente. Las pestañas de estado en la parte superior filtran la lista.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step2">
    <h2>Paso 2: Responder las Preguntas de Evaluación</h2>
    <p>Una vez que haya creado una evaluación, debe responder las 173 preguntas de seguridad unificadas. Cada pregunta pertenece a uno de los 15 dominios de seguridad.</p>

    <h3>Los 15 Dominios de Seguridad</h3>
    <table class="doc-table">
        <tr><th>Código</th><th>Nombre del Dominio</th><th>Preguntas</th><th>Qué Cubre</th></tr>
        <tr><td><code>GOV</code></td><td>Gobernanza y Liderazgo</td><td>12</td><td>Liderazgo del programa de seguridad, estrategia, presupuesto, informes a la junta</td></tr>
        <tr><td><code>IAM</code></td><td>Gestión de Identidad y Acceso</td><td>14</td><td>Cuentas de usuario, autenticación, controles de acceso, acceso privilegiado</td></tr>
        <tr><td><code>DSP</code></td><td>Seguridad de Datos y Privacidad</td><td>12</td><td>Clasificación de datos, cifrado, privacidad, prevención de pérdida de datos</td></tr>
        <tr><td><code>EPS</code></td><td>Seguridad de Endpoints y Plataformas</td><td>10</td><td>Portátiles, servidores, dispositivos móviles, parches, EDR</td></tr>
        <tr><td><code>NET</code></td><td>Seguridad de Red</td><td>11</td><td>Cortafuegos, segmentación, VPN, seguridad DNS, Wi-Fi</td></tr>
        <tr><td><code>APS</code></td><td>Seguridad de Aplicaciones</td><td>10</td><td>Desarrollo seguro, revisiones de código, seguridad de API, WAF</td></tr>
        <tr><td><code>OPS</code></td><td>Operaciones de Seguridad</td><td>12</td><td>SIEM, registros, monitoreo, análisis de vulnerabilidades, SOC</td></tr>
        <tr><td><code>INC</code></td><td>Gestión de Incidentes</td><td>10</td><td>Planes de respuesta a incidentes, ejercicios de simulación, notificación de brechas</td></tr>
        <tr><td><code>SCM</code></td><td>Cadena de Suministro y Terceros</td><td>10</td><td>Gestión de proveedores, riesgo en la cadena de suministro, contratos</td></tr>
        <tr><td><code>PHY</code></td><td>Seguridad Física y Ambiental</td><td>8</td><td>Centros de datos, control de acceso con tarjeta, CCTV, controles ambientales</td></tr>
        <tr><td><code>HRS</code></td><td>Seguridad de Recursos Humanos</td><td>10</td><td>Verificación de antecedentes, formación en seguridad, procedimientos de baja</td></tr>
        <tr><td><code>BCP</code></td><td>Continuidad del Negocio</td><td>10</td><td>Copia de seguridad, recuperación ante desastres, pruebas de BCP, RTO/RPO</td></tr>
        <tr><td><code>CRY</code></td><td>Criptografía y Gestión de Claves</td><td>8</td><td>Estándares de cifrado, rotación de claves, gestión de certificados</td></tr>
        <tr><td><code>CMP</code></td><td>Cumplimiento y Aseguramiento</td><td>9</td><td>Cumplimiento normativo, auditoría interna, preparación para auditoría externa</td></tr>
        <tr><td><code>AIG</code></td><td>Gobernanza y Confiabilidad de la IA</td><td>27</td><td>Políticas e inventario de IA, gestión de riesgos de IA, equidad, transparencia, IA de terceros</td></tr>
    </table>

    <h3>Cómo responder las preguntas</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Evaluación y Auditoría</span> &rarr; <span class="menu-label">Cuestionario de Evaluación</span>.</li>
        <li>Busque su evaluación en la lista y haga clic en <span class="btn-label">Abrir</span>.</li>
        <li>Verá los 15 dominios de seguridad enumerados en una fila de pestañas (GOV, IAM, DSP, etc.). Haga clic en una pestaña para ver las preguntas de ese dominio, o en <strong>Todos los dominios</strong> para ver todas las preguntas.</li>
        <li>Para cada pregunta debe proporcionar dos datos:
            <ul>
                <li><span class="field-label">Calificación de Madurez</span> &mdash; ¿Qué tan madura es la implementación de este control en su organización? La escala es de 1 a 4 de forma predeterminada, o de 1 a 5 cuando se configura un modelo de madurez personalizado (consulte <a href="#admin-risk-scoring">Modelos de Madurez Configurables</a>). Etiquetas de nivel predeterminadas:
                    <ul>
                        <li><strong>1 &mdash; Inicial/Ad Hoc:</strong> Sin proceso formal. Se realiza de forma inconsistente o no se realiza en absoluto.</li>
                        <li><strong>2 &mdash; En Desarrollo:</strong> Existen algunos procesos pero no se siguen de manera consistente. Parcialmente documentado.</li>
                        <li><strong>3 &mdash; Definido:</strong> Los procesos formales y documentados están establecidos y se siguen de manera consistente.</li>
                        <li><strong>4 &mdash; Gestionado/Optimizado:</strong> Los procesos se miden, monitorean y mejoran continuamente.</li>
                    </ul>
                </li>
                <li><span class="field-label">Estado de Conformidad</span> &mdash; Su estado de cumplimiento para esta pregunta:
                    <ul>
                        <li><strong>Conforme</strong> &mdash; Totalmente implementado y cumple el requisito</li>
                        <li><strong>Parcial</strong> &mdash; Parcialmente implementado; persisten algunas brechas</li>
                        <li><strong>No Conforme</strong> &mdash; No implementado o no cumple el requisito</li>
                        <li><strong>No Aplicable</strong> &mdash; Esta pregunta no aplica a su organización</li>
                    </ul>
                </li>
            </ul>
        </li>
        <li>Opcionalmente, agregue <span class="field-label">Notas</span> para explicar su respuesta. Esto es muy recomendable &mdash; los auditores querrán ver su razonamiento.</li>
        <li>Sus respuestas se <strong>guardan automáticamente</strong> mientras trabaja. No necesita hacer clic en un botón de guardar. Si cambia una respuesta que ya estaba validada, vuelve a Pendiente para que se pueda comprobar de nuevo.</li>
        <li>Continúe respondiendo preguntas en los 15 dominios. No necesita completarlo todo en una sesión &mdash; vuelva cuando quiera para retomar.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Consejo &mdash; La madurez impulsa la conformidad:</strong> Cuando establece una calificación de madurez, el sistema puede derivar automáticamente el estado de conformidad: Madurez 3-4 = Conforme, Madurez 2 = Parcial, Madurez 1 = No Conforme. Puede modificar esto si lo necesita.
    </div>

    <div class="callout callout-warning">
        <strong>Importante:</strong> Cada pregunta que responde se asigna a requisitos de múltiples marcos. Por ejemplo, responder una pregunta sobre "Autenticación Multifactor" (en el dominio IAM) actualiza simultáneamente sus puntuaciones de cumplimiento para SOC 2, ISO 27001, PCI DSS, NIST CSF y CMMC. Nunca necesita responder el mismo concepto dos veces.
    </div>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment-questions.png" alt="Answering questions in the assessment questionnaire" loading="lazy">
        <figcaption><strong>Respondiendo el cuestionario.</strong> El encabezado muestra el <em>Progreso</em>, la <em>Madurez CSF</em> en tiempo real y el <em>Cumplimiento</em> mientras trabaja. Las pestañas de dominio (GOV, IAM, DSP, &hellip;) muestran la puntuación actual de ese dominio; haga clic en una para saltar a sus preguntas. Para cada pregunta establezca una calificación de <strong>Madurez</strong> (1&ndash;4 de forma predeterminada, o 1&ndash;5 con una escala personalizada configurada) y un estado de <strong>Conformidad</strong> &mdash; las respuestas se guardan automáticamente. Use <span class="btn-label">Mostrar Preguntas Sin Responder</span> para encontrar las pendientes.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step3">
    <h2>Paso 3: Cargar Evidencias</h2>
    <p>Las evidencias demuestran que sus respuestas son precisas. Los auditores esperarán ver evidencias para cada afirmación de cumplimiento. Las evidencias pueden incluir capturas de pantalla, exportaciones de configuración, documentos de políticas, registros de auditoría, certificados y más.</p>

    <h3>Cómo cargar evidencias durante una evaluación</h3>
    <ol class="steps">
        <li>Mientras responde una pregunta en el <span class="menu-label">Cuestionario de Evaluación</span>, haga clic en <span class="btn-label">Notas</span> en esa pregunta. El panel que se abre tiene una sección de <strong>Archivos adjuntos de evidencia</strong>.</li>
        <li>Seleccione un archivo de su computadora. Los tipos admitidos incluyen PDF, imágenes (PNG, JPG), documentos Word, hojas de cálculo Excel y archivos de texto.</li>
        <li>Haga clic en <span class="btn-label">Subir</span>.</li>
        <li>El nombre del archivo se convierte en el título de la evidencia, así que asigne al archivo un nombre claro antes de subirlo (p. ej., "Captura de pantalla de configuración MFA - Consola Admin Okta.png").</li>
        <li>La evidencia se vincula automáticamente a la pregunta de evaluación actual.</li>
        <li>Puede cargar múltiples archivos de evidencia por pregunta.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Seguridad:</strong> Todos los archivos de evidencia cargados se cifran (AES-256-CBC) antes de almacenarse en la base de datos. Cuando descarga una evidencia, se descifra al instante. Esto garantiza que los documentos sensibles de cumplimiento estén protegidos en reposo.
    </div>

    <h3>Biblioteca de Evidencias</h3>
    <p>También puede gestionar evidencias por separado a través de <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Evidencia y Monitoreo</span> &rarr; <span class="menu-label">Biblioteca de Evidencias</span>. Esta página muestra todas las evidencias de todas las evaluaciones y controles, con filtrado por tipo, estado y fecha de vencimiento.</p>
</div>


<div class="doc-section" id="grc-step4">
    <h2>Paso 4: Ver Sus Puntuaciones de Cumplimiento</h2>
    <p>A medida que responde preguntas, la plataforma calcula su porcentaje de cumplimiento para cada marco en tiempo real.</p>

    <h3>Ver puntuaciones en la página de Marcos</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Cumplimiento</span> &rarr; <span class="menu-label">Marcos</span>.</li>
        <li>En la parte superior de la página verá un menú desplegable <span class="field-label">Evaluación</span>. Seleccione la evaluación para la que desea ver las puntuaciones. Por defecto se selecciona la evaluación más reciente.</li>
        <li>Debajo del menú desplegable verá tarjetas de marcos &mdash; una por cada marco de cumplimiento que tiene preguntas asignadas. Cada tarjeta muestra:
            <ul>
                <li>Un <strong>gráfico de dona</strong> que muestra la <strong>Preparación según preguntas</strong> (p. ej., 75%), con los recuentos en los que se basa escritos debajo</li>
                <li>El <strong>código y nombre del marco</strong> (p. ej., "SOC2 &mdash; SOC 2 Tipo II")</li>
                <li>Puntuación de <strong>Madurez Promedio</strong> (si existen datos de madurez, mostrada como p. ej., "3.50 / 4.00")</li>
                <li>Conteo de métricas: <strong>Conforme</strong>, <strong>Parcial</strong>, <strong>No Conforme</strong> y <strong>Preguntas asignadas</strong></li>
            </ul>
        </li>
        <li>Haga clic en cualquier tarjeta de marco para abrir el <strong>Informe de Cumplimiento</strong> detallado de ese marco.</li>
    </ol>

    <h3>Cálculo del Porcentaje de Cumplimiento</h3>
    <p>El porcentaje de cumplimiento se calcula como:</p>
    <div class="example-box">
        <strong>Fórmula:</strong> <code>(Conformes + Parciales &times; 0.5) &divide; Respuestas Asignadas Aplicables &times; 100</code><br><br>
        &bull; Las respuestas <strong>Conformes</strong> cuentan como 100% completadas<br>
        &bull; Las respuestas <strong>Parciales</strong> cuentan como 50% completadas<br>
        &bull; Las respuestas <strong>No Aplicables</strong> se excluyen del cálculo<br>
        &bull; Las respuestas <strong>No Conformes</strong> y <strong>No Evaluadas</strong> cuentan como 0%
    </div><p>La tarjeta del marco cuenta cada respuesta a una pregunta asignada al marco. El Informe de Cumplimiento puntúa cada requisito, por lo que su porcentaje puede ser distinto del de la tarjeta.</p>

    <h3>Marcos Actualmente Compatibles</h3>
    <table class="doc-table">
        <tr><th>Marco</th><th>Versión</th><th>Preguntas Asignadas</th></tr>
        <tr><td>NIST Cybersecurity Framework (CSF)</td><td>2.0</td><td>146</td></tr>
        <tr><td>ISO/IEC 27001</td><td>2022</td><td>146</td></tr>
        <tr><td>SOC 2 Type II</td><td>2017</td><td>146</td></tr>
        <tr><td>PCI DSS</td><td>4.0</td><td>132</td></tr>
        <tr><td>CMMC / NIST 800-171</td><td>v2.0</td><td>97</td></tr>
        <tr><td>CIS Controls</td><td>v8</td><td>95</td></tr>
        <tr><td>NIST SP 800-171</td><td>Rev 2</td><td>90</td></tr>
        <tr><td>HIPAA Security Rule</td><td>2013</td><td>61</td></tr>
        <tr><td>NIST AI Risk Management Framework</td><td>1.0</td><td>43</td></tr>
        <tr><td>Sarbanes-Oxley Act (SOX)</td><td>2002</td><td>19</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-step5">
    <h2>Paso 5: Generar un Informe de Cumplimiento por Marco</h2>
    <p>Una vez que haya respondido preguntas, puede generar un informe de cumplimiento detallado para cualquier marco. Este informe es adecuado para compartir con auditores, reguladores o la dirección.</p>

    <h3>Cómo generar un informe</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Cumplimiento</span> &rarr; <span class="menu-label">Marcos</span>.</li>
        <li>Seleccione su evaluación en el menú desplegable <span class="field-label">Evaluación</span> en la parte superior.</li>
        <li>Haga clic en la tarjeta del marco sobre el que desea informar (p. ej., "SOC2 &mdash; SOC 2 Tipo II").</li>
        <li>Se abre la página de <strong>Informe de Cumplimiento por Marco</strong>, que muestra:
            <ul>
                <li><strong>Encabezado del informe</strong> &mdash; Nombre del marco, título de evaluación, tipo, estado, alcance, auditor líder, fechas y <strong>Cobertura de requisitos</strong>, con los recuentos en los que se basa y cuántos requisitos no tienen ninguna pregunta asignada</li>
                <li><strong>Estadísticas de resumen</strong> &mdash; Tarjetas clicables que muestran el total de requisitos, conformes, parciales, no conformes, no evaluados y conteos de N/A</li>
                <li><strong>Tarjetas de requisitos</strong> &mdash; Una tarjeta por cada requisito del marco, que muestra la referencia del requisito, el título, la insignia de estado y todas las preguntas asignadas con sus respuestas</li>
            </ul>
        </li>
        <li>Para <strong>filtrar requisitos por estado</strong>, haga clic en cualquiera de las tarjetas de estadísticas en la parte superior. Por ejemplo, haga clic en <strong>No Conforme</strong> para mostrar solo los requisitos no conformes. Haga clic nuevamente (o en "Total de Requisitos") para mostrar todos.</li>
        <li>Para <strong>imprimir el informe</strong>, haga clic en el botón <span class="btn-label">Imprimir Informe</span> en la parte superior. Se abrirá el diálogo de impresión del navegador. Puede imprimir en papel o seleccionar "Guardar como PDF" para crear un archivo PDF.</li>
    </ol>

    <h3>Qué muestra cada tarjeta de requisito</h3>
    <p>Para cada requisito del informe verá:</p>
    <ul>
        <li><strong>Referencia del Requisito</strong> &mdash; El número de referencia oficial (p. ej., "CC6.1" para SOC 2)</li>
        <li><strong>Título del Requisito</strong> &mdash; Lo que dice el requisito</li>
        <li><strong>Insignia de Estado</strong> &mdash; Con código de colores: verde (Conforme), ámbar (Parcial), rojo (No Conforme), gris (No Evaluado / N/A)</li>
        <li><strong>Preguntas Asignadas</strong> &mdash; Cada pregunta asignada a este requisito, que muestra:
            <ul>
                <li>Referencia y texto de la pregunta</li>
                <li>Calificación de madurez (1-4) con una barra visual</li>
                <li>Estado de conformidad</li>
                <li>Estado de validación (Pendiente, Validado, Rechazado, Necesita Revisión)</li>
                <li>Nombre del evaluador y fecha</li>
                <li>Intensidad del mapeo (Exacto, Sólido, Parcial, Relacionado)</li>
                <li>Notas del evaluador</li>
                <li>Notas de validación</li>
                <li>Archivos de evidencia adjuntos (con enlaces de descarga)</li>
            </ul>
        </li>
    </ul>
</div>


<div class="doc-section" id="grc-fairscore">
    <h2>Panel de Puntuación de Madurez CSF</h2>
    <p>La página de <strong>Puntuación de Madurez CSF</strong> proporciona un panel visual que muestra la madurez de su organización en los 15 dominios de seguridad, alineada con el Marco de Ciberseguridad NIST.</p>

    <h3>Cómo acceder</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Evaluación y Auditoría</span> &rarr; <span class="menu-label">Puntuación de Madurez CSF</span>.</li>
        <li>Si tiene varias evaluaciones, seleccione la deseada en el menú desplegable.</li>
        <li>La página muestra:
            <ul>
                <li><strong>Puntuación FAIR General</strong> &mdash; Una puntuación de madurez promedio ponderada en todos los dominios</li>
                <li><strong>Gráfico de Radar</strong> &mdash; Un gráfico visual de araña/radar que representa sus puntuaciones en los 15 dominios</li>
                <li><strong>Tarjetas de Puntuación por Dominio</strong> &mdash; Tarjetas individuales para cada dominio que muestran la madurez promedio, preguntas respondidas y desglose de conformidad</li>
                <li><strong>Preparación por marco según preguntas</strong> &mdash; Barras horizontales que muestran, para cada marco, cuántas preguntas asignadas se cumplen</li>
                <li><strong>Mapa de calor de riesgos</strong> &mdash; Riesgos activos por probabilidad e impacto, con un enlace al Registro de Riesgos completo</li><li><strong>Análisis de brechas, Principales hallazgos</strong> &mdash; Una tabla de las preguntas respondidas como Parcial o No Conforme y los requisitos de los marcos a los que afecta cada una</li>
            </ul>
        </li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grc-fairscore.png" alt="CSF Maturity Score dashboard with radar chart" loading="lazy">
        <figcaption><strong>Módulo GRC &rarr; Puntuación de Madurez CSF.</strong> Los cuatro indicadores principales &mdash; <em>Puntuación de Madurez CSF</em> (escala 1&ndash;4 o 1&ndash;5 según la configuración), <em>Tasa de Cumplimiento</em>, <em>Preguntas Respondidas</em> y <em>Brechas Encontradas</em> &mdash; resumen su postura de un vistazo. El <strong>Radar de Madurez de Dominio de Seguridad</strong> representa los 15 dominios, y la lista de la derecha muestra la puntuación promedio exacta de cada dominio. Elija la evaluación deseada en el menú desplegable de la parte superior.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-gaps">
    <h2>Análisis de Brechas</h2>
    <p>La página de <strong>Análisis de Brechas</strong> reúne todas las debilidades detectadas durante una evaluación &mdash; cada pregunta respondida como <strong>No Conforme</strong> o <strong>Parcial</strong> &mdash; en una lista de trabajo priorizada. Responde a la pregunta "¿dónde estamos fallando y qué afecta cada deficiencia?"</p>

    <h3>Cómo acceder</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Evaluación y Auditoría</span> &rarr; <span class="menu-label">Brechas</span>.</li>
        <li>Seleccione la evaluación que desea analizar en el menú desplegable <span class="field-label">Evaluación</span>.</li>
    </ol>

    <h3>Qué muestra la página</h3>
    <p>Cuatro indicadores de resumen en la parte superior cuentan el <strong>Total de Brechas</strong>, <strong>No Conformes</strong>, <strong>Parciales</strong> y brechas <strong>Con Riesgo Vinculado</strong>. Debajo de ellos, cada brecha aparece como una fila con:</p>
    <ul>
        <li><strong>Gravedad</strong> &mdash; una insignia: <em>No Conforme</em> (rojo) o <em>Parcial</em> (ámbar).</li>
        <li><strong>Dominio</strong> y <strong>Ref</strong> &mdash; el dominio de seguridad y la referencia exacta de la pregunta (p. ej., <code>GOV-08</code>).</li>
        <li><strong>Hallazgo</strong> &mdash; el texto de la pregunta que describe lo que falta.</li>
        <li><strong>Impacto en el Marco</strong> &mdash; insignias para cada requisito de marco al que afecta esta brecha, para que pueda ver de un vistazo si una sola corrección mejora SOC 2, ISO 27001, PCI DSS y más a la vez.</li>
        <li><strong>Riesgo</strong> &mdash; si se ha registrado un riesgo para esta brecha, y una acción <span class="btn-label">Ver</span> para abrir el detalle completo.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/grc-gaps.png" alt="Gap Analysis page listing non-conforming and partial findings" loading="lazy">
        <figcaption><strong>Módulo GRC &rarr; Brechas.</strong> Cada respuesta no conforme o parcial se convierte en una brecha. La columna <strong>Impacto en el Marco</strong> muestra qué requisitos de cada marco toca la brecha &mdash; cerrar una brecha puede mejorar varios marcos a la vez.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-frameworks">
    <h2>Página de Marcos</h2>
    <p>La página de <strong>Marcos</strong> es su centro principal para ver el estado de cumplimiento en todos los marcos compatibles. Muestra datos de cumplimiento basados en la evaluación.</p>

    <h3>Cómo usar</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Cumplimiento</span> &rarr; <span class="menu-label">Marcos</span>.</li>
        <li>Seleccione una evaluación en el menú desplegable <span class="field-label">Evaluación</span>. La página usa por defecto su evaluación más reciente.</li>
        <li>La página muestra tarjetas de marcos en una cuadrícula. Solo aparecen los marcos con preguntas asignadas. Cada tarjeta muestra la <strong>Preparación según preguntas</strong> (el porcentaje de preguntas asignadas que se cumplen), la puntuación de madurez y los recuentos de métricas.</li>
        <li>Haga clic en una tarjeta de marco para abrir el informe de cumplimiento detallado.</li>
    </ol>

    <figure class="doc-figure">
        <img src="app/docs/grc-frameworks.png" alt="Compliance Frameworks page with per-framework compliance cards" loading="lazy">
        <figcaption><strong>Módulo GRC &rarr; Marcos.</strong> Los indicadores superiores cuentan sus marcos, la preparación promedio, el total de requisitos y cuántos <em>necesitan atención</em>. Cada tarjeta muestra la dona de cumplimiento de un marco, su madurez promedio y el desglose Conforme / Parcial / No Conforme / Preguntas asignadas. Haga clic en cualquier tarjeta para abrir el informe completo de cumplimiento de ese marco. El porcentaje de la tarjeta es la preparación según preguntas: cuántas preguntas asignadas se cumplen. El informe cuenta requisitos, por eso las dos cifras difieren.</figcaption>
    </figure>

    <h3>Árbol de Requisitos del Marco</h3>
    <p>Cada marco tiene también una lista de requisitos. Para abrirla, abra el informe de cumplimiento de un marco y haga clic en <span class="btn-label">Volver al marco</span>. (Si aún no tiene evaluaciones, al hacer clic en la tarjeta de un marco también se abre esta lista). La lista muestra todos los requisitos del marco con su referencia, título, descripción y los controles asignados. Los administradores y usuarios de Cyber GRC pueden agregar y editar requisitos aquí.</p>
</div>


<div class="doc-section" id="grc-controls">
    <h2>Controles Internos</h2>
    <p>Los <strong>Controles Internos</strong> son las medidas de seguridad específicas que su organización ha implementado. Ejemplos: "Autenticación Multifactor en todos los sistemas", "Copias de seguridad diarias cifradas", "Pruebas de penetración anuales".</p>

    <h3>Cómo crear un control</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Cumplimiento</span> &rarr; <span class="menu-label">Controles Internos</span>.</li>
        <li>Haga clic en <span class="btn-label">+ Nuevo Control</span>.</li>
        <li>Complete los campos:
            <ul>
                <li><span class="field-label">Título</span>: un nombre corto (por ejemplo, "MFA para todas las cuentas de usuario")</li>
                <li><span class="field-label">Descripción</span>: qué hace este control</li>
                <li><span class="field-label">Tipo</span>: Preventivo, Detectivo, Correctivo o Directivo</li>
                <li><span class="field-label">Categoría</span>: Técnico, Administrativo o Físico</li>
                <li><span class="field-label">Estado</span>: Planificado, En curso, Implementado o No aplica</li>
                <li><span class="field-label">Responsable</span>: la persona responsable (miembros de Administrador y Cyber GRC)</li>
                <li><span class="field-label">Frecuencia</span>: con qué frecuencia se ejecuta el control (Continua, Diaria, Semanal, Mensual, Trimestral, Anual o Ad hoc)</li>
                <li><span class="field-label">Nivel de riesgo</span>: Bajo, Medio, Alto o Crítico</li>
            </ul>
        </li>
        <li>Haga clic en <span class="btn-label">Crear control</span>.</li>
        <li>Abra el control y use <span class="btn-label">Agregar asignación</span> para vincular los requisitos del marco que satisface, con cobertura total o parcial. Un control puede cubrir requisitos de varios marcos.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Beneficio Clave &mdash; Mapeo entre Marcos:</strong> Un único control como "MFA" puede satisfacer requisitos en SOC 2 (CC6.1), ISO 27001 (A.8.5), PCI DSS (8.4.2) y NIST CSF (PR.AC-7) simultáneamente. Asígnelo una vez y cubre todos los marcos.
    </div>
</div>


<div class="doc-section" id="grc-crosswalk">
    <h2>Mapeo Cruzado de Marcos</h2>
    <p>El <strong>Mapeo Cruzado de Marcos</strong> muestra cómo el cumplimiento de un marco proporciona automáticamente cobertura para otro. Por ejemplo, si cumple con SOC 2, ¿cuánto de ISO 27001 ya tiene cubierto?</p>

    <h3>Cómo usar</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Cumplimiento</span> &rarr; <span class="menu-label">Mapeo Cruzado de Marcos</span>.</li>
        <li>Seleccione un <span class="field-label">Marco de Origen</span> (el marco que ya ha completado, p. ej., "SOC 2").</li>
        <li>Seleccione un <span class="field-label">Marco de Destino</span> (el marco con el que desea comparar, p. ej., "ISO 27001").</li>
        <li>Haga clic en <span class="btn-label">Generar correlación</span>. La página muestra qué requisitos de destino están cubiertos por sus controles de origen y cuáles tienen brechas.</li>
    </ol>
</div>


<div class="doc-section" id="grc-evidence">
    <h2>Biblioteca de Evidencias</h2>
    <p>La <strong>Biblioteca de Evidencias</strong> es un repositorio centralizado para todas las evidencias de cumplimiento de su organización.</p>

    <h3>Cómo cargar evidencias</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Evidencia y Monitoreo</span> &rarr; <span class="menu-label">Biblioteca de Evidencias</span>.</li>
        <li>Haga clic en <span class="btn-label">+ Cargar Evidencia</span>.</li>
        <li>Complete <span class="field-label">Título</span>, <span class="field-label">Tipo de evidencia</span> (captura de pantalla, documento, certificado, configuración, informe, etc.), <span class="field-label">Descripción</span> y, si caduca, <span class="field-label">Válido hasta (opcional)</span>.</li>
        <li>Seleccione el archivo que desea subir o introduzca un enlace al lugar donde se guarda la evidencia.</li>
        <li>Haga clic en <span class="btn-label">Subir evidencia</span>. El archivo se cifra y se almacena de forma segura.</li>
        <li>Después puede vincular esta evidencia a controles concretos o a respuestas de evaluación.</li>
    </ol>

    <h3>Estados de las Evidencias</h3>
    <table class="doc-table">
        <tr><th>Estado</th><th>Significado</th></tr>
        <tr><td><strong>Vigente</strong></td><td>Evidencia activa y válida</td></tr>
        <tr><td><strong>Vencida</strong></td><td>Pasó su fecha de vencimiento &mdash; necesita actualizarse</td></tr>
        <tr><td><strong>Reemplazada</strong></td><td>Sustituida por evidencia más reciente</td></tr>
        <tr><td><strong>Vence pronto</strong></td><td>Válida, pero vence en un plazo de 30 días</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-policies">
    <h2>Gestión de Políticas</h2>
    <p>La página de <strong>Políticas</strong> proporciona un ciclo de vida completo de políticas &mdash; desde la redacción hasta la aprobación, publicación y revisión periódica.</p>

    <h3>Cómo crear una política</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Gestión de Políticas</span> &rarr; <span class="menu-label">Políticas</span>.</li>
        <li>Haga clic en <span class="btn-label">+ Nueva Política</span>.</li>
        <li>Complete el título, la categoría (Seguridad, Privacidad, Cumplimiento, Control de acceso, Respuesta a incidentes, Continuidad del negocio, RR. HH., TI, Operaciones u Otra) y cuántos meses pueden pasar entre revisiones.</li>
        <li>Redacte el contenido de la política. Se admite el formato Markdown. La página lo muestra con formato. El responsable recibe un correo cuando la revisión vence en 30 días o está atrasada, como máximo una vez por semana.</li>
        <li>Haga clic en <span class="btn-label">Crear política</span>. La política comienza en estado <span class="status-label">Borrador</span>.</li>
        <li>Cuando esté lista, hágala avanzar por <strong>Revisión</strong> &rarr; <strong>Aprobada</strong> &rarr; <strong>Publicada</strong>. A partir de ahí, los lectores pueden acusar recibo de ella.</li>
    </ol>

    <h3>Ciclo de Vida de la Política</h3>
    <p><span class="status-label">Borrador</span> &rarr; <span class="status-label">Revisión</span> &rarr; <span class="status-label">Aprobada</span> &rarr; <span class="status-label">Publicada</span> &rarr; (Revisión Periódica o <span class="status-label">Retirada</span>)</p><p>Los datos de una política (título, categoría, responsable, frecuencia de revisión) se pueden cambiar sin crear una versión nueva. Una frecuencia nueva mueve la próxima fecha de revisión.</p>
</div>


<div class="doc-section" id="grc-audits">
    <h2>Auditorías y Hallazgos</h2>
    <p>La página de <strong>Auditorías</strong> gestiona el ciclo de vida completo de la auditoría &mdash; desde la planificación hasta el trabajo de campo, hallazgos, medidas correctivas y cierre.</p>

    <h3>Cómo crear una auditoría</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Evaluación y Auditoría</span> &rarr; <span class="menu-label">Auditorías</span>.</li>
        <li>Haga clic en <span class="btn-label">+ Nueva Auditoría</span>.</li>
        <li>Complete el título, el tipo (Interna, Externa, Certificación, Vigilancia, Preparación), <span class="field-label">Marco</span>, <span class="field-label">Auditor principal</span>, <span class="field-label">Inicio planificado</span> y <span class="field-label">Fin planificado</span>.</li>
        <li>Haga clic en <span class="btn-label">Crear auditoría</span>. El informe de auditoría se abre con un texto de plantilla; <span class="btn-label">Redactar con IA</span> escribe un borrador si hay una plataforma de IA configurada.</li>
    </ol>

    <h3>Registro de hallazgos</h3>
    <p>Los hallazgos se guardan dentro de su auditoría; no hay una página de hallazgos aparte.</p>
    <ol class="steps">
        <li>Abra una auditoría y haga clic en <span class="btn-label">Añadir hallazgo</span>.</li>
        <li>Complete <span class="field-label">Título del hallazgo</span>, <span class="field-label">Gravedad</span> (Informativa, Baja, Media, Alta, Crítica), <span class="field-label">Tipo de hallazgo</span> (No conformidad, Observación, Oportunidad, Fortaleza) y <span class="field-label">Descripción</span>.</li>
        <li>Vincule el hallazgo a un requisito o control relacionado.</li>
        <li>En <strong>Planes de remediación</strong>, asigne la corrección a una persona con una fecha objetivo.</li>
        <li>Haga seguimiento del hallazgo hasta que quede como <strong>Cierre verificado</strong>, o regístrelo como <strong>Riesgo aceptado</strong>.</li>
    </ol>

    <h3>Estados de la Auditoría</h3>
    <table class="doc-table">
        <tr><th>Estado</th><th>Significado</th></tr>
        <tr><td><strong>Planificación</strong></td><td>Definición del alcance, objetivos y calendario</td></tr>
        <tr><td><strong>Trabajo de Campo</strong></td><td>Pruebas activas, revisión de evidencias y entrevistas</td></tr>
        <tr><td><strong>Elaboración de Informes</strong></td><td>Redacción del informe de auditoría y documentación de hallazgos</td></tr>
        <tr><td><strong>Medidas Correctivas</strong></td><td>Los hallazgos han sido informados; el equipo está resolviendo los problemas</td></tr>
        <tr><td><strong>Cerrada</strong></td><td>Todos los hallazgos resueltos y auditoría completada</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-risks">
    <h2>Registro de Riesgos</h2>
    <p>El <strong>Registro de Riesgos</strong> realiza un seguimiento de los riesgos organizacionales con puntuación de probabilidad/impacto, planes de tratamiento y vínculos a controles.</p>

    <h3>Cómo agregar un riesgo</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Evaluación y Auditoría</span> &rarr; <span class="menu-label">Registro de Riesgos</span>.</li>
        <li>Haga clic en <span class="btn-label">+ Nuevo Riesgo</span>.</li>
        <li>Complete <span class="field-label">Título del riesgo</span>, <span class="field-label">Descripción</span> y <span class="field-label">Categoría</span> (Estratégico, Operativo, Financiero, Cumplimiento, Reputacional, Tecnológico, Terceros).</li>
        <li>Establezca <span class="field-label">Probabilidad</span> (Rara, Improbable, Posible, Probable, Casi segura) e <span class="field-label">Impacto</span> (Insignificante, Menor, Moderado, Mayor, Catastrófico).</li>
        <li>El sistema calcula la <strong>Puntuación de riesgo inherente</strong> (Probabilidad &times; Impacto, en una escala de 1-25).</li>
        <li>Seleccione un <span class="field-label">Tratamiento</span>: Aceptar, Mitigar, Transferir o Evitar.</li>
        <li>Vincule los controles internos que mitigan el riesgo e introduzca la <strong>Puntuación de riesgo residual</strong> que queda. Si se deja vacía, es igual a la puntuación inherente.</li>
    </ol>
</div>


<div class="doc-section" id="grc-monitors">
    <h2>Monitores Continuos</h2>
    <p>Los <strong>Monitores Continuos</strong> son verificaciones automatizadas que comprueban sus controles de seguridad según un calendario (cada hora, diariamente, semanalmente o mensualmente).</p>

    <h3>Cómo crear un monitor</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Evidencia y Monitoreo</span> &rarr; <span class="menu-label">Monitores Continuos</span>.</li>
        <li>Haga clic en <span class="btn-label">+ Nuevo Monitor</span>.</li>
        <li>Complete el nombre del monitor, el recolector (qué se comprueba), la frecuencia de ejecución (cada hora, diaria, semanal, mensual) y la configuración del recolector en JSON. Elija también la integración de la que lee: un monitor no se puede guardar sin ella.</li>
        <li>Vincule el monitor a un control interno.</li>
        <li>Guárdelo. Un monitor habilitado se ejecuta automáticamente según su programación; puede deshabilitarlo en cualquier momento.</li>
        <li>Vea los resultados (Aprobado, Fallido, Error, Advertencia) y el historial de ejecuciones en la página de detalles del monitor. Para ejecutar una comprobación de inmediato, haga clic en <span class="btn-label">Ejecutar ahora</span> en esa página y confirme.</li>
    </ol>
</div>


<div class="doc-section" id="grc-tasks">
    <h2>Bandeja de Entrada de Tareas</h2>
    <p>La <strong>Bandeja de Entrada de Tareas</strong> muestra todas las tareas de GRC asignadas a usted en todas las evaluaciones. Las tareas se crean durante las evaluaciones para delegar trabajo como recopilación de evidencias, medidas correctivas, revisiones o documentación. Los administradores y el equipo de GRC pueden cancelar una tarea y reabrirla más tarde.</p>

    <h3>Cómo usar</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Evaluación y Auditoría</span> &rarr; <span class="menu-label">Bandeja de Entrada de Tareas</span>.</li>
        <li>Verá una lista de tareas asignadas a usted. Cada tarea muestra: título, tipo (Solicitud de Evidencia, Medida Correctiva, Revisión, Documentación, Implementación), prioridad, fecha límite y estado.</li>
        <li>Filtre la lista por estado o prioridad y use el nombre de la <span class="field-label">Evaluación</span> en cada tarea para ver a cuál pertenece.</li>
        <li>Haga clic en <span class="btn-label">Comenzar a trabajar</span> cuando empiece una tarea y en <span class="btn-label">Marcar como completada</span> cuando la termine.</li>
    </ol>
</div>


<div class="doc-section" id="grc-dashboard">
    <h2>Panel de GRC</h2>
    <p>El <strong>Panel de GRC</strong> es su centro de mando de cumplimiento &mdash; una vista general de página única de toda su postura GRC.</p>

    <h3>Qué muestra el Panel</h3>
    <ul>
        <li><strong>Resumen de cumplimiento por marco</strong> y <strong>Preparación del marco</strong>: porcentajes de cumplimiento de cada marco</li>
        <li><strong>Estado de implementación de controles</strong>: cuántos controles están implementados y cuántos planificados</li>
        <li><strong>Evidencia actual</strong> y <strong>Evidencia por vencer (30 d)</strong>: evidencia que es válida y evidencia que debe renovarse pronto</li>
        <li><strong>Hallazgos abiertos</strong> y <strong>Remediación vencida</strong>: hallazgos de auditoría pendientes de corregir</li>
        <li><strong>Políticas pendientes de revisión</strong>: políticas cuya fecha de revisión ha llegado</li>
        <li><strong>Estado del monitoreo continuo</strong>: estado de aprobado o fallo de los monitores continuos</li>
    </ul>

    <h3>Cómo acceder</h3>
    <p>Navegue a <span class="menu-label">Módulo GRC</span> &rarr; <span class="menu-label">Cumplimiento</span> &rarr; <span class="menu-label">Panel de GRC</span>.</p>
</div>


<!-- ================================================================
     TPRM MODULE
     ================================================================ -->
<div class="doc-section" id="tprm-overview">
    <h2>Módulo TPRM: ¿Qué es la Gestión de Riesgos de Terceros?</h2>
    <p>Todas las empresas dependen de proveedores externos &mdash; proveedores de nube, empresas de nómina, plataformas de marketing, consultores de TI. Cada proveedor puede tener acceso a sus datos o sistemas. <strong>TPRM</strong> le ayuda a responder: "¿Qué riesgo representa cada proveedor y están protegiendo nuestros datos?"</p>
    <ul>
        <li>Agregue y realice seguimiento de todos sus proveedores en un solo lugar</li>
        <li>Asigne un nivel de riesgo (Nivel 1 = mayor riesgo, Nivel 3 = menor)</li>
        <li>Envíe cuestionarios de seguridad (evaluaciones) a los proveedores</li>
        <li>Puntúe automáticamente a los proveedores usando servicios externos de calificación de seguridad</li>
        <li>Realice análisis cuantitativo de riesgos (FAIR) para estimar posibles pérdidas financieras</li>
        <li>Realice seguimiento del riesgo de cuarto nivel (los proveedores de sus proveedores)</li>
        <li>Descubrir aplicaciones SaaS no gestionadas (Shadow SaaS)</li>
        <li>Comprobar los proveedores frente a la ley de privacidad de California y conservar sus contratos, firmas y renovaciones (<a href="#legal-overview">La sección Legal</a>)</li>
    </ul>
</div>

<div class="doc-section" id="tprm-add-vendor">
    <h2>Agregar un Nuevo Proveedor</h2>
    <ol class="steps">
        <li>En la barra lateral izquierda, expanda <span class="menu-label">Módulo TPRM</span>, luego expanda la sección <span class="menu-label">Partes Interesadas</span>.</li>
        <li>Haga clic en <span class="menu-label">Nueva Solicitud</span>. Se abre el formulario de incorporación que creó su administrador. Si hay más de uno, elija el que corresponda.</li>
        <li>Responda las preguntas obligatorias, marcadas en el formulario. Las más importantes son:
            <ul>
                <li><strong>Nombre legal</strong> de la empresa</li>
                <li><strong>Dominio principal</strong>, sin https:// (por ejemplo, "acmecloud.com"). Las calificaciones de seguridad lo utilizan para encontrar al proveedor</li>
                <li><strong>Contacto principal</strong>: nombre, correo electrónico y teléfono</li>
                <li><strong>Datos que tratará el proveedor</strong>: el número de registros de PII, de PII sensible (SPII) y de SOX</li>
                <li>Las preguntas de <strong>Privacidad de California (CCPA)</strong>, cuando el <a href="#legal-ccpa">Módulo CCPA</a> está activado</li>
            </ul>
        </li>
        <li>Guarde el formulario. El proveedor comienza en estado <span class="status-label">Borrador</span>. Consulte <a href="#onboarding-workflow">Incorporación de Proveedores</a> para enviarlo a revisión.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Explicación de los Niveles de Proveedor:</strong><br>
        &bull; <strong>Nivel 1 - Critico</strong>: una brecha podría causar un daño económico real, o una interrupción podría perturbar gravemente el negocio. Se vuelve a puntuar cada mes.<br>
        &bull; <strong>Nivel 2 - Estandar</strong>: son posibles algunos daños económicos o sanciones, pero mucho menores. Se vuelve a puntuar cada 90 días.<br>
        &bull; <strong>Nivel 3 - Prioridad baja</strong>: pocos o ningún dato y poco o ningún riesgo económico. Se vuelve a puntuar una vez al año.
    </div>
</div>

<div class="doc-section" id="tprm-lifecycle">
    <h2>Ciclo de Vida del Proveedor</h2>
    <p>Un proveedor comienza como una solicitud y avanza por estos estados:</p>
    <p><span class="status-label">Borrador</span> &rarr; <span class="status-label">Enviada</span> &rarr; <span class="status-label">En revisión</span>, <span class="status-label">Revisión con IA</span> o <span class="status-label">Evaluación</span> &rarr; <span class="status-label">Aprobada</span> o <span class="status-label">Rechazada</span></p>
    <p>Cada estado se explica en <a href="#onboarding-workflow">Incorporación de Proveedores</a>. Un proveedor que deja de utilizar se marca como <span class="status-label">Inactivo</span>. Un proveedor aprobado se vuelve a revisar cada 365 días: abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Revisiones Anuales</span> &rarr; <span class="menu-label">Revisiones de Proveedores</span> para ver qué revisiones están vencidas o vencen pronto, y haga clic en <span class="btn-label">Completar revisión</span> en un proveedor para realizar una. Un certificado de la pestaña Documentos de un proveedor que está por vencer aparece en la lista de tareas de Cyber, y los usuarios de Cyber TPRM reciben un correo 30 días antes de que venza y otro cuando ha vencido.</p>
</div>

<div class="doc-section" id="assessment-respondent">
    <h2>Destinatario de Evaluación</h2>
    <p>Cada proveedor puede tener un <strong>Destinatario de Cuestionario</strong> designado -- un contacto específico que recibe las evaluaciones de seguridad en lugar del contacto principal del proveedor.</p>
    <h3>Configurar el destinatario</h3>
    <p>Abra la pestaña <span class="menu-label">Datos Personalizados</span> de un proveedor y desplácese hasta la sección <span class="field-label">Destinatario del Cuestionario</span>. Introduzca un nombre y una dirección de correo electrónico, luego marque <span class="field-label">Usar como destinatario predeterminado para las evaluaciones de este proveedor</span> y guarde.</p>
    <p>Cuando la casilla está marcada, todas las evaluaciones futuras enviadas a este proveedor van al correo del destinatario. El destinatario puede cambiarse en cualquier momento; las evaluaciones en curso no se ven afectadas.</p>
    <div class="callout callout-info">
        <strong>Consejo:</strong> Use esto cuando el cuestionario de seguridad deba enviarse a un contacto técnico específico (p. ej., un CISO o un responsable de TI) en lugar de la dirección de correo electrónico principal del proveedor registrada.
    </div>
</div>

<div class="doc-section" id="assessment-stakeholder-copy">
    <h2>Enviar Evaluación a Partes Interesadas</h2>
    <p>Cuando cree o reenvíe una evaluación, marque <span class="field-label">Enviar también a la parte interesada</span> para avisar a la parte interesada del proveedor. Cada parte interesada alterna aparece en <span class="field-label">Enviar también a las partes interesadas alternas:</span> con su propia casilla. No hay nada marcado de forma predeterminada. Al reenviar, el enlace se envía de nuevo por correo y se prorroga 30 días. Una evaluación completada no se puede reenviar. Para que su equipo reciba un correo cuando un proveedor envía una evaluación, un administrador lo activa en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de correo</span> &rarr; <strong>Proveedor</strong> y elige Cyber TPRM, direcciones concretas o ambas opciones. Está desactivado de forma predeterminada.</p>
    <p>Escriba una nota en <span class="field-label">Para la parte interesada</span> y esta recibirá su propia copia del correo con su nota como banner en la parte superior; el proveedor nunca la ve. El cuadro trae una nota estándar; si la borra, simplemente recibe una copia (CC). El cuestionario en sí sigue correspondiendo completarlo al proveedor.</p>
</div>

<div class="doc-section" id="tprm-assessments">
    <h2>Evaluaciones de Proveedores</h2>
    <p>Las evaluaciones de proveedores son cuestionarios de seguridad que se envían a los proveedores para evaluar su postura de seguridad. <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Evaluaciones de Proveedores</span> &rarr; <span class="menu-label">Todas las Evaluaciones</span> las muestra; <span class="menu-label">Pendientes</span> y <span class="menu-label">En Progreso</span> muestran las que siguen abiertas.</p>
    <ol class="steps">
        <li>Abra un proveedor y vaya a la pestaña <strong>Evaluaciones</strong>; después haga clic en <span class="btn-label">+ Nueva evaluación</span>. También puede empezar desde la página Evaluaciones de Proveedores.</li>
        <li>Elija el <span class="field-label">Tipo de evaluación</span> y cuánto tiempo sigue siendo válido el enlace, y compruebe el contacto del proveedor que lo recibirá.</li>
        <li>Haga clic en <span class="btn-label">Crear evaluación</span>. El proveedor recibe un correo con un enlace al cuestionario.</li>
        <li>Una vez enviada, ábrala para revisar las respuestas. En las evaluaciones con reglas de brechas, como el cuestionario CCPA, las respuestas que no cumplen el requisito se enumeran como brechas.</li>
    </ol>
</div>

<div class="doc-section" id="assessment-forms">
    <h2>Formularios de Evaluación: Descargar, Rellenar, Importar y Autorrelleno con IA</h2>
    <p>No todos los proveedores quieren responder un cuestionario en el navegador. Desde la página de una evaluación individual (<span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Evaluaciones de Proveedores</span> &rarr; abra una evaluación) puede entregar al proveedor una copia sin conexión, recuperar un archivo completado o dejar que un proveedor de IA rellene previamente las respuestas a partir de los propios certificados del proveedor. Los botones están en una fila cerca de la parte superior de la evaluación.</p>

    <h3>Descargar la evaluación como archivo rellenable</h3>
    <ul>
        <li><span class="btn-label">Descargar formulario para rellenar (PDF)</span> &mdash; un formulario PDF rellenable. Cada pregunta se convierte en un campo de formulario real, para que el proveedor pueda escribir y marcar casillas directamente en el archivo.</li>
        <li><span class="btn-label">Descargar formulario para rellenar (Excel)</span> &mdash; un libro <code>.xlsx</code> real que puede completarse en Excel, Google Sheets o LibreOffice. Las preguntas de opción única incluyen menús desplegables en celda, y las preguntas condicionales se atenúan automáticamente cuando no aplican.</li>
    </ul>
    <div class="callout callout-info">
        <strong>El PDF rellenable ahora funciona en cualquier navegador, no solo en Adobe.</strong> Las casillas de verificación llevan apariencias integradas para que se muestren y alternen en Chrome, Edge y otros visores de PDF integrados (anteriormente solo funcionaban en Adobe Acrobat/Reader). Un campo de nombre escrito etiquetado como <strong>&ldquo;SIGNATURE (TYPE FULL NAME)&rdquo;</strong> permite que cualquiera firme en cualquier visor; los campos de firma digital y de fecha de firma exclusivos de Adobe permanecen ocultos salvo en Acrobat/Reader, que sí pueden usarlos.
    </div>

    <h3>Importar una evaluación completada (PDF, Excel o CSV)</h3>
    <p>Cuando el proveedor devuelve el archivo terminado, haga clic en <span class="btn-label">Importar Evaluación Completada</span> y cárguelo. El botón no se muestra cuando la evaluación está completada o todas las preguntas tienen respuesta. La plataforma detecta el formato automáticamente &mdash; un <strong>PDF</strong>, <strong>Excel (.xlsx)</strong> o <strong>CSV</strong> completado &mdash; y fusiona las respuestas con las respuestas existentes de la evaluación.</p>
    <div class="callout callout-warning">
        <strong>La Referencia del archivo debe coincidir.</strong> Cada archivo descargado lleva una <strong>Referencia</strong> oculta (el ID de la evaluación). Si la Referencia falta o pertenece a una evaluación diferente, la importación se rechaza y no se escribe nada &mdash; por lo que las respuestas nunca pueden acabar en la evaluación equivocada.
    </div>

    <h3>¿Tiene un certificado en su lugar?</h3>
    <p>A un proveedor que completa una evaluación se le puede ofrecer un atajo: si posee una certificación relevante, puede cargarla en lugar de responder cada pregunta. El mensaje <strong>&ldquo;¿Tiene un Certificado?&rdquo;</strong> ahora muestra las <strong>Instrucciones de Carga de Certificado</strong> que haya escrito el autor de la plantilla, por lo que ya no se limita a ISO 27001 &mdash; una plantilla puede invitar a un SOC 2 Tipo 2, ISO 27001 o cualquier otro certificado. (Los autores de plantillas establecen este texto en el Constructor de Plantillas; consulte <a href="#admin-templates">Constructor de Plantillas de Evaluación</a>.)</p>

    <h3>Autorrelleno con IA a partir de Certificaciones</h3>
    <p>Si su administrador ha configurado un <a href="#admin-ai">proveedor de IA</a>, un revisor autorizado puede dejar que la IA lea los documentos de certificación cargados por el proveedor y rellene previamente el cuestionario. Haga clic en <span class="btn-label">&#9889; Autorrellenar a partir de Certificaciones</span> en la página de evaluación.</p>
    <figure class="doc-figure">
        <img src="app/docs/assessment-ai-autofill.png" alt="The Auto-Fill from Certifications button on a vendor assessment" loading="lazy">
        <figcaption><strong>Autorrellenar a partir de Certificaciones.</strong> Con un proveedor de IA configurado, el botón aparece junto a <strong>Descargar formulario para rellenar (PDF)</strong>, <strong>Descargar formulario para rellenar (Excel)</strong> e <strong>Importar Evaluación Completada</strong>. Lee los documentos de certificación actuales del proveedor y rellena las preguntas que esos documentos responden.</figcaption>
    </figure>
    <p>Cuando hace clic, se le recuerda: <em>&ldquo;Esto analizará los documentos de certificación del proveedor y rellenará previamente las preguntas sin responder. Las respuestas existentes no se modificarán.&rdquo;</em> La IA luego revisa los certificados del proveedor e informa, por ejemplo, <em>&ldquo;Se rellenaron 12 de las 30 preguntas que corresponden.&rdquo;</em> Algunas cosas que conviene saber:</p>
    <ul>
        <li><strong>Solo se usan certificados actuales.</strong> Lee los documentos cargados por el proveedor cuyo tipo es <em>Certificación</em> y que están <strong>activos y no vencidos</strong> (documentos PDF, CSV, Excel y HTML; los más recientes). Un certificado vencido o reemplazado se ignora.</li>
        <li><strong>Un cuestionario CCPA también puede leer la política publicada.</strong> Introduzca la <em>URL de la política CCPA</em> junto al botón, o adjunte una página guardada desde su navegador como HTML, un PDF o un archivo CSV. Primero se comprueba si cada archivo tiene virus. Tanto Cyber TPRM como Legal pueden hacerlo; cuando Legal ejecuta el autocompletado, solo se leen la página y los archivos adjuntos, no los certificados del proveedor. Si el sitio web rechaza la visita de este servidor y su proveedor de IA es Anthropic, se recurre al lector de páginas del propio proveedor. Las respuestas que la política solo da a entender se enumeran para que las compruebe.</li>
        <li><strong>Solo rellena espacios en blanco.</strong> Las preguntas que ya ha respondido se dejan intactas, y nunca sobrescribe una respuesta existente.</li>
        <li><strong>Responde únicamente a partir de lo que los documentos realmente dicen.</strong> La IA tiene instrucciones de no adivinar; cualquier cosa que no pueda respaldar con confianza a partir de los documentos se deja sin responder para que una persona la complete.</li>
        <li><strong>Usted mantiene el control.</strong> Las respuestas rellenadas se guardan y la página se recarga mostrándolas, para que pueda revisar y cambiar cualquier respuesta antes de que se envíe la evaluación.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Quién puede usarlo y cuándo aparece.</strong> El botón se muestra a usuarios <strong>Administradores</strong> y <strong>Cyber TPRM</strong> cuando hay un proveedor de IA habilitado y el proveedor tiene al menos un documento de certificación actual en archivo. En un cuestionario que pide la dirección de la página de la política del proveedor, como el de la CCPA, la IA también puede leer esa página, por lo que no se necesita ningún certificado, y los usuarios de <strong>Legal</strong> también tienen el botón. Se oculta en evaluaciones completadas.
    </div>
</div>

<div class="doc-section" id="tprm-action-plan">
    <h2>Plan de Acción del Proveedor</h2>
    <p>La pestaña <strong>Plan de Acción</strong> en la página de un proveedor permite al equipo de ciberseguridad programar trabajo de seguimiento para ese proveedor &mdash; contactar al proveedor, enviar otra evaluación, forzar una revisión anual &mdash; con una fecha de vencimiento, responsables y un conjunto continuo de notas de estado. Un trabajo diario dispara cada acción cuando llega su fecha y la convierte en una tarea pendiente con seguimiento.</p>
    <p>Abra un proveedor desde <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Partes Interesadas</span> &rarr; <span class="menu-label">Incorporación de Proveedores</span> y haga clic en la pestaña <strong>Plan de accion</strong>. La pestaña está disponible para los usuarios <strong>Administradores</strong> y <strong>Cyber TPRM</strong>.</p>

    <h3>Programar una acción</h3>
    <ol class="steps">
        <li>En la pestaña <strong>Plan de Acción</strong>, haga clic en <span class="btn-label">+ Crear Acción</span>.</li>
        <li>Elija la <span class="field-label">Acción</span>: <strong>Contactar Proveedor</strong>, <strong>Contactar Parte Interesada</strong>, <strong>Enviar Evaluación</strong> o <strong>Forzar Revisión Anual</strong>. (Si elige <strong>Enviar Evaluación</strong>, aparece un selector de <span class="field-label">Evaluación de Proveedor</span> para que pueda elegir qué plantilla enviar.)</li>
        <li>Establezca la <span class="field-label">Fecha de Vencimiento</span> &mdash; el día en que debe dispararse la acción.</li>
        <li>En <span class="field-label">Asignar a (Cyber TPRM)</span>, marque uno o más responsables de Cyber TPRM. (Si no hay ninguno, la acción recae en la parte interesada del proveedor.)</li>
        <li>Opcionalmente marque <span class="field-label">Enviar correo electrónico a las personas asignadas cuando se dispare esta acción</span>, y use <span class="field-label">Direcciones de correo electrónico de notificación</span> para enviar a direcciones específicas en su lugar &mdash; separadas por comas. Déjelo en blanco para usar los correos electrónicos de cuenta de los propios asignados.</li>
        <li>Escriba una <span class="field-label">Descripción</span> (se traslada a la tarea pendiente que se crea), luego haga clic en <span class="btn-label">Crear Acción</span>.</li>
    </ol>

    <h3>Qué sucede cuando se dispara una acción</h3>
    <p>Cada acción se dispara una vez, en su fecha de vencimiento o después. El disparo crea una <strong>Tarea Pendiente de Ciberseguridad</strong> vinculada que enlaza directamente de vuelta a esta pestaña Plan de Acción, ejecuta la acción (para <strong>Enviar Evaluación</strong> envía por correo electrónico el cuestionario al proveedor; para <strong>Forzar Revisión Anual</strong> marca la revisión anual como vencida) y &mdash; si lo habilitó &mdash; envía correos electrónicos a los responsables o a las direcciones que indicó.</p>

    <h3>Estados de las acciones</h3>
    <p>Una acción avanza por estos estados:</p>
    <p><span class="status-label">Pendiente</span> &rarr; <span class="status-label">En Progreso</span> (establecido automáticamente cuando se dispara) &rarr; <span class="status-label">Completada</span>, o <span class="status-label">Problema</span> si algo salió mal al dispararse, o <span class="status-label">Cancelada</span> si la cancela antes de que se dispare. Puede cambiar el estado usted mismo en cualquier momento; el trabajo diario nunca sobrescribe un estado que usted haya establecido.</p>

    <h3>Notas de estado</h3>
    <p>Abra una acción para agregar <strong>Notas de Estado</strong> con fecha a medida que avanza el trabajo. Escriba una nota y haga clic en <span class="btn-label">Agregar Nota</span>. Puede editar o eliminar sus propias notas; los administradores pueden editar o eliminar las de cualquiera. Cada creación, edición y eliminación queda registrada en la auditoría.</p>

    <div class="callout callout-info">
        <strong>El trabajo &ldquo;Vendor Remediation Schedule&rdquo;.</strong> El trabajo diario que dispara las acciones vencidas se llama <strong>Vendor Remediation Schedule</strong> y se ejecuta todos los días a las <strong>7:00 AM</strong> por defecto. Los administradores pueden habilitarlo, deshabilitarlo o reprogramarlo en la página <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Programador</span>. Si ha estado apagado, se pone al día la próxima vez que se ejecuta, disparando todo lo que venció mientras tanto.
    </div>
</div>

<div class="doc-section" id="alternate-stakeholders">
    <h2>Partes Interesadas Alternativas</h2>
    <p>Una <strong>parte interesada alterna</strong> respalda a la parte interesada de un proveedor, por ejemplo durante las vacaciones.</p>

    <h3>Qué puede hacer una alterna</h3>
    <p>En los proveedores a los que está vinculada, una alterna puede hacer lo mismo que la parte interesada: ver y editar el proveedor, trabajar en evaluaciones, notas y casos, y completar la revisión anual. Recibe los mismos recordatorios. Una alterna <strong>no puede</strong>:</p>
    <ul>
        <li>Reasignar el proveedor a otra parte interesada</li>
        <li>Traspasar el proveedor en la revisión anual</li>
        <li>Añadir o quitar alternas</li>
        <li>Abrir los archivos de la pestaña Documentos del proveedor</li>
    </ul>

    <h3>Asignar una alterna</h3>
    <ol class="steps">
        <li>Abra la página del proveedor y haga clic en <span class="btn-label">Alternas</span>.</li>
        <li>En la ventana <strong>Partes interesadas alternas</strong>, busque al usuario por nombre o correo electrónico.</li>
        <li>Haga clic en <span class="btn-label">Agregar alterna</span>. Un proveedor puede tener más de una, y se quitan en la misma ventana.</li>
    </ol>

    <h3>Copias de la evaluación para las alternas</h3>
    <p>Las alternas pueden recibir una copia del correo de la evaluación, con una casilla por persona. Consulte <a href="#assessment-stakeholder-copy">Enviar la evaluación a la parte interesada</a>.</p>
</div>

<div class="doc-section" id="tprm-srs">
    <h2>Puntuación SRS (calificaciones de seguridad)</h2>
    <p>La Puntuación SRS asigna a cada proveedor una puntuación de seguridad externa y automática basada en la configuración DNS, SSL/TLS, la seguridad del correo (SPF, DKIM, DMARC), los puertos abiertos y otros indicadores técnicos. Vaya a <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Módulos</span> &rarr; <span class="menu-label">Puntuación SRS</span> para ver la puntuación de cada proveedor, buscar una CVE o volver a puntuar un proveedor.</p><p>Cuando se desactiva una fuente de calificación como UpGuard, la puntuación que dejó se elimina de un proveedor la próxima vez que se puntúe. Las puntuaciones anteriores se conservan para el informe de cumplimiento.</p><p><strong>Cuánto se comprobó.</strong> El análisis externo muestra qué parte de sus comprobaciones se pudo realizar. Una nota requiere al menos el 80 %, según los pesos definidos en <span class="menu-label">Admin</span>. Con menos, el proveedor muestra <em>Pruebas insuficientes</em>: sin nota, sin luz verde, y nada pasa a la puntuación combinada ni a un análisis FAIR. Ocurre cuando un dominio solo responde por el correo. La luz nunca es verde mientras haya una vulnerabilidad crítica abierta; revísela o exímala si no corresponde. Si un proveedor tiene varios dominios, el principal debe alcanzar el 80 %; la tarjeta muestra la parte de cada uno. Un administrador puede marcar otros dominios como críticos para el negocio en la página de puntuación: hasta que se compruebe lo suficiente de ese dominio, la luz no es verde. Las comprobaciones de correo solo cuentan para un dominio que recibe correo (tiene un registro MX): allí, la falta de un registro SPF o DMARC baja la puntuación. En cualquier otro dominio, el área de correo no se aplica y se omite.</p>
    <p>Un administrador elige de dónde provienen las puntuaciones en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SRS</span>. Solo una fuente de calificación está activa a la vez: <strong>UpGuard</strong> (la predeterminada), <strong>Bitsight</strong>, <strong>SecurityScorecard</strong> o <strong>Black Kite</strong>, cada una con su propia pestaña y la cuenta que usted tenga en esa empresa. <strong>Shodan</strong> puede usarse junto a ella. Los proveedores se vuelven a puntuar según una programación que depende de su nivel. Cada fuente tiene su propia escala: al cambiar a otra, se quitan las puntuaciones actuales y la nueva fuente vuelve a puntuar a cada proveedor; el historial con fechas conserva las anteriores.</p>
</div>

<div class="doc-section" id="tprm-fair">
    <h2>Análisis FAIR</h2>
    <p><strong>FAIR</strong> (Factor Analysis of Information Risk) es un modelo cuantitativo de riesgos que estima la pérdida financiera probable a raíz de un incidente de seguridad con un proveedor.</p>
    <p>Navegue a <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Módulos</span> &rarr; <span class="menu-label">Análisis FAIR</span> para crear y ver análisis.</p><p>El panel muestra la pérdida anual esperada de sus proveedores activos (aprobados), en una línea aparte la de los proveedores aún en evaluación, cómo se reparte cada grupo entre los niveles de riesgo y el último análisis de cada uno. Una nota de control solo cuenta cuando dice claramente que un control existe o falta; la página de resultados enumera las notas que contaron. Si el impacto en el negocio queda vacío, una interrupción cuenta como $0. Un proveedor que no guarda registros, no comparte datos y tiene un impacto inferior a $10,000 se limita a $1,000 al año. Un resultado antiguo limitado a $1,000 aunque el proveedor guarde registros lo indica: ábralo y envíelo de nuevo. La cifra es una estimación puntual, no una simulación. El límite del seguro del proveedor se muestra para comparar y no cambia la pérdida; la cobertura sugerida es un incidente grave o 3 veces la pérdida anual, lo que sea mayor, redondeado al alza a un límite de póliza habitual. Un contrato puede exigir otro importe. Si el panel enumera análisis para volver a enviar, su cifra se guardó con una regla anterior. Para enviar se necesitan los tres recuentos de registros; escriba 0 solo si el proveedor no guarda ninguno. Un certificado ISO 27001 reduce la cifra solo hasta su fecha de vencimiento; uno sin fecha no cuenta hasta que se añada la fecha. Las respuestas provienen de todos los cuestionarios completados del proveedor, primero el más reciente. Se conserva cada vez que se guarda: la página de resultados enumera las versiones con sus cifras. El <strong>análisis asistido</strong>, si un administrador lo ha activado, permite que la IA explique las cifras calculadas y enumere lo que conviene comprobar. Nunca establece ni cambia una cifra. Los administradores, Cyber TPRM y Legal ven el total de toda la empresa y los análisis de todos sobre proveedores registrados; los demás ven los suyos. Solo el autor edita un análisis. Para usar una nota distinta de la que dan las puntuaciones del proveedor, indique un motivo; se guarda con su nombre y aparece en la página de resultados.</p><p>El formulario pregunta si sus datos se comparten con el proveedor. El límite anual de $1,000 para un proveedor sin sus datos solo se aplica tras un No claro. La calificación externa cuenta una sola vez, dentro de la puntuación de seguridad.</p><p>El cálculo pregunta en lugar de suponer. Sin registros y sin <span class="field-label">Business Impact</span> se le pide uno (0 es una respuesta válida). Solo un <em>No</em> claro a la pregunta sobre el intercambio de datos cuenta como no. Cuando una nota nombra un control y también una excepción ("MFA enforced; no MFA for payroll"), el control no reduce nada y la página del resultado muestra ambas partes para que lo aclare. Un certificado ISO 27001 cuenta desde su primer día hasta el último, salvo que su documento indique que no cubre el servicio que usa. La página del resultado muestra también la pérdida anual antes de las reglas propias de su organización, como la del nivel del proveedor, y la lista de versiones guardadas muestra cuánto cambió la cifra cada vez.</p><p><strong>Confirmar un certificado.</strong> Un certificado ISO 27001 reduce una cifra solo después de que Cyber TPRM o un administrador lo haya abierto y confirmado en la pestaña Documentos del proveedor. Si más tarde cambian sus fechas o su archivo, hay que confirmarlo de nuevo. Indica que existe un certificado, no cómo funciona cada control. Si la puntuación de seguridad queda en blanco, se usa la nota de las puntuaciones del propio proveedor; si no tiene ninguna, se le pide una. Un escenario de pérdida calculado para una fecha pasada usa las respuestas tal como eran en esa fecha o indica que ya no se conocen. Una calificación de una fuente desactivada no cuenta hoy. Cyber TPRM y los administradores también pueden marcar la casilla del formulario; para los demás solo cuenta con un certificado confirmado.</p>
    <p><strong>Los escenarios de pérdida</strong> son otra forma de ver el riesgo, aparte del análisis anterior, cuyas cifras no cambian. Están desactivados hasta que un administrador los active en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Valores predeterminados de FAIR</span>. Después, los administradores, Cyber TPRM y Legal encuentran <span class="menu-label">Escenarios de pérdida</span> en <span class="menu-label">Módulos</span>.</p><p>Un escenario indica un servicio, una cosa que podría ocurrir, con qué frecuencia ocurre y cuánto cuesta cada evento. No hay ninguna tasa incorporada: usted introduce una y dice de dónde sale. La página calcula muchos años simulados y muestra el promedio, la probabilidad de alguna pérdida y lo que cuestan los años malos. Cada cambio es una versión nueva. Los administradores y Cyber TPRM aprueban una versión con un motivo; hasta entonces aparece como prueba.</p><p>Si la tasa depende de lo buenos que sean los controles del proveedor, la página de pruebas muestra lo que dicen los cuestionarios, los certificados, las calificaciones y sus propias comprobaciones, qué cuenta y por qué no cuenta el resto. Los hallazgos que se contradicen no cuentan a favor hasta que alguien decida.</p><p>Elija varios escenarios para verlos juntos: una interrupción que alcanza a varios proveedores cuenta entonces una sola vez. Sus propios seguros y contratos se pueden descontar del resultado. El seguro del proveedor nunca se cuenta, porque paga al proveedor.</p>
    <p>Los <strong>borradores</strong> no aparecen en el panel FAIR; búsquelos en Informes con el filtro de borradores. Un borrador que nunca se completó se elimina tras 5 días sin cambios (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>, FAIR Draft Cleanup). Un análisis que ya se completó antes se conserva.</p>
    <p><strong>Un análisis por proveedor.</strong> Si inicia un análisis para un proveedor que ya tiene uno, se abre ese, y una importación o un cuestionario completado lo actualiza. Pueden cambiarlo su autor, los administradores y Cyber TPRM; Legal solo puede cambiar los suyos. Cada resultado enviado queda en el historial de la página de resultados, con quién lo guardó. Un borrador de cambios no toca el resultado completado, que sigue en uso hasta que se envíe el borrador. Los proveedores que aún tienen varios análisis aparecen para los administradores en el panel FAIR; ellos eligen cuál conservar y los demás pasan a su historial.</p>
</div>

<div class="doc-section" id="tprm-fourth-party">
    <h2>Riesgo de Cuarto Nivel</h2>
    <p>Realice seguimiento de los proveedores de los que <em>sus proveedores</em> dependen. Si su proveedor de nube utiliza un subcontratista para el almacenamiento de datos, eso es un riesgo de cuarto nivel. Desde la barra lateral puede abrir <span class="menu-label">Riesgo de Cuarto Nivel</span> (concentración tecnológica), <span class="menu-label">Búsqueda de CVE</span> y <span class="menu-label">Subprocesadores</span>. Está disponible para administradores y usuarios de Cyber TPRM; los auditores pueden ver pero no actuar.</p>

    <h3>Eximir una CVE para un proveedor</h3>
    <p>Si una CVE no afecta a un proveedor, abra <span class="menu-label">Búsqueda de CVE</span>, localícela y haga clic en el icono de exención de la columna de estado. Indique un motivo y confirme. La CVE deja de contar en la puntuación de ese proveedor y no aparece en sus páginas ni informes. El hallazgo se conserva: haga clic en la X junto a la etiqueta de exención para quitarla y la CVE volverá a contar. Ambas acciones quedan en el registro de auditoría con el usuario, el proveedor, la CVE y el motivo.</p>

    <h3>Concentración de subprocesadores</h3>
    <p>Abra <span class="menu-label">Subprocesadores</span> para ver la vista de <strong>Concentración de Subprocesadores</strong>: cada subprocesador que sus proveedores han declarado, y cuántos de sus proveedores usan cada uno. Un subprocesador compartido por varios proveedores se resalta &mdash; esa dependencia compartida es un riesgo de concentración en la cadena de suministro. (Los subprocesadores se agregan a un proveedor desde la página de detalles de ese proveedor.)</p>
    <p>Para agregar varios a la vez, abra la pestaña de subprocesadores del proveedor y haga clic en <span class="btn-label">Importar CSV</span>. El cuadro ofrece una plantilla CSV con las columnas Subprocessor name, Domain y Description. Un subprocesador cuyo dominio ya se conoce se vincula al proveedor en lugar de agregarse de nuevo, y el resultado muestra cada fila.</p>

    <h3>Encontrar cuartas partes en el DNS público</h3>
    <p>Los registros DNS públicos de un proveedor muestran muchos de los servicios que usa, como correo, mesa de ayuda o inicio de sesión único. Un administrador activa la tarea <strong>Fourth Party Discovery</strong> en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>. Comprueba cada proveedor una vez por semana y solo envía consultas DNS; no se contacta a los proveedores. Después, <span class="menu-label">Subprocesadores</span> &rarr; <span class="menu-label">Vistos en DNS</span> muestra los servicios con los registros que los respaldan. Haga clic en <span class="btn-label">Agregar a subprocesadores</span> o <span class="btn-label">Descartar</span>; una empresa ya registrada se reutiliza y no se agrega dos veces. Un hallazgo es un indicio, no una prueba, y no cambia ninguna puntuación.</p>
    <p>La lista <span class="menu-label">Tareas de Ciberseguridad</span> avisa cuando hay algo que revisar: un elemento para todo lo que la primera ronda encontró en los proveedores de nivel 1 y, después, uno por cada proveedor de nivel 1 que empiece a usar un servicio nuevo. El elemento desaparece cuando todos los hallazgos se agregan o descartan. El número junto a <span class="menu-label">Subprocesadores</span> cuenta los proveedores de todos los niveles que aún esperan. Los hallazgos sin decidir también aparecen en la pestaña <span class="menu-label">Subprocesadores</span> del proveedor.</p>

    <h3>Enviar una evaluación a todos los que usan un subprocesador</h3>
    <p>Cuando un subprocesador concentra el riesgo, puede encuestar en una sola acción a los proveedores que dependen de él:</p>
    <ol class="steps">
        <li>En la lista de Subprocesadores, haga clic en <span class="btn-label">Enviar Evaluación</span> en la fila de ese subprocesador.</li>
        <li>En el selector de proveedores, elija cuáles de los proveedores que usan ese subprocesador deben recibir la evaluación (o <span class="field-label">Seleccionar Todos los Visibles</span>), luego continúe.</li>
        <li>Elija una <span class="field-label">Plantilla de Evaluación</span> y una ventana de <span class="field-label">Vence En</span> (14, 30, 60 o 90 días), luego haga clic en <span class="btn-label">Asignar Evaluación</span>.</li>
    </ol>
    <p>A cada proveedor seleccionado se le envía por correo electrónico el cuestionario (una solicitud de información), y se realiza un seguimiento de un recordatorio para que los seguimientos se envíen automáticamente. Los proveedores sin correo electrónico en archivo se omiten, y cualquier envío que falle es reintentado por el trabajo de recordatorio. El mismo flujo de <strong>Asignar Evaluación</strong> está disponible desde las vistas de concentración tecnológica y de CVE.</p>
</div>

<div class="doc-section" id="tprm-shadow-saas">
    <h2>Descubrimiento de Shadow SaaS</h2>
    <p>Descubra las aplicaciones SaaS que se usan en su organización y que quizá no se hayan aprobado ni evaluado formalmente. Vaya a <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Módulos</span> &rarr; <span class="menu-label">Shadow SaaS</span>. La lista puede rellenarse automáticamente con la integración de <a href="#shadow-saas-grip">Grip</a> o de <a href="#shadow-saas-hero">Hero</a>, y las aplicaciones no autorizadas pueden bloquearse en <a href="#zscaler">Zscaler</a>.</p>
    <p>Con Grip conectado, Shadow SaaS se convierte en un grupo con estas páginas: <span class="menu-label">Aplicaciones</span>, <span class="menu-label">Nuevas</span>, <span class="menu-label">Seguridad de IA</span>, <span class="menu-label">Postura</span>, <span class="menu-label">Detección y respuesta a amenazas de identidad</span> y <span class="menu-label">Solicitudes</span>.</p>
</div>

<div class="doc-section" id="shadow-saas-requests">
    <h2>Método de Solicitudes Shadow SaaS</h2>
    <p>Cuando encuentre una aplicación que nadie aprobó, puede preguntar a las personas que la usan para qué la usan. El <span class="field-label">Método de solicitud de Shadow SaaS</span> decide cómo: a través de <strong>Grip</strong> o con los propios correos de solicitud de <strong>FairTPRM</strong> que se describen aquí.</p>
    <h3>Configuración (administradores)</h3>
    <ol class="steps">
        <li>En <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, establezca <span class="field-label">Método de solicitud de Shadow SaaS</span> en <strong>FairTPRM</strong> y haga clic en <span class="btn-label">Guardar método de solicitud</span>.</li>
        <li>En <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de correo electrónico</span>, abra la pestaña <strong>Shadow SaaS</strong>. Indique a quién se avisa cuando se devuelve un formulario, cuántos días es válido un enlace y las opciones que ofrece el correo (hasta 4 botones). De forma predeterminada son Uso personal y Uso empresarial. Cada botón abre un formulario del Creador de plantillas.</li>
    </ol>
    <h3>Envío de una solicitud</h3>
    <ol class="steps">
        <li>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Módulos</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Solicitudes</span> y haga clic en <span class="btn-label">Nueva Solicitud</span>.</li>
        <li>Elija la aplicación, introduzca las direcciones de correo de las personas que la usan y añada una nota si lo desea. Haga clic en <span class="btn-label">Enviar solicitud</span>.</li>
        <li>Cada persona recibe su propio enlace con caducidad e indica cómo usa la aplicación. Un formulario de solicitud de usuario termina con una declaración firmada; un formulario de incorporación inicia la incorporación de proveedores para la aplicación.</li>
    </ol>
    <h3>Decisión</h3>
    <p>Filtre la lista por <span class="field-label">Pendientes de revisión</span>, <span class="field-label">Esperando al usuario</span>, <span class="field-label">Aprobada</span>, <span class="field-label">Denegadas</span> o <span class="field-label">Cerrados</span>, y abra una solicitud para decidir:</p>
    <ul>
        <li><span class="btn-label">Aprobar</span> o <span class="btn-label">Aprobar e incorporar</span>, que además crea un proveedor en borrador a partir de la aplicación.</li>
        <li><span class="btn-label">Denegar</span>. Una decisión puede revertirse más adelante, indicando un motivo.</li>
        <li><span class="btn-label">Cancelar</span> una solicitud que nadie respondió; su enlace deja de funcionar. Los administradores también pueden eliminar una solicitud.</li>
    </ul>
</div>

<div class="doc-section" id="shadow-saas-privacy-alerts">
    <h2>Alertas de Privacidad Shadow SaaS</h2>
    <p>Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de correo electrónico</span> y abra la pestaña <strong>Shadow SaaS</strong> para configurar las alertas de aumento del riesgo de privacidad.</p>
    <p>Cuando está habilitado, se envía una notificación por correo electrónico a una lista de destinatarios cada vez que la clasificación de riesgo de privacidad evaluada por IA de una aplicación sube. Puede elegir:</p>
    <ul>
        <li><strong>Cualquier subida</strong> -- alertar cuando la clasificación aumente (p. ej., de Bajo a Medio, o de Medio a Alto).</li>
        <li><strong>Solo a Alto</strong> -- alertar únicamente cuando la clasificación llegue a Alto.</li>
    </ul>
    <p>Los destinatarios se introducen como una lista separada por comas de direcciones de correo electrónico. Esto es útil para los equipos de seguridad que quieren notificacion proactiva cuando el riesgo de privacidad de una aplicación Shadow SaaS empeora.</p>
</div>



<!-- ================================================================
     VENDOR ONBOARDING & PROCUREMENT
     ================================================================ -->
<div class="doc-section" id="onboarding-workflow">
    <h2>Incorporación de Proveedores y Compras</h2>
    <p>Una <strong>solicitud de incorporación de proveedor</strong> es la forma en que un nuevo proveedor entra en la plataforma. Avanza a través de una serie de <strong>estados</strong> desde el primer borrador hasta la decisión final. Antes de que el equipo de ciberseguridad revise a un proveedor, este debe ser <strong>incorporado a través de su proceso de compras</strong> y tener un <strong>ID de Proveedor (VID)</strong> válido. Esta sección explica por qué y cómo funciona exactamente.</p>

    <h3>El proceso de incorporación (estados)</h3>
    <table class="doc-table">
        <tr><th>Estado</th><th>Qué significa</th></tr>
        <tr><td><span class="status-label">Borrador</span></td><td>La solicitud está siendo completada. Aún no ha sido enviada para revisión.</td></tr>
        <tr><td><span class="status-label">Enviada</span></td><td>La solicitud superó las verificaciones de envío y ha sido enviada al equipo de ciberseguridad.</td></tr>
        <tr><td><span class="status-label">En Revisión</span></td><td>El equipo de ciberseguridad está revisando al proveedor.</td></tr>
        <tr><td><span class="status-label">Revisión de IA</span></td><td>Los servicios del proveedor usan IA y se encuentra en la etapa de revisión de IA dedicada (consulte <a href="#ai-review">Revisión de IA</a>).</td></tr>
        <tr><td><span class="status-label">Evaluación</span></td><td>El proveedor está siendo probado o evaluado.</td></tr>
        <tr><td><span class="status-label">Aprobado</span></td><td>El proveedor ha sido aprobado e incorporado.</td></tr>
        <tr><td><span class="status-label">Rechazado</span></td><td>El proveedor no fue aprobado.</td></tr>
        <tr><td><span class="status-label">Inactivo</span></td><td>El proveedor ya no está activo.</td></tr>
    </table>

    <h3>Cómo encontrar sus solicitudes de proveedor</h3>
    <p>Vaya a <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Partes Interesadas</span> &rarr; <span class="menu-label">Incorporación de Proveedores</span>. Verá una lista de proveedores con búsqueda, con su estado y acciones rápidas. Las columnas y las acciones dependen de su rol: por ejemplo, Compras no ve ninguna columna de nivel ni de puntuación de seguridad y solo dispone de Ver. Use los filtros en la parte superior (por ejemplo <strong>Todos</strong>, <strong>Aprobados</strong>, <strong>Revisión</strong>) para reducir la lista. Use <span class="btn-label">+ Nueva Solicitud</span> para iniciar un nuevo proveedor.</p>
    <figure class="doc-figure">
        <img src="app/docs/vendor-onboarding-list.png" alt="Vendor Onboarding Requests list" loading="lazy">
        <figcaption><strong>Lista de Incorporación de Proveedores.</strong> Búsqueda, filtros y acciones por proveedor. El filtro <strong>Revisión</strong> es una vista única que combina proveedores <em>En Revisión</em> y en <em>Revisión de IA</em>.</figcaption>
    </figure>

    <h3 id="procurement-onboarding">Las dos cosas que todo proveedor necesita antes de la revisión</h3>
    <p>Abra un proveedor y observe la tarjeta de <strong>Información del Proveedor</strong>. Dos campos controlan si el proveedor puede enviarse a revisión de ciberseguridad:</p>
    <ul>
        <li><strong>Incorporación de Compras</strong> &mdash; un campo Sí/No que responde a la pregunta <em>"¿Ha completado este proveedor la Incorporación de Compras?"</em> Debe estar configurado en <strong>Sí</strong>.</li>
        <li><strong>ID de Proveedor (VID)</strong> &mdash; el identificador de 4&ndash;8 dígitos asignado al proveedor por su sistema de compras. Debe ser un número válido de 4&ndash;8 dígitos.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/vendor-info-card.png" alt="Vendor Information card showing Procurement Onboarding and Vendor ID fields" loading="lazy">
        <figcaption><strong>Tarjeta de información del proveedor.</strong> El <strong>ID de proveedor (VID)</strong> y el campo de incorporación de compras deben estar completados antes de que se pueda enviar el proveedor. <em>Nota:</em> una plantilla de una versión anterior puede seguir llamando a este campo <strong>"VSU Onboarded"</strong>; es el mismo campo.</figcaption>
    </figure>

    <h3>Envío de un proveedor para revisión</h3>
    <ol class="steps">
        <li>Abra el proveedor desde la lista de <span class="menu-label">Incorporación de Proveedores</span> (la solicitud debe estar en estado <strong>Borrador</strong>).</li>
        <li>En la tarjeta de <strong>Información del Proveedor</strong>, establezca <span class="field-label">Incorporación de Compras</span> en <strong>Sí</strong> e ingrese un <span class="field-label">ID de Proveedor (VID)</span> válido (4&ndash;8 dígitos). Guarde sus cambios. Los usuarios de Compras pueden establecer ambos campos.</li>
        <li>Haga clic en <span class="btn-label">Enviar para Revisión</span>. Se le pedirá que confirme: <em>"¿Enviar este proveedor para revisión? El proveedor debe tener un VID válido y estar incorporado en VSU."</em> Esto se aplica al botón de la página del proveedor. Una solicitud enviada con el formulario de incorporación no necesita ninguno de los dos, porque un proveedor nuevo suele revisarse antes de que compras pueda crear su ID de proveedor.</li>
        <li>Si ambas verificaciones pasan, el estado cambia a <strong>Enviado</strong>; el proveedor aparece como enviado para el equipo de ciberseguridad. No se envía ningún correo.</li>
    </ol>
    <div class="callout callout-danger">
        <strong>Si el envío está bloqueado,</strong> verá uno de estos mensajes:
        <ul style="margin:8px 0 0;">
            <li>"Cannot submit: Vendor must be onboarded at VSU before submission. Please complete the onboarding assessment with VSU details." &rarr; establezca <strong>Incorporación de Compras</strong> en <strong>Sí</strong>.</li>
            <li>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits). Please complete the onboarding assessment with the VSU Vendor ID." &rarr; ingrese un <strong>ID de Proveedor</strong> válido de 4&ndash;8 dígitos.</li>
        </ul>
        Consulte <a href="#troubleshooting">Solución de Problemas</a> para saber por qué existe esta regla.
    </div>
</div>

<div class="doc-section" id="custom-onboarding">
    <h2>Campos de Incorporación Personalizados y la Pestaña de Datos Personalizados</h2>
    <p>Los campos estándar de proveedor (nombre, dominio, nivel, VAT, etc.) cubren la mayoría de las necesidades, pero cada organización hace seguimiento de algo adicional. Una plantilla de incorporación puede definir <strong>Campos personalizados</strong> que no tienen una columna de proveedor estándar. Sus valores se recogen para cada proveedor y se muestran en la pestaña <strong>Datos personalizados</strong> del proveedor.</p>

    <h3>Dónde viven los valores personalizados: la pestaña Datos Personalizados</h3>
    <p>Abra un proveedor desde <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Partes Interesadas</span> &rarr; <span class="menu-label">Incorporación de Proveedores</span>. Junto a las demás pestañas del proveedor hay una pestaña <strong>Datos personalizados</strong>. Siempre contiene el Encargado del cuestionario y, cuando la plantilla de incorporación define campos personalizados, muestra también los valores de esos campos del proveedor, con el número de valores registrados. Haga sus cambios y haga clic en el botón de guardar de la pestaña. Los campos se agrupan según la sección de su plantilla. Los usuarios que pueden ver un campo pero no editarlo lo ven marcado como <em>(solo lectura)</em>.</p>

    <h3>Definir un campo personalizado (administradores)</h3>
    <p>Un campo personalizado es simplemente una pregunta en una plantilla de categoría <strong>Incorporación</strong> cuyo <span class="field-label">Nombre de Campo</span> <em>no</em> es una columna integrada de proveedor. Hay dos pasos, ambos en el Portal de Administración:</p>
    <ol class="steps">
        <li><strong>Registre el nombre de campo.</strong> Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Referencia de Campos</span>, haga clic en <span class="btn-label">+ Agregar Campo</span> y agregue su campo personalizado (letras minúsculas, números y guiones bajos; p. ej. <code>data_residency_region</code>). Elija un tipo de columna (texto, número, fecha, etc.) y la categoría <span class="field-label">Incorporación</span>.</li>
        <li><strong>Agregue una pregunta que se asigne a él.</strong> En <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Constructor de Plantillas</span>, abra su plantilla de incorporación, agregue una pregunta y establezca su <span class="field-label">Nombre de Campo</span> al campo que acaba de registrar. Consulte <a href="#admin-templates">Constructor de Plantillas de Evaluación</a>.</li>
    </ol>

    <h3>Nuevos tipos de campo para respuestas más ricas</h3>
    <p>Además de los tipos existentes de texto, número, fecha, desplegable y opción única, las preguntas (personalizadas o estándar) ahora pueden usar:</p>
    <table class="doc-table">
        <tr><th>Tipo</th><th>Qué ve el proveedor</th></tr>
        <tr><td><strong>Casillas de Verificación</strong></td><td>Una lista de selección múltiple &mdash; marque cada opción que aplique.</td></tr>
        <tr><td><strong>Grupo de Botones (Múltiple)</strong></td><td>La misma selección múltiple, mostrada como una fila de botones de alternancia.</td></tr>
        <tr><td><strong>Teléfono</strong></td><td>Un número de teléfono con selector de código de país y bandera (consulte <a href="#question-types">Tipos de Pregunta de Teléfono y VAT</a>).</td></tr>
        <tr><td><strong>Número de VAT</strong></td><td>Un número de IVA de la UE con doble entrada y validación en vivo de VIES (consulte <a href="#question-types">Tipos de Pregunta de Teléfono y VAT</a>).</td></tr>
    </table>
    <p>Los equivalentes de selección única (<strong>Desplegable</strong>, <strong>Botones de Opción</strong>, <strong>Grupo de Botones</strong>) siguen disponibles. Los tipos de selección múltiple necesitan una lista de <span class="field-label">Opciones</span> (una por línea).</p>

    <h3>Controlar quién puede ver y editar un campo (restricción por rol)</h3>
    <p>En las plantillas de incorporación, cada sección y pregunta <strong>personalizada</strong> lleva dos controles de rol, para que pueda mantener los campos sensibles alejados de personas que no deberían verlos:</p>
    <ul>
        <li><span class="field-label">Visible para Roles</span> &mdash; qué roles pueden <em>ver</em> el campo.</li>
        <li><span class="field-label">Roles Visibles y Editables</span> &mdash; qué roles pueden <em>editarlo</em>.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Los campos personalizados son privados por defecto.</strong> A diferencia de una pregunta estándar, un campo personalizado está oculto hasta que otorga un rol. Hasta que se otorgue un rol, solo los superadministradores pueden verlo o editarlo. Un campo que un visor no tiene permitido ver se omite de la pestaña Datos Personalizados, la página del proveedor, la exportación CSV y la API para esa persona. (Este valor predeterminado de solo por concesión aplica a los campos personalizados; las preguntas de incorporación estándar nunca se restringen de esta manera.)
    </div>
    <p>Tanto la concesión de una sección como la de una pregunta deben permitir a una persona antes de que vea esa pregunta, para que pueda ocultar una sección completa o solo campos individuales dentro de ella.</p>

    <h3>Valores personalizados en exportaciones y la API</h3>
    <ul>
        <li><strong>Exportación CSV.</strong> En la lista de <span class="menu-label">Incorporación de Proveedores</span>, <span class="btn-label">Exportar CSV</span> (administradores y Cyber TPRM) ahora agrega una columna por cada campo personalizado, con el nombre <code>custom:&lt;field_name&gt;</code>, junto a las columnas estándar.</li>
        <li><strong>API REST.</strong> La respuesta de un solo proveedor (<code>GET /vendors/{id}</code>) incluye un arreglo <code>custom_onboarding_data</code>; cada entrada tiene <code>field_name</code>, <code>label</code>, <code>value</code>, <code>type</code>, <code>section</code> y <code>template_name</code>.</li>
    </ul>
    <p>Ambos leen del mismo lugar que la pestaña Datos Personalizados y respetan la misma visibilidad basada en roles &mdash; un campo que el solicitante (o el propietario de la clave API) no puede ver se deja en blanco o se omite.</p>
</div>

<div class="doc-section" id="ai-review">
    <h2>Revisión de IA para Proveedores</h2>
    <p>Algunos proveedores prestan servicios que utilizan inteligencia artificial. Estos proveedores pueden conllevar riesgos distintos, por lo que un estado específico de <strong>Revisión con IA</strong> los controla por separado durante el proceso de revisión.</p>

    <h3>Cómo un proveedor entra en Revisión de IA</h3>
    <p>En la tarjeta de <strong>Información del Proveedor</strong> hay un campo <span class="field-label">Los Servicios Usan IA</span>. Cuando está configurado en <strong>Sí</strong>, un revisor autorizado (un usuario de <strong>Cyber TPRM</strong> o <strong>Administrador</strong>) ve un enlace <span class="btn-label">Forzar Revisión de IA</span> directamente debajo de ese campo.</p>
    <ol class="steps">
        <li>Abra el proveedor y confirme que <span class="field-label">Los Servicios Usan IA</span> esté configurado en <strong>Sí</strong>.</li>
        <li>Haga clic en <span class="btn-label">Forzar Revisión de IA</span>. Confirme el mensaje: <em>"¿Forzar a este proveedor a Revisión de IA?"</em></li>
        <li>El estado del proveedor cambia a <strong>Revisión de IA</strong>.</li>
    </ol>
    <div class="callout callout-info">
        <strong>¿Por qué puede que no aparezca el enlace?</strong> El enlace <strong>Forzar Revisión de IA</strong> solo se muestra cuando (1) tiene permiso para aprobar, (2) <strong>Los Servicios Usan IA</strong> está en <strong>Sí</strong> y (3) el proveedor no está ya en Revisión de IA. Si no está en Sí, cámbielo primero en el proveedor.
    </div>
    <p>En la página de <a href="#procurement-cyber-status">Estado Cibernético de Compras</a> y en el filtro <strong>Revisión</strong> de la lista de proveedores, los proveedores en <strong>En Revisión</strong> y <strong>Revisión de IA</strong> se muestran juntos &mdash; por lo que nada en revisión queda oculto por estar siendo revisado con IA.</p>
</div>

<div class="doc-section" id="procurement-cyber-status">
    <h2>Estado Cibernético de Compras</h2>
    <p>La página de <strong>Estado Cibernético</strong> ofrece al <strong>equipo de compras</strong> una vista simple y siempre actualizada de qué proveedores está revisando el equipo de ciberseguridad y cuál es la última novedad sobre cada uno &mdash; sin necesidad de acceder a las herramientas de seguridad completas. El equipo de ciberseguridad publica actualizaciones breves con fecha; compras las lee aquí (y en un correo electrónico semanal).</p>
    <p>Ábrala desde <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Compras</span> &rarr; <span class="menu-label">Estado Cibernético</span>. Está disponible para usuarios de <strong>Procurement</strong>, <strong>Legal</strong>, <strong>Cyber TPRM</strong> y <strong>Administrador</strong>.</p>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status.png" alt="Procurement Cyber Status page" loading="lazy">
        <figcaption><strong>Compras &rarr; Estado Cibernético.</strong> Lista todos los proveedores cuyo estado es <em>En Revisión</em> o <em>Revisión de IA</em>, con el número de actualizaciones y la fecha de la última actualización. Cuando no hay proveedores en revisión, la tabla es reemplazada por un mensaje "No hay proveedores en revisión".</figcaption>
    </figure>

    <h3>Lectura del historial de actualizaciones de un proveedor</h3>
    <ol class="steps">
        <li>Haga clic en el nombre de un proveedor en la tabla de <strong>Proveedores en Revisión</strong>.</li>
        <li>Se abre el panel de <strong>Historial de Actualizaciones de Compras</strong>, que muestra cada actualización de la más reciente a la más antigua: la fecha y hora, quién la escribió, el estado del proveedor en ese momento y la nota en sí.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status-updates.png" alt="Procurement Update History for a vendor in review" loading="lazy">
        <figcaption><strong>Historial de actualizaciones de un proveedor.</strong> Hacer clic en el nombre de un proveedor abre su <strong>Historial de Actualizaciones de Compras</strong>. Cada entrada muestra la fecha y hora, el autor, una insignia del estado del proveedor cuando se escribió la nota y la nota del equipo de ciberseguridad &mdash; para que compras pueda ver exactamente en qué punto se encuentra cada revisión. Los historiales largos se paginan con el control <em>Mostrar&nbsp;por&nbsp;página</em>.</figcaption>
    </figure>

    <h3>Para revisores de ciberseguridad: publicar una actualización para compras</h3>
    <p>Los usuarios de Cyber TPRM y los administradores pueden publicar una actualización para uno o más proveedores a la vez:</p>
    <ol class="steps">
        <li>En la página de <strong>Estado Cibernético</strong>, marque la casilla junto a cada proveedor que desee actualizar.</li>
        <li>Haga clic en <span class="btn-label">Proporcionar Actualización a Compras</span>.</li>
        <li>En la ventana <strong>Proporcionar Actualización a Compras</strong>, escriba su nota en el cuadro <span class="field-label">Actualización</span>.</li>
        <li>Opcionalmente use <span class="field-label">Cambiar estado</span> para avanzar el/los proveedor(es) (por ejemplo a <strong>Evaluación</strong>, <strong>Aprobado</strong> o <strong>Rechazado</strong>). Déjelo en <em>Mantener estado actual</em> para solo agregar una nota.</li>
        <li>Haga clic en <span class="btn-label">Guardar Actualización</span>. La actualización queda registrada en cada proveedor seleccionado.</li>
    </ol>

    <h3>El correo electrónico de resumen semanal de compras</h3>
    <p>Para mantener informado a compras sin que nadie necesite iniciar sesión, la plataforma puede enviar por correo electrónico un <strong>resumen semanal</strong> con todos los proveedores en revisión junto con su actualización más reciente. Por defecto esto se envía <strong>todos los lunes a las 7:00 AM</strong>.</p>
    <ol class="steps">
        <li>Un administrador va a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de Correo Electrónico</span>, hace clic en la pestaña <strong>Compras</strong> y busca las opciones de <strong>Resumen de Actualizaciones de Compras</strong>.</li>
        <li>Establezca <span class="field-label">Habilitar resumen de aprovisionamiento</span> en <strong>Habilitado</strong> y escriba una o más direcciones de correo electrónico en <span class="field-label">Destinatarios del resumen</span> (separadas por comas).</li>
        <li>Haga clic en <span class="btn-label">Guardar configuración</span>. También puede enviarlo inmediatamente con <span class="btn-label">Enviar resumen ahora</span> para probarlo.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-scheduler.png" alt="Admin Scheduler showing the Procurement Update Digest job" loading="lazy">
        <figcaption><strong>Admin &rarr; Programador.</strong> El trabajo de <strong>Resumen de Actualizaciones de Compras</strong> (cerca del final de la lista) se ejecuta semanalmente. El Programador es donde los administradores habilitan, deshabilitan y programan todos los trabajos automatizados.</figcaption>
    </figure>
</div>

<!-- ================================================================
     INTEGRATIONS: GRIP, HERO, ZSCALER
     ================================================================ -->
<div class="doc-section" id="shadow-saas-grip">
    <h2>Integración Grip Shadow SaaS</h2>
    <p>"Shadow SaaS" significa aplicaciones en la nube que los empleados usan y que nunca se aprobaron formalmente. <strong>Grip Security</strong> es un servicio que descubre estas aplicaciones. Conecte su cuenta de Grip y la plataforma traerá automáticamente las aplicaciones que Grip encuentre, junto con cuántas personas usan cada una, una puntuación de riesgo y alertas de seguridad, y las mostrará en su página <a href="#tprm-shadow-saas">Shadow SaaS</a>.</p>
    <p>Lo configura un administrador en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> en la pestaña <strong>Grip</strong>. Grip es uno de dos proveedores de Shadow SaaS (el otro es <a href="#shadow-saas-hero">Hero</a>); solo uno puede estar habilitado a la vez.</p>

    <h3>Conexión de Grip (paso a paso)</h3>
    <ol class="steps">
        <li>En Grip, cree un <strong>token de API</strong> y anote la URL base de su tenant (termina en <code>/public/saas</code>, por ejemplo <code>https://tenant.dep.grip.security/public/saas</code>).</li>
        <li>En la plataforma, vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> y busque la tarjeta de <strong>Conexión de Grip Security</strong>.</li>
        <li>Marque <span class="field-label">Habilitar integración de Grip Security</span>.</li>
        <li>Pegue la URL de su tenant en <span class="field-label">Servidor (URL Base del Tenant)</span> y su token en <span class="field-label">Token de API</span>.</li>
        <li>Haga clic en <span class="btn-label">Guardar Configuración</span>, luego haga clic en <span class="btn-label">Probar Conexión</span> para confirmar. Un mensaje de éxito tiene el aspecto <em>"Conectado a Grip — muestra devuelta de 1 registro(s)"</em>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grip-card.png" alt="Grip Security Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Conexión de Grip Security.</strong> Ingrese su URL de tenant y token de API, guarde y luego pruebe.</figcaption>
    </figure>

    <h3>Mantenerlo actualizado automáticamente</h3>
    <p>Use la tarjeta compartida de <strong>Rehidratación Programada</strong> (debajo de las pestañas del proveedor) para actualizar los datos del proveedor habilitado según un calendario. Marque <span class="field-label">Habilitar rehidratación programada</span> e ingrese una <span class="field-label">Programación (expresión cron)</span> &mdash; por ejemplo <code>0 2 * * *</code> para diariamente a las 2 AM; la tarjeta muestra un resumen en texto claro de lo que escribió. El trabajo se instala automáticamente en el programador del sistema (sin pasos manuales en el servidor) y sobrevive a los reinicios. También puede hacer clic en <span class="btn-label">Ejecutar Ahora</span> para actualizar inmediatamente. La misma programación sirve para el proveedor que esté actualmente habilitado (Grip o Hero).</p>

    <h3>Qué verá después</h3>
    <p>Las aplicaciones descubiertas aparecen en la página de <span class="menu-label">Shadow SaaS</span> como entradas <strong>Pendientes</strong> con una puntuación de riesgo (mostrada en una escala de 1&ndash;5), categoría y número de usuarios. En una aplicación Pendiente puede <strong>Denegar</strong> (marcarla como no autorizada y, opcionalmente, bloquearla en Zscaler) o <strong>Desestimar</strong>. Para incorporar aplicaciones como proveedores, márquelas y haga clic en <span class="btn-label">Incorporar seleccionados</span>. Una aplicación que haya denegado muestra un botón <strong>Permitir</strong>, que la incorpora como proveedor y elimina el bloqueo de Zscaler. Mientras Grip está conectado, el botón Desestimar se llama <strong>Tolerar</strong> y el estado muestra <strong>Tolerado</strong>.</p>
    <figure class="doc-figure">
        <img src="app/docs/shadow-saas.png" alt="Shadow SaaS list page" loading="lazy">
        <figcaption><strong>La página de Shadow SaaS.</strong> Aplicaciones descubiertas e importadas con su riesgo y acciones. Las aplicaciones incorporadas como proveedores se omiten en sincronizaciones futuras, y las que desestima o tolera permanecen así, salvo que su estado se cambie en Grip.</figcaption>
    </figure>

    <h3>Fuente de datos En Vivo vs. Local (en caché)</h3>
    <p>En la tarjeta de Conexión de Grip Security, <span class="field-label">Fuente de datos</span> controla de dónde leen las páginas de Grip:</p>
    <ul>
        <li><strong>En Vivo</strong> &mdash; llama a la API de Grip en cada página. Siempre actual, pero más exigente con la API.</li>
        <li><strong>Local (Hidratada/en caché)</strong> &mdash; sirve desde la copia de los datos de Grip almacenada en la base de datos de la plataforma. Más ligera para la API. En modo Local, cada sincronización <strong>actualiza por completo</strong> esa copia; entre sincronizaciones las páginas sirven desde la instantánea en lugar de llamar a Grip.</li>
    </ul>

    <h3>Observar y controlar una sincronización</h3>
    <p>Mientras se ejecuta una sincronización, la tarjeta de <strong>Última Sincronización</strong> muestra una lectura de progreso en vivo &mdash; <em>&ldquo;Hidratando listas por aplicación &mdash; NN% (D / T aplicaciones)&rdquo;</em> &mdash; encima de un botón <span class="btn-label">Detener Sincronización</span> que cancela la ejecución de forma cooperativa. Para borrar por completo los datos de Grip servidos localmente, use <span class="btn-label">Truncar Datos</span> en la misma tarjeta: limpia las tablas espejo de Grip, las filas de Grip en la lista de Shadow SaaS y la telemetría de Grip estampada en los registros de proveedor (la pestaña Datos SaaS). Su historial de sincronización se conserva, y la siguiente sincronización rehidrata todo desde Grip.</p>

    <h3>Calificación de SecurityScorecard (SSC)</h3>
    <p>Cuando Grip está conectado, una columna <strong>SSC</strong> muestra la calificación por letra de <strong>SecurityScorecard</strong> (A&ndash;F) de cada aplicación o proveedor en la lista de Shadow SaaS y en la lista SRS de proveedores, y en la pestaña Datos SaaS del proveedor. Aparece solo mientras Grip está habilitado.</p>

    <h3>La pestaña &ldquo;Datos SaaS&rdquo; del proveedor</h3>
    <p>Cuando un proveedor coincide con una aplicación descubierta por Grip, aparece una pestaña de solo lectura <strong>Datos SaaS</strong> en la página de ese proveedor, que expone la telemetría de Grip recopilada durante la sincronización sin salir del proveedor: <strong>Primer Descubrimiento</strong>, <strong>Cuentas Activas</strong> (un enlace a la lista de usuarios afectados), <strong>Último Uso Conocido</strong>, clasificación de la aplicación, la calificación de <strong>Security Scorecard</strong>, categoría, profundidad de IA, señales de cumplimiento y soporte de SAML/MFA.</p>

    <h3>Alertas de brechas de Grip</h3>
    <p>Grip también puede alimentar incidentes de seguridad en la plataforma. Marque <span class="field-label">Enviar información de brechas de Grip a Alertas de Brechas / Ciberseguridad</span> en la tarjeta de conexión y las alertas de Grip &ldquo;Security Incident Detected&rdquo; se escriben en su lista de <a href="#breach-alerts">Alertas de Brechas / Ciberseguridad</a> en cada sincronización. (Esto también requiere que la función de Alertas de Brechas / Ciberseguridad esté habilitada en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de Correo Electrónico</span>.)</p>
    <div class="callout callout-info">
        <strong>Los datos personales están cifrados en reposo.</strong> Los nombres, direcciones de correo electrónico y otros detalles personales de los datos de Grip en caché están cifrados en la base de datos y se descifran solo cuando se muestran en la aplicación o los devuelve la API. Esto es automático y no requiere configuración.
    </div>
</div>

<div class="doc-section" id="posture-management-role">
    <h2>Rol de Gestión de Postura (Grip)</h2>
    <p>Grip comprueba la configuración de seguridad de sus tenants SaaS conectados, por ejemplo un tenant de Okta o un tenant de Microsoft 365, y los resultados aparecen en <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Módulos</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Postura</span> &rarr; <span class="menu-label">Gestión de postura</span>. El grupo <strong>Gestión de postura</strong> permite dar a alguien acceso a la postura únicamente de tenants <em>elegidos</em>. Un administrador de Okta, por ejemplo, puede ver la postura del tenant de Okta sin ver nada más de la plataforma. El grupo solo se ofrece mientras la <a href="#shadow-saas-grip">integración de Grip</a> esté habilitada.</p>

    <h3>Qué ve un usuario de Posture Management</h3>
    <ul>
        <li><strong>Gestión de postura</strong> solo para sus tenants: la puntuación de postura, las tarjetas de tenant y de dominio de seguridad, la lista de controles y los hallazgos de cada control. No se puede abrir un control de ningún otro tenant.</li>
        <li><strong>ITDR</strong> (amenazas de identidad) solo para sus tenants. Grip no indica de qué tenant procede una amenaza, por lo que una amenaza solo se muestra cuando exactamente un tenant conectado procede del mismo producto (por ejemplo, una amenaza de Azure AD y el único tenant de Microsoft 365). Una amenaza que podría pertenecer a más de un tenant queda oculta para ellos.</li>
        <li>Ninguna otra página de Shadow SaaS. Un usuario cuyo único grupo es Posture Management va directamente a Gestión de postura después de iniciar sesión.</li>
        <li>No pueden actualizar los datos desde Grip ni exonerar hallazgos por sí mismos; pueden <strong>solicitar</strong> una exoneración (consulte más abajo).</li>
    </ul>
    <p>Los usuarios Administrador, Cyber TPRM y Auditor siguen viendo todos los tenants, exactamente como antes.</p>

    <h3>Conceder acceso a tenants (paso a paso)</h3>
    <ol class="steps">
        <li>Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuarios</span> y haga clic en el botón <span class="btn-label">Grupos</span> de la fila del usuario.</li>
        <li>Marque <span class="field-label">Posture Management</span>. Debajo de los grupos aparece una lista de los <strong>tenants SaaS conectados</strong>. Son los tenants para los que Grip informa controles de postura, con el producto y el número de controles de cada tenant.</li>
        <li>Marque los tenants que este usuario puede ver, por ejemplo <em>Okta SSPM</em> y <em>O365</em>.</li>
        <li>Haga clic en <span class="btn-label">Guardar asignaciones</span>. El cambio queda registrado en el registro de actividad.</li>
    </ol>
    <p>Para cambiar los tenants más adelante, abra el mismo diálogo y márquelos o desmárquelos. Quitar al usuario del grupo también elimina su acceso a los tenants. Si no aparece ningún tenant, ejecute primero una sincronización con Grip: los tenants se listan una vez que Grip ha devuelto controles de postura.</p>

    <h3>Solicitar y aprobar exoneraciones</h3>
    <p>Una exoneración indica que un hallazgo es un riesgo aceptado, por lo que deja de contar en contra de la puntuación de postura. Los usuarios de Posture Management pueden solicitarla; solo un aprobador puede concederla.</p>
    <ol class="steps">
        <li>El usuario abre un control, marca los hallazgos, escribe una <span class="field-label">Justificación</span>, opcionalmente establece una fecha de vencimiento y hace clic en <span class="btn-label">Solicitar exoneración de los seleccionados</span>.</li>
        <li>Los hallazgos muestran <strong>Pendiente de aprobación</strong>. Una solicitud todavía no cambia nada: el control conserva su estado y la puntuación no varía. El usuario puede <span class="btn-label">Retirar</span> una solicitud pendiente.</li>
        <li>Los aprobadores (Administrador y Cyber TPRM) ven <strong>Solicitudes de exoneración pendientes de su aprobación</strong> en la página Gestión de postura y un contador junto a Gestión de postura en la barra lateral. Abren el control y hacen clic en <span class="btn-label">Aprobar</span>, o en <span class="btn-label">Rechazar</span> con un motivo opcional.</li>
        <li>Al aprobarla, la plataforma confirma primero que Grip sigue informando el hallazgo y que la fecha de vencimiento sigue siendo válida, y después crea la exoneración. La exoneración muestra quién la solicitó. Si Grip ya no informa el hallazgo, la solicitud se cierra en su lugar.</li>
    </ol>
    <p>Los usuarios ven el resultado de sus solicitudes, y cualquier motivo indicado, en <strong>Sus solicitudes de exoneración</strong> en la página Gestión de postura.</p>

    <h3>Notificaciones por correo electrónico</h3>
    <p>Cuando el correo electrónico está habilitado, cada nueva solicitud se envía por correo a todos los aprobadores que pueden ver todos los tenants, y cada decisión se envía por correo a la persona que la solicitó. Retirar una solicitud no envía nada. Los correos nombran el control y el tenant y enlazan al control, pero nunca nombran el hallazgo en sí, porque los hallazgos pueden identificar a personas. El texto se edita en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de correo</span> &rarr; <strong>Shadow SaaS</strong> (plantillas <em>Posture Waiver Requested</em> y <em>Posture Waiver Decided</em>).</p>
    <p>Para dejar de enviar estos correos, desmarque <span class="field-label">Enviar correos de exoneración de postura</span> en la misma pestaña. Las solicitudes y aprobaciones siguen funcionando; solo se dejan de enviar los correos.</p>
    <p>Para enviar las nuevas solicitudes a direcciones concretas, por ejemplo un buzón compartido, escríbalas en <span class="field-label">Destinatarios de solicitudes de exoneración</span> en la misma pestaña, separadas por comas. Si ese campo está vacío, se escribe a cada aprobador que ve todos los tenants. Los correos de decisión siempre van al solicitante.</p>

    <h3>Permisos en la página Grupos ACL</h3>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Grupos ACL</span> muestra una sección <strong>Gestión de postura (Grip)</strong> con tres permisos:</p>
    <table class="doc-table">
        <tr><th>Permiso</th><th>Qué permite</th></tr>
        <tr><td><code>posture.view</code></td><td>Ver Gestión de postura e ITDR para los tenants concedidos al usuario</td></tr>
        <tr><td><code>posture.waiver_request</code></td><td>Solicitar exoneraciones para hallazgos de esos tenants</td></tr>
        <tr><td><code>posture.waiver_approve</code></td><td>Aprobar o rechazar solicitudes de exoneración</td></tr>
    </table>
    <p>El grupo Posture Management tiene ver y solicitar; Administrador y Cyber TPRM tienen los tres; Auditor tiene ver. Los grupos integrados no se pueden modificar, pero puede crear un grupo personalizado y darle estos permisos. Un grupo personalizado con <code>posture.view</code> también obtiene la lista de tenants en el diálogo Grupos.</p>

    <h3>Tarjeta del panel</h3>
    <p>Con Grip conectado, el panel puede mostrar una tarjeta <strong>Gestión de postura</strong> con la puntuación de postura, el número de controles con fallos y el número de tenants conectados. Los aprobadores también ven cuántas solicitudes de exoneración están en espera; los demás usuarios ven cuántos controles de gravedad alta están fallando. Los usuarios de Posture Management ven las cifras solo de sus propios tenants. Elija qué tarjetas aparecen en <span class="menu-label">Perfil</span> &rarr; <strong>Módulos del panel</strong> (hasta 10).</p>
</div>

<div class="doc-section" id="shadow-saas-hero">
    <h2>Integración Hero Shadow SaaS</h2>
    <p><strong>HERO Security</strong> es un proveedor alternativo de Shadow SaaS. En lugar de Grip, puede conectar una cuenta de HERO y la plataforma importa los proveedores que HERO descubre &mdash; con su estado, una puntuación de riesgo, el contacto más activo y un recuento de usuarios &mdash; a la misma lista de <a href="#tprm-shadow-saas">Shadow SaaS</a>. Grip y Hero son <strong>mutuamente excluyentes</strong>: habilitar Hero deshabilita automáticamente Grip (y viceversa), por lo que la lista siempre es alimentada por exactamente un proveedor.</p>
    <p>Lo configura un administrador en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> en la pestaña <strong>Hero</strong>.</p>

    <h3>Conexión de Hero (paso a paso)</h3>
    <ol class="steps">
        <li>En el panel de administración de HERO, cree un <strong>cliente de API</strong> y copie su <strong>ID de Cliente</strong> y <strong>Secreto de Cliente</strong> (el secreto solo se muestra una vez).</li>
        <li>En la plataforma, vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> y abra la pestaña <strong>Hero</strong> para encontrar la tarjeta de <strong>Conexión de HERO Security</strong>.</li>
        <li>Marque <span class="field-label">Habilitar integración de HERO Security</span> (esto deshabilita Grip).</li>
        <li>Deje <span class="field-label">Servidor (URL Base)</span> como <code>https://api.herosecurity.ai/stable</code> salvo que se le indique lo contrario, y pegue su <span class="field-label">ID de Cliente</span> y <span class="field-label">Secreto de Cliente</span>.</li>
        <li>Haga clic en <span class="btn-label">Guardar Configuración</span>, luego en <span class="btn-label">Probar Conexión</span>. Un mensaje de éxito tiene el aspecto <em>"Conectado a HERO — muestra devuelta de 1 registro(s)"</em>.</li>
    </ol>

    <h3>Qué verá después</h3>
    <p>Los proveedores de HERO aparecen en la página de <span class="menu-label">Shadow SaaS</span> de la misma manera que las aplicaciones de Grip &mdash; como entradas <strong>Pendientes</strong> que puede Denegar o Desestimar, o incorporar como proveedores con <span class="btn-label">Incorporar seleccionados</span>. Para cada proveedor la plataforma registra:</p>
    <ul>
        <li><strong>Puntuación de Riesgo (1&ndash;5)</strong> &mdash; derivada del problema de seguridad abierto más grave que HERO tiene para ese proveedor (crítico&nbsp;=&nbsp;5 hasta bajo&nbsp;=&nbsp;2; los proveedores sin problemas abiertos no reciben puntuación). Esta es la misma escala de 1&ndash;5 que usa Grip.</li>
        <li><strong>Gestor de Relaciones</strong> &mdash; el contacto observado más activo del proveedor (el usuario con mayor actividad de correo electrónico).</li>
        <li><strong>Número de Usuarios</strong> &mdash; cuántos usuarios se observó interactuando con el proveedor.</li>
        <li><strong>Tipo de Riesgo</strong> &mdash; un resumen de las señales de participación de HERO (autorización, actividad, participación comercial) y el recuento de problemas abiertos.</li>
    </ul>
    <p>Algunas columnas que otras fuentes proporcionan (categoría de aplicación, soporte de MFA, historial de brechas, volúmenes de tráfico, uso compartido de archivos) no forman parte de la API de HERO, por lo que permanecen en blanco para las filas de Hero.</p>

    <div class="callout callout-info">
        <strong>Nota sobre el tiempo de sincronización.</strong> HERO devuelve sus datos por proveedor y limita la tasa de solicitudes, por lo que una actualización completa de un tenant grande tarda varios minutos en segundo plano. El trabajo programado y "Ejecutar Ahora" se adaptan automáticamente para mantenerse dentro de los límites de HERO.
    </div>
</div>

<div class="doc-section" id="zscaler">
    <h2>Integración de Bloqueo Zscaler</h2>
    <p><strong>Zscaler</strong> es un servicio de seguridad web que puede bloquear el acceso a sitios web. Con esta integración, cuando <strong>Deniega</strong> una aplicación no autorizada en la página de Shadow SaaS, la plataforma puede agregar automáticamente el dominio web de esa aplicación a una lista de bloqueo en su cuenta de Zscaler &mdash; para que las personas ya no puedan acceder a ella. Hacer clic en <strong>Permitir</strong> más tarde incorpora la aplicación como proveedor y elimina el bloqueo.</p>
    <p>Lo configura un administrador en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, en la tarjeta de <strong>Conexión de Zscaler</strong>.</p>

    <h3>Conexión de Zscaler (paso a paso)</h3>
    <ol class="steps">
        <li>En Zscaler (ZIdentity), cree un <strong>Cliente de API</strong> y copie su <strong>ID de Cliente</strong> y <strong>Secreto de Cliente</strong>. Anote su <strong>dominio vanity</strong> (la parte antes de <code>.zslogin.net</code>).</li>
        <li>En ZIA, cree (o seleccione) una <strong>Categoría de URL personalizada</strong> a la que se agregarán los dominios bloqueados y anote su nombre exacto.</li>
        <li>En la tarjeta de <strong>Conexión de Zscaler</strong> de la plataforma, marque <span class="field-label">Habilitar bloqueo de Categoría de URL de Zscaler al Denegar</span>.</li>
        <li>Complete <span class="field-label">URL de API</span> (por defecto <code>https://api.zsapi.net</code>), <span class="field-label">Dominio Vanity de ZIdentity</span>, <span class="field-label">ID de Cliente</span>, <span class="field-label">Secreto de Cliente</span> y el nombre de la <span class="field-label">Categoría de URL</span>.</li>
        <li>Haga clic en <span class="btn-label">Guardar Configuración</span>, luego en <span class="btn-label">Probar Conexión</span> para confirmar que las credenciales funcionan.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/zscaler-card.png" alt="Zscaler Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Conexión de Zscaler.</strong> Cuando está habilitado, el botón <strong>Denegar</strong> en una aplicación de Shadow SaaS agrega su dominio a la Categoría de URL que indique aquí. La categoría ya debe existir en Zscaler.</figcaption>
    </figure>
    <div class="callout callout-info">
        <strong>Si el bloqueo está desactivado,</strong> denegar una aplicación solo la marca como no autorizada en la plataforma; nada se envía a Zscaler. Verá el mensaje <em>"Marcado como no autorizado. La integración de Zscaler no está habilitada; el dominio no se bloqueó."</em>
    </div>
</div>


<div class="doc-section" id="breach-alerts">
    <h2>Alertas de Brechas / Ciberseguridad</h2>
    <p>La página <strong>Brechas / Alertas Cibernéticas</strong> reúne en un solo lugar las señales de brechas e inteligencia de amenazas de su cadena de suministro de proveedores. Ábrala desde <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Brechas / Alertas Cibernéticas</span> &rarr; <span class="menu-label">Alertas de Brechas</span>; una insignia roja muestra el número de alertas nuevas. Pueden verla los administradores, los usuarios de Cyber TPRM y los auditores.</p>

    <h3>De dónde provienen las alertas</h3>
    <p>Las alertas incluyen brechas detectadas por los escáneres de IA de Brechas y OSINT (consulte <a href="#admin-ai">Integración de IA</a>) y, cuando está habilitado, incidentes de seguridad de <a href="#shadow-saas-grip">Grip</a>. Cada alerta muestra la entidad afectada, los usuarios potencialmente impactados, la tecnología y cuándo se detectó. Un incidente en una aplicación SaaS que <strong>no</strong> ha incorporado como proveedor se etiqueta como <strong>&ldquo;Shadow SaaS&rdquo;</strong> con el número de usuarios potencialmente impactados; si esa aplicación se incorpora más tarde, los incidentes futuros se adjuntan al proveedor en su lugar. Abra una alerta para ver los proveedores afectados, cada uno con un enlace.</p>

    <h3>Quién fue afectado</h3>
    <p>Para un incidente procedente de Grip, el recuento de usuarios impactados enlaza a una lista de <strong>usuarios afectados</strong> de esa aplicación. La lista está paginada y es filtrable (por ejemplo, por método de autenticación), y tiene un cuadro de <strong>Buscar por nombre o correo electrónico</strong> para encontrar a una persona específica. Debido a que la lista se almacena cifrada, la búsqueda se ejecuta sobre los datos descifrados en la aplicación, por lo que funciona igual que la ordenación y la paginación.</p>

    <h3>Trabajar con las alertas en bloque</h3>
    <p>Los administradores y los usuarios de Cyber TPRM obtienen una barra de herramientas de selección múltiple en la lista. Marque las alertas que desee (o use <strong>Marcar todas</strong>) y aplique una acción a todas a la vez:</p>
    <ul>
        <li><span class="btn-label">Confirmar</span> &mdash; marque las alertas como vistas.</li>
        <li><span class="btn-label">Falso Positivo</span> &mdash; márquelas como no un problema real.</li>
        <li><span class="btn-label">Eliminar</span> &mdash; elimínelas. <strong>Solo administradores</strong>, y confirmado antes de ejecutarse.</li>
    </ul>
</div>


<!-- ================================================================
     LEGAL: CCPA AND CONTRACTS (CLM)
     ================================================================ -->
<div class="doc-section" id="legal-overview">
    <h2>La sección Legal: CCPA y Contratos (CLM)</h2>
    <p>La sección <span class="menu-label">Legal</span> de la barra lateral contiene dos módulos opcionales. Ambos están desactivados hasta que un administrador los activa.</p>
    <ol class="steps">
        <li>Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span>.</li>
        <li>Active el <strong>Módulo CCPA</strong>, la <strong>Gestión del Ciclo de Vida de Contratos (CLM)</strong> o ambos, y haga clic en <span class="btn-label">Guardar funciones</span>.</li>
        <li>Asigne a las personas los grupos adecuados en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuarios</span> con el botón <span class="btn-label">Grupos</span>, por ejemplo <strong>Legal</strong> o <strong>Compras</strong>.</li>
    </ol>
    <p>Al desactivar un módulo se ocultan sus páginas, plantillas y preguntas. Sus datos se conservan y vuelven cuando lo activa de nuevo.</p>
    <h3>Dónde está cada cosa</h3>
    <table class="doc-table">
        <tr><th>Página</th><th>Qué se hace allí</th><th>Quién la ve</th></tr>
        <tr><td><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contratos (CLM)</span></td><td>La lista de contratos, contratos nuevos, renovaciones y aprobaciones que le esperan. Enlaza con el panel, el playbook, la página de importación y la configuración</td><td>Legal, Compras, Cyber TPRM, Administradores *</td></tr>
        <tr><td><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Panel de contratos</span></td><td>Gráficos y una lista de contratos que requieren atención</td><td>Las mismas personas</td></tr>
        <tr><td><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Proveedores CCPA</span></td><td>Proveedores dentro del alcance de la CCPA, su cuestionario y sus brechas</td><td>Legal, Cyber TPRM, Administradores</td></tr>
        <tr><td><span class="menu-label">Firmas pendientes</span> (parte superior de la barra lateral)</td><td>Contratos que esperan su firma</td><td>Autoridades de firma</td></tr>
        <tr><td><span class="menu-label">Configuración de CLM</span> (en la página Contratos, o <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de CLM</span>)</td><td>Política de acceso, reglas de aprobación, alertas y las conexiones con Microsoft 365, DocuSign y Acrobat Sign</td><td>Las personas que gestionan los contratos; las conexiones son para administradores</td></tr>
    </table>
    <p>* Este es el valor predeterminado. La <a href="#legal-clm-access">política de acceso a los contratos</a> puede cambiar quién lee y quién gestiona los contratos.</p>
    <h3>Un contrato de principio a fin</h3>
    <ol>
        <li>Compras o Legal <a href="#legal-clm-create">crea el contrato</a> y sube el primer borrador.</li>
        <li>Legal <a href="#legal-clm-ai">lo contrasta con el playbook</a> y el riesgo del proveedor, y añade las protecciones que faltan.</li>
        <li>Legal <a href="#legal-contract-portal">lo comparte con la contraparte</a> y trabaja sus cambios.</li>
        <li>Los compañeros <a href="#legal-clm-approval-rules">aprueban</a> la versión final después de una <a href="#legal-clm-final-review">revisión final</a>.</li>
        <li>Se <a href="#legal-contract-signature">firma</a> y pasa a estado Firmado.</li>
        <li>Las <a href="#legal-clm-renewals">alertas de renovación</a> le avisan a tiempo para renovar, renegociar o dar preaviso.</li>
    </ol>
</div>

<div class="doc-section" id="legal-ccpa">
    <h2>Proveedores CCPA</h2>
    <p>El <strong>Módulo CCPA</strong> le ayuda a encontrar y evaluar a los proveedores que tratan información personal de residentes de California conforme a la California Consumer Privacy Act. Un administrador lo activa en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span>.</p>
    <h3>1. El formulario de incorporación hace las preguntas de alcance</h3>
    <p>Las nuevas solicitudes de proveedor incluyen una sección <strong>Privacidad de California (CCPA)</strong> con cinco preguntas breves: si el proveedor accederá a información personal de residentes de California, si hace seguimiento publicitario o usa nuestros datos para sí mismo, si los datos son sensibles, si el proveedor nos suministra datos personales y si intervienen menores de 16 años o decisiones automatizadas. Las respuestas deciden tres cosas:</p>
    <ul>
        <li><strong>Estado:</strong> <span class="status-label">Dentro del alcance de la CCPA</span>, <span class="status-label">Fuera del alcance de la CCPA</span> o <span class="status-label">Sin evaluar</span>.</li>
        <li><strong>Riesgo:</strong> riesgo alto o riesgo estándar.</li>
        <li><strong>Rol probable:</strong> proveedor de servicios o contratista, tercero (venta o compartición), o fuente de datos o intermediario de datos. Legal confirma el rol.</li>
    </ul>
    <p>Cuando resulta que un proveedor está dentro del alcance, recibe una insignia CCPA y se envía un correo al grupo <strong>Legal</strong>. El resultado se muestra en la tarjeta <strong>Privacidad de California (CCPA)</strong> de la pestaña <strong>Proveedor</strong> del proveedor.</p>
    <h3>2. Trabajar la lista de Proveedores CCPA</h3>
    <p>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Proveedores CCPA</span>. Las pestañas <span class="field-label">Dentro del alcance</span>, <span class="field-label">Fuera del alcance</span> y <span class="field-label">Sin evaluar</span> clasifican a los proveedores. Cada fila muestra el riesgo, el rol probable, si el estado procede de las respuestas o se estableció a mano, el estado del cuestionario y las brechas abiertas. En la lista de Incorporación de Proveedores, el filtro <span class="field-label">Solo CCPA</span> muestra los mismos proveedores.</p>
    <h3>3. Enviar el cuestionario</h3>
    <ol class="steps">
        <li>Abra el proveedor y vaya a su pestaña <strong>Evaluaciones</strong>.</li>
        <li>Haga clic en <span class="btn-label">+ Nueva evaluación</span> y elija <strong>Evaluación de Privacidad de Proveedores CCPA</strong>.</li>
        <li>Compruebe el destinatario y créela. El proveedor recibe un enlace por correo electrónico.</li>
    </ol>
    <p>El cuestionario tiene 60 preguntas en 10 secciones; las preguntas que no se aplican al proveedor permanecen ocultas. Nunca se envía automáticamente. Legal, Cyber TPRM y los administradores pueden enviarlo a cualquier proveedor.</p>
    <h3>4. Cerrar las brechas</h3>
    <p>Cada respuesta que no cumple el requisito se enumera como una <strong>Brecha</strong> con su cita legal, su gravedad y orientación sobre qué pedir. El proveedor nunca ve esta lista. Para cada brecha, registre una decisión con una nota: Abierta, En remediación, Riesgo aceptado, Resuelta o No aplicable. Los administradores y los usuarios de Cyber TPRM también pueden convertir una brecha en un seguimiento en el <a href="#tprm-action-plan">Plan de accion</a> del proveedor.</p>
    <h3>Establecer el estado a mano</h3>
    <p>Los administradores y los usuarios de Cyber TPRM pueden abrir <span class="field-label">Establecer el estado CCPA manualmente</span> en la tarjeta CCPA, elegir el estado e indicar un motivo. Un estado manual se mantiene hasta que vuelva a elegir <span class="field-label">Usar las respuestas de incorporación</span>. Cada cambio queda registrado.</p>
    <div class="callout callout-info">
        <strong>CCPA y contratos:</strong> cuando CLM también está activado, el contrato de un proveedor dentro del alcance muestra un <strong>Runbook de CCPA</strong> que incorpora al contrato las cláusulas exigidas. Consulte <a href="#legal-clm-ai">Playbook, revisión con IA y runbooks</a>.
    </div>
    <div class="callout callout-warning">
        <strong>No es asesoramiento jurídico:</strong> el resultado del alcance y la lista de brechas ayudan a sus abogados a trabajar más rápido. No sustituyen una decisión jurídica.
    </div>
</div>

<div class="doc-section" id="legal-contracts">
    <h2>Contratos (CLM): estados, versiones y comentarios</h2>
    <p>La <strong>Gestión del Ciclo de Vida de Contratos</strong> reúne en un solo lugar cada contrato, cada una de sus versiones y todo lo que le ha ocurrido. Un administrador la activa en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span>; ábrala desde <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contratos (CLM)</span>. La <a href="#legal-clm-access">política de acceso a los contratos</a> decide quién lee y quién gestiona los contratos.</p>

    <h3>Estados y quién puede editar</h3>
    <p>Un contrato pasa por <strong>Recepción, Redacción, Revisión legal, Negociación, Aprobación, Listo para firma, Firmado</strong> (o <strong>Vencido</strong> / <strong>Rescindido</strong>). Compras abre las solicitudes y puede editarlas en Recepción y Redacción; después las envía a Revisión legal. Desde Revisión legal hasta Aprobación, Compras solo puede ver un contrato, a menos que un usuario de Legal conceda a una persona concreta derechos de edición sobre él en la tarjeta <span class="field-label">Acceso de edición para adquisiciones</span>. <strong>Listo para firma</strong> bloquea una única versión final (sin que queden en ella cambios controlados, comentarios ni texto oculto): no se puede subir nada nuevo hasta que Legal haga retroceder el contrato. Cuando compras envía un contrato a revisión legal, su responsable legal (o el grupo legal) recibe un correo.</p>

    <h3>Versiones, comparación y revisión de cada archivo</h3>
    <ul>
        <li><strong>Suba</strong> archivos Word (.docx) o PDF, propios o de la contraparte. Cada archivo se conserva exactamente como se subió, con su huella SHA-256, y se analiza en busca de malware.</li>
        <li>Cada versión se revisa automáticamente: cambios controlados, comentarios, texto oculto, contenido de riesgo como macros o vínculos externos, y <strong>cambios hechos sin control de cambios</strong> respecto a la versión en la que se basa.</li>
        <li><strong>Compare</strong> dos versiones cualesquiera y descargue una comparación de Word con cambios controlados reales, o una copia en PDF. Se conserva el formato de Word.</li>
        <li><strong>Restaure</strong> una versión anterior: se vuelve a añadir como una versión nueva, así que no se pierde nada.</li>
    </ul>

    <h3>Trabajar con los cambios de la contraparte</h3>
    <ol class="steps">
        <li>En la tarjeta <span class="field-label">Comentarios</span>, use <span class="btn-label">Descargar vN para la contraparte</span>, o envíe el enlace seguro que se describe más abajo. Los comentarios internos se omiten y el archivo lleva una referencia oculta a la versión que envió. N es el número de versión (por ejemplo, v7); obtiene una copia de Word que puede enviar al proveedor sin riesgo.</li>
        <li>Cuando vuelva su copia, súbala y deje <span class="field-label">Basado en</span> en automático. Se asocia a la versión que envió, aunque haya creado versiones más recientes desde entonces.</li>
        <li>En la tarjeta <span class="field-label">Aprobar o rechazar los cambios</span>, acepte o rechace cada cambio controlado, marque <span class="field-label">Restablecer nuestra redacción</span> para los cambios que hicieron sin control de cambios, o acepte o rechace todos los demás. Sus decisiones se guardan como una versión nueva; el archivo de la contraparte se conserva tal como se recibió.</li>
    </ol>

    <h3>Comentarios y notas</h3>
    <p>Los comentarios de Word de una versión se marcan como <strong>internos</strong> o <strong>compartidos</strong>. Solo los comentarios compartidos van en la copia para la contraparte. También puede añadir un comentario al documento, o una nota interna que nunca se escribe en ningún archivo. En un archivo de la otra parte, todos los comentarios empiezan como internos. Los de personas que no son usuarios aquí se muestran con un botón que comparte todos los comentarios de esa persona; comparta los de la propia otra parte para que la conversación siga en el archivo.</p>

    <h3>Revisión con IA y preguntas (opcional)</h3>
    <p>Legal puede contrastar una versión con su propio playbook, hacer preguntas sobre ella y pedir que se redacten cambios. Consulte <a href="#legal-clm-ai">Playbook, revisión con IA y runbooks</a>.</p>

    <h3>Registro de actividad</h3>
    <p>Cada subida, descarga, cambio de estado, decisión y acción del portal se registra en un registro a prueba de manipulaciones: cada entrada está encadenada a la anterior, y la página muestra si la cadena está intacta.</p>
</div>

<div class="doc-section" id="legal-clm-create">
    <h2>Crear un contrato y volver a encontrarlo</h2>
    <h3>Nuevo contrato</h3>
    <ol class="steps">
        <li>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contratos (CLM)</span> y haga clic en <strong>Nuevo contrato</strong>.</li>
        <li>Introduzca un <span class="field-label">Título</span> y elija el <span class="field-label">Tipo de contrato</span>: Acuerdo marco de servicios (MSA), Acuerdo de Servicios Profesionales (PSA), Declaración de trabajo (SOW), Formulario de pedido, Acuerdo de tratamiento de datos (DPA), Acuerdo de confidencialidad (NDA), Acuerdo de socio comercial (BAA), Enmienda, Renovación, Acuerdo de licencia, Carta complementaria u Otro.</li>
        <li>Escriba en el cuadro <span class="field-label">Proveedor</span> para encontrar el proveedor por empresa, dominio o nombre o correo del contacto, y <strong>elíjalo de la lista</strong>. El texto que solo se escribe no vincula ningún proveedor. El vínculo es lo que trae al contrato el riesgo, los seguros y el estado CCPA del proveedor.</li>
        <li>Añada la <span class="field-label">Contraparte (entidad legal)</span>, el valor, la moneda y las fechas que conozca. Legal puede establecer el <span class="field-label">Responsable legal</span>; también se puede establecer un <span class="field-label">Responsable de compras/abastecimiento</span>.</li>
        <li>Créelo. El contrato comienza en <span class="status-label">Recepción</span>. Suba el primer borrador en Word o PDF en su página.</li>
    </ol>
    <h3>La lista de contratos</h3>
    <ul>
        <li><strong>Pestañas:</strong> <span class="field-label">Abiertos</span>, <span class="field-label">Renovaciones</span>, <span class="field-label">En revisión legal</span>, <span class="field-label">Listo para firma</span>, <span class="field-label">Cerrados</span> y <span class="field-label">Todos</span>. El cuadro de búsqueda busca en todas ellas, y <span class="btn-label">Exportar CSV</span> descarga la lista que está viendo.</li>
        <li><strong>Esperando su intervención:</strong> las aprobaciones que se le han pedido, las tareas que dejó pendientes un compañero y las solicitudes de eliminación se muestran encima de la lista.</li>
    </ul>
    <h3>Panel de contratos</h3>
    <p><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Panel de contratos</span> muestra los contratos abiertos, el valor en vigor, lo que está pendiente de firma, lo que se renueva o vence en los próximos 90 días, cuánto dura cada etapa y en qué términos del playbook los proveedores ponen más objeciones. Haga clic en una barra para abrir los contratos que hay detrás. <span class="field-label">Requiere atención</span> enumera los que tienen un plazo y ninguna decisión, un aviso ausente o tardío, una brecha de seguro o ningún movimiento durante más de 30 días.</p>
    <h3>Contratos para Compras</h3>
    <p><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Compras</span> &rarr; <span class="menu-label">Contratos</span> es una página distinta: enumera los documentos de contrato archivados con los proveedores. Un contrato CLM firmado se archiva allí automáticamente, y su fecha de vencimiento sigue a la del contrato, de modo que Legal y Compras trabajan siempre con una sola fecha.</p>
</div>

<div class="doc-section" id="legal-clm-ai">
    <h2>Playbook, revisión con IA, riesgo del proveedor y runbooks</h2>
    <h3>El playbook</h3>
    <p>El playbook es la lista de cláusulas de Legal con su posición sobre cada una: la redacción preferida, una alternativa aceptable y la línea roja. Ábralo con <span class="menu-label">Playbook</span> en la página Contratos. Una cláusula puede llevar un texto estándar, aplicarse solo a algunos tipos de contrato y ser obligatoria cuando el proveedor tiene cierto riesgo, por ejemplo cuando trata información personal. La plataforma incluye un playbook predeterminado que Legal puede cambiar.</p>
    <h3>Revisión con IA</h3>
    <p>Un administrador activa <span class="field-label">Revisión de contratos con IA</span> en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span>, con una plataforma de IA configurada en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integración de IA</span>. El texto del contrato se envía entonces a esa plataforma.</p>
    <ul>
        <li><strong>Revisar una versión:</strong> cada cláusula del playbook obtiene un resultado (Cumple nuestra posición, Alternativa aceptable, Peor que nuestra alternativa o Falta) con la cita en la que se basa. Los cambios desde la última versión se explican con palabras sencillas. Una ventana muestra cada paso y cláusula mientras se ejecuta la revisión.</li>
        <li><strong>Preguntar sobre este contrato:</strong> escriba una pregunta como "¿Puede el proveedor cambiar sus precios sin nuestro consentimiento?". La respuesta procede únicamente del contrato, con citas.</li>
        <li><strong>Redactar los cambios:</strong> la IA convierte una sugerencia en cambios exactos. Usted los revisa, y los que conserve se convierten en cambios controlados en una versión nueva. Cuando varias cláusulas tienen borradores, <strong>Cambios redactados listos para aplicar</strong> aplica juntos los que marque, en una sola versión. Una cláusula que el contrato aún no tiene entra como párrafo propio. Un borrador que ya no se puede aplicar, porque su texto ha cambiado, sigue en la lista: redáctelo de nuevo o quítelo.</li>
    </ul>
    <p>Cada cita se comprueba con el documento, el texto oculto nunca se envía, y el texto de un contrato que intente dar instrucciones a la IA no se obedece, sino que se le notifica a usted. La revisión con IA no es asesoramiento jurídico y puede pasar por alto o interpretar mal las cláusulas.</p><p>Los cambios registrados por su propia parte se marcan como cambio nuestro. Puede conservarlos, retirarlos o reformularlos.</p>
    <h3>Riesgo del proveedor y "Añadir al documento"</h3>
    <p>La tarjeta <span class="field-label">Riesgo del proveedor</span> muestra lo que sus propios registros dicen del proveedor (respuestas de incorporación, calificación de seguridad, alertas de brechas, revisión de privacidad) y qué protecciones requiere. <span class="btn-label">Añadir al documento</span> incorpora una protección que falta a la versión de Word más reciente como un cambio controlado. La contraparte nunca ve esta tarjeta. Para añadir varias cláusulas a la vez, use <strong>Varias cláusulas a la vez</strong> en la misma tarjeta: marque las cláusulas, elija la redacción una sola vez y pulse el botón. La redacción de la revisión con IA se guarda primero como borrador, para que pueda comprobarla antes de incorporarla. Una cláusula que no se puede colocar se indica por su nombre y no detiene a las demás.</p><p>Para legal, Cyber TPRM y administradores, la tarjeta muestra también el último análisis FAIR completado del proveedor: la pérdida esperada por año (para precio y condiciones), el coste de un incidente grave (el peor caso, para el límite de responsabilidad) y un límite recomendado de ciberseguro. Avisa cuando el contrato o el certificado del proveedor tienen menos. No comparta estas cifras con el proveedor.</p>
    <h3>Runbooks</h3>
    <p>Un runbook es una lista de comprobación que aparece en la página del contrato cuando corresponde. Cada uno puede añadir las cláusulas que le faltan como cambios controlados y muestra lo que queda por hacer antes de la firma.</p>
    <table class="doc-table">
        <tr><th>Runbook</th><th>Se muestra cuando</th><th>Qué comprueba</th></tr>
        <tr><td><strong>CCPA</strong></td><td>El proveedor está dentro del alcance de la CCPA</td><td>El rol del proveedor, las cláusulas que la CCPA exige para ese rol, el cuestionario y sus brechas abiertas</td></tr>
        <tr><td><strong>Cifrado resistente a la computación cuántica</strong></td><td>El proveedor trata datos sensibles</td><td>La cláusula de cifrado poscuántico y si el servidor del proveedor acepta un intercambio de claves resistente a la computación cuántica</td></tr>
        <tr><td><strong>Precios de renovación automática</strong></td><td>El contrato se renueva automáticamente</td><td>El precio se mantiene igual salvo que ambas partes firmen una enmienda, y hay un plazo de preaviso registrado</td></tr>
    </table>
</div>

<div class="doc-section" id="legal-clm-word">
    <h2>Edición conjunta en Word para la Web (SharePoint)</h2>
    <p>Los compañeros pueden editar juntos un borrador en Word para la Web. La contraparte nunca ve SharePoint; sigue usando el enlace seguro.</p>
    <h3>Cuando Microsoft 365 está conectado</h3>
    <ol class="steps">
        <li>En el contrato, abra <span class="field-label">Editar en Word para la Web (SharePoint)</span>, elija la versión y haga clic en <span class="btn-label">Editar en Word para la Web</span>. Se coloca en su biblioteca de SharePoint una copia con el control de cambios activado.</li>
        <li>Edítela y coméntela con sus compañeros. <span class="btn-label">Buscar cambios</span> muestra quién la modificó por última vez.</li>
        <li>Haga clic en <span class="btn-label">Traer de vuelta como nueva versión</span>. Se convierte en una versión interna nueva con las comprobaciones habituales. Los comentarios hechos allí siguen siendo internos hasta que usted los comparta.</li>
    </ol>
    <h3>Cuando no está conectado</h3>
    <p>Descargue la copia para SharePoint desde la misma tarjeta, colóquela usted en SharePoint y suba la copia revisada cuando termine.</p>
    <h3>Conectar Microsoft 365 (administradores)</h3>
    <p>Abra <span class="menu-label">Configuración de CLM</span> y complete la tarjeta <strong>Microsoft 365</strong>: ID de directorio, ID de aplicación, certificado o secreto de cliente, y el sitio y la biblioteca de SharePoint. La tarjeta enumera cada paso para su administrador de Microsoft 365. La aplicación recibe acceso a un único sitio (Sites.Selected). Haga clic en <span class="btn-label">Guardar y probar</span>.</p>
</div>

<div class="doc-section" id="legal-contract-portal">
    <h2>Compartir un contrato con la contraparte (enlace seguro)</h2>
    <p>En lugar de intercambiar archivos por correo, Legal puede enviar al equipo legal de la contraparte un <strong>enlace seguro</strong>. A través de él pueden descargar la versión que usted eligió, subir su respuesta, enviarle un mensaje o confirmar que están de acuerdo.</p>
    <ol class="steps">
        <li>En el contrato, abra la tarjeta <span class="field-label">Compartir con la contraparte</span> y <span class="field-label">Enviar un enlace seguro</span>.</li>
        <li>Introduzca su correo electrónico (y su nombre), elija la versión que va a compartir, cuántos días funciona el enlace (de 1 a 60, 14 de forma predeterminada), si puede subir una respuesta y un mensaje opcional.</li>
        <li>Haga clic en <span class="btn-label">Crear enlace</span>. El enlace se le envía por correo y se le muestra a usted para que lo copie. Mientras funcione, puede volver a mostrarlo con <span class="btn-label">Mostrar enlace</span>; eso queda registrado en el registro de actividad.</li>
    </ol>
    <p><strong>Lo que ve la contraparte:</strong> cada vez que abren el enlace en un navegador nuevo, les enviamos por correo un código de 6 dígitos, de modo que un enlace reenviado no le sirve a nadie más. Tras introducir el código pueden descargar la versión compartida (sin los comentarios internos), subir archivos Word o PDF, enviar un mensaje y marcar una casilla para confirmar que están de acuerdo con la versión compartida. Lo que suben se convierte en versiones nuevas de la contraparte, asociadas a la versión que usted compartió, con todas las comprobaciones habituales. Al crear el enlace, <strong>En el navegador puede</strong> define si puede sugerir cambios y comentar, solo comentar o ninguna de las dos cosas; puede cambiarlo después en la tarjeta. En su editor todos los cambios quedan registrados, no puede aceptar ni rechazar cambios y solo ve los comentarios compartidos. Puede guardar un borrador privado que nadie de su parte puede ver; usted recibe una versión nueva cuando pulsa Enviar. Word siempre sigue siendo posible. Antes de compartir un comentario interno, la tarjeta Comentarios muestra el texto exacto y quién podrá verlo.</p>
    <p><strong>Lo que ve usted:</strong> la tarjeta lista cada enlace con su estado (Activo, Vencido, Retirado, Reemplazado, Bloqueado o Contrato cerrado) y cuántas veces se abrió, y muestra sus mensajes y conformidades. Se envía un correo al responsable legal del contrato (o, si no lo hay, al grupo Legal) cada vez que suben un archivo, escriben o dan su conformidad.</p>
    <div class="callout callout-info">
        <strong>Protecciones integradas:</strong> los códigos caducan a los 10 minutos y están limitados a 5 por hora; 20 códigos incorrectos bloquean el enlace. Enviar un enlace más reciente a la misma persona sustituye al anterior. Puede retirar un enlace en cualquier momento. Las subidas se detienen cuando el contrato pasa a Listo para firma, y todos los enlaces dejan de funcionar cuando el contrato se firma, vence o se rescinde.
    </div>
</div>

<div class="doc-section" id="legal-nda">
    <h2>NDA de autoservicio <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>Adquisiciones, Cyber TPRM y Legal pueden invitar a otra empresa a un acuerdo de confidencialidad (NDA) mutuo antes de que sea proveedor. No se necesita ni un registro de proveedor ni una cuenta. Un administrador lo activa en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span> &rarr; <span class="field-label">NDA de autoservicio</span>. La página se abre desde Contratos (CLM) con <span class="btn-label">Acuerdos NDA</span>.</p>
    <h3>Publicar una plantilla (Legal)</h3>
    <ol class="steps">
        <li>Asigne el rol <strong>Autoridades de firma</strong> a la persona que firma en nombre de su empresa.</li>
        <li>Añada el texto inicial recomendado o su propio archivo de Word con los campos indicados, por ejemplo <code>{{their_company}}</code>. Pida a sus abogados que revisen el texto.</li>
        <li>Otra persona de Legal abre el archivo de Word y lo publica. Nadie puede publicar una plantilla que haya añadido.</li>
    </ol>
    <p>Un texto publicado nunca cambia; añada en su lugar una revisión nueva. <strong>Archivar</strong> impide invitaciones nuevas y deja que las abiertas terminen. <strong>Retirar</strong> detiene de inmediato las abiertas, y no se envía nada más para firma con ese texto.</p>
    <h3>Invitar a una empresa</h3>
    <p>Introduzca el nombre y el correo electrónico de trabajo del contacto, elija el propósito y cree la invitación. Se envía por correo electrónico, y el enlace se muestra una única vez para copiarlo. Funciona durante 14 días y solo con el código que enviamos por correo electrónico al contacto. Usted ve sus propias invitaciones; Legal las ve todas.</p>
    <h3>Qué hace la otra empresa</h3>
    <p>Confirma el código, introduce la razón social y la dirección de su empresa, lee el acuerdo y lo acepta. Si el contacto firma en nombre de la empresa y no se cambió nada, el NDA pasa directamente a la firma. Aceptar el texto no es una firma: cada firmante recibe un enlace y un código aparte. Antes de firmar, nuestro firmante confirma los datos que escribió la otra empresa.</p>
    <p>Todo lo demás pasa primero por Legal: un cambio, que la otra empresa hace en el navegador o en Word, una pregunta u otro firmante. Lo mismo ocurre cuando una regla de aprobación abarca los NDA o se exige una revisión final. Un NDA firmado es un contrato como cualquier otro y puede vincularse más adelante a un proveedor.</p>
    <h3>Un enlace reutilizable</h3>
    <p>Un administrador también puede activar <span class="field-label">Enlace de NDA reutilizable</span> en Funciones. Legal crea entonces un enlace en la página NDA, para un sitio web o una firma de correo. Cualquier empresa puede usarlo para solicitar un NDA. La página no muestra ningún acuerdo ni nombres.</p>
    <p>El visitante indica su nombre, su correo de trabajo, su empresa y el correo de trabajo de la persona con la que habla en su empresa, y confirma el código que enviamos por correo. La solicitud espera entonces en la página NDA. Legal ve todas las solicitudes; la persona indicada también la ve, si puede enviar NDA. Compruebe que conoce a la empresa: solo está confirmada la dirección de correo. <span class="btn-label">Enviar la invitación</span> inicia una invitación normal y <span class="btn-label">Descartar, no enviar nada</span> cierra la solicitud. Las solicitudes nuevas se comunican por correo a la persona indicada, o a Legal, como máximo una vez por hora. El correo electrónico debe estar activado. El número de solicitudes por buzón, por dirección de red y por día está limitado, y las solicitudes que nadie confirmó se eliminan a los dos días; las ya tramitadas, a los 90 días.</p>
</div>

<div class="doc-section" id="employee-ndas">
    <h2>Acuerdos de confidencialidad de empleados <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>RR. HH. puede pedir a un empleado que lea y firme un acuerdo de confidencialidad en una página privada. Un administrador activa <span class="field-label">Acuerdos de confidencialidad de empleados</span> en Admin &rarr; Funciones. Nadie puede usarlo hasta que alguien tenga el grupo <strong>HR</strong> o <strong>Employment Legal</strong>, que se asignan en la cuenta del usuario como cualquier otro grupo. Los administradores y Legal no entran automáticamente.</p>
    <p>Legal Laboral agrega el texto del acuerdo en la página Acuerdos de confidencialidad de empleados: un archivo de Word propio o el texto inicial recomendado. Indica el empleador, los estados en que puede usarse el texto y qué pueden hacer los empleados: solo preguntar, también comentar o también proponer cambios. Una segunda persona de Legal Laboral lo publica. <strong>Pida a su abogado laboralista que revise el texto para cada estado en que lo use.</strong> El texto recomendado es un punto de partida, no asesoramiento legal.</p>
    <ol class="steps">
        <li>RR. HH. envía la invitación por correo.</li>
        <li>El empleado confirma quién es con un código enviado por correo o, si el inicio de sesión único está configurado, con la cuenta de la empresa. Esto no da acceso al resto de FairTPRM.</li>
        <li>El empleado comprueba el nombre, el cargo y el departamento y elige el estado en que trabaja. El inicio de sesión único completa lo que sabe, y nada se detiene si no envía nada. RR. HH. ve lo que se cambió.</li>
        <li>El empleado lee el acuerdo, puede descargarlo y firma escribiendo su nombre. Ambas partes reciben un PDF sellado con un certificado.</li>
    </ol>
    <p>Una pregunta, un comentario o un cambio propuesto detiene la firma hasta que Legal Laboral responda. RR. HH. ve que hay algo abierto, no lo que se escribió. Cuando el texto cambia, el empleado lo lee de nuevo antes de firmar. Si ningún texto cubre el estado, se avisa a Legal Laboral.</p>
    <p>Los acuerdos están cifrados y no aparecen en ningún otro lugar: ni en Contratos, ni en la búsqueda, los informes o la API. Nadie ve el suyo desde dentro. En una emergencia, un administrador puede pedir unas horas de acceso de lectura con un motivo escrito. Se avisa de inmediato a Legal Laboral y se registra cada NDA que se abre.</p>
</div>

<div class="doc-section" id="legal-clm-final-review">
    <h2>Revisión final antes de la firma</h2>
    <p>La tarjeta <span class="field-label">Revisión final</span> es la última comprobación de la versión más reciente antes de que salga para conformidad o firma. Necesita que la revisión con IA esté activada. Busca cambios y comentarios sin resolver, marcadores de posición y notas de redacción que hayan quedado en el texto, cláusulas del playbook que falten o hayan empeorado, e importes, fechas, definiciones, referencias cruzadas y nombres de las partes que no coincidan entre sí. El equipo legal también puede omitirla: abra <strong>Omitir la revisión final y enviar vN a firma tal como está</strong>, indique un motivo y la versión más reciente queda bloqueada para firma. Los cambios con seguimiento se aceptan en una copia limpia. Las aprobaciones exigidas siguen siendo necesarias y el motivo queda en el historial.</p>
    <ol class="steps">
        <li>Ejecute la revisión final sobre la versión más reciente. Puede tardar unos minutos.</li>
        <li>Trabaje la lista de elementos devueltos. Cada elemento puede convertirse en cambios controlados con <span class="btn-label">Redactar los cambios</span>.</li>
        <li>Suba o cree una versión nueva y ejecútela de nuevo hasta que la tarjeta indique que la versión está lista.</li>
    </ol>
    <p>En <span class="menu-label">Configuración de CLM</span>, Legal puede exigir una revisión final superada antes de Listo para firma. Aun así, se puede omitir con un motivo por escrito, que va al registro de actividad.</p>
    <h3>Editar en el navegador</h3>
    <p>No se necesita licencia de Word. En la tarjeta Versiones, <span class="btn-label">Editar en el navegador</span> abre la versión de Word más reciente en un editor en la página. Solo pueden usarlo las personas asignadas al contrato: sus responsables, quienes tienen permiso de edición y quienes están en su lista de acceso, y solo mientras el contrato admita cambios. La otra parte nunca accede a esta página: un enlace seguro puede darle su propio editor (vea cómo compartir un contrato con la contraparte). El control de cambios está siempre activado y no se puede desactivar. <span class="btn-label">Guardar como versión nueva</span> conserva todas las versiones anteriores. Durante Recepción y Redacción también puede usarlo cualquier miembro de compras que pueda abrir el contrato, y también un miembro de compras al que se le pide la aprobación, hasta que decida.</p>
    <p>Puede cambiar texto y formato, añadir y resolver comentarios, y ver los cambios de la otra parte. Acepte o rechace los cambios en la página del contrato. Aquí no se pueden añadir imágenes, enlaces, tablas nuevas, listas nuevas ni notas al pie; use Word para eso. Si alguien añade una versión mientras usted edita, no se guarda y no se pierde nada: elija File &gt; Create a Copy para conservar su trabajo. Sus comentarios son internos hasta que los comparta.</p>
    <h3>Cronología &amp; Mis tareas de CLM</h3>
    <p>Bajo el título de un contrato, <strong>Cronología</strong> muestra cada paso con su fecha y su duración, y a quién espera ahora el contrato: personas de su equipo, la otra parte o ambas. Si la persona tiene foto de perfil, se muestra. La otra parte nunca lo ve. Encima, <strong>Siguiente paso</strong> indica lo único que hay que hacer ahora, con un enlace; cuando antes debe actuar otra persona, dice quién. Las pestañas muestran una parte del contrato cada vez, y <strong>Mostrar todo</strong> muestra la página completa. Donde se elige a una persona, escriba parte del nombre o del correo y selecciónela en la lista.</p>
    <p><strong>Mis tareas de CLM</strong>, en la barra lateral, muestra lo que espera por usted en los contratos: aprobaciones, firmas, respuestas por revisar, próximos pasos de los contratos de los que es responsable y renovaciones por decidir en un plazo de 30 días. Funciona sin correo electrónico. Abra una tarea para realizarla; sale de la lista cuando el trabajo está hecho. Quienes gestionan contratos también ven el trabajo sin responsable activo. El número junto a <span class="menu-label">Contratos (CLM)</span> en el menú indica cuántos contratos esperan su aprobación o revisión.</p>
</div>

<div class="doc-section" id="legal-clm-approval-rules">
    <h2>Reglas y pasos de aprobación <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>Las reglas de aprobación indican quién debe aprobar un contrato antes de que se pueda firmar. Las mantienen en la página Contratos, en <span class="menu-label">Configuración de CLM</span> &rarr; <span class="menu-label">Reglas de aprobación</span>, las personas que gestionan los contratos. Sin reglas, Legal elige a los aprobadores en la tarjeta <span class="field-label">Aprobaciones</span> de un contrato, y la aprobación solo es necesaria una vez que se ha solicitado. Legal también puede preguntar a cualquier persona por su nombre, por ejemplo al responsable de negocio. Quien no tenga un rol de contratos obtiene acceso solo a ese contrato, para leerlo en el navegador y decidir; a los auditores no se les puede preguntar. Ese acceso termina cuando se cierra su tarea de aprobación: decide, la solicitud se rechaza o se retira, o se añade una versión más reciente. Para mantener a alguien en el contrato, marque <span class="field-label">Mantener el acceso que esto concede después de cerrarse la tarea</span> al preguntar o haga clic en <span class="btn-label">Mantener acceso</span> en la tarjeta de acceso. Quien pidió la aprobación recibe un correo con el resultado.</p>
    <p>Una regla dice: los contratos de <em>un tipo</em> (o de cualquier tipo) con un valor de <em>al menos un importe</em> (o de cualquier importe) necesitan la aprobación de <em>una persona concreta</em>, o de <em>cualquier miembro de un grupo</em>, en <em>un paso</em> del 1 al 5.</p>
    <ol class="steps">
        <li>En la tarjeta Reglas de aprobación, en Añadir una regla, dé a la regla un <span class="field-label">Nombre</span> y elija el <span class="field-label">Tipo de contrato</span>, el importe (<span class="field-label">Valor de al menos</span>) y su <span class="field-label">Moneda</span>, el <span class="field-label">Paso</span> y quién aprueba (<span class="field-label">Aprobación de</span>: una persona o un grupo). Después haga clic en <span class="btn-label">Añadir regla</span>.</li>
        <li>Cuando alguien pide la aprobación de una versión, el formulario enumera las reglas que se aplican y quién puede responder por cada una. Debe nombrarse un aprobador para cada regla.</li>
        <li>Los pasos se ejecutan en orden. A los aprobadores del mismo paso se les pregunta a la vez. A un paso posterior se le pregunta, y puede decidir, solo cuando el paso anterior ha terminado.</li>
        <li>Cuando todos los pasos han aprobado, la versión puede bloquearse para firma.</li>
    </ol>
    <h3>Qué garantizan las reglas</h3>
    <ul>
        <li><strong>Una regla no puede saltarse.</strong> Sin un aprobador para cada regla la solicitud se rechaza, el solicitante no puede responder por una regla, y retirar un paquete no levanta lo que una regla exige.</li>
        <li><strong>Un valor desconocido cuenta como superior al importe.</strong> Un contrato sin valor, o con un valor en una moneda distinta de la de la regla, se trata como si necesitara la aprobación.</li>
        <li><strong>La aprobación está ligada a los términos.</strong> Cubre la versión exacta y el tipo, el valor y la moneda del contrato. Cuando uno de ellos cambia, el paquete deja de contar y la aprobación se pide de nuevo. Lo mismo ocurre cuando cambia el proveedor del contrato o se registra un riesgo nuevo para él.</li>
        <li><strong>Se comprueban dos veces.</strong> Las reglas se comprueban cuando la versión se bloquea para firma y de nuevo cuando se envía para firma (firma electrónica integrada, DocuSign o Acrobat Sign), frente al contrato y las reglas tal como estén en ese momento.</li>
        <li><strong>Los sustitutos conservan su lugar.</strong> El sustituto de un aprobador que se ha ido asume el mismo paso y la misma regla.</li><li><strong>Una persona distinta por regla, si lo desea.</strong> Quien pertenece a dos grupos puede responder a dos reglas. Active <span class="field-label">Cada regla necesita una persona distinta</span> en la tarjeta de reglas de aprobación para evitarlo.</li>
    </ul>
    <p>Añadir, desactivar y eliminar una regla se escribe en el registro de auditoría.</p>
</div>

<div class="doc-section" id="legal-contract-signature">
    <h2>Firma electrónica</h2>
    <p>Cuando un contrato está <strong>Listo para firma</strong>, Legal puede enviar la versión bloqueada a todas las personas que firman, tanto de nuestra parte como de la contraparte. Los firmantes no necesitan una cuenta. La única excepción es un firmante elegido como autoridad de firma, que inicia sesión y confirma con su contraseña. Cuando firma la última persona, FairTPRM añade un certificado de finalización, sella el PDF y pasa el contrato a <strong>Firmado</strong>.</p>
    <ol class="steps">
        <li>Pase el contrato a <span class="field-label">Listo para firma</span>. Esto bloquea la versión que se va a firmar (no debe tener cambios controlados, comentarios ni texto oculto).</li>
        <li>En la tarjeta <span class="field-label">Firmas</span>, añada cada firmante: nombre, correo electrónico y, opcionalmente, cargo, empresa y parte (la nuestra o la contraparte). Para nuestra parte puede elegir en su lugar una <a href="#legal-clm-signing-authorities">Autoridad de firma</a>. Hasta 10 firmantes.</li>
        <li>Elija si firman <strong>uno tras otro</strong> en el orden indicado o todos a la vez, cuántos días permanece abierta la solicitud (de 1 a 60, 30 por defecto) y un mensaje opcional.</li>
        <li>Haga clic en <span class="btn-label">Enviar para firma</span>. Cada firmante al que le toca firmar recibe un correo con su propio enlace. Los enlaces también se le muestran a usted <strong>una sola vez</strong>, para que los copie si un correo no llega.</li>
    </ol>
    <p><strong>Antes de enviar,</strong> la aplicación compara el PDF que se firma con el texto del archivo de Word. Las palabras que solo tiene uno de los dos, por ejemplo de un campo o de la etiqueta de una lista, aparecen sobre el botón de envío; revíselas y marque la casilla para enviar. En la mayoría de los contratos no aparece ninguna lista.</p>
    <p><strong>Un recordatorio</strong> aparece en la tarjeta Firmas cuando falta, es insuficiente o ha vencido un seguro que exige este contrato, o cuando el texto todavía tiene direcciones ficticias como name@company.example. Aun así puede enviarlo. La revisión final también señala las direcciones ficticias. Una copia limpia solo se bloquea si dice exactamente lo mismo que la versión de la que se hizo.</p>
    <h3>Lo que hace un firmante</h3>
    <ol class="steps">
        <li><strong>Confirma su identidad:</strong> al abrir el enlace se le pide un código de 6 dígitos, que se le envía por correo. Un enlace reenviado no sirve de nada sin acceso a su buzón.</li>
        <li><strong>Acepta firmar electrónicamente:</strong> lee un breve aviso de consentimiento (registros y firmas electrónicos, copia en papel a petición, cómo retirar el consentimiento) y marca una casilla.</li>
        <li><strong>Abre el documento:</strong> el PDF que se va a firmar se abre en una pestaña nueva. No puede firmar antes de abrirlo.</li>
        <li><strong>Firma:</strong> escribe su nombre completo (y, opcionalmente, su cargo) y marca una casilla para confirmar que tiene la intención de firmar este documento, identificado por su huella. También puede <strong>rechazar</strong> la firma, indicando un motivo.</li>
    </ol>
    <p>Todos firman el mismo PDF. Su huella SHA-256 se registra al enviar la solicitud y cada firmante la confirma, de modo que nadie puede firmar un archivo distinto.</p>
    <h3>La copia firmada</h3>
    <p>Después de la última firma, FairTPRM redacta un <strong>Certificado de finalización</strong> que enumera cada firmante, su correo electrónico, cuándo se verificó, dio su consentimiento, abrió y firmó, el nombre que escribió, su dirección IP y navegador, y la huella del documento. El certificado se adjunta al final del acuerdo o se conserva como documento aparte: el valor predeterminado se establece en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span>, y Legal puede elegir otra cosa en un contrato. Después, el PDF se sella con una firma digital: cualquier cambio posterior aparece como no válido en el panel de firmas de un lector de PDF. Los firmantes y Legal reciben por correo un enlace a la copia firmada, y Legal puede descargarla, así como el PDF que se envió, desde la tarjeta Firmas.</p><p>Si una copia firmada registrada indica que un emisor de certificados no está en la lista, Legal puede volver a comprobar los certificados después de una actualización.</p>
    <p><strong>Sello de tiempo de confianza opcional:</strong> un administrador puede configurar un servidor de sellado de tiempo (RFC 3161) en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span>. Cada copia firmada lleva entonces además un sello de tiempo de ese servidor, que demuestra cuándo se firmó con independencia de este sistema. Si no se puede acceder al servidor, las firmas siguen siendo válidas y Legal puede volver a intentar el sellado desde la tarjeta Firmas.</p>
    <h3>Dónde van las firmas en el documento</h3>
    <p>Las etiquetas de firma que ya están en el documento se detectan y se utilizan. Para colocar los campos usted mismo, abra <span class="field-label">Colocar campos de firma</span> en un contrato que esté Listo para firma y arrastre Firma, Iniciales, Nombre, Cargo, Fecha de firma, Empresa o Correo electrónico a la página para cada firmante. El firmante 1 es la fila 1 de la lista de firmantes. Quien no tenga un campo firma en una página de firmas añadida después del documento.</p>
    <h3>Firmado en otro lugar</h3>
    <p>Para un contrato firmado en papel o con otro servicio, use <span class="field-label">Registrar como firmado en otro lugar</span> en la tarjeta Firmas y suba el PDF firmado exactamente como se entregó. Se comprueban sus firmas digitales, el contrato pasa a Firmado y la copia se archiva con el proveedor.</p>
    <h3>Seguimiento y cambios</h3>
    <p>La tarjeta Firmas muestra el paso en que está cada firmante (invitado, abrió el enlace, verificado, aceptó, abrió el documento, firmó, rechazó, bloqueado). Se envía un correo a Legal cuando alguien firma, rechaza la firma o bloquea su enlace. Legal puede enviar a un firmante un enlace nuevo (el anterior deja de funcionar y un enlace bloqueado se desbloquea) o retirar toda la solicitud indicando un motivo. Sacar el contrato del estado Listo para firma retira automáticamente cualquier solicitud abierta. Una solicitud rechazada, retirada o vencida puede sustituirse por una nueva.</p>
    <div class="callout callout-info">
        <strong>Protecciones integradas:</strong> solo las personas que gestionan contratos pueden enviar, reenviar o retirar. Es decir, Legal y, con la política de acceso Equipo pequeño, también los administradores. Los enlaces se guardan únicamente como huellas. Los códigos caducan a los 10 minutos y están limitados a 5 por hora; 20 códigos incorrectos bloquean el enlace. Cada paso (envío, solicitud de código, verificación, consentimiento, apertura del documento, firma, rechazo, retirada, finalización, descarga) se registra en el registro de actividad a prueba de manipulaciones del contrato.
    </div>
    <div class="callout callout-warning">
        <strong>Sobre la validez legal:</strong> se trata de una firma electrónica simple, reconocida por la ESIGN Act y la UETA en EE. UU. y por eIDAS en la UE. Algunos documentos (por ejemplo, ciertos documentos inmobiliarios, de derecho de familia o notariales, o los contratos que exigen una firma electrónica cualificada) no pueden firmarse de esta forma. En caso de duda, consulte con su asesor jurídico.
    </div>
</div>

<div class="doc-section" id="legal-clm-signing-authorities">
    <h2>Autoridades de firma y Firmas pendientes</h2>
    <p>Una <strong>Autoridad de firma</strong> firma contratos en nombre de su empresa dentro de la aplicación, sin enlaces por correo electrónico. El grupo existe solo mientras CLM está activado.</p>
    <h3>Configuración</h3>
    <ol class="steps">
        <li>Un administrador añade a la persona al grupo <strong>Autoridades de firma</strong> en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuarios</span> con el botón <span class="btn-label">Grupos</span>.</li>
        <li>Cuando Legal envía un contrato para firma, elige a la persona en la lista <span class="field-label">Autoridad de firma</span> de un firmante de nuestra parte.</li>
    </ol>
    <h3>Firmar un contrato</h3>
    <ol class="steps">
        <li>Recibe un correo electrónico, y <span class="menu-label">Firmas pendientes</span>, en la parte superior de su barra lateral, muestra un número. Ábralo.</li>
        <li>La primera vez, haga clic en <span class="btn-label">Configurar mi firma</span>: escríbala, dibújela o suba una imagen. Se almacena cifrada y se coloca en cada contrato que firme.</li>
        <li>Haga clic en <span class="btn-label">Revisar y firmar</span>, después abra y lea el documento. No puede firmar antes de abrirlo.</li>
        <li>Introduzca su contraseña, y su código de autenticador si usa uno, y haga clic en <span class="btn-label">Firmar el contrato</span>. También puede rechazar la firma.</li>
    </ol>
    <p>Usted ve solo los contratos que se le han asignado. Las contraseñas incorrectas repetidas bloquean la solicitud; Legal puede volver a enviarla.</p>
    <p><strong>Contratos que ha firmado</strong> muestra todos los contratos que firmó en la aplicación. Abra allí la copia final; hasta que todos hayan firmado, verá el documento que usted firmó. Cada apertura queda anotada en el registro de actividad del contrato.</p>
</div>

<div class="doc-section" id="legal-clm-docusign">
    <h2>Conector de DocuSign <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>La versión bloqueada para firma puede enviarse a través de su propia cuenta de DocuSign en lugar de la firma electrónica integrada. El envío usa las mismas comprobaciones, la misma versión bloqueada y exactamente el mismo PDF. Los firmantes reciben el correo propio de DocuSign y firman allí. Cuando el sobre se completa, FairTPRM descarga el PDF combinado (documentos y certificado de finalización), lo conserva byte por byte, lo comprueba como cualquier copia firmada, lo archiva con el proveedor y pasa el contrato a <strong>Firmado</strong>.</p>
    <h3>Conectar su cuenta de DocuSign</h3>
    <p>Un administrador hace esto una sola vez, en la página Contratos, en <span class="menu-label">Configuración de CLM</span> &rarr; <span class="menu-label">DocuSign</span>. Necesita una cuenta de DocuSign con acceso a la API; una cuenta de desarrollador gratuita es suficiente para una prueba.</p>
    <ol class="steps">
        <li><strong>Cree una aplicación.</strong> En DocuSign, abra <span class="menu-label">Apps and Keys</span> y añada una aplicación. Si DocuSign pregunta por el tipo de integración, elija el de una integración que usa su propia organización (se muestra como <em>Private custom integration</em>), no un tipo de socio o revendedor. Copie la <strong>clave de integración</strong> de la aplicación.</li>
        <li><strong>Añada un par de claves.</strong> En la aplicación, en Service Integration, genere un par de claves RSA y copie la <strong>clave privada</strong> de inmediato: DocuSign la muestra una sola vez. No se necesita ninguna clave secreta.</li>
        <li><strong>Añada un URI de redirección.</strong> En la aplicación, añada la dirección de su página Configuración de CLM (se muestra en la tarjeta DocuSign) como URI de redirección. Se usa únicamente para el paso de consentimiento de más abajo.</li>
        <li><strong>Busque el ID de usuario.</strong> En la página Apps and Keys, copie el <strong>User ID</strong> del usuario de DocuSign en cuyo nombre se envían los contratos.</li>
        <li><strong>Introduzca los valores.</strong> En la tarjeta DocuSign, marque <span class="field-label">Usar DocuSign para las firmas</span>, elija el <span class="field-label">Entorno</span> (Desarrollador (demo) o Producción), introduzca la <span class="field-label">Clave de integración</span>, el <span class="field-label">ID de usuario del remitente</span> y la <span class="field-label">Clave privada RSA de la clave de integración</span>, y haga clic en <span class="btn-label">Guardar y probar</span>. La conexión se prueba de inmediato.</li>
        <li><strong>Conceda el consentimiento una vez.</strong> La primera prueba responde que se requiere consentimiento. Haga clic en <span class="btn-label">Abrir la página de consentimiento de DocuSign</span>, inicie sesión como ese usuario de DocuSign (o como administrador de DocuSign) y acepte. Vuelve a Configuración de CLM, que prueba la conexión otra vez y muestra el resultado.</li>
    </ol>
    <p>La clave privada, la clave de Connect y el token de acceso se guardan cifrados y nunca vuelven a mostrarse. El servidor debe poder acceder a <code>account.docusign.com</code> (producción) o <code>account-d.docusign.com</code> (desarrollador) y a <code>*.docusign.net</code> por HTTPS.</p>
    <h3>Opcional: mensajes de estado de DocuSign (Connect)</h3>
    <p>Sin esto, una tarea programada (<span class="field-label">CLM DocuSign Status</span>, cada 15 minutos) lee cada sobre abierto. Con ello, DocuSign informa a FairTPRM de una firma en cuestión de segundos. Su dirección de FairTPRM debe ser accesible desde internet por HTTPS.</p>
    <ol class="steps">
        <li>En DocuSign, abra las páginas de administración, luego <span class="menu-label">Integrations</span> &rarr; <span class="menu-label">Connect</span> &rarr; <span class="menu-label">Connect Keys</span>, y añada una clave secreta. Cópiela de inmediato.</li>
        <li>En la tarjeta DocuSign, introdúzcala como <span class="field-label">Clave HMAC de Connect</span> y marque <span class="field-label">Recibir mensajes de estado de DocuSign (Connect)</span>.</li>
    </ol>
    <p>No se necesita ninguna configuración de Connect en DocuSign: cada sobre lleva la dirección a la que notificar. Un mensaje solo se acepta cuando su firma HMAC-SHA256 coincide con la clave guardada, un mensaje repetido se trata una sola vez, y no se da por cierto nada de lo que dice un mensaje: solo hace que FairTPRM lea ese sobre en DocuSign.</p>
    <h3>Enviar un sobre y seguirlo</h3>
    <ol class="steps">
        <li>Bloquee la versión para firma y añada a los firmantes, igual que para la firma electrónica integrada.</li>
        <li>En <span class="field-label">Enviar con</span>, elija <strong>DocuSign</strong> y haga clic en <span class="btn-label">Enviar para firma</span>. Los campos de firma salen de los lugares de firma del documento; un firmante que no tiene ninguno recibe un campo al pie de la última página. Los firmantes firman en orden o todos a la vez, y el sobre caduca tras el número de días que usted eligió.</li>
        <li>La tarjeta Firmas muestra el estado del sobre. Legal puede leer el estado a petición o anular el sobre con un motivo. El estado se puede volver a consultar tras un minuto.</li>
    </ol>
    <ul>
        <li>Ningún sobre se envía dos veces: cuando se pierde una respuesta de DocuSign, el sobre se busca antes de volver a enviar nada.</li>
        <li>Los sobres rechazados, anulados y caducados se cierran con el motivo y dejan el contrato listo para enviarse de nuevo.</li>
        <li>Mientras un sobre está en curso, el contrato no puede desbloquearse, enviarse de nuevo ni registrarse como firmado en otro lugar. Anule primero el sobre.</li>
    </ul>
    <div class="callout callout-warning">
        <strong>Límites de esta versión:</strong> un PDF por sobre, sin firma incrustada y sin plantillas de DocuSign. El paso de una cuenta de desarrollador a producción sigue la revisión de puesta en producción (go-live) de la aplicación que hace el propio DocuSign.
    </div>
    <p>DocuSign es una marca comercial de Docusign, Inc. FairTPRM no está afiliado a Docusign, Inc. ni cuenta con su respaldo.</p>
</div>

<div class="doc-section" id="legal-clm-acrobat-sign">
    <h2>Conector de Adobe Acrobat Sign <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>La versión bloqueada también puede enviarse a través de su propia cuenta de Acrobat Sign. Funciona como el conector de DocuSign: las mismas comprobaciones, el mismo PDF, y la copia firmada con su informe de auditoría vuelve al contrato, que pasa a <strong>Firmado</strong>. Solo el remitente necesita una licencia de Acrobat Sign.</p>
    <h3>Conectar su cuenta (administradores)</h3>
    <ol class="steps">
        <li>En Acrobat Sign, abra las aplicaciones API de su cuenta y cree una aplicación para su propia cuenta (dominio: Customer).</li>
        <li>En la tarjeta <span class="field-label">Adobe Acrobat Sign</span> de <span class="menu-label">Configuración de CLM</span>, copie la dirección de redirección e introdúzcala en la configuración OAuth de la aplicación. Active los ámbitos que enumera la tarjeta, cada uno con el modificador "self".</li>
        <li>Introduzca el <span class="field-label">ID de aplicación (ID de cliente)</span> y el <span class="field-label">Secreto de cliente</span> en la tarjeta, marque <span class="field-label">Usar Acrobat Sign para las firmas de contratos</span> y guarde.</li>
        <li>Haga clic en <span class="btn-label">Conectar con Acrobat Sign</span>, inicie sesión como el usuario en cuyo nombre se envían los contratos y autorice la aplicación.</li>
    </ol>
    <div class="callout callout-info">
        <strong>¿La página de inicio de sesión indica una solicitud no válida?</strong> Es posible que su cuenta esté en su propia dirección. Copie la dirección que muestra su navegador cuando ha iniciado sesión en Acrobat Sign, por ejemplo <code>secure.na4.adobesign.com</code>, en <span class="field-label">Dirección de inicio de sesión de la cuenta (opcional)</span>, guarde y vuelva a conectar.
    </div>
    <h3>Enviar un acuerdo y hacer su seguimiento</h3>
    <ol class="steps">
        <li>Bloquee la versión para firma, añada los firmantes y elija <strong>Acrobat Sign</strong> en <span class="field-label">Enviar con</span>.</li>
        <li>Los firmantes reciben el propio correo de Acrobat Sign y firman allí. La tarea <span class="field-label">CLM Acrobat Sign Status</span> lee el estado cada 15 minutos, o en menos de un minuto cuando se activan los mensajes de estado (webhook) en la tarjeta.</li>
        <li>Un acuerdo rechazado, cancelado o vencido se cierra y deja el contrato listo para volver a enviarse. Legal puede cancelar un acuerdo indicando un motivo.</li>
    </ol>
    <p>Adobe y Acrobat Sign son marcas comerciales de Adobe. FairTPRM no está afiliado a Adobe, ni cuenta con su respaldo o patrocinio.</p>
</div>

<div class="doc-section" id="legal-clm-execution-evidence">
    <h2>Evidencia de firma y correcciones <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>La tarjeta <span class="field-label">Evidencia de firma</span> de un contrato muestra cómo se firmó el contrato y hasta qué punto está probado: sellado por la firma electrónica integrada, una copia firmada cuya firma se verificó, una copia aceptada con un motivo por escrito, o ninguna copia registrada. Legal puede corregir el registro a posteriori. El archivo guardado nunca se modifica, y cada acción se escribe en el registro de actividad y en el registro de auditoría con los valores antiguos y nuevos.</p>
    <h3>Registrar la copia firmada más tarde</h3>
    <p>Un contrato firmado o vencido sin copia firmada registrada (firmado antes de que se conservara la evidencia, o marcado como firmado con un motivo) puede recibir el PDF cuando se encuentre. El archivo pasa la misma comprobación de firma que cualquier copia firmada en otro lugar, se convierte en la evidencia en vigor y se archiva con el proveedor. El estado y las fechas del contrato no cambian.</p>
    <h3>Corregir los datos</h3>
    <p>La fecha de firma, los firmantes y la referencia introducidos con una copia firmada en otro lugar pueden corregirse, con un motivo.</p>
    <h3>Rescindir un registro erróneo</h3>
    <p>Cuando el propio registro es erróneo (archivo equivocado, contrato equivocado, una firma sin autoridad):</p>
    <ol class="steps">
        <li>Un usuario de Legal solicita la rescisión e indica el motivo.</li>
        <li>Un <strong>segundo</strong> usuario de Legal la confirma. La persona que la solicitó no puede confirmar su propia solicitud; la solicitud también puede abandonarse.</li>
        <li>Un contrato firmado vuelve a <strong>Negociación</strong>, desbloqueado. Un contrato vencido o rescindido conserva su estado.</li>
    </ol>
    <p>El archivo sigue registrado, marcado como que ya no es la copia firmada, y la tarjeta sigue mostrando quién lo rescindió y por qué. Después puede registrarse una copia correcta.</p>
    <div class="callout callout-info">
        <strong>Sobre las comprobaciones de firma:</strong> en un PDF firmado se comprueba que la firma digital esté intacta y si hubo cambios hechos después de firmar. Los datos de validación que un servicio de firma añade después de su firma (certificados y respuestas de revocación, como en un PDF de DocuSign) no son un cambio. Una firma que está intacta pero fue emitida por una autoridad de certificación que este servidor no conoce se muestra como válida pero no de confianza.
    </div>
</div>

<div class="doc-section" id="legal-clm-renewals">
    <h2>Renovaciones, avisos y cartas de aviso</h2>
    <p>La tarjeta <span class="field-label">Renovación y preaviso</span> de un contrato calcula el último día para dar preaviso a partir de la fecha de vencimiento y del período de preaviso.</p>
    <table class="doc-table">
        <tr><th>Tipo de renovación</th><th>Qué ocurre en la fecha de fin</th></tr>
        <tr><td><strong>Plazo fijo</strong></td><td>El contrato vence</td></tr>
        <tr><td><strong>Se renueva automáticamente</strong></td><td>El contrato pasa a su siguiente período, salvo que se haya enviado a tiempo un aviso que le ponga fin</td></tr>
        <tr><td><strong>Renovacion perpetua</strong></td><td>No hay fecha de fin; sigue vigente hasta que alguien dé preaviso</td></tr>
    </table>
    <h3>Decidir a tiempo</h3>
    <ol class="steps">
        <li>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contratos (CLM)</span> y elija la pestaña <span class="field-label">Renovaciones</span>. Enumera los contratos firmados con un plazo en los próximos 120 días, empezando por los más próximos.</li>
        <li>Abra el contrato y registre la decisión: <span class="field-label">Renovar</span>, <span class="field-label">Renegociar</span> o <span class="field-label">Terminar</span>. Solo Legal puede registrar Terminar.</li>
        <li>Si el contrato debe finalizar, envíe el aviso y asegúrese de que quede registrado, como se describe más abajo.</li>
    </ol>
    <p>Los responsables y el solicitante reciben un correo 120, 90, 60, 30, 14, 7 y 1 día antes de un plazo de preaviso o de un vencimiento. Los días, y los grupos que también reciben aviso, se establecen en <span class="menu-label">Configuración de CLM</span> &rarr; <span class="menu-label">Alertas de renovación</span>. La tarea diaria <strong>CLM Renewals</strong> envía las alertas y pasa los contratos a su siguiente período.</p>
    <div class="callout callout-warning">
        <strong>Terminar por sí solo no pone fin a un contrato con renovación automática.</strong> Solo finaliza cuando consta registrado un aviso enviado dentro del plazo. Sin él, el contrato se mantiene como Firmado y se informa a los responsables, para que Legal pueda resolverlo.
    </div>
    <h3>Cartas de aviso</h3>
    <p>En un contrato firmado, Legal puede hacer clic en <span class="btn-label">Redactar una carta de aviso</span> para una no renovación, una rescisión o una renegociación, editar el texto y después elegir cómo se envía:</p>
    <ul>
        <li><strong>Enviarla por correo electrónico desde la aplicación.</strong> La carta se envía como PDF y el aviso se registra con el PDF como prueba.</li>
        <li><strong>Enviarla usted mismo,</strong> y después registrar a quién se envió, cuándo y cómo.</li>
        <li><strong>Entregarla a Compras.</strong> Compras la envía desde su propio buzón y la registra.</li>
    </ul>
    <h3>Avisos enviados</h3>
    <p>La lista <span class="field-label">Avisos enviados</span> conserva cada aviso con la fecha, el método, el destinatario y la prueba, e indica si llegó a tiempo. Un registro erróneo se anula con un motivo; nunca se elimina.</p>
</div>

<div class="doc-section" id="legal-clm-insurance">
    <h2>Certificados de seguro (COI)</h2>
    <p>La tarjeta <span class="field-label">Seguros</span> de un contrato compara la cobertura que exige el contrato con el certificado de seguro del proveedor. Un certificado de seguro archivado a mano en la pestaña Documentos del proveedor aparece en las tareas Cyber y en los recordatorios de certificados; sus límites no se comparan con el contrato.</p>
    <ol class="steps">
        <li>En la tarjeta, abra <span class="field-label">Seguros que exige este contrato</span> e introduzca el límite mínimo de la responsabilidad cibernética, general, profesional (E&amp;O) y de cobertura complementaria (umbrella). Deje en blanco lo que no se exija.</li>
        <li>Haga clic en <span class="btn-label">Solicitar al proveedor un certificado de seguro</span>. El proveedor recibe un formulario breve, sube el certificado e introduce sus límites y fechas.</li>
        <li>El certificado se archiva en los documentos del proveedor. La tarjeta muestra lo que se cumple, lo que falta, lo que es demasiado bajo o está vencido. Cuando la plataforma de IA está activada, también lee el certificado; si ambos difieren, cuenta el límite más bajo.</li>
    </ol>
    <p>El certificado que cuenta es el que está en vigor hoy. El que comienza más adelante se muestra como también archivado. La tarea <strong>COI Expiry Reminders</strong> pide al proveedor un certificado nuevo 30 días antes de que termine el anterior y envía un correo a las personas establecidas en <span class="menu-label">Configuración de CLM</span>.</p>
</div>

<div class="doc-section" id="legal-clm-terms">
    <h2>Términos vigentes y acuerdos relacionados <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>Un acuerdo marco, un pedido y una enmienda pueden decir cosas distintas sobre lo mismo, por ejemplo con qué rapidez debe notificarse un incidente. La tarjeta <span class="field-label">Términos vigentes</span> responde cuál rige este contrato en el día que usted elija y cita el pasaje.</p>
    <ol class="steps">
        <li><strong>Registrar un término.</strong> Legal elige el término (notificación de incidentes, notificación de brechas, eliminación de datos, período de preaviso, condiciones de pago, límite de responsabilidad, seguro cibernético, disponibilidad, derechos de auditoría o ley aplicable) e introduce el valor, la sección y el pasaje citado.</li>
        <li><strong>Confirmarlo.</strong> Un término cuenta solo después de que un usuario de Legal lo confirme, y solo cuando el acuerdo está firmado.</li>
        <li><strong>Registrar cómo se relacionan los acuerdos.</strong> Indique que este acuerdo enmienda, sustituye, incorpora, renueva o se aplica a otro. Un término reemplaza a otro solo cuando una relación así lo indica; de lo contrario, la tarjeta muestra un conflicto en lugar de adivinar.</li>
    </ol>
    <p>El vínculo simple con el acuerdo principal (<span class="field-label">Parte de (acuerdo principal)</span>), en Renovación y preaviso, sirve para la navegación, por ejemplo de un pedido a su acuerdo marco.</p>
</div>

<div class="doc-section" id="legal-clm-obligations">
    <h2>Obligaciones después de la firma <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>Un contrato firmado pide a las personas que hagan cosas: enviar un informe de auditoría cada año, avisarnos de un incidente en 48 horas, borrar datos al terminar. La tarjeta Obligaciones, en la pestaña Términos de un contrato firmado, registra quién tiene que hacer qué y para cuándo, con el pasaje del que procede. Legal añade una obligación a mano o deja que la IA lea la versión más reciente y proponga lo que encuentra. Nada cuenta hasta que Legal lo ha revisado, ha elegido un responsable y lo ha confirmado.</p>
    <ul>
        <li><strong>En una fecha</strong> o <strong>una y otra vez</strong> (cada cierto número de meses). Una serie que empieza el día 31 usa el último día de los meses más cortos.</li>
        <li><strong>Después de un evento</strong>, por ejemplo 48 horas después de un incidente. Legal registra el evento con una referencia y la hora en que lo supimos. Si nadie conoce todavía la hora, la obligación la pide y no muestra fecha de vencimiento. El plazo también puede venir de los términos vigentes, de modo que una modificación cambia por sí sola el vencimiento del trabajo abierto.</li>
        <li>Las horas son horas reales, también cuando cambia la hora oficial. Los días hábiles no incluyen los fines de semana ni los festivos indicados en Contratos &rarr; Configuración.</li>
    </ul>
    <p>El responsable encuentra la obligación en <strong>Mis tareas de CLM</strong> y la comunica como hecha, con un documento como prueba cuando se pide. No necesita acceso al contrato: ve solo el título, la fecha y el nombre del contrato. En un contrato restringido solo se puede nombrar a alguien que pueda abrirlo. Cuando la cuenta del responsable ya no está activa, el suplente se hace cargo; sin suplente, se avisa a Legal.</p>
    <p>Alguien de Legal que no haya enviado la prueba la acepta o la rechaza. El trabajo hecho a tiempo sigue siendo puntual aunque se revise más tarde. Legal puede prescindir de una fecha hasta un día determinado, con un motivo; después de ese día vuelve a estar abierta. Un cambio cierra la regla anterior e inicia una nueva: lo hecho o vencido queda como está. Cuando termina el contrato, solo continúan las obligaciones marcadas como todavía exigibles.</p>
    <p><strong>Legal &rarr; Obligaciones</strong> muestra las obligaciones de todos los contratos que usted puede abrir, con exportación a CSV. Una tarea que se ejecuta cada hora envía cada recordatorio una sola vez: antes del vencimiento, cuando está vencida y cuando una prueba espera revisión. La API ofrece las fechas en <code>GET /contracts/{id}/obligations</code>.</p>
</div>

<div class="doc-section" id="legal-clm-credits">
    <h2>Créditos de servicio por interrupciones <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>Algunos contratos prometen que un servicio está disponible durante cierta parte de cada mes y devuelven dinero cuando no es así. La tarjeta Créditos de servicio, en la pestaña Términos de un contrato firmado, registra esa promesa: la disponibilidad, los tramos de crédito, la cuota, los límites, los días para reclamar y el pasaje del que procede. Legal la añade y la confirma. Las nuevas condiciones se aplican desde el mes que indique; los meses cerrados conservan las condiciones con las que se cerraron.</p>
    <ul>
        <li><strong>Registrar las interrupciones.</strong> El responsable del servicio introduce cada interrupción con inicio, fin y una referencia, o importa un archivo CSV. Las interrupciones que se solapan se cuentan una sola vez, y la misma referencia cuenta una sola vez. El tiempo que el contrato deja fuera, como el mantenimiento anunciado, se registra como "no cuenta", con un motivo.</li>
        <li><strong>Cerrar el mes.</strong> Cuando termina un mes, el responsable declara que su registro está completo y lo cierra. Solo entonces se calculan la disponibilidad y el crédito. Un mes que nadie pudo medir se cierra como "no medido"; nunca cuenta como el 100 por ciento.</li>
        <li><strong>Reclamar y contabilizar.</strong> Legal o Compras registra la reclamación, la respuesta y lo recibido, cada cosa con una referencia. Un importe cuenta como recibido solo cuando se ha contabilizado, y nadie puede contabilizar más de lo que se debe. Un asiento nunca se cambia: un cobro revertido y una corrección son asientos propios.</li>
    </ul>
    <p>El responsable no necesita acceso al contrato: ve el servicio, el objetivo y las interrupciones, pero ningún importe ni pasaje. Un mes cerrado se puede reabrir con un motivo, siempre que no se haya reclamado ni contabilizado nada. Los meses se cierran y el dinero se contabiliza solo con su propio nombre, no mientras tenga la sesión iniciada como otra persona.</p>
    <p>Cuando el contrato da un derecho adicional tras varios meses incumplidos, Legal recibe una tarea para revisarlo. El producto no termina ningún contrato ni envía ninguna reclamación por sí solo, y no cambia ninguna puntuación ni cifra de riesgo.</p>
    <p><strong>Legal &rarr; Créditos de servicio</strong> muestra lo que está pendiente, reclamado y recibido en cada moneda para todos los contratos que usted puede abrir, con exportación a CSV. Una tarea que se ejecuta cada hora envía cada recordatorio una sola vez: un mes por cerrar, un crédito por reclamar y los últimos siete días para reclamarlo. La API ofrece las cifras en <code>GET /contracts/{id}/service-credits</code>.</p>
</div>

<div class="doc-section" id="legal-clm-library">
    <h2>Plantillas y cláusulas aprobadas <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p><strong>Jurídico &rarr; Plantillas y cláusulas</strong> reúne los textos aprobados por el departamento jurídico: plantillas de contratos completos y cláusulas sueltas. Una persona del departamento añade un texto como borrador y otra lo lee y lo publica. Un texto publicado no cambia nunca. Lo sustituye una revisión nueva, y la página muestra qué contratos usaron cada revisión.</p>
    <ul>
        <li><strong>Añadir una plantilla.</strong> Suba un archivo de Word limpio para un tipo de contrato y escriba un campo como <code>{{name}}</code> donde haya que rellenar algo. Los nombres de ambas empresas, el título, las fechas y el valor se toman de los datos del contrato. Los demás campos se preguntan, con una etiqueta que el departamento jurídico puede cambiar mientras el texto sea un borrador.</li>
        <li><strong>Empezar un contrato con una plantilla.</strong> En un contrato en fase de recepción o redacción que aún no tenga versiones, elija "Empezar con una plantilla" en la tarjeta Versiones, rellene los campos y lea el texto terminado. Solo se guarda el texto que ha leído, como versión 1.</li>
        <li><strong>Añadir una cláusula aprobada.</strong> Cuando el contrato ya tiene una versión de Word, "Añadir una cláusula aprobada" la inserta palabra por palabra, como cambio controlado en una versión nueva. Indique el número del párrafo tras el que debe ir o deje el campo vacío para ponerla antes de las firmas.</li>
    </ul>
    <p>Quien puede añadir una versión a un contrato puede usar los textos publicados para ese tipo. El texto se puede cambiar después como cualquier otro, por lo que cada contrato sigue pasando por las revisiones y aprobaciones normales. El registro de actividad indica el texto y su revisión.</p>
    <p>El departamento jurídico puede dejar un texto fuera de uso, para que nadie más lo elija, o retirarlo con un motivo cuando no debería haberse usado. Los contratos que lo contienen no cambian: abra la lista de contratos debajo del texto y revíselos.</p>
</div>

<div class="doc-section" id="legal-clm-term-search">
    <h2>Buscar contratos por término <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p><strong>Jurídico &rarr; Buscar por término</strong> responde preguntas sobre todos los contratos firmados a la vez, como quién debe avisarnos de un incidente de seguridad en 48 horas. Elija un término, luego una condición como "como máximo 48" y quién debe hacerlo. La búsqueda usa los términos que Legal ha registrado y confirmado en la página del contrato. No lee los documentos ni busca obligaciones.</p>
    <ul>
        <li><strong>Coincidencias.</strong> El término que rige hoy el contrato cumple la búsqueda. Un pedido sin término propio se responde con su acuerdo marco, y una enmienda reemplaza lo que modifica, igual que en la tarjeta de términos vigentes.</li>
        <li><strong>Para revisar a mano.</strong> El registro no resuelve la pregunta: declaraciones distintas sin nada que indique cuál rige, un acuerdo restringido que no puede abrir, un importe en otra moneda o nadie indicado como responsable.</li>
        <li><strong>Sin término confirmado.</strong> No hay nada confirmado en el registro. Lea esta lista como trabajo pendiente, no como un "no".</li>
    </ul>
    <p>La búsqueda abarca los contratos vigentes. Marque la casilla para incluir los que han terminado. Solo ve los contratos que puede abrir. "CSV" exporta la lista que está viendo, con el pasaje citado y su ubicación, y la exportación queda en el registro de auditoría.</p>
</div>

<div class="doc-section" id="legal-clm-access">
    <h2>Política de acceso a los contratos <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>Una sola política decide quién puede leer, revisar y gestionar los contratos. Cada página, lista, descarga de archivo, cifra del panel, correo y llamada a la API consulta la misma política, de modo que una persona nunca ve en un lugar lo que se le niega en otro. Configúrela en la página Contratos, en <span class="menu-label">Configuración de CLM</span> &rarr; <span class="menu-label">Política de acceso</span>.</p>
    <table class="doc-table">
        <tr><th>Opción</th><th>Quién puede hacer qué</th></tr>
        <tr><td><strong>Small team</strong> (por defecto)</td><td>Los administradores y Legal gestionan los contratos. Cyber TPRM lee y comenta. Compras trabaja en la recepción y la redacción y lee el resto.</td></tr>
        <tr><td><strong>Enterprise</strong></td><td>Las funciones están separadas. Solo Legal gestiona los contratos. Cyber TPRM lee y comenta. Compras trabaja en la recepción y la redacción. Los auditores leen. Una cuenta de administrador no tiene por sí misma acceso a los contratos. Una versión solo puede bloquearse para firma después de que se haya aprobado un paquete de aprobación.</td></tr>
    </table>
    <p>Antes de que cambie la opción, la página muestra lo que el cambio supone para cada persona. <strong>Endurecer</strong> la política se aplica de inmediato. <strong>Relajarla</strong> solo queda propuesto: surte efecto cuando una segunda persona del grupo Legal lo confirma. La revisión de la política en vigor se escribe en el registro de actividad cada vez que se bloquea una versión para firma.</p>
    <h3>Contratos restringidos</h3>
    <p>Un contrato puede restringirse a su responsable legal y a una lista de acceso nominal, con un motivo. Para todos los demás, el contrato se omite en todas partes: listas, recuentos, la vista de renovaciones, acuerdos vinculados, el panel, sugerencias de nombres, correos de renovación y de seguros, descargas de archivos y la API (un token de API nunca llega a un contrato restringido). Al abrir su dirección se muestra un aviso que no nombra nada.</p>
    <ul>
        <li>Los aprobadores, los delegados y la persona a la que se entrega una carta de aviso se añaden automáticamente a la lista de acceso.</li>
        <li>La última persona que gestiona el contrato no puede quitarse de la lista.</li>
        <li>Se puede añadir a una persona sin un rol de contratos para que lea un único contrato.</li>
        <li>Un contrato firmado y restringido deja una línea en la pestaña <strong>Documentos</strong> del proveedor con su tipo y sus fechas: sin nombre y sin archivo. Así los compañeros saben que existe y pueden pedir leerlo.</li>
    </ul>
    <h3>Acceso temporal de lectura</h3>
    <p>Hay dos formas de permitir que una persona lea un contrato hasta una fecha, como máximo a 30 días:</p>
    <ul>
        <li><strong>Solicitado:</strong> en la pestaña <strong>Documentos</strong> del proveedor, una persona hace clic en la línea de un contrato restringido y escribe por qué lo necesita. El responsable legal y la lista de acceso reciben un correo, y conceden o deniegan el acceso en la tarjeta <span class="field-label">Acceso</span> del contrato.</li>
        <li><strong>Concedido:</strong> Legal, Compras o un administrador abre la tarjeta <span class="field-label">Acceso</span> de un contrato que él mismo puede leer, elige la persona, la fecha de fin y un motivo, y hace clic en <span class="btn-label">Conceder acceso de lectura</span>.</li>
    </ul>
    <p>La persona puede leer y descargar, y no puede cambiar nada. El acceso no se puede transferir. Termina por sí solo, o antes con <span class="btn-label">Terminar ahora</span>.</p>
    <h3>Acceso excepcional</h3>
    <p>Solo un superadministrador puede abrir un contrato que no tiene permiso para ver, y solo indicando un motivo por escrito. Esto no funciona mientras un administrador actúa como otro usuario. El acceso:</p>
    <ul>
        <li>termina por sí solo tras un número de horas establecido (4 de forma predeterminada; de 1 a 24, se define en la tarjeta Política de acceso);</li>
        <li>se escribe en el registro de actividad del contrato y en el registro de auditoría;</li>
        <li>se notifica por correo electrónico al responsable legal y a la lista de acceso;</li>
        <li>permanece en una lista de revisión hasta que una segunda persona lo haya revisado;</li>
        <li>otorga solo derechos de lectura, para alguien cuyo rol no gestiona contratos.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Conviene saber:</strong> el panel mantiene separadas sus cifras en caché para cada público, de modo que un recuento nunca revela que existe un contrato restringido.
    </div>
</div>

<div class="doc-section" id="legal-clm-account-changes">
    <h2>Tareas de contratos cuando cambia una cuenta <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>Cuando una cuenta se desactiva o se elimina (mediante SCIM, por un administrador o por una acción programada), o pierde el rol que una tarea necesita, FairTPRM se ocupa de las tareas de contratos de esa persona. Una comprobación diaria detecta los cambios hechos en cualquier otro lugar. <strong>Nada se reasigna automáticamente:</strong> una persona de Legal decide quién toma el relevo.</p>
    <table class="doc-table">
        <tr><th>La persona era</th><th>Qué ocurre</th></tr>
        <tr><td>Un aprobador con una aprobación pendiente</td><td>La aprobación se libera. El paquete de aprobación sigue abierto y el contrato no puede bloquearse para firma hasta que Legal nombre a un sustituto o retire el paquete. Las decisiones ya tomadas quedan registradas, y el sustituto las ve.</td></tr>
        <tr><td>El responsable legal o el responsable de compras de un contrato abierto</td><td>El contrato pasa a una cola en la lista de contratos. Legal nombra al sucesor en la página del contrato.</td></tr>
        <tr><td>Un firmante que aún debe una firma dentro de la aplicación</td><td>La firma pasa a la misma cola. El sistema nunca sustituye a un firmante.</td></tr>
        <tr><td>Titular de derechos de edición, de una entrada en la lista de acceso, de una carta de aviso o de un cambio de política propuesto</td><td>Estos se retiran.</td></tr>
    </table>
    <p>Un proveedor de identidad suele comunicar el mismo cambio más de una vez: una comunicación repetida no crea una segunda tarea. Volver a activar la cuenta no restaura nada; una persona asigna de nuevo las tareas. Cada paso se escribe en el registro de actividad del contrato y en el registro de auditoría, y las personas que gestionan contratos reciben un correo por cada cambio.</p>
</div>

<div class="doc-section" id="legal-clm-import">
    <h2>Importar contratos firmados <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>Incorpore a CLM de una sola vez los contratos que se firmaron en otro lugar. Las personas que gestionan los contratos pueden importar.</p>
    <ol class="steps">
        <li>En la página Contratos, haga clic en <span class="menu-label">Importar contratos firmados</span> y después en <span class="btn-label">Descargar la plantilla (ZIP)</span>. Contiene un <code>contracts.csv</code> de ejemplo, un README que explica cada columna y dos PDF de muestra.</li>
        <li>Complete <code>contracts.csv</code>, añada sus archivos PDF y suba el ZIP. También puede subir solo el CSV cuando su columna de archivo contenga enlaces https.</li>
        <li>Haga clic en <span class="btn-label">Revisar el archivo</span>. La vista previa muestra cada fila con el proveedor con el que se ha asociado, la comprobación de su firma digital y lo que haya que corregir. Todavía no se ha creado nada. Cuando la plataforma de IA está activada, <span class="btn-label">Auto Attribution</span> puede proponer proveedores para las filas sin coincidencia.</li>
        <li>Marque la confirmación e importe las filas preparadas. Esto se ejecuta en segundo plano.</li>
        <li>Los contratos importados llegan <strong>inactivos</strong>: solo usted y los administradores los ven. Revíselos y después active los que quiera conservar. Hasta entonces puede eliminarlos de inmediato.</li>
    </ol>
    <p>Cada contrato necesita una fecha de inicio y una fecha de fin; solo un contrato evergreen no tiene fecha de fin. Las fechas se pueden escribir de varias formas, como 2027-01-31, 1/31/2027 o Jan 31, 2027. Para fechas como 3/4/2027, elija al subir el archivo si va primero el mes o el día. Tampoco se supone nada más: cuando falta la moneda, el tipo de renovación, el estado, el acceso o la fecha de firma, la vista previa se lo pregunta y la fila espera su respuesta.</p>
    <p>Al importar de nuevo el mismo archivo se omiten todos los contratos que ya existen.</p>
</div>

<div class="doc-section" id="legal-clm-delete">
    <h2>Eliminar un contrato <span class="new-badge">Nuevo en 3.1.0</span></h2>
    <p>La eliminación quita un contrato con sus archivos, versiones, comentarios e historial, y no se puede deshacer. Por eso un contrato activo requiere dos personas:</p>
    <ul>
        <li>Cuando lo pide Legal, decide un administrador.</li>
        <li>Cuando lo pide un administrador, decide el responsable legal del contrato o alguien de Legal.</li>
        <li>Un superadministrador puede eliminar un contrato él solo, con un motivo.</li>
    </ul>
    <p>La solicitud necesita un motivo y finaliza después de 14 días sin una decisión. La segunda persona puede rechazarla con una nota, y quien la pidió puede retirarla. Un contrato que tiene otros contratos por debajo no se puede eliminar hasta que estos se muevan o se quiten. Se conserva un registro permanente de la eliminación, y la copia firmada permanece en los documentos del proveedor.</p>
    <p><strong>Retención legal:</strong> en la página del contrato, quien gestiona contratos puede aplicar una retención indicando el asunto y un motivo. Mientras un contrato está retenido, nadie puede eliminarlo, ni sus copias firmadas en los documentos del proveedor, ni el proveedor, ni siquiera un superadministrador. Otra persona, de Legal o un administrador, libera la retención con un motivo. Quien liberó una retención no puede ser quien elimine el contrato. Un contrato retenido por varios asuntos sigue protegido hasta que se liberen todas las retenciones. Si un contrato retenido pasa a ser restringido, su copia sale de los documentos del proveedor como siempre; la copia firmada permanece con el contrato. El proveedor de un contrato retenido no se puede cambiar.</p>
</div>

<div class="doc-section" id="legal-clm-settings">
    <h2>Configuración de CLM de un vistazo</h2>
    <p>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contratos (CLM)</span> &rarr; <span class="menu-label">Configuración de CLM</span>, o <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de CLM</span>. El interruptor del propio módulo, la revisión con IA, el certificado y el servidor de sellado de tiempo están en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span>.</p>
    <table class="doc-table">
        <tr><th>Tarjeta</th><th>Qué controla</th></tr>
        <tr><td><strong>Política de acceso</strong></td><td>Quién lee, revisa y gestiona los contratos. Consulte <a href="#legal-clm-access">Política de acceso a los contratos</a></td></tr>
        <tr><td><strong>Reglas de aprobación</strong></td><td>Quién debe aprobar, según el tipo y el valor del contrato. Consulte <a href="#legal-clm-approval-rules">Reglas y pasos de aprobación</a></td></tr>
        <tr><td><strong>Alertas de renovación</strong></td><td>Cuándo se envían las alertas, a quién más se avisa y el plazo de renovación predeterminado</td></tr>
        <tr><td><strong>Correos del certificado de seguro</strong></td><td>A quién se envía un correo cuando el certificado de un proveedor está a punto de vencer</td></tr>
        <tr><td><strong>Revisión final</strong></td><td>Si se necesita una revisión final superada antes de Listo para firma</td></tr>
        <tr><td><strong>Microsoft 365</strong></td><td>La conexión para Word para la Web. Consulte <a href="#legal-clm-word">Edición conjunta en Word para la Web</a></td></tr>
        <tr><td><strong>DocuSign</strong></td><td>Consulte <a href="#legal-clm-docusign">Conector de DocuSign</a></td></tr>
        <tr><td><strong>Adobe Acrobat Sign</strong></td><td>Consulte <a href="#legal-clm-acrobat-sign">Conector de Adobe Acrobat Sign</a></td></tr>
    </table>
</div>


<!-- ================================================================
     ADMIN PORTAL
     ================================================================ -->
<div class="doc-section" id="admin-pages">
    <h2>Cómo orientarse en el Portal de Administración</h2>
    <p>Haga clic en <span class="menu-label">Administración</span> en la barra lateral, o en <span class="btn-label">Admin</span> en la barra superior. La página se abre en <span class="menu-label">Toda la configuración</span>, donde todas las páginas de configuración están agrupadas por áreas. La línea en la parte superior de cada página (Configuración &rsaquo; Área &rsaquo; Página) muestra dónde se encuentra. En esta guía, <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de correo electrónico</span> significa: abra Administración y después Configuración de correo electrónico.</p>
    <table class="doc-table">
        <tr><th>Área</th><th>Páginas</th></tr>
        <tr><td><strong>Plataforma</strong></td><td><strong>General</strong> (nombre, marca, idiomas, zona horaria, límites de inicio de sesión), <strong>Funciones</strong> (interruptores de CCPA y CLM), <strong>Configuración de correo electrónico</strong>, <strong>Programador</strong> (tareas automatizadas), <strong>Bloqueo de seguridad</strong> (cortafuegos web y límites de frecuencia), <strong>Copia de seguridad de la base de datos</strong> *, <strong>Actualizaciones SQL</strong>, <strong>Registro de actividad</strong>, <strong>Versión</strong></td></tr>
        <tr><td><strong>Identidad y acceso</strong></td><td><strong>Usuarios</strong>, <strong>Grupos ACL</strong>, <strong>Usuarios dados de baja</strong>, <strong>SSO con SAML</strong> *, <strong>API RESTful</strong> (tokens de API y documentación), <strong>Tokens de inserción</strong></td></tr>
        <tr><td><strong>Riesgo de proveedores</strong></td><td><strong>Reglas de flujo de trabajo</strong>, <strong>Creador de plantillas</strong>, <strong>Referencia de campos</strong>, <strong>Puntuación de riesgo</strong>, <strong>Valores predeterminados de FAIR</strong> (costos de brechas y topes de pérdidas)</td></tr>
        <tr><td><strong>Monitoreo e integraciones</strong></td><td><strong>SRS</strong> (fuentes de calificación), <strong>Shadow SaaS</strong> (Grip, Hero, Zscaler), <strong>Integración de IA</strong>, <strong>open-ctem</strong></td></tr>
        <tr><td><strong>Legal</strong></td><td><strong>Configuración de CLM</strong></td></tr>
    </table>
    <p>* Solo superadministradores. Los usuarios de Cyber TPRM que no son administradores pueden abrir Reglas de flujo de trabajo, Creador de plantillas y Referencia de campos.</p>
</div>

<div class="doc-section" id="admin-general">
    <h2>Portal de Administración: Configuración General</h2>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">General</span> contiene el nombre de la empresa, la dirección de la plataforma, el tiempo de expiración de la sesión, el número de inicios de sesión fallidos antes de bloquear una cuenta, cuánto tiempo se conserva el registro de actividad, la zona horaria, los <a href="#language">idiomas</a> y la <a href="#admin-branding">marca</a>. Haga clic en <span class="btn-label">Guardar configuración</span> para aplicar. La expiración de la sesión (5 minutos a 24 horas), los inicios fallidos (1 a 50) y el tiempo de bloqueo (1 minuto a 24 horas) se aplican tal como se guardan.</p><p>En <span class="menu-label">Usuarios</span>, una cuenta bloqueada por intentos fallidos muestra hasta cuándo lo está. Puede desbloquearla al instante; una contraseña nueva también termina el bloqueo. Solo un superadministrador puede desbloquear la cuenta de un administrador.</p><p>En <span class="menu-label">Lockdown</span>, el bloqueo de escáneres, el límite de solicitudes y las direcciones de confianza son ajustes separados, y la página muestra lo que aplican las reglas activas del cortafuegos. Las plantillas de correo se pueden guardar con el cortafuegos activado.</p><p>En <span class="menu-label">Scheduler</span>, la tarea <strong>Certificate Expiry Reminders</strong> está desactivada hasta que la active. Debajo de la lista elige quién recibe el correo: todos los usuarios activos de Cyber TPRM, una lista de direcciones o ambos.</p><p>La tarea <strong>Public Registries</strong> del Scheduler está desactivada hasta que la active. Descarga una vez al día la lista pública de FedRAMP Marketplace; no se envían datos de proveedores. La pestaña <span class="menu-label">Documentos</span> del proveedor sugiere entonces entradas coincidentes. Solo Cyber TPRM y los administradores las confirman o rechazan. Una entrada no cambia ninguna puntuación ni es un certificado en el expediente.</p>
</div>

<div class="doc-section" id="admin-branding">
    <h2>Imagen de Marca y Tema</h2>
    <p>Personalice la apariencia de la plataforma: suba los logotipos del encabezado y del pie de página y el favicon, y defina los colores del encabezado, el pie de página, los botones y la navegación, así como su ancho. Desplácese hasta la parte de marca de <span class="menu-label">Admin</span> &rarr; <span class="menu-label">General</span>. Cada usuario puede seguir eligiendo claro u oscuro para sí mismo; consulte <a href="#dashboard-modules">Su perfil</a>.</p>
</div>

<div class="doc-section" id="admin-super-admin">
    <h2>Nivel de Superadministrador</h2>
    <p>FairTPRM tiene dos niveles de cuentas de administrador: <strong>Superadministradores</strong> y <strong>Administradores</strong>.</p>
    <table class="doc-table">
        <tr><th>Nivel</th><th>Cómo reconocerlo</th></tr>
        <tr><td><strong>Superadministrador</strong></td><td>La cuenta tiene el indicador <span class="field-label">Superadministrador</span>, que se muestra en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuarios</span></td></tr>
        <tr><td><strong>Administrador</strong></td><td>La cuenta es de administrador o pertenece al grupo integrado Administrador, sin el indicador Superadministrador</td></tr>
    </table>
    <h3>Qué puede hacer solo un superadministrador</h3>
    <ul>
        <li>Crear, editar, desactivar o quitar cuentas de administrador, y añadir personas al grupo Administrador</li>
        <li>Crear y cambiar grupos ACL</li>
        <li>Abrir <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Copia de seguridad de la base de datos</span> y <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SSO con SAML</span></li>
        <li>Obtener acceso excepcional a un contrato restringido, o eliminar un contrato él solo</li>
    </ul>
    <p>Esto impide que un administrador ordinario cree más administradores o amplíe sus propios derechos.</p>
    <div class="callout callout-warning">
        <strong>Recuperación:</strong> la primera cuenta creada durante la instalación es de superadministrador. Mantenga al menos dos cuentas de este tipo. Si el inicio de sesión único falla, el <a href="#admin-saml">inicio de sesión local de emergencia</a> le permite volver a entrar.
    </div>
</div>

<div class="doc-section" id="admin-users">
    <h2>Gestión de Usuarios</h2>
    <p>Gestione cuentas de usuario y asignaciones de grupos. Navegue a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuarios</span>.</p>

    <h3>Asignación de Usuarios a Grupos ACL</h3>
    <ol class="steps">
        <li>Navegue a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuarios</span>.</li>
        <li>Busque el usuario en la lista.</li>
        <li>Haga clic en el botón <span class="btn-label">Grupos</span> junto al nombre del usuario.</li>
        <li>Aparecerá un modal con todos los grupos disponibles con casillas de verificación. Marque los grupos que desea asignar (p. ej., <strong>Cyber GRC</strong>, <strong>Administrador</strong>).</li>
        <li>Haga clic en <span class="btn-label">Guardar asignaciones</span>.</li>
    </ol>
    <p>Además de asignar los grupos incluidos, los superadministradores pueden crear sus propios grupos con un conjunto de permisos personalizado; consulte <a href="#admin-acl-groups">Grupos ACL y control de acceso personalizado</a>.</p>

    <h3>Cuando alguien se va: usuarios dados de baja</h3>
    <p>Desactivar una cuenta solo impide que la persona inicie sesión. Quitarla (aquí, o desde su proveedor de identidad mediante SCIM) pone fin definitivamente a todo acceso, pero el nombre permanece en todo lo que hizo. Aquello de lo que era responsable, como proveedores, tareas y controles, queda sin asignar:</p>
    <ol class="steps">
        <li>Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuarios dados de baja</span> y haga clic en <span class="btn-label">Abrir</span> junto a la persona.</li>
        <li>Seleccione algunos o todos los registros, elija una persona que pueda tenerlos a su cargo y haga clic en <span class="btn-label">Reasignar seleccionados</span>. Los registros que nadie necesite se pueden cerrar con una nota.</li>
        <li>Las tareas de contratos pasan en cambio a Legal; consulte <a href="#legal-clm-account-changes">Tareas de contratos cuando cambia una cuenta</a>.</li>
    </ol>
</div>

<div class="doc-section" id="admin-acl-groups">
    <h2>Grupos ACL y Control de Acceso Personalizado</h2>
    <p>La plataforma incluye grupos integrados: Administrador, Cyber TPRM, Compras, Parte interesada, Auditor, Cyber GRC, GRC Contributors, Legal, Gestión de postura (se usa con Grip) y Autoridades de firma (se usa con CLM). Los <strong>superadministradores</strong> también pueden crear sus propios grupos y ajustar exactamente lo que puede hacer cada uno. Abra <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Grupos ACL</span>. Cualquier administrador puede ver esta página; solo los superadministradores ven los controles de creación, edición y permisos.</p>

    <h3>Los grupos incluidos están protegidos</h3>
    <p>Los grupos integrados están marcados como <strong>Sistema</strong>. No se pueden eliminar ni renombrar, y sus permisos son de solo lectura: puede abrir <span class="btn-label">Ver permisos</span> para ver exactamente qué conceden, pero no cambiarlos. Así se mantienen estables los valores predeterminados en los que todos confían.</p>

    <h3>Crear un grupo personalizado</h3>
    <ol class="steps">
        <li>Haga clic en <span class="btn-label">+ Crear Grupo</span>.</li>
        <li>Ingrese un <span class="field-label">Nombre de Grupo (máquina)</span> (letras minúsculas, números, guiones bajos &mdash; esto es fijo una vez creado), un <span class="field-label">Nombre para Mostrar</span> descriptivo y una <span class="field-label">Descripción</span>.</li>
        <li>Si lo desea, use <span class="field-label">Copiar permisos de</span> para <strong>clonar</strong> un grupo existente (incluido un grupo del Sistema) como punto de partida y después ajústelo. Déjelo en <em>Empezar sin permisos</em> para crearlo desde cero.</li>
        <li>Haga clic en <span class="btn-label">Crear Grupo</span>.</li>
    </ol>

    <h3>Ajustar la matriz de permisos</h3>
    <p>Abra los <span class="btn-label">Permisos</span> de un grupo personalizado. Los permisos se agrupan por módulo (Incorporación de Proveedores, Análisis FAIR, Evaluaciones, Calificación de Seguridad (SRS), Revisiones Anuales, GRC, Gestión de postura (Grip) y Api). Cada permiso se etiqueta como <strong>Lectura</strong> o <strong>Lectura/Escritura</strong>, y cada módulo tiene tres preajustes de un clic:</p>
    <ul>
        <li><span class="btn-label">Lectura</span> &mdash; otorga solo los permisos de ver/listar/exportar de ese módulo.</li>
        <li><span class="btn-label">Lectura y Escritura</span> &mdash; otorga todo (ver <em>y</em> cambiar).</li>
        <li><span class="btn-label">Ninguno</span> &mdash; limpia el módulo.</li>
    </ul>
    <p>Haga clic en <span class="btn-label">Guardar Permisos</span> cuando termine. Otorgar <strong>Lectura</strong> nunca implica acceso de escritura &mdash; la capacidad de cambiar algo es siempre una concesión separada y explícita. Todos los cambios de grupo quedan registrados en la auditoría.</p>
</div>

<div class="doc-section" id="admin-templates">
    <h2>Constructor de Plantillas de Evaluación</h2>
    <p>El <strong>Creador de plantillas</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Creador de plantillas</span>) es donde los administradores y los usuarios de Cyber TPRM diseñan cuestionarios de evaluación y de incorporación. Use <span class="btn-label">+ Agregar sección</span> y <span class="btn-label">+ Agregar pregunta</span> para crear una plantilla.</p>

    <h3>Quién puede enviar una plantilla y reglas de brechas</h3>
    <p><span class="field-label">Quién puede enviar esta evaluación</span> limita una plantilla a los grupos elegidos; los administradores y Cyber TPRM siempre pueden enviarla. El cuestionario CCPA usa esto para que Legal pueda enviarlo a cualquier proveedor. Una pregunta también puede llevar una regla de brecha: cuando la respuesta no es la conforme, los revisores la ven como una brecha con una gravedad y orientación. Quienes responden nunca ven las reglas de brechas.</p>

    <h3>Tipos de pregunta y asignación de campos</h3>
    <p>El <span class="field-label">Tipo de Pregunta</span> de una pregunta ahora incluye <strong>Teléfono</strong>, <strong>Número de VAT</strong>, <strong>Casillas de Verificación</strong> y <strong>Grupo de Botones (Múltiple)</strong> además de los conocidos tipos de texto, desplegable y opción única (consulte <a href="#custom-onboarding">Campos de Incorporación Personalizados</a> para saber qué captura cada uno). El <span class="field-label">Nombre de Campo</span> de una pregunta asigna su respuesta a un campo de proveedor; elija un campo integrado o uno personalizado que haya registrado en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Referencia de Campos</span>.</p>

    <h3>Instrucciones de Carga de Certificado</h3>
    <p>En una plantilla puede completar las <span class="field-label">Instrucciones de Carga de Certificado</span> &mdash; el texto que se muestra a un proveedor en el mensaje <em>&ldquo;¿Tiene un Certificado?&rdquo;</em>. Esto permite que una plantilla invite a cualquier certificado (SOC 2 Tipo 2, ISO 27001, etc.), no solo ISO 27001. Si lo deja en blanco, se muestra un mensaje genérico.</p>

    <h3>Visibilidad basada en roles en plantillas de incorporación</h3>
    <p>Para las plantillas de <strong>incorporación</strong>, las secciones y preguntas personalizadas llevan controles de <span class="field-label">Visible para Roles</span> y <span class="field-label">Roles Visibles y Editables</span>, para que decida quién puede ver y editar cada campo personalizado. Consulte <a href="#custom-onboarding">Campos de Incorporación Personalizados y la Pestaña de Datos Personalizados</a>.</p>

    <h3>Las plantillas desactivadas están ocultas por defecto</h3>
    <p>La lista de plantillas muestra solo las plantillas <strong>activas</strong>. Si alguna ha sido desactivada, un botón <span class="btn-label">Mostrar Desactivadas (N)</span> las revela (y alterna de vuelta a <span class="btn-label">Ocultar Desactivadas (N)</span>), manteniendo la lista de un tenant de larga duración centrada en las plantillas realmente en uso sin perder acceso a las retiradas.</p>
</div>

<div class="doc-section" id="admin-risk-scoring">
    <h2>Configuración de Puntuación de Riesgo y Madurez</h2>
    <p>Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Puntuación de riesgo</span> para personalizar cómo se muestran y puntúan los riesgos en el Registro de Riesgos, su mapa de calor y todos los formularios de riesgo. Los cambios surten efecto de inmediato; no es necesario reiniciar.</p>

    <h3>Bandas de riesgo</h3>
    <p>La plataforma utiliza cuatro bandas de riesgo: <strong>Crítico</strong>, <strong>Alto</strong>, <strong>Medio</strong> y <strong>Bajo</strong>. Para cada banda puede cambiar tres cosas:</p>
    <ul>
        <li><strong>Etiqueta de visualización</strong> -- El nombre que aparece en las insignias, informes y el registro de riesgos (por ejemplo, cambie "Crítico" por "Muy Alto" para que coincida con su SGSI).</li>
        <li><strong>Umbral de puntuación</strong> -- La puntuación mínima (1&ndash;25) que debe alcanzar un riesgo para caer en esta banda. Los umbrales deben mantenerse en orden: Crítico &gt; Alto &gt; Medio. La plataforma lo aplica automáticamente.</li>
        <li><strong>Color</strong> -- Use el selector de color o escriba un código hex directamente. Una vista previa de la insignia se actualiza mientras escribe para que pueda ver el resultado antes de guardar.</li>
    </ul>
    <p>Haga clic en <span class="btn-label">Guardar configuración</span> para aplicar. Haga clic en <span class="btn-label">Restablecer a los valores predeterminados</span> para recuperar todos los valores originales.</p>

    <div class="callout callout-info">
        <strong>Umbrales predeterminados:</strong> Crítico &ge;20, Alto &ge;12, Medio &ge;6, Bajo &lt;6. La fórmula de puntuación subyacente (Probabilidad &times; Impacto, 1&ndash;25) no cambia.
    </div>

    <h3>Nombres de niveles de probabilidad y consecuencia</h3>
    <p>El registro de riesgos utiliza una matriz 5&times;5. Puede renombrar los cinco niveles de probabilidad (predeterminado: Raro / Poco probable / Posible / Probable / Casi seguro) y los cinco niveles de consecuencia (predeterminado: Insignificante / Menor / Moderado / Mayor / Catastrófico) para que coincidan con la terminología aprobada de su organización. Son solo etiquetas de visualización -- los valores numéricos subyacentes y la fórmula de puntuación no cambian.</p>

    <h3>Nombres de categorías de riesgo</h3>
    <p>Las siete etiquetas de categoría de riesgo (Estratégico, Operacional, Financiero, Cumplimiento, Reputacional, Tecnología, Terceros) también se pueden renombrar para que coincidan con su lenguaje interno.</p>

    <h3>Modelos de madurez configurables (SSE-CMM / CMMI)</h3>
    <p>Desplácese hacia abajo en la página de puntuación de riesgo hasta la sección <strong>Modelo de madurez</strong>. De forma predeterminada, la plataforma usa una escala de madurez integrada de 4 niveles (Inicial / En desarrollo / Definido / Gestionado). Esta función permite cambiar a una escala de 5 niveles o renombrar los niveles para que coincidan con CMMI o SSE-CMM, sin cambiar nada más.</p>

    <h4>Habilitación del modelo personalizado</h4>
    <ol class="steps">
        <li>Marque <span class="field-label">Habilitar modelo de madurez personalizado</span>. Los campos de configuración aparecen debajo del interruptor.</li>
        <li>En <span class="field-label">Número de Niveles de Madurez</span>, elija <strong>4 niveles</strong> (predeterminado) o <strong>5 niveles</strong> (CMMI / SSE-CMM).</li>
        <li>Escriba su propia etiqueta en cada campo de nivel. También puede hacer clic en uno de los botones de preset:
            <ul>
                <li><span class="btn-label">Aplicar SSE-CMM (5 niveles)</span> -- completa Realizado Informalmente / Planificado y Seguido / Bien Definido / Controlado Cuantitativamente / Mejora Continua.</li>
                <li><span class="btn-label">Restablecer a Predeterminado (4 niveles)</span> -- completa las etiquetas originales Inicial / En desarrollo / Definido / Gestionado.</li>
            </ul>
        </li>
        <li>Haga clic en <span class="btn-label">Guardar Configuración de Madurez</span>.</li>
    </ol>

    <h4>Dónde aparece la escala configurada</h4>
    <p>Una vez guardada, la escala configurada se refleja en todos los lugares donde se muestra la madurez:</p>
    <ul>
        <li><strong>Cuestionario de Evaluación</strong> -- el selector de madurez muestra sus nombres de etiqueta en los botones y en la información emergente.</li>
        <li><strong>Panel de Puntuación de Madurez CSF</strong> -- la puntuación general y las puntuaciones de dominio se informan según su máximo configurado (4.0 o 5.0).</li>
        <li><strong>Página de Marcos</strong> -- la madurez promedio por marco muestra "X.XX / 4.00" o "X.XX / 5.00".</li>
        <li><strong>Informe PDF de Evaluación</strong> -- los cuadros de nivel, las etiquetas de nivel y los anchos de barra utilizan sus niveles y etiquetas configurados.</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Desactivar la función</strong> restaura el comportamiento predeterminado de 4 niveles en todas partes. Los datos históricos de evaluación ya almacenados (calificaciones de madurez 1&ndash;4) no se modifican -- las respuestas existentes simplemente se asignan a las etiquetas predeterminadas nuevamente.
    </div>
</div>

<div class="doc-section" id="workflow-rules">
    <h2>Reglas de Flujo de Trabajo</h2>
    <p>Las reglas de flujo de trabajo crean evaluaciones de seguimiento por usted. Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Reglas de flujo de trabajo</span>. Los administradores y los usuarios de Cyber TPRM pueden gestionarlas.</p>

    <h3>Cómo funcionan las reglas</h3>
    <p>Cada regla tiene tres partes:</p>
    <ul>
        <li><strong>Desencadenante:</strong> se aprueba la incorporación de un proveedor, o se completa una plantilla de evaluación elegida.</li>
        <li><strong>Condición:</strong> siempre, o solo cuando una pregunta es igual a un valor. Por ejemplo: el proveedor respondió que su producto usa IA.</li>
        <li><strong>Acción:</strong> se crean una o más evaluaciones y se envían por correo al <span class="field-label">Contacto del proveedor</span>, a la <span class="field-label">Parte interesada</span> o al <span class="field-label">Creador de la evaluación</span>.</li>
    </ul>

    <h3>Cadenas</h3>
    <p>Cuando se completa una evaluación creada por una regla, se ejecutan a su vez las reglas de esa plantilla, de modo que puede crear una cadena. Una protección contra bucles detiene las reglas que se activarían entre sí indefinidamente.</p>

    <h3>Crear una regla</h3>
    <ol class="steps">
        <li>Haga clic en <span class="btn-label">+ Crear regla</span> e introduzca un <span class="field-label">Nombre de la regla</span>.</li>
        <li>Elija el desencadenante.</li>
        <li>Elija la condición: siempre, o una pregunta y el valor al que debe ser igual.</li>
        <li>Marque las evaluaciones que se deben crear y elija quién las recibe.</li>
        <li>Haga clic en <span class="btn-label">Crear regla</span>. Más adelante puede deshabilitar, editar o eliminar una regla.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Toda aprobación cuenta.</strong> Las reglas se ejecutan tanto si un proveedor se aprueba en su propia página como en bloque en la lista de proveedores.
    </div>
</div>

<div class="doc-section" id="admin-ai-costs">
    <h2>Uso y Costes de IA</h2>
    <p>Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integración de IA</span> para gestionar la configuración de las plataformas de IA y controlar el gasto.</p>
    <h3>Uso y tarifas</h3>
    <p>La tarjeta <strong>Uso, costo y límite mensual de IA</strong> muestra el uso de IA de este mes por función y cuánto ha costado, con una proyección hasta el final del mes. Para cada plataforma puede introducir las tarifas de su proveedor: dólares estadounidenses por <strong>1 millón</strong> de tokens de entrada y de salida, y por cada 1.000 búsquedas web. El <span class="field-label">Estimador de costos</span> calcula el precio del uso de este mes en cada plataforma, para que pueda comparar antes de cambiar.</p>
    <h3>Límite mensual</h3>
    <p>Establezca el <span class="field-label">Límite mensual de IA</span> en dólares estadounidenses o en tokens, o déjelo sin límite. Cuando el uso lo alcanza, todas las funciones de IA se detienen hasta el primer día del mes siguiente. <span class="field-label">Avisar al (% del límite)</span> muestra una advertencia antes, y en ese punto puede pausar las tareas en segundo plano, como la revisión de privacidad de proveedores, para reservar el resto para las personas. Haga clic en <span class="btn-label">Guardar tarifas y límite</span>.</p>
    <div class="callout callout-info">
        <strong>Nota de privacidad:</strong> las respuestas de las evaluaciones, los datos de los proveedores y, cuando la revisión de contratos con IA está activada, el texto de los contratos se envían a la plataforma de IA que usted configure. Compruebe su acuerdo con ese proveedor.
    </div>
</div>

<div class="doc-section" id="admin-email">
    <h2>Configuración de Correo Electrónico</h2>
    <p>Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de correo electrónico</span>. El correo se envía mediante <strong>Microsoft 365 (Graph API)</strong> o un servidor <strong>SMTP</strong> (host, puerto, nombre de usuario, contraseña, cifrado y dirección del remitente). Haga clic en <span class="btn-label">Guardar ajustes de correo</span> y después envíe un correo de prueba. Las demás pestañas contienen la redacción de los correos y la configuración de las actualizaciones de compras, las alertas de brechas y Shadow SaaS.</p>
</div>

<div class="doc-section" id="admin-saml">
    <h2>SAML / SSO</h2>
    <p><strong>Solo un superadministrador puede abrir esta página.</strong></p>
    <p>Configure el inicio de sesión único con SAML 2.0. Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SSO con SAML</span>. Esto permite a los usuarios iniciar sesión con el proveedor de identidad de su organización (Okta, Microsoft Entra ID, etc.).</p>
    <ol class="steps">
        <li>Marque <span class="field-label">Habilitar SAML 2.0</span>.</li>
        <li>Complete todos los campos obligatorios del proveedor de identidad (<span class="field-label">ID de entidad del IdP</span>, <span class="field-label">URL de inicio de sesión único del IdP</span>, <span class="field-label">Certificado X.509 del IdP</span>) y del proveedor de servicios (<span class="field-label">ID de entidad del SP</span>, <span class="field-label">URL del servicio de consumidor de aserciones del SP</span>). El SSO solo se activa cuando <strong>todos</strong> ellos están completos; un formulario parcialmente completado permanece deshabilitado.</li>
        <li>Haga clic en <span class="btn-label">Guardar configuración de SAML</span>.</li>
    </ol>

    <h3>Ejecutar inicio de sesión local y SSO juntos</h3>
    <p>De forma predeterminada, habilitar SSO <strong>no</strong> desactiva el formulario local de usuario/contraseña &mdash; la página de inicio de sesión muestra un botón de <strong>Iniciar sesión con SSO</strong> <em>y</em> una opción de inicio de sesión local, por lo que ambos funcionan en paralelo. El comportamiento está controlado por un único interruptor de inicio de sesión local:</p>
    <table>
        <tr><th>Modo</th><th>Qué ven los usuarios</th></tr>
        <tr><td><strong>Inicio de sesión local habilitado</strong> (predeterminado)</td><td>Botón de SSO <em>y</em> el formulario de usuario/contraseña. Use esto para ejecutar ambos a la vez.</td></tr>
        <tr><td><strong>Inicio de sesión local deshabilitado</strong> (solo SSO)</td><td>SSO es la única vía para los usuarios normales. La cuenta de <strong>administrador de emergencia</strong> designada puede seguir iniciando sesión localmente, para que un proveedor de identidad defectuoso nunca deje a todos sin acceso.</td></tr>
    </table>
    <p>Si SAML no está configurado, el interruptor se ignora y el inicio de sesión local siempre permanece disponible (red de seguridad anti-bloqueo).</p>

    <h3>Emergencia: permitir SAML e inicio de sesión local juntos (archivo de configuración)</h3>
    <p>El interruptor de inicio de sesión local puede configurarse de dos maneras. La configuración en el archivo de configuración, cuando está presente, <strong>tiene prioridad sobre el valor de la base de datos</strong> &mdash; un control de emergencia que no necesita acceso a la base de datos, para que siempre pueda restaurar el inicio de sesión local incluso si SSO está fallando.</p>
    <table>
        <tr><th>Dónde</th><th>Cómo</th></tr>
        <tr><td>Página Admin &rarr; SSO con SAML</td><td>En la tarjeta <strong>Configuración de conexión</strong>, marque o desmarque <span class="field-label">Permitir inicio de sesión local con usuario/contraseña (además del SSO)</span> y haga clic en <span class="btn-label">Guardar configuración de SAML</span>. Esto escribe el ajuste <code>local_login_enabled</code> (habilitado de forma predeterminada); no se necesita SQL.</td></tr>
        <tr><td>Archivo de configuración (prevalece si está definido)</td><td>En <code>config/config.php</code>, bajo el bloque <code>auth</code>, establezca <code>'local_login_enabled' =&gt; true</code> para mantener el inicio de sesión local siempre disponible (tanto local como SSO), o <code>false</code> para solo SSO. Esto <strong>anula</strong> el interruptor anterior; mientras esté definido, la casilla de verificación en la página SAML se muestra como de solo lectura. Elimine la línea para gestionarlo desde la interfaz de nuevo. Reinicie el contenedor después de editar <code>config.php</code>.</td></tr>
    </table>
    <p>Para ejecutar <strong>tanto SAML como inicio de sesión local</strong> sin cambios en la base de datos, configure SAML como se indicó anteriormente y agregue esto al bloque <code>auth</code> de <code>config/config.php</code>, luego reinicie el contenedor:</p>
    <pre><code>'auth' =&gt; [
    // ...
    // Break-glass: true = local login always available alongside SSO;
    // false = SSO-only (break-glass admin can still log in locally).
    'local_login_enabled' =&gt; true,
],</code></pre>
</div>

<div class="doc-section" id="admin-ai">
    <h2>Integración de IA</h2>
    <p>Habilite las funciones basadas en IA, como el refinamiento de notas de evaluación, las sugerencias de controles, los comentarios sobre proveedores, las explicaciones en lenguaje sencillo de los resultados de FAIR (la IA nunca establece ni cambia una cifra), la revisión de contratos, la revisión de privacidad de proveedores y la ayuda con el lenguaje de los informes. Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integración de IA</span> para elegir un proveedor e introducir su clave de API. Solo una plataforma está activa a la vez. El modelo FAIR / Structured Output solo se aplica a OpenWebUI.</p>
    <p>Plataformas de IA compatibles:</p>
    <ul>
        <li><strong>Anthropic (Claude)</strong> &mdash; se conecta directamente a la API nativa de Claude (p. ej., <code>claude-opus-4-8</code>). Pegue su clave API de Anthropic; el endpoint utiliza por defecto la URL estándar de Messages. Admite <strong>búsqueda web</strong> en vivo, por lo que las Alertas de Brechas y los análisis OSINT se basan en fuentes actuales y citadas.</li>
        <li><strong>OpenAI (ChatGPT)</strong> &mdash; se conecta directamente a OpenAI (p. ej., <code>gpt-4o</code>). Pegue su clave API de OpenAI. Para los análisis de Brechas y OSINT utiliza un modelo con capacidad de búsqueda web (por defecto <code>gpt-4o-search-preview</code>) para que esos análisis se basen en fuentes en tiempo real.</li>
        <li><strong>OpenWebUI</strong> &mdash; token JWT Bearer contra un endpoint compatible con OpenAI.</li>
        <li><strong>LibreChat</strong> &mdash; autenticación por clave de API, basado en agentes; el agente gestiona su propio modelo y muestreo.</li>
        <li><strong>Personalizado</strong> &mdash; pegue una plantilla de encabezados y cuerpo estilo curl para cualquier otro endpoint compatible con OpenAI (u orquestador).</li>
    </ul>
    <p><strong>Elegir y cargar un modelo:</strong> después de ingresar y <strong>guardar</strong> una clave, haga clic en <span class="btn-label">Cargar modelos</span> para obtener la lista de modelos. El botón está en las tarjetas de OpenWebUI y OpenAI y junto al campo compartido del modelo FAIR, que solo se aplica a OpenWebUI. Para Anthropic, escriba el nombre del modelo directamente (p. ej., <code>claude-opus-4-8</code>).</p>
    <p><strong>Fundamentación en Alertas de Brechas:</strong> los escáneres de Brechas y OSINT necesitan un proveedor que pueda buscar en la web. <strong>Anthropic (Claude)</strong> y <strong>OpenAI (ChatGPT)</strong> realizan la fundamentación de forma nativa; OpenWebUI / LibreChat solo lo hacen si el agente subyacente tiene navegación; la plataforma Personalizada solo cuando se configura una URL de Búsqueda Web.</p>
    <p>El proveedor de IA activo también impulsa la <strong>traducción automática de preguntas de evaluación</strong> (consulte <a href="#language">Cambio de Idioma</a>).</p>
</div>

<!-- ================================================================
     LARGE DATABASE BACKUPS
     ================================================================ -->
<div class="doc-section" id="admin-backup">
    <h2>Copias de Seguridad y Restauraciones de Bases de Datos Grandes</h2>
    <p><strong>Solo un superadministrador puede abrir esta página.</strong></p>
    <p>La copia de seguridad y la restauración (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Copia de seguridad de la base de datos</span>) admiten <strong>bases de datos de varios gigabytes</strong> y registros individuales cercanos a <strong>1&nbsp;GB</strong>. Cree una copia de seguridad y descárguela antes de cada actualización, y conserve una copia fuera del servidor. La restauración reemplaza todos los datos actuales; debe escribir <code>RESTORE</code> para confirmar.</p>
    <div class="callout callout-info">
        <strong>Para bases de datos muy grandes:</strong> Una copia de seguridad o restauración de un archivo de varios gigabytes puede tardar un tiempo &mdash; deje la página abierta hasta que finalice. Los conjuntos de datos extremadamente grandes (decenas de gigabytes) se restauran mejor desde la línea de comandos del servidor.
    </div>
</div>

<div class="doc-section" id="admin-updates">
    <h2>Actualización de la Plataforma</h2>
    <p>Los administradores pueden comprobar en la plataforma si hay versiones nuevas. Vaya a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Versión</span>.</p>
    <ol class="steps">
        <li>La tarjeta <strong>Estado actual</strong> muestra su <span class="field-label">Versión instalada</span> y si hay una más reciente disponible.</li>
        <li>La página consulta el registro cada vez que la abre. Si su registro requiere iniciar sesión, abra <strong>Registry credentials</strong> en la tarjeta <span class="field-label">Servidor de actualizaciones</span>. La dirección del registro en sí es fija.</li>
        <li>Abra en la página los pasos de actualización recomendados y sígalos en el host: haga una copia de seguridad, descargue la imagen nueva y reemplace el contenedor.</li>
    </ol>
    <p><strong>¿Actualización en el host o botón Actualizar?</strong> La actualización en el host reemplaza todo el contenedor, incluidos el sistema operativo y sus correcciones de seguridad. El botón Actualizar reemplaza solo los archivos de la aplicación.</p>
    <div class="callout callout-danger">
        <strong>Paso a 3.1.0 desde 3.0.1 o anterior:</strong> use la actualización en el host. El primer arranque actualiza la carpeta de la base de datos a MariaDB 11.8. Esto no se puede revertir, y una imagen anterior ya no puede abrir esa carpeta. Cree antes una copia de seguridad en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Copia de seguridad de la base de datos</span> y descárguela. No ejecute nunca <code>docker compose down -v</code>: elimina su base de datos.
    </div>
</div>


<!-- ================================================================
     FAQ (SEARCHABLE)
     ================================================================ -->
<div class="doc-section" id="faq">
    <h2>Preguntas Frecuentes</h2>
    <p>Escriba una palabra clave a continuación para filtrar instantáneamente las preguntas &mdash; por ejemplo <em>idioma</em>, <em>VID</em>, <em>incorporación</em>, <em>Grip</em> o <em>contraseña</em>.</p>
    <div class="faq-search-wrap">
        <input type="text" id="faqSearch" class="faq-search" placeholder="Buscar en las FAQ&hellip;" aria-label="Search frequently asked questions" autocomplete="off">
    </div>
    <p class="faq-count" id="faqCount"></p>
    <div id="faqList">

        <details class="faq-item"><summary>¿Pueden los usuarios iniciar sesión con SSO y con contraseña local al mismo tiempo?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Sí. Habilitar SAML/SSO <strong>no</strong> desactiva el inicio de sesión local de forma predeterminada: la página de inicio de sesión muestra a la vez un botón <strong>Iniciar sesión con SSO</strong> y una opción de usuario y contraseña locales. Esto se controla con la casilla <strong>Permitir inicio de sesión local con usuario/contraseña</strong> de la página <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SSO con SAML</span> (déjela marcada para usar ambos; desmárquela para usar solo SSO, en cuyo caso el administrador de emergencia todavía puede iniciar sesión localmente). Como control de emergencia sin base de datos, el mismo ajuste puede forzarse en <code>config/config.php</code> mediante <code>'local_login_enabled' =&gt; true</code>, que prevalece sobre la casilla. Consulte <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>El SSO está mal configurado y nadie puede iniciar sesión. ¿Cómo recupero el acceso?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Use el control de emergencia: en <code>config/config.php</code>, bajo el bloque <code>auth</code>, establezca <code>'local_login_enabled' =&gt; true</code> y reinicie el contenedor. Esto reactiva el formulario de usuario/contraseña local independientemente del ajuste de la base de datos, para que pueda iniciar sesión y corregir la configuración SAML. Consulte <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>¿Cómo cambio el idioma de la plataforma?<span class="faq-tag">Idioma</span></summary>
            <div class="faq-body"><p>Haga clic en <strong>Perfil</strong> (parte superior derecha), abra la tarjeta de <strong>Preferencia de Idioma</strong>, elija su idioma y haga clic en <strong>Actualizar Idioma</strong>. Esto solo cambia su propia pantalla. Consulte <a href="#language">Cambio de Idioma</a>.</p></div></details>

        <details class="faq-item"><summary>¿Qué idiomas están disponibles?<span class="faq-tag">Idioma</span></summary>
            <div class="faq-body"><p>Inglés, Español, Italiano, Ucraniano, Chino (Simplificado), Hindi, Francés y Portugués. Su administrador decide cuáles de estos aparecen en su lista; el inglés siempre está disponible.</p></div></details>

        <details class="faq-item"><summary>Cambié mi idioma pero parte del texto sigue en inglés. ¿Por qué?<span class="faq-tag">Idioma</span></summary>
            <div class="faq-body"><p>Varias cosas distintas pueden permanecer en inglés incluso después de cambiar de idioma:</p>
            <ul>
                <li><strong>Texto de interfaz que aún no se ha traducido.</strong> Los menús, botones y etiquetas están traducidos siempre que exista una traducción para su idioma. Si una cadena en particular aún no se ha traducido a su idioma, recurre al inglés en lugar de mostrar un espacio en blanco &mdash; por lo que es posible que vea alguna etiqueta ocasional en inglés.</li>
                <li><strong>Cualquier cosa que se haya escrito.</strong> El contenido que usted o sus proveedores ingresan &mdash; nombres de proveedores, notas, nombres de documentos cargados, respuestas de texto libre &mdash; se muestra exactamente como se escribió, en el idioma que fuera.</li>
                <li><strong>Preguntas de evaluación sin un proveedor de IA.</strong> El texto de las <em>preguntas</em> de evaluación de proveedores se traduce automáticamente solo cuando su administrador ha configurado un proveedor de IA; sin uno, las preguntas permanecen en el idioma en que fueron escritas. Los valores de respuesta almacenados siempre permanecen en inglés para que la puntuación sea coherente.</li>
                <li><strong>Los correos electrónicos y algunos componentes de terceros</strong> no están controlados por su configuración de idioma.</li>
            </ul>
            <p>Si ve una etiqueta de interfaz que debería estar traducida pero no lo está, avise a su administrador para que se pueda agregar el texto faltante.</p></div></details>

        <details class="faq-item"><summary>¿Por qué no puedo enviar mi proveedor para revisión?<span class="faq-tag">Incorporación</span></summary>
            <div class="faq-body"><p>Un proveedor solo puede enviarse una vez que ha completado la <strong>Incorporación de Compras</strong> (establecida en <strong>Sí</strong>) y tiene un <strong>ID de Proveedor (VID)</strong> válido de 4&ndash;8 dígitos. Abra el proveedor, complete ambos en la tarjeta de <strong>Información del Proveedor</strong>, guarde y luego haga clic en <strong>Enviar para Revisión</strong>. Consulte <a href="#onboarding-workflow">Incorporación de Proveedores</a> y <a href="#troubleshooting">Solución de Problemas</a>.</p></div></details>

        <details class="faq-item"><summary>¿Qué es un ID de Proveedor (VID) y dónde lo consigo?<span class="faq-tag">Incorporación</span></summary>
            <div class="faq-body"><p>El VID es un número de 4&ndash;8 dígitos asignado al proveedor por su sistema de compras cuando el proveedor es incorporado. Vincula al proveedor aquí con sus registros de compras y finanzas. Si no tiene uno, el proveedor aún no ha completado la incorporación de compras.</p></div></details>

        <details class="faq-item"><summary>El campo de mi proveedor dice "VSU Onboarded", pero la guía dice "Incorporacion de compras". ¿Cuál es el correcto?<span class="faq-tag">Incorporación</span></summary>
            <div class="faq-body"><p>Son el mismo campo. Se renombró con un nombre más claro: <strong>"Incorporacion de compras"</strong>. Una plantilla creada en una versión anterior puede seguir mostrando el nombre antiguo; un administrador puede cambiar el texto de la pregunta en el Creador de plantillas.</p></div></details>

        <details class="faq-item"><summary>No veo la sección Legal en la barra lateral. ¿Por qué?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p>Aparece solo cuando un administrador ha activado el módulo CCPA o CLM en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span>, y solo para las personas cuyo grupo puede usarlo. Consulte <a href="#legal-overview">La sección Legal</a>.</p></div></details>

        <details class="faq-item"><summary>¿Quién puede ver y editar los contratos?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p>De forma predeterminada, Legal y los administradores gestionan los contratos, Cyber TPRM lee y comenta, y Compras trabaja en la recepción y la redacción y lee el resto. Legal puede elegir una política más estricta o restringir un contrato concreto. Consulte <a href="#legal-clm-access">Política de acceso a los contratos</a>.</p></div></details>

        <details class="faq-item"><summary>¿Cuál es la diferencia entre los contratos de Compras y los contratos de Legal (CLM)?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p><span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contratos (CLM)</span> es donde un contrato se redacta, negocia, firma y renueva. <span class="menu-label">Compras</span> &rarr; <span class="menu-label">Contratos</span> enumera los documentos de contrato archivados con los proveedores. Un contrato firmado en CLM se archiva allí automáticamente, con la misma fecha de vencimiento.</p></div></details>

        <details class="faq-item"><summary>¿Cómo sé si un proveedor está sujeto a la CCPA?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p>Consulte la tarjeta <strong>Privacidad de California (CCPA)</strong> en la página del proveedor, o abra <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Proveedores CCPA</span>. El estado procede de las respuestas de incorporación o se estableció a mano. Consulte <a href="#legal-ccpa">Proveedores CCPA</a>.</p></div></details>

        <details class="faq-item"><summary>¿Dónde firmo un contrato?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p>Si usted es una autoridad de firma, abra <span class="menu-label">Firmas pendientes</span> en la parte superior de la barra lateral. Todos los demás firman mediante el enlace que reciben por correo. Consulte <a href="#legal-clm-signing-authorities">Autoridades de firma</a> y <a href="#legal-contract-signature">Firma electrónica</a>.</p></div></details>

        <details class="faq-item"><summary>¿Qué significa "Revisión de IA" para un proveedor?<span class="faq-tag">Revisión de IA</span></summary>
            <div class="faq-body"><p>Es un estado de revisión separado para proveedores cuyos servicios usan IA, para que puedan ser rastreados aparte de las revisiones ordinarias. Un usuario de Cyber TPRM o administrador mueve un proveedor a este estado con el enlace <strong>Forzar Revisión de IA</strong>. Consulte <a href="#ai-review">Revisión de IA para Proveedores</a>.</p></div></details>

        <details class="faq-item"><summary>No veo el enlace "Forzar Revisión de IA". ¿Por qué?<span class="faq-tag">Revisión de IA</span></summary>
            <div class="faq-body"><p>Solo aparece cuando tiene permiso de aprobación, el campo <strong>Los Servicios Usan IA</strong> del proveedor está en <strong>Sí</strong> y el proveedor no está ya en Revisión de IA.</p></div></details>

        <details class="faq-item"><summary>¿Qué es la página de Estado Cibernético de Compras?<span class="faq-tag">Compras</span></summary>
            <div class="faq-body"><p>Una página en lenguaje sencillo (<strong>TPRM &rarr; Compras &rarr; Estado Cibernético</strong>) donde compras puede ver qué proveedores está revisando el equipo de ciberseguridad y leer actualizaciones con fecha que el equipo de ciberseguridad publica. Consulte <a href="#procurement-cyber-status">Estado Cibernético de Compras</a>.</p></div></details>

        <details class="faq-item"><summary>¿Cómo recibe compras los correos electrónicos de actualización?<span class="faq-tag">Compras</span></summary>
            <div class="faq-body"><p>Un administrador activa el <strong>Resumen de Actualizaciones de Compras</strong> en <strong>Admin &rarr; Configuración de Correo Electrónico</strong> y agrega direcciones de destinatarios. Se envía semanalmente (por defecto los lunes a las 7:00 AM) y también puede enviarse bajo demanda.</p></div></details>

        <details class="faq-item"><summary>¿Qué es Grip y qué hace aquí?<span class="faq-tag">Integraciones</span></summary>
            <div class="faq-body"><p>Grip Security descubre aplicaciones SaaS utilizadas en su organización. Cuando está conectado (<strong>Admin &rarr; Shadow SaaS</strong>), la plataforma importa automáticamente esas aplicaciones, sus recuentos de usuarios, puntuaciones de riesgo y alertas a su lista de Shadow SaaS. Consulte <a href="#shadow-saas-grip">Integración Grip Shadow SaaS</a>.</p></div></details>

        <details class="faq-item"><summary>¿Cuál es la diferencia entre las integraciones de Grip y Hero?<span class="faq-tag">Integraciones</span></summary>
            <div class="faq-body"><p>Ambos alimentan la misma lista de Shadow SaaS desde un servicio de descubrimiento de terceros &mdash; Grip Security o HERO Security &mdash; y ambos comparten el bloqueo de Zscaler y el trabajo de Rehidratación Programada. Son <strong>mutuamente excluyentes</strong>: habilitar uno deshabilita el otro, por lo que ejecuta el proveedor que utiliza su organización. Consulte <a href="#shadow-saas-hero">Integración Hero Shadow SaaS</a>.</p></div></details>

        <details class="faq-item"><summary>Mi "Probar Conexión" de Grip falló. ¿Qué debo verificar?<span class="faq-tag">Integraciones</span></summary>
            <div class="faq-body"><p>Confirme que el <strong>Servidor (URL Base del Tenant)</strong> termina en <code>/public/saas</code>, que el <strong>Token de API</strong> está vigente y que su servidor puede acceder al endpoint de Grip. Un error de token informa <em>"No autorizado — token rechazado"</em>; un error de URL informa <em>"Endpoint no encontrado — verifique la URL base"</em>.</p></div></details>

        <details class="faq-item"><summary>¿Qué hace la integración de Zscaler?<span class="faq-tag">Integraciones</span></summary>
            <div class="faq-body"><p>Cuando <strong>Deniega</strong> una aplicación no autorizada, la plataforma puede agregar su dominio web a una Categoría de URL de bloqueo en su cuenta de Zscaler para que las personas no puedan acceder a ella. Hacer clic en <strong>Permitir</strong> más tarde en una aplicación denegada la incorpora como proveedor y elimina el bloqueo. Consulte <a href="#zscaler">Integración de Bloqueo Zscaler</a>.</p></div></details>

        <details class="faq-item"><summary>¿Cuál es la diferencia entre Permitir, Denegar y Desestimar en una aplicación de Shadow SaaS?<span class="faq-tag">Integraciones</span></summary>
            <div class="faq-body"><p><strong>Permitir</strong> inicia la incorporación de la aplicación como proveedor; <strong>Denegar</strong> la marca como no autorizada (y puede bloquearla en Zscaler); <strong>Descartar</strong> la oculta de la lista. Las aplicaciones descartadas siguen descartadas incluso después de futuras sincronizaciones.</p></div></details>

        <details class="faq-item"><summary>¿Cómo encuentro rápidamente una página o un ajuste?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Pulse <code>/</code> o <code>Ctrl+K</code>, o haga clic en <span class="btn-label">Buscar</span> en la parte superior de la barra lateral, y escriba una parte de su nombre.</p></div></details>

        <details class="faq-item"><summary>¿Quién puede ver el módulo GRC?<span class="faq-tag">Acceso</span></summary>
            <div class="faq-body"><p>Los usuarios de los grupos <strong>Administrador</strong>, <strong>Cyber GRC</strong> o <strong>Auditor</strong> ven el módulo completo. Los GRC Contributors ven un menú GRC más corto, con bandeja de tareas, cuestionario de evaluación y registro de riesgos. Si no ve el módulo, pida a su administrador que lo agregue al grupo adecuado. Consulte <a href="#roles">Roles y Permisos de Usuario</a>.</p></div></details>

        <details class="faq-item"><summary>¿Cómo activo la autenticación de dos factores (2FA)?<span class="faq-tag">Cuenta</span></summary>
            <div class="faq-body"><p>Abra <strong>Perfil</strong> y use la tarjeta de <strong>Autenticación de Dos Factores (TOTP)</strong> para habilitarla con una aplicación de autenticación como Google Authenticator o Microsoft Authenticator.</p></div></details>

        <details class="faq-item"><summary>¿Puedo guardar o imprimir esta documentación?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Sí, un administrador puede hacerlo. En el producto, abre <strong>Documentación</strong> en la barra lateral izquierda (solo los administradores tienen este enlace) y hace clic en <strong>Descargar PDF</strong> en la parte superior de esa página. Genera un documento con formato que incluye una portada, tabla de contenidos y números de página.</p></div></details>

        <details class="faq-item"><summary>¿Cómo sé qué versión estoy ejecutando?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Los administradores pueden consultar <strong>Admin &rarr; Versión</strong>. Esta guía describe la <strong>v3.1.0</strong>. Consulte <a href="#admin-updates">Actualización de la plataforma</a>.</p></div></details>

    </div>
    <p class="faq-no-results" id="faqNoResults">Ninguna pregunta coincide con su búsqueda. Pruebe con otra palabra clave.</p>
</div>


<!-- ================================================================
     TROUBLESHOOTING
     ================================================================ -->
<div class="doc-section" id="troubleshooting">
    <h2>Solución de Problemas</h2>

    <h3>Por qué es importante la incorporación a través de compras (la regla de VID y Procurement Onboarding)</h3>
    <p>Esta es la situación más común que impide que un proveedor avance, por lo que vale la pena entenderla. El botón <strong>Enviar para revisión</strong> de un proveedor en borrador <strong>no funcionará</strong> hasta que se registren dos datos de compras en el proveedor:</p>
    <ul>
        <li><strong>Procurement Onboarding = Sí</strong> &mdash; confirmación de que el proveedor ha sido configurado y verificado a través del proceso de compras de su organización.</li>
        <li>Un <strong>ID de Proveedor (VID)</strong> válido &mdash; el número de 4&ndash;8 dígitos que compras asigna al proveedor.</li>
    </ul>
    <p>¿Por qué se aplica esto? Porque el VID es la clave compartida que vincula a este proveedor con los registros de compras, finanzas y contratos. Si el equipo de ciberseguridad revisara y aprobara un proveedor que compras nunca había incorporado, acabaría con proveedores duplicados o "fantasma", trabajo de seguridad que no puede vincularse a una orden de compra real e informes que no cuadran. Exigir la incorporación de compras <em>primero</em> mantiene la revisión de seguridad y el registro de compras apuntando al mismo proveedor real.</p>
    <div class="callout callout-warning">
        <strong>Cómo solucionarlo:</strong> Abra el proveedor y, en la tarjeta de <strong>Información del Proveedor</strong>, establezca <strong>Procurement Onboarding</strong> en <strong>Sí</strong> e ingrese el <strong>ID de Proveedor (VID)</strong> de 4&ndash;8 dígitos de su sistema de compras. Guarde y luego haga clic en <strong>Enviar para Revisión</strong> de nuevo. Si aún no tiene un VID, el proveedor no ha completado la incorporación de compras &mdash; comience por ahí.
    </div>

    <h3>Problemas comunes y cómo resolverlos</h3>
    <table class="doc-table">
        <tr><th>Síntoma</th><th>Causa probable y solución</th></tr>
        <tr><td>"Cannot submit: Vendor must be onboarded at VSU before submission&hellip;"</td><td>El campo <strong>Procurement Onboarding</strong> no está configurado en <strong>Sí</strong>. Establézcalo en Sí en la tarjeta de Información del Proveedor y guarde.</td></tr>
        <tr><td>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits)&hellip;"</td><td>El <strong>ID de Proveedor</strong> falta o no tiene 4&ndash;8 dígitos. Ingrese un VID válido de compras.</td></tr>
        <tr><td>"Only draft requests can be submitted for review."</td><td>El proveedor ya está más allá del estado Borrador. Solo puede enviar una solicitud que aún esté en estado <strong>Borrador</strong>.</td></tr>
        <tr><td>El botón <strong>Enviar para Revisión</strong> no es visible</td><td>Solo aparece para proveedores en estado <strong>Borrador</strong> cuando tiene permiso de edición.</td></tr>
        <tr><td>El enlace <strong>Forzar Revisión de IA</strong> no aparece</td><td>Establezca <strong>Los Servicios Usan IA</strong> en <strong>Sí</strong> en el proveedor antes de forzar la Revisión de IA.</td></tr>
        <tr><td>"Demasiados intentos de inicio de sesión. Espere unos minutos y vuelva a intentarlo."</td><td>Se han recibido demasiadas contraseñas incorrectas para este nombre de usuario desde su dirección de red. Espere, como máximo el tiempo de bloqueo (30 minutos de forma predeterminada), y vuelva a intentarlo con la contraseña correcta.</td></tr><tr><td>"Account is locked. Please try again in ... minute(s)."</td><td>Los intentos fallidos alcanzaron el límite establecido en <strong>Admin &rarr; General</strong>. Espere el tiempo indicado o pida a un administrador que haga clic en <span class="btn-label">Desbloquear</span> junto a su nombre en <strong>Admin &rarr; Usuarios</strong>. Establecer una contraseña nueva también pone fin al bloqueo. Solo un superadministrador puede desbloquear una cuenta de administrador.</td></tr><tr><td>No puedo ver el módulo GRC en la barra lateral</td><td>Debe pertenecer al grupo <strong>Administrador</strong>, <strong>Cyber GRC</strong> o <strong>Auditor</strong>. Contacte a un administrador. Los GRC Contributors ven un menú GRC más corto: bandeja de tareas, cuestionario de evaluación y registro de riesgos.</td></tr>
        <tr><td>Mi cambio de idioma no se conservó</td><td>Asegúrese de haber hecho clic en <strong>Actualizar Idioma</strong> (no solo cambiar el menú desplegable) y de que el idioma esté habilitado por su administrador.</td></tr>
        <tr><td>"Probar Conexión" de Grip falla</td><td>Verifique que la URL base termina en <code>/public/saas</code> y que el token de API sea válido y esté vigente.</td></tr>
        <tr><td>Denegar una aplicación de Shadow SaaS no la bloqueó en Zscaler</td><td>El bloqueo de Zscaler debe estar habilitado y configurado, y la <strong>Categoría de URL</strong> indicada ya debe existir en Zscaler.</td></tr>
        <tr><td>Compras no recibió el correo de resumen</td><td>En <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configuración de correo electrónico</span>, abra la pestaña <strong>Compras</strong> y confirme que el resumen está habilitado con destinatarios, que el trabajo de <strong>Resumen de Actualizaciones de Compras</strong> está activado en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Programador</span> y que llega un correo de prueba.</td></tr>
        <tr><td>El botón Actualizar indica "Could not fetch manifest"</td><td>Un problema de red al acceder al registro de imágenes. En <strong>Admin &rarr; Versión</strong>, la tarjeta <strong>Servidor de actualizaciones</strong> muestra el nombre del registro, que no se puede cambiar. Compruebe que el servidor pueda acceder a esa dirección y, si el registro requiere iniciar sesión, que las <strong>Registry credentials</strong> de esa página sean correctas.</td></tr>
        <tr><td>La sección Legal no aparece en la barra lateral</td><td>Active el módulo CCPA o CLM en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span> y compruebe que usted está en el grupo <strong>Legal</strong> (u otro grupo que pueda usarlo).</td></tr>
        <tr><td>No puedo pasar un contrato a Listo para firma</td><td>La versión más reciente todavía tiene cambios controlados, comentarios o texto oculto, falta una aprobación o se exige una revisión final. La página del contrato indica el motivo.</td></tr>
        <tr><td>No puedo editar un contrato ni subir archivos a él</td><td>Está bloqueado para firma, pendiente de firma o en un estado en el que solo Legal edita. Legal puede dar a un usuario de Compras acceso de edición sobre el contrato. No es posible una vez que el contrato está ejecutado, vencido o rescindido.</td></tr>
        <tr><td>"Sin proveedor vinculado" en un contrato</td><td>El proveedor se escribió, pero no se eligió de la lista. Edite los datos del contrato, escriba el nombre y elija el proveedor.</td></tr>
        <tr><td>No se ofrece la revisión con IA en un contrato</td><td>Active <span class="field-label">Revisión de contratos con IA</span> en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funciones</span> y configure una plataforma en <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integración de IA</span>. Haber alcanzado el límite mensual también la detiene.</td></tr>
        <tr><td>Acrobat Sign responde "invalid request" al conectar</td><td>Introduzca la dirección propia de su cuenta en <span class="field-label">Dirección de inicio de sesión de la cuenta (opcional)</span>. Consulte <a href="#legal-clm-acrobat-sign">Conector de Adobe Acrobat Sign</a>.</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>¿Sigue atascado?</strong> Anote el mensaje exacto en pantalla y en qué página estaba, luego contacte a su administrador de la plataforma. Los administradores pueden revisar <strong>Admin &rarr; Registro de Actividad</strong> para obtener detalles.
    </div>
</div>


<!-- ================================================================
     GLOSSARY
     ================================================================ -->
<div class="doc-section" id="glossary">
    <h2>Glosario</h2>
    <table class="doc-table">
        <tr><th>Término</th><th>Definición</th></tr>
        <tr><td><strong>ACL</strong></td><td>Lista de Control de Acceso &mdash; define qué acciones pueden realizar los usuarios de un grupo</td></tr>
        <tr><td><strong>Plan de Acción</strong></td><td>Una pestaña por proveedor para programar acciones de seguimiento (contactar, enviar evaluación, forzar revisión anual) con fechas de vencimiento, responsables y notas de estado; disparada diariamente por el trabajo Vendor Remediation Schedule</td></tr>
        <tr><td><strong>AI Review</strong></td><td>Un estado de incorporación de proveedor para proveedores cuyos servicios usan IA, rastreado por separado durante la revisión</td></tr>
        <tr><td><strong>Evaluación</strong></td><td>Una valoración del cumplimiento en un momento concreto mediante el cuestionario unificado</td></tr>
        <tr><td><strong>CCPA</strong></td><td>California Consumer Privacy Act: una ley que otorga a los residentes de California derechos sobre su información personal y establece condiciones para los contratos con proveedores (consulte <a href="#legal-ccpa">Proveedores CCPA</a>)</td></tr>
        <tr><td><strong>Certificado de finalización</strong></td><td>El registro de quién firmó un contrato, cuándo y cómo, que se añade a un contrato firmado</td></tr>
        <tr><td><strong>CIS Controls</strong></td><td>Controles del Center for Internet Security &mdash; un conjunto priorizado de buenas prácticas de seguridad</td></tr>
        <tr><td><strong>CLM</strong></td><td>Gestión del Ciclo de Vida de Contratos: el módulo para redactar, negociar, firmar y renovar contratos (consulte <a href="#legal-contracts">Contratos (CLM)</a>)</td></tr>
        <tr><td><strong>CMMC</strong></td><td>Certificación del Modelo de Madurez de Ciberseguridad &mdash; requerida para contratistas del Departamento de Defensa de EE.&nbsp;UU.</td></tr>
        <tr><td><strong>COI</strong></td><td>Certificado de seguro: prueba de la cobertura que tiene un proveedor (consulte <a href="#legal-clm-insurance">Certificados de seguro</a>)</td></tr>
        <tr><td><strong>Estado de conformidad</strong></td><td>Indica si un requisito está Conforme, Parcial, No conforme, No aplicable o Sin evaluar</td></tr>
        <tr><td><strong>Control</strong></td><td>Una medida de seguridad específica implementada para cumplir con los requisitos de cumplimiento</td></tr>
        <tr><td><strong>Mapeo Cruzado</strong></td><td>Una correspondencia entre dos marcos que muestra qué requisitos se superponen</td></tr>
        <tr><td><strong>CSF</strong></td><td>Marco de Ciberseguridad NIST &mdash; un marco de gestión de riesgos de ciberseguridad ampliamente utilizado</td></tr>
        <tr><td><strong>Campo Personalizado / Datos Personalizados</strong></td><td>Un campo de incorporación específico de la organización sin columna estándar de proveedor; capturado por proveedor y mostrado en la pestaña Datos Personalizados del proveedor, con visibilidad por rol (consulte <a href="#custom-onboarding">Campos de Incorporación Personalizados</a>)</td></tr>
        <tr><td><strong>Dominio</strong></td><td>Una categoría de preguntas de seguridad (p. ej., Gobernanza, Gestión de Identidad y Acceso)</td></tr>
        <tr><td><strong>Evidencia</strong></td><td>Documentos, capturas de pantalla o archivos que prueban una afirmación de cumplimiento</td></tr>
        <tr><td><strong>FAIR</strong></td><td>Factor Analysis of Information Risk &mdash; una metodología de análisis cuantitativo de riesgos</td></tr>
        <tr><td><strong>FairScore</strong></td><td>La puntuación de madurez general calculada a partir de las respuestas de evaluación. En pantalla aparece como <strong>Puntuación de Madurez CSF</strong></td></tr>
        <tr><td><strong>Hallazgo</strong></td><td>Un problema descubierto durante una auditoría (no conformidad, observación, oportunidad o fortaleza)</td></tr>
        <tr><td><strong>Marco</strong></td><td>Un estándar de cumplimiento como SOC 2, ISO 27001, PCI DSS, etc.</td></tr>
        <tr><td><strong>Brecha (CCPA)</strong></td><td>Una respuesta en un cuestionario de proveedor que no cumple el requisito, enumerada con su cita legal y su gravedad</td></tr>
        <tr><td><strong>GRC</strong></td><td>Gobernanza, Riesgo y Cumplimiento</td></tr>
        <tr><td><strong>Grip</strong></td><td>Grip Security &mdash; un servicio que descubre aplicaciones SaaS en uso; puede alimentar la lista de Shadow SaaS (consulte <a href="#shadow-saas-grip">Integración Grip Shadow SaaS</a>)</td></tr>
        <tr><td><strong>Hero</strong></td><td>HERO Security &mdash; un servicio alternativo de descubrimiento de Shadow SaaS que puede alimentar la lista de Shadow SaaS (mutuamente excluyente con Grip; consulte <a href="#shadow-saas-hero">Integración Hero Shadow SaaS</a>)</td></tr>
        <tr><td><strong>HIPAA</strong></td><td>Ley de Portabilidad y Responsabilidad de Seguros de Salud &mdash; ley de protección de datos de salud de EE.&nbsp;UU.</td></tr>
        <tr><td><strong>ISO 27001</strong></td><td>Estándar internacional para sistemas de gestión de seguridad de la información</td></tr>
        <tr><td><strong>Calificación de madurez</strong></td><td>Una puntuación que indica el grado de madurez de una práctica de seguridad: de forma predeterminada, de 1 (Inicial) a 4 (Gestionado), o hasta 5 con un modelo de madurez personalizado</td></tr>
        <tr><td><strong>Fecha límite de preaviso</strong></td><td>El último día para comunicar a la contraparte que un contrato no se renovará</td></tr>
        <tr><td><strong>NIST 800-171</strong></td><td>Directrices NIST para proteger Información No Clasificada Controlada (CUI)</td></tr>
        <tr><td><strong>PCI DSS</strong></td><td>Estándar de Seguridad de Datos para la Industria de Tarjetas de Pago (PCI DSS)</td></tr>
        <tr><td><strong>Playbook</strong></td><td>La posición de Legal sobre cada cláusula contractual: redacción preferida, alternativa y línea roja</td></tr>
        <tr><td><strong>PII</strong></td><td>Información de Identificación Personal (nombres, correos electrónicos, direcciones, etc.)</td></tr>
        <tr><td><strong>Incorporacion de compras</strong></td><td>Confirmación (Sí/No) de que un proveedor se ha dado de alta mediante su proceso de compras; es obligatoria, junto con un VID válido, antes de que un proveedor pueda enviarse a revisión. (Algunas plantillas antiguas la llaman "VSU Onboarded".)</td></tr>
        <tr><td><strong>Redline</strong></td><td>Una copia de un contrato que muestra cada cambio como un cambio controlado</td></tr>
        <tr><td><strong>Requisito</strong></td><td>Una cláusula u objetivo de control específico dentro de un marco de cumplimiento</td></tr>
        <tr><td><strong>Runbook</strong></td><td>Una lista de comprobación en la página de un contrato para un tema especial, como la CCPA</td></tr>
        <tr><td><strong>SaaS</strong></td><td>Software como Servicio &mdash; aplicaciones en la nube a las que se accede a través de la web</td></tr>
        <tr><td><strong>Shadow SaaS</strong></td><td>Aplicaciones SaaS que se usan en la organización y que nunca se aprobaron ni evaluaron formalmente</td></tr>
        <tr><td><strong>Autoridad de firma</strong></td><td>Una persona que firma contratos en nombre de la empresa dentro de la aplicación</td></tr>
        <tr><td><strong>SOC 2</strong></td><td>Control de Organización de Servicios Tipo 2 &mdash; criterios de servicios de confianza para organizaciones de servicios</td></tr>
        <tr><td><strong>SPII</strong></td><td>PII Sensible (SSN, datos financieros, registros de salud)</td></tr>
        <tr><td><strong>SRS</strong></td><td>Tarjeta de Puntuación de Riesgo de Seguridad &mdash; la calificación/puntuación de seguridad externa de la plataforma para un proveedor</td></tr>
        <tr><td><strong>SSC (SecurityScorecard)</strong></td><td>Una calificación de seguridad por letra de terceros (A&ndash;F) mostrada para las aplicaciones y proveedores descubiertos por Grip cuando Grip está conectado</td></tr>
        <tr><td><strong>Subprocesador</strong></td><td>El proveedor descendente de un proveedor; el mismo subprocesador compartido por varios de sus proveedores indica concentración en la cadena de suministro (consulte <a href="#tprm-fourth-party">Riesgo de Cuarto Nivel</a>)</td></tr>
        <tr><td><strong>Nivel</strong></td><td>Lo crítico que es un proveedor para usted, establecido durante la revisión de ciberseguridad: Nivel 1 Crítico (se vuelve a puntuar cada mes), Nivel 2 Estándar (se vuelve a puntuar cada 90 días) o Nivel 3 Prioridad baja (se vuelve a puntuar cada año)</td></tr><tr><td><strong>TPRM</strong></td><td>Gestión de Riesgos de Terceros</td></tr>
        <tr><td><strong>Pregunta Unificada</strong></td><td>Una sola pregunta de seguridad que se asigna a requisitos de múltiples marcos</td></tr>
        <tr><td><strong>VID</strong></td><td>ID de Proveedor &mdash; un identificador de 4&ndash;8 dígitos asignado a un proveedor por su sistema de compras</td></tr>
        <tr><td><strong>VSU</strong></td><td>La función de compras/configuración de proveedores; "incorporado en VSU" significa que el proveedor ha completado la Incorporación de Compras</td></tr>
        <tr><td><strong>Zscaler</strong></td><td>Un servicio de seguridad web que puede bloquear dominios de sitios web; integrado para que las aplicaciones no autorizadas puedan bloquearse al Denegar (consulte <a href="#zscaler">Bloqueo Zscaler</a>)</td></tr>
    </table>
</div>


                </div><!-- /.doc-body -->

                <!-- Sticky right-side TOC (screen only) -->
                <nav class="doc-sidebar-toc" id="sidebarToc">
                    <h4>Primeros Pasos</h4>
                    <a href="#overview">Descripción General de la Plataforma</a>
                    <a href="#navigation">Navegación por la Barra Lateral</a>
                    <a href="#roles">Roles y Permisos de Usuario</a>
                    <a href="#first-login">Su Primer Inicio de Sesión</a>
                    <a href="#whats-new">Novedades de la versión 3.1.0</a>
                    <a href="#language">Cambio de Idioma</a>
                    <a href="#dashboard-modules">Su perfil y panel</a>
                    <a href="#question-types">Tipos de Pregunta de Teléfono y VAT</a>

                    <h4>GRC — Inicio Rápido</h4>
                    <a href="#grc-overview">¿Qué es GRC?</a>
                    <a href="#grc-getting-started">Primeros Pasos</a>
                    <a href="#grc-step1">Paso 1: Crear Evaluación</a>
                    <a href="#grc-step2">Paso 2: Responder Preguntas</a>
                    <a href="#grc-step3">Paso 3: Cargar Evidencias</a>
                    <a href="#grc-step4">Paso 4: Ver Puntuaciones</a>
                    <a href="#grc-step5">Paso 5: Generar Informe</a>

                    <h4>GRC — Funciones</h4>
                    <a href="#grc-fairscore">Puntuación de Madurez CSF</a>
                    <a href="#grc-gaps">Análisis de Brechas</a>
                    <a href="#grc-frameworks">Marcos</a>
                    <a href="#grc-controls">Controles Internos</a>
                    <a href="#grc-crosswalk">Mapeo Cruzado de Marcos</a>
                    <a href="#grc-evidence">Biblioteca de Evidencias</a>
                    <a href="#grc-policies">Gestión de Políticas</a>
                    <a href="#grc-audits">Auditorías y Hallazgos</a>
                    <a href="#grc-risks">Registro de Riesgos</a>
                    <a href="#grc-monitors">Monitores Continuos</a>
                    <a href="#grc-tasks">Bandeja de Entrada de Tareas</a>
                    <a href="#grc-dashboard">Panel de GRC</a>

                    <h4>Módulo TPRM</h4>
                    <a href="#tprm-overview">¿Qué es TPRM?</a>
                    <a href="#tprm-add-vendor">Agregar un Proveedor</a>
                    <a href="#tprm-lifecycle">Ciclo de Vida del Proveedor</a>
                    <a href="#assessment-respondent">Destinatario de evaluación</a>
                    <a href="#assessment-stakeholder-copy">Enviar evaluación a partes interesadas</a>
                    <a href="#tprm-assessments">Evaluaciones de Proveedores</a>
                    <a href="#assessment-forms">Formularios de Evaluación e IA</a>
                    <a href="#tprm-action-plan">Plan de Acción del Proveedor</a>
                    <a href="#alternate-stakeholders">Partes Interesadas Alternativas</a>
                    <a href="#tprm-srs">Puntuación SRS</a>
                    <a href="#tprm-fair">Análisis FAIR</a>
                    <a href="#tprm-fourth-party">Riesgo de Cuarto Nivel</a>
                    <a href="#tprm-shadow-saas">Shadow SaaS</a>
                    <a href="#shadow-saas-requests">Solicitudes Shadow SaaS</a>
                    <a href="#shadow-saas-privacy-alerts">Alertas de privacidad Shadow SaaS</a>

                    <h4>Incorporación y Compras</h4>
                    <a href="#onboarding-workflow">Incorporación de Proveedores</a>
                    <a href="#custom-onboarding">Campos de Incorporación Personalizados</a>
                    <a href="#ai-review">Revisión de IA</a>
                    <a href="#procurement-cyber-status">Estado Cibernético de Compras</a>
                    <a href="#shadow-saas-grip">Integración Grip Shadow SaaS</a>
                    <a href="#posture-management-role">Rol de Gestión de Postura (Grip)</a>
                    <a href="#shadow-saas-hero">Integración Hero Shadow SaaS</a>
                    <a href="#zscaler">Bloqueo Zscaler</a>
                    <a href="#breach-alerts">Alertas de Brechas / Ciberseguridad</a>

                    <h4>Legal: CCPA y contratos</h4>
                    <a href="#legal-overview">La sección Legal</a>
                    <a href="#legal-ccpa">Proveedores CCPA</a>
                    <a href="#legal-contracts">Contratos (CLM)</a>
                    <a href="#legal-clm-create">Crear y buscar contratos</a>
                    <a href="#legal-clm-ai">Playbook, IA y runbooks</a>
                    <a href="#legal-clm-word">Word para la Web</a>
                    <a href="#legal-contract-portal">Enlace seguro</a>
                    <a href="#legal-nda">NDA de autoservicio</a>
                    <a href="#employee-ndas">Acuerdos de confidencialidad de empleados</a>
                    <a href="#legal-clm-final-review">Revisión final</a>
                    <a href="#legal-clm-approval-rules">Reglas de aprobación</a>
                    <a href="#legal-contract-signature">Firma electrónica</a>
                    <a href="#legal-clm-signing-authorities">Autoridades de firma</a>
                    <a href="#legal-clm-docusign">Conector de DocuSign</a>
                    <a href="#legal-clm-acrobat-sign">Conector de Acrobat Sign</a>
                    <a href="#legal-clm-execution-evidence">Evidencia de firma</a>
                    <a href="#legal-clm-renewals">Renovaciones y avisos</a>
                    <a href="#legal-clm-insurance">Certificados de seguro</a>
                    <a href="#legal-clm-terms">Términos vigentes</a>
                    <a href="#legal-clm-obligations">Obligaciones después de la firma</a>
                    <a href="#legal-clm-credits">Créditos de servicio por interrupciones</a>
                    <a href="#legal-clm-library">Plantillas y cláusulas aprobadas</a>
                    <a href="#legal-clm-term-search">Buscar contratos por término</a>
                    <a href="#legal-clm-access">Política de acceso a los contratos</a>
                    <a href="#legal-clm-account-changes">Tareas cuando cambian las cuentas</a>
                    <a href="#legal-clm-import">Importar contratos</a>
                    <a href="#legal-clm-delete">Eliminar un contrato</a>
                    <a href="#legal-clm-settings">Configuración de CLM</a>

                    <h4>Portal de Administración</h4>
                    <a href="#admin-pages">Cómo orientarse</a>
                    <a href="#admin-general">Configuración General</a>
                    <a href="#admin-branding">Imagen de Marca y Tema</a>
                    <a href="#admin-super-admin">Nivel de superadministrador</a>
                    <a href="#admin-users">Gestión de Usuarios</a>
                    <a href="#admin-acl-groups">Grupos ACL</a>
                    <a href="#admin-templates">Plantillas de Evaluación</a>
                    <a href="#admin-risk-scoring">Puntuación de Riesgo y Madurez</a>
                    <a href="#workflow-rules">Reglas de Flujo de Trabajo</a>
                    <a href="#admin-ai-costs">Uso y costes de IA</a>
                    <a href="#admin-email">Configuración de Correo Electrónico</a>
                    <a href="#admin-saml">SAML / SSO</a>
                    <a href="#admin-ai">Integración de IA</a>
                    <a href="#admin-backup">Copias de Seguridad de Bases de Datos Grandes</a>
                    <a href="#admin-updates">Actualización de la Plataforma</a>

                    <h4>Ayuda y Referencia</h4>
                    <a href="#faq">Preguntas Frecuentes</a>
                    <a href="#troubleshooting">Solución de Problemas</a>
                    <a href="#glossary">Glosario</a>
                </nav>


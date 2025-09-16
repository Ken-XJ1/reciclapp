<?php
// panel_usuario_flujo.php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'conexion.php'; // Asumiendo que este es el correcto para reciclapp_flujo_db

$nombre_usuario = $_SESSION['user_name'] ?? 'Usuario';
$id_usuario_actual = $_SESSION['user_id'];
$accion_actual = $_GET['accion'] ?? 'principal';
$mensaje_formulario = $_SESSION['mensaje_formulario'] ?? null;
unset($_SESSION['mensaje_formulario']);

$puntos_reciclaje_json = '[]';
$lista_puntos_activos = [];
$tipos_residuos_disponibles = []; // Para el formulario de reporte de recolección

// Solo intentar conectar y consultar si $conn se inicializó correctamente en conexion.php
if (isset($conn) && $conn && !$conn->connect_error) {
    // Fetch puntos de reciclaje for map and problem reporting form
    if ($accion_actual == 'ver_mapa' || $accion_actual == 'reportar_problema_punto_form' || $accion_actual == 'form_reporte_recoleccion') {
        $stmt_puntos = $conn->prepare("SELECT id_punto, nombre_punto, latitud, longitud, descripcion_punto, tipos_materiales_info FROM puntos_de_reciclaje WHERE estado_punto = 'activo' ORDER BY nombre_punto ASC");
        if ($stmt_puntos) {
            $stmt_puntos->execute();
            $result_puntos = $stmt_puntos->get_result();
            $puntos_array_mapa = [];
            while ($punto = $result_puntos->fetch_assoc()) {
                $punto_mapa = $punto;
                $punto_mapa['latitud'] = (float)$punto_mapa['latitud'];
                $punto_mapa['longitud'] = (float)$punto_mapa['longitud'];
                $puntos_array_mapa[] = $punto_mapa;
                $lista_puntos_activos[] = $punto; // Used for dropdowns
            }
            $puntos_reciclaje_json = json_encode($puntos_array_mapa);
            $stmt_puntos->close();
        } else {
            error_log("Error al preparar consulta de puntos de reciclaje: " . $conn->error);
        }
    }

    // Fetch tipos de residuos for collection report form
    if ($accion_actual == 'form_reporte_recoleccion') {
        $stmt_residuos = $conn->prepare("SELECT id_tipo_residuo, nombre, puntos_por_kg FROM tipos_residuos ORDER BY nombre ASC");
        if ($stmt_residuos) {
            $stmt_residuos->execute();
            $result_residuos = $stmt_residuos->get_result();
            while ($residuo = $result_residuos->fetch_assoc()) {
                $tipos_residuos_disponibles[] = $residuo;
            }
            $stmt_residuos->close();
        } else {
            error_log("Error al preparar consulta de tipos de residuos: " . $conn->error);
        }
    }

} elseif (!isset($conn) || $conn === null) { // Si $conn es null desde conexion.php
     error_log("El objeto de conexión no fue inicializado. Revisa conexion.php.");
     $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error crítico de conexión a la base de datos. Contacte al administrador.'];
} else { // Si $conn->connect_error
    error_log("Error de conexión a BD para cargar datos en panel_usuario_flujo.php: " . $conn->connect_error);
    $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error de conexión a la base de datos. No se pueden cargar los datos.'];
}


// Lógica para guardar la propuesta de nuevo destino
if ($accion_actual == 'guardar_propuesta_destino' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($conn) && $conn && !$conn->connect_error) {
        $nombre_punto = $_POST['nombre_punto_prop'] ?? null;
        $descripcion_punto = $_POST['descripcion_punto_prop'] ?? null;
        $latitud = isset($_POST['latitud_prop']) && is_numeric($_POST['latitud_prop']) ? (float)$_POST['latitud_prop'] : null;
        $longitud = isset($_POST['longitud_prop']) && is_numeric($_POST['longitud_prop']) ? (float)$_POST['longitud_prop'] : null;
        $direccion = $_POST['direccion_prop'] ?? null;
        $tipos_materiales = $_POST['tipos_materiales_prop'] ?? null;

        if ($nombre_punto && $latitud !== null && $longitud !== null) {
            $stmt_insert = $conn->prepare("INSERT INTO puntos_de_reciclaje
                                            (nombre_punto, descripcion_punto, latitud, longitud, direccion_aproximada, tipos_materiales_info, id_usuario_propone, fecha_propuesta, estado_punto)
                                            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 'pendiente_aprobacion')");
            if ($stmt_insert) {
                $stmt_insert->bind_param("ssddsss", $nombre_punto, $descripcion_punto, $latitud, $longitud, $direccion, $tipos_materiales, $id_usuario_actual);
                if ($stmt_insert->execute()) {
                    $_SESSION['mensaje_formulario'] = ['tipo' => 'success', 'texto' => '¡Gracias! Tu propuesta de nuevo punto de reciclaje ha sido enviada para revisión.'];
                } else {
                    $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error al guardar la propuesta: ' . $stmt_insert->error];
                    error_log("Error al ejecutar inserción de propuesta de punto: " . $stmt_insert->error);
                }
                $stmt_insert->close();
            } else {
                $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error al preparar la consulta: ' . $conn->error];
                error_log("Error al preparar inserción de propuesta de punto: " . $conn->error);
            }
        } else {
            $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Por favor, completa el nombre del punto y coordenadas válidas.'];
        }
    } else {
        $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error de conexión. No se pudo guardar la propuesta.'];
    }
    header("Location: panel_usuario_flujo.php?accion=anadir_destino_form");
    exit();
}
// Lógica para guardar reporte de problema en punto
elseif ($accion_actual == 'guardar_reporte_problema' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($conn) && $conn && !$conn->connect_error) {
        $id_punto_reciclaje_form = isset($_POST['id_punto_problema']) && $_POST['id_punto_problema'] !== 'otro' && $_POST['id_punto_problema'] !== '' ? (int)$_POST['id_punto_problema'] : null;
        $ubicacion_texto = ($id_punto_reciclaje_form === null && isset($_POST['ubicacion_texto_problema'])) ? htmlspecialchars($_POST['ubicacion_texto_problema']) : null;
        $tipo_problema = $_POST['tipo_problema_reporte'] ?? null;
        $comentarios_usuario = $_POST['comentarios_problema'] ?? null;

        // Optionally, if the point is "otro", you might want to get latitude/longitude from user input
        // For now, we'll leave lat/lon as NULL if 'otro' is selected and no map input is given.
        $latitud_problema = null;
        $longitud_problema = null;

        if ($tipo_problema && ($id_punto_reciclaje_form !== null || !empty($ubicacion_texto))) {
            $stmt_insert_reporte = $conn->prepare("INSERT INTO reportes_problemas_puntos
                                                    (id_punto_reciclaje, ubicacion_texto_reportada, latitud_reportada, longitud_reportada, id_usuario_reporta, tipo_problema, comentarios_usuario, fecha_reporte, estado_gestion_admin)
                                                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 'nuevo')");
            if ($stmt_insert_reporte) {
                $stmt_insert_reporte->bind_param("isddsss", $id_punto_reciclaje_form, $ubicacion_texto, $latitud_problema, $longitud_problema, $id_usuario_actual, $tipo_problema, $comentarios_usuario);
                if ($stmt_insert_reporte->execute()) {
                    $_SESSION['mensaje_formulario'] = ['tipo' => 'success', 'texto' => '¡Gracias! Tu reporte sobre el problema en el punto ha sido enviado.'];

                    if ($id_punto_reciclaje_form && $tipo_problema === 'lleno') {
                        $stmt_update_punto = $conn->prepare("UPDATE puntos_de_reciclaje SET estado_punto = 'lleno_reportado', fecha_ultima_actualizacion_estado = NOW() WHERE id_punto = ? AND estado_punto = 'activo'");
                        if ($stmt_update_punto) {
                            $stmt_update_punto->bind_param("i", $id_punto_reciclaje_form);
                            $stmt_update_punto->execute();
                            $stmt_update_punto->close();
                        } else { error_log("Error al preparar actualización de estado de punto lleno: ".$conn->error);}
                    }
                } else {
                    $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error al guardar el reporte: ' . $stmt_insert_reporte->error];
                    error_log("Error al ejecutar inserción de reporte de problema: " . $stmt_insert_reporte->error);
                }
                $stmt_insert_reporte->close();
            } else {
                $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error al preparar la consulta de reporte: ' . $conn->error];
                error_log("Error al preparar inserción de reporte de problema: " . $conn->error);
            }
        } else {
            $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Por favor, selecciona un tipo de problema y especifica el punto o su ubicación.'];
        }
    } else {
        $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error de conexión. No se pudo guardar el reporte.'];
    }
    header("Location: panel_usuario_flujo.php?accion=reportar_problema_punto_form");
    exit();
}
// Lógica para guardar reporte de recolección de usuario
elseif ($accion_actual == 'guardar_recoleccion' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($conn) && $conn && !$conn->connect_error) {
        $id_punto_reciclaje_destino = isset($_POST['id_punto_recoleccion']) && $_POST['id_punto_recoleccion'] !== '' ? (int)$_POST['id_punto_recoleccion'] : null;
        $fecha_recoleccion_usuario = $_POST['fecha_recoleccion'] ?? null;
        $descripcion_general_materiales = $_POST['descripcion_materiales'] ?? null;
        $cantidad_total_kg_aprox = isset($_POST['cantidad_kg']) && is_numeric($_POST['cantidad_kg']) ? (float)$_POST['cantidad_kg'] : 0.00;
        $recoleccion_fue_correcta = isset($_POST['recoleccion_correcta']) && $_POST['recoleccion_correcta'] == 'si' ? 1 : 0;
        $descripcion_problema_usuario = $_POST['descripcion_problema'] ?? null;
        $id_tipo_residuo_seleccionado = isset($_POST['id_tipo_residuo']) && $_POST['id_tipo_residuo'] !== '' ? (int)$_POST['id_tipo_residuo'] : null;


        // Simple validation
        if (empty($fecha_recoleccion_usuario) || $cantidad_total_kg_aprox <= 0 || empty($descripcion_general_materiales) || $id_tipo_residuo_seleccionado === null) {
            $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Por favor, completa todos los campos obligatorios para el reporte de recolección (fecha, cantidad, tipo de material y descripción).'];
            header("Location: panel_usuario_flujo.php?accion=form_reporte_recoleccion");
            exit();
        }

        // Get points per kg for the selected material type
        $puntos_por_kg_material = 0;
        $stmt_get_points = $conn->prepare("SELECT puntos_por_kg FROM tipos_residuos WHERE id_tipo_residuo = ?");
        if ($stmt_get_points) {
            $stmt_get_points->bind_param("i", $id_tipo_residuo_seleccionado);
            $stmt_get_points->execute();
            $result_points = $stmt_get_points->get_result();
            if ($row_points = $result_points->fetch_assoc()) {
                $puntos_por_kg_material = $row_points['puntos_por_kg'];
            }
            $stmt_get_points->close();
        }

        $puntos_a_otorgar = floor($cantidad_total_kg_aprox * $puntos_por_kg_material);

        $stmt_insert_recoleccion = $conn->prepare("INSERT INTO reportes_recoleccion_usuario
                                                    (id_usuario, id_punto_reciclaje_destino, fecha_recoleccion_usuario, descripcion_general_materiales, cantidad_total_kg_aprox, recoleccion_fue_correcta, descripcion_problema_usuario, estado_validacion_admin, puntos_otorgados, ip_reporte)
                                                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', ?, ?)");
        if ($stmt_insert_recoleccion) {
            $ip_reporte = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
            $stmt_insert_recoleccion->bind_param("sisssdssi",
                $id_usuario_actual,
                $id_punto_reciclaje_destino,
                $fecha_recoleccion_usuario,
                $descripcion_general_materiales,
                $cantidad_total_kg_aprox,
                $recoleccion_fue_correcta,
                $descripcion_problema_usuario,
                $puntos_a_otorgar,
                $ip_reporte
            );

            if ($stmt_insert_recoleccion->execute()) {
                // If successful, also insert into detalle_reporte_recoleccion
                $id_reporte_generado = $conn->insert_id;
                $stmt_insert_detalle = $conn->prepare("INSERT INTO detalle_reporte_recoleccion (id_reporte_recoleccion, id_tipo_residuo, cantidad_kg_especifica, puntos_calculados_detalle) VALUES (?, ?, ?, ?)");
                if ($stmt_insert_detalle) {
                    $stmt_insert_detalle->bind_param("iisi", $id_reporte_generado, $id_tipo_residuo_seleccionado, $cantidad_total_kg_aprox, $puntos_a_otorgar);
                    if (!$stmt_insert_detalle->execute()) {
                        error_log("Error al insertar detalle de recoleccion: " . $stmt_insert_detalle->error);
                        // Potentially rollback the main report if detail fails, or just log.
                    }
                    $stmt_insert_detalle->close();
                }

                $_SESSION['mensaje_formulario'] = ['tipo' => 'success', 'texto' => '¡Reporte de recolección enviado! Será validado por un administrador y recibirás tus puntos pronto. Puntos calculados provisionalmente: ' . $puntos_a_otorgar];

            } else {
                $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error al guardar el reporte de recolección: ' . $stmt_insert_recoleccion->error];
                error_log("Error al ejecutar inserción de reporte de recoleccion: " . $stmt_insert_recoleccion->error);
            }
            $stmt_insert_recoleccion->close();
        } else {
            $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error al preparar la consulta de recolección: ' . $conn->error];
            error_log("Error al preparar inserción de reporte de recoleccion: " . $conn->error);
        }
    } else {
        $_SESSION['mensaje_formulario'] = ['tipo' => 'error', 'texto' => 'Error de conexión. No se pudo guardar el reporte de recolección.'];
    }
    header("Location: panel_usuario_flujo.php?accion=form_reporte_recoleccion");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel - ReciclApp</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>

    <link rel="stylesheet" href="css/panel_flujo_style.css"> </head>
<body>
    <header class="navbar">
        <div class="container">
            <div class="logo">
                <i class="fas fa-recycle"></i>
                <span>ReciclApp</span>
            </div>
            <nav>
                <ul class="nav-links">
                    <li><a href="logout.php" class="btn-login">Cerrar Sesión</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="flujo-container">
        <div class="flujo-header">
            <h1>Bienvenido, <?php echo htmlspecialchars($nombre_usuario); ?></h1>
            <p>Este es tu panel principal. Elige una acción para continuar.</p>
        </div>

        <?php if ($mensaje_formulario): ?>
            <div class="alert-flujo alert-flujo-<?php echo htmlspecialchars($mensaje_formulario['tipo']); ?>">
                <?php echo htmlspecialchars($mensaje_formulario['texto']); ?>
            </div>
        <?php endif; ?>

        <?php if ($accion_actual == 'principal'): ?>
            <div class="flujo-opciones">
                <div class="opcion-card">
                    <i class="fas fa-map-marked-alt"></i><h3>Ver Puntos de Reciclaje</h3>
                    <p>Encuentra lugares cercanos para llevar tus residuos y planifica tu ruta.</p>
                    <a href="panel_usuario_flujo.php?accion=ver_mapa" class="btn-accion-flujo">Mostrar Mapa</a>
                </div>
                <div class="opcion-card">
                    <i class="fas fa-recycle"></i><h3>Gestionar mi Reciclaje</h3>
                    <p>Reporta materiales, propone puntos o informa sobre problemas.</p>
                    <a href="panel_usuario_flujo.php?accion=ingresar_basura_opciones" class="btn-accion-flujo">Gestionar Reciclaje</a>
                </div>
                 <div class="opcion-card">
                    <i class="fas fa-gift"></i><h3>Canjear Premios</h3>
                    <p>Usa tus puntos acumulados para canjear increíbles premios.</p>
                    <a href="premios.php" class="btn-accion-flujo" style="background-color: var(--flujo-secondary-color);">Ver Premios</a>
                </div>
            </div>
        <?php elseif ($accion_actual == 'ver_mapa'): ?>
            <div>
                <h2 class="map-title">Puntos de Reciclaje Disponibles</h2>
                <div id="mapaDestinosFlujo"></div><br>
                <a href="panel_usuario_flujo.php" class="btn-accion-flujo secondary"><i class="fas fa-arrow-left"></i> Volver a Opciones</a>
            </div>
        <?php elseif ($accion_actual == 'ingresar_basura_opciones'): ?>
            <div>
                <h2 class="map-title">Gestionar Reciclaje</h2>
                <p>Selecciona una acción relacionada con los puntos de reciclaje o procede a registrar tu entrega de materiales.</p>
                 <div class="flujo-opciones" style="margin-top:20px;">
                    <div class="opcion-card">
                        <i class="fas fa-plus-circle"></i><h3>Proponer Nuevo Punto</h3>
                        <p>¿Conoces un lugar que debería ser un punto de reciclaje? ¡Sugiérelo!</p>
                        <a href="panel_usuario_flujo.php?accion=anadir_destino_form" class="btn-accion-flujo">Proponer Punto</a>
                    </div>
                    <div class="opcion-card">
                        <i class="fas fa-exclamation-triangle"></i><h3>Reportar Problema en Punto</h3>
                        <p>Informa si un punto está lleno, dañado o tiene algún inconveniente.</p>
                        <a href="panel_usuario_flujo.php?accion=reportar_problema_punto_form" class="btn-accion-flujo" style="background-color: var(--flujo-warning-color); color: var(--flujo-dark-color);">Reportar Problema</a>
                    </div>
                    <div class="opcion-card">
                         <i class="fas fa-box-open"></i><h3>Registrar mi Entrega</h3>
                        <p>Si ya reciclaste, registra aquí los materiales y la cantidad para ganar puntos.</p>
                        <a href="panel_usuario_flujo.php?accion=form_reporte_recoleccion" class="btn-accion-flujo">Iniciar Reporte de Entrega</a>
                    </div>
                </div><br><br>
                <a href="panel_usuario_flujo.php" class="btn-accion-flujo secondary"><i class="fas fa-arrow-left"></i> Volver</a>
            </div>
        <?php elseif ($accion_actual == 'anadir_destino_form'): ?>
            <div>
                <h2 class="map-title">Proponer Nuevo Punto de Reciclaje</h2>
                <p>Completa el formulario para sugerir un nuevo punto. Será revisado por un administrador.</p>
                <form action="panel_usuario_flujo.php?accion=guardar_propuesta_destino" method="POST" class="form-section">
                    <div class="form-group"><label for="nombre_punto_prop">Nombre del Punto/Referencia:</label><input type="text" id="nombre_punto_prop" name="nombre_punto_prop" required></div>
                    <div class="form-group"><label for="descripcion_punto_prop">Descripción del Punto (ej. qué se puede reciclar, horarios):</label><textarea id="descripcion_punto_prop" name="descripcion_punto_prop" rows="3"></textarea></div>
                    <div class="form-group"><label for="latitud_prop">Latitud (Ej: 5.6947):</label><input type="number" step="any" id="latitud_prop" name="latitud_prop" required placeholder="Ej: 5.69470000"></div>
                    <div class="form-group"><label for="longitud_prop">Longitud (Ej: -76.6586):</label><input type="number" step="any" id="longitud_prop" name="longitud_prop" required placeholder="Ej: -76.65860000"></div>
                    <div class="form-group"><label for="direccion_prop">Dirección Aproximada (Opcional):</label><input type="text" id="direccion_prop" name="direccion_prop"></div>
                    <div class="form-group"><label for="tipos_materiales_prop">Tipos de Materiales Aceptados (Ej: Plástico, Vidrio - Opcional):</label><input type="text" id="tipos_materiales_prop" name="tipos_materiales_prop" placeholder="Separados por coma"></div>
                    <button type="submit" class="btn-accion-flujo">Enviar Propuesta</button>
                    <a href="panel_usuario_flujo.php?accion=ingresar_basura_opciones" class="btn-accion-flujo secondary" style="margin-left:10px;">Cancelar</a>
                </form>
            </div>
        <?php elseif ($accion_actual == 'reportar_problema_punto_form'): ?>
            <div>
                <h2 class="map-title">Reportar Problema en un Punto de Reciclaje</h2>
                <p>Ayúdanos a mantener la información actualizada. Describe el problema que encontraste.</p>
                <form action="panel_usuario_flujo.php?accion=guardar_reporte_problema" method="POST" class="form-section">
                    <div class="form-group">
                        <label for="id_punto_problema">Punto de Reciclaje (Si está en nuestra lista):</label>
                        <select id="id_punto_problema" name="id_punto_problema">
                            <option value="">Selecciona un punto de nuestra lista...</option>
                            <?php foreach ($lista_puntos_activos as $punto): ?>
                                <option value="<?php echo htmlspecialchars($punto['id_punto']); ?>">
                                    <?php echo htmlspecialchars($punto['nombre_punto']); ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="otro">El punto no está en la lista / Es otro</option>
                        </select>
                    </div>
                    <div class="form-group" id="ubicacion_alternativa">
                        <label for="ubicacion_texto_problema">Ubicación o Nombre del Punto (si seleccionaste "Otro"):</label>
                        <input type="text" id="ubicacion_texto_problema" name="ubicacion_texto_problema" placeholder="Ej: Contenedor azul frente a la tienda XYZ">
                    </div>
                    <div class="form-group">
                        <label for="tipo_problema_reporte">Tipo de Problema:</label>
                        <select id="tipo_problema_reporte" name="tipo_problema_reporte" required>
                            <option value="">Selecciona el tipo de problema</option>
                            <option value="lleno">Punto de reciclaje lleno</option>
                            <option value="dañado">Punto de reciclaje dañado o en mal estado</option>
                            <option value="ubicacion_incorrecta">La ubicación en el mapa es incorrecta</option>
                            <option value="no_existe_mas">El punto ya no existe</option>
                            <option value="otro">Otro problema (describir abajo)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="comentarios_problema">Comentarios Adicionales (Describe el problema):</label>
                        <textarea id="comentarios_problema" name="comentarios_problema" rows="4" required></textarea>
                    </div>
                    <button type="submit" class="btn-accion-flujo">Enviar Reporte de Problema</button>
                    <a href="panel_usuario_flujo.php?accion=ingresar_basura_opciones" class="btn-accion-flujo secondary" style="margin-left:10px;">Cancelar</a>
                </form>
            </div>
        <?php elseif ($accion_actual == 'form_reporte_recoleccion'): ?>
             <div>
                <h2 class="map-title">Registrar mi Entrega de Materiales Reciclables</h2>
                <p>Completa los detalles de los materiales que reciclaste. Tu reporte será validado por un administrador para otorgarte los puntos.</p>
                <form action="panel_usuario_flujo.php?accion=guardar_recoleccion" method="POST" class="form-section">
                    <div class="form-group">
                        <label for="fecha_recoleccion">Fecha de la Recolección/Entrega:</label>
                        <input type="date" id="fecha_recoleccion" name="fecha_recoleccion" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="id_punto_recoleccion">Punto de Reciclaje donde entregaste (Opcional):</label>
                        <select id="id_punto_recoleccion" name="id_punto_recoleccion">
                            <option value="">Selecciona un punto de nuestra lista (opcional)</option>
                            <?php foreach ($lista_puntos_activos as $punto): ?>
                                <option value="<?php echo htmlspecialchars($punto['id_punto']); ?>">
                                    <?php echo htmlspecialchars($punto['nombre_punto']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="id_tipo_residuo">Tipo de Material Reciclado:</label>
                        <select id="id_tipo_residuo" name="id_tipo_residuo" required>
                            <option value="">Selecciona el tipo de residuo</option>
                            <?php foreach ($tipos_residuos_disponibles as $tipo_residuo): ?>
                                <option value="<?php echo htmlspecialchars($tipo_residuo['id_tipo_residuo']); ?>">
                                    <?php echo htmlspecialchars($tipo_residuo['nombre']); ?> (<?php echo number_format($tipo_residuo['puntos_por_kg'], 2); ?> puntos/kg)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cantidad_kg">Cantidad Aproximada (en Kg):</label>
                        <input type="number" step="0.01" min="0.1" id="cantidad_kg" name="cantidad_kg" placeholder="Ej: 2.5" required>
                    </div>
                    <div class="form-group">
                        <label for="descripcion_materiales">Descripción de los Materiales (Ej: Botellas de plástico PET, cartón de cajas):</label>
                        <textarea id="descripcion_materiales" name="descripcion_materiales" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>¿La recolección se realizó sin problemas?</label>
                        <input type="radio" id="recoleccion_correcta_si" name="recoleccion_correcta" value="si" checked> <label for="recoleccion_correcta_si" style="display:inline; margin-right:15px;">Sí</label>
                        <input type="radio" id="recoleccion_correcta_no" name="recoleccion_correcta" value="no"> <label for="recoleccion_correcta_no" style="display:inline;">No</label>
                    </div>
                     <div class="form-group" id="problema_recoleccion_descripcion" style="display: none;">
                        <label for="descripcion_problema">Describe el problema (si hubo):</label>
                        <textarea id="descripcion_problema" name="descripcion_problema" rows="3"></textarea>
                    </div>

                    <button type="submit" class="btn-accion-flujo">Enviar Reporte de Entrega</button>
                    <a href="panel_usuario_flujo.php?accion=ingresar_basura_opciones" class="btn-accion-flujo secondary" style="margin-left:10px;">Cancelar</a>
                </form>
            </div>
        <?php else: ?>
             <p style="text-align:center;">Acción no reconocida o no implementada aún.</p>
             <div style="text-align:center; margin-top:20px;"><a href="panel_usuario_flujo.php" class="btn-accion-flujo secondary"><i class="fas fa-arrow-left"></i> Volver a Opciones Principales</a></div>
        <?php endif; ?>
    </div>

    <footer><div class="container"><p>&copy; <?php echo date("Y"); ?> ReciclApp. Todos los derechos reservados.</p></div></footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('mapaDestinosFlujo') && '<?php echo $accion_actual; ?>' === 'ver_mapa') {
                try {
                    var mapFlujo = L.map('mapaDestinosFlujo').setView([5.6947, -76.6586], 13);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                        maxZoom: 18
                    }).addTo(mapFlujo);

                    var puntosData = <?php echo $puntos_reciclaje_json; ?>; // Esto viene de PHP
                    if (puntosData.length > 0) {
                        puntosData.forEach(function(punto) {
                            L.marker([punto.latitud, punto.longitud]).addTo(mapFlujo)
                                .bindPopup('<b>' + punto.nombre_punto + '</b><br>' + (punto.descripcion_punto || '') + '<br><small>Acepta: ' + (punto.tipos_materiales_info || 'Varios') + '</small>');
                        });
                    } else {
                         L.marker([5.6947, -76.6586]).addTo(mapFlujo)
                            .bindPopup('Aún no hay puntos de reciclaje activos registrados. ¡Puedes proponer uno!').openPopup();
                    }
                    setTimeout(function() { if(mapFlujo) mapFlujo.invalidateSize(); }, 100);
                } catch (e) {
                    console.error("Error al inicializar el mapa Leaflet:", e);
                    const mapDiv = document.getElementById('mapaDestinosFlujo');
                    if (mapDiv) mapDiv.innerHTML = '<p style="text-align:center;padding:20px;color:red;">Error al cargar el mapa.</p>';
                }
            }

            const selectPuntoProblema = document.getElementById('id_punto_problema');
            const divUbicacionAlternativa = document.getElementById('ubicacion_alternativa');
            const inputUbicacionTexto = document.getElementById('ubicacion_texto_problema');

            if (selectPuntoProblema && divUbicacionAlternativa) {
                selectPuntoProblema.addEventListener('change', function() {
                    if (this.value === 'otro') {
                        divUbicacionAlternativa.style.display = 'block';
                        if(inputUbicacionTexto) inputUbicacionTexto.required = true;
                    } else {
                        divUbicacionAlternativa.style.display = 'none';
                        if(inputUbicacionTexto) inputUbicacionTexto.required = false;
                    }
                });
                // Initialize on page load based on current value (if any)
                if (selectPuntoProblema.value === 'otro') {
                     divUbicacionAlternativa.style.display = 'block';
                     if(inputUbicacionTexto) inputUbicacionTexto.required = true;
                } else {
                     divUbicacionAlternativa.style.display = 'none';
                     if(inputUbicacionTexto) inputUbicacionTexto.required = false;
                }
            }

            // Logic for recoleccion_fue_correcta radio buttons
            const radioSi = document.getElementById('recoleccion_correcta_si');
            const radioNo = document.getElementById('recoleccion_correcta_no');
            const problemaDescDiv = document.getElementById('problema_recoleccion_descripcion');
            const problemaDescTextarea = document.getElementById('descripcion_problema');

            if (radioSi && radioNo && problemaDescDiv && problemaDescTextarea) {
                function toggleProblemaDesc() {
                    if (radioNo.checked) {
                        problemaDescDiv.style.display = 'block';
                        problemaDescTextarea.required = true;
                    } else {
                        problemaDescDiv.style.display = 'none';
                        problemaDescTextarea.required = false;
                        problemaDescTextarea.value = ''; // Clear text if not required
                    }
                }
                radioSi.addEventListener('change', toggleProblemaDesc);
                radioNo.addEventListener('change', toggleProblemaDesc);

                // Set initial state on page load
                toggleProblemaDesc();
            }
        });
    </script>
</body>
</html>
<?php

if (isset($conn) && $conn && $conn->ping()) {
    $conn->close();
}
?>
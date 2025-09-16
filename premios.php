<?php
// premios.php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'conexion.php'; // Conecta a reciclapp_flujo_db

$id_usuario_actual = $_SESSION['user_id'];
$nombre_usuario = $_SESSION['user_name'] ?? 'Usuario';
$mensaje_premio = $_SESSION['mensaje_premio'] ?? null;
unset($_SESSION['mensaje_premio']);

$puntos_usuario = 0;
$premios_disponibles = [];

// Obtener puntos del usuario
if (isset($conn) && $conn && !$conn->connect_error) {
    $stmt_puntos = $conn->prepare("SELECT puntos_acumulados FROM usuarios WHERE id_usuario = ?");
    if ($stmt_puntos) {
        $stmt_puntos->bind_param("s", $id_usuario_actual);
        $stmt_puntos->execute();
        $result_puntos = $stmt_puntos->get_result();
        if ($row = $result_puntos->fetch_assoc()) {
            $puntos_usuario = $row['puntos_acumulados'];
        }
        $stmt_puntos->close();
    } else {
        error_log("Error al preparar consulta de puntos de usuario: " . $conn->error);
        $_SESSION['mensaje_premio'] = ['tipo' => 'error', 'texto' => 'Error al cargar tus puntos.'];
    }

    // Obtener premios disponibles
    $stmt_premios = $conn->prepare("SELECT id_premio, nombre_premio, descripcion_premio, puntos_requeridos, stock_disponible, ruta_imagen_premio FROM premios WHERE activo = 1 ORDER BY puntos_requeridos ASC");
    if ($stmt_premios) {
        $stmt_premios->execute();
        $result_premios = $stmt_premios->get_result();
        while ($premio = $result_premios->fetch_assoc()) {
            $premios_disponibles[] = $premio;
        }
        $stmt_premios->close();
    } else {
        error_log("Error al preparar consulta de premios: " . $conn->error);
        $_SESSION['mensaje_premio'] = ['tipo' => 'error', 'texto' => 'Error al cargar los premios disponibles.'];
    }
} else {
    $_SESSION['mensaje_premio'] = ['tipo' => 'error', 'texto' => 'Error crítico de conexión a la base de datos. No se pueden cargar los premios.'];
}


// Lógica para canjear un premio
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'canjear_premio') {
    $id_premio_canjear = (int)$_POST['id_premio'];

    // Iniciar transacción para asegurar la integridad de los datos
    $conn->begin_transaction();
    try {
        // 1. Obtener detalles del premio y verificar stock (SELECT FOR UPDATE para bloquear fila)
        $stmt_premio_lock = $conn->prepare("SELECT id_premio, nombre_premio, puntos_requeridos, stock_disponible FROM premios WHERE id_premio = ? AND activo = 1 FOR UPDATE");
        $stmt_premio_lock->bind_param("i", $id_premio_canjear);
        $stmt_premio_lock->execute();
        $result_premio_lock = $stmt_premio_lock->get_result();
        $premio_info = $result_premio_lock->fetch_assoc();
        $stmt_premio_lock->close();

        if (!$premio_info) {
            throw new Exception("El premio seleccionado no existe o no está activo.");
        }
        if ($premio_info['stock_disponible'] !== null && $premio_info['stock_disponible'] <= 0) {
            throw new Exception("El premio '" . htmlspecialchars($premio_info['nombre_premio']) . "' está agotado.");
        }

        // 2. Obtener puntos actuales del usuario (SELECT FOR UPDATE)
        $stmt_user_lock = $conn->prepare("SELECT puntos_acumulados FROM usuarios WHERE id_usuario = ? FOR UPDATE");
        $stmt_user_lock->bind_param("s", $id_usuario_actual);
        $stmt_user_lock->execute();
        $result_user_lock = $stmt_user_lock->get_result();
        $user_info = $result_user_lock->fetch_assoc();
        $stmt_user_lock->close();

        if ($user_info['puntos_acumulados'] < $premio_info['puntos_requeridos']) {
            throw new Exception("No tienes suficientes puntos para canjear '" . htmlspecialchars($premio_info['nombre_premio']) . "'. Necesitas " . $premio_info['puntos_requeridos'] . " puntos y tienes " . $user_info['puntos_acumulados'] . ".");
        }

        // 3. Actualizar puntos del usuario
        $nuevos_puntos = $user_info['puntos_acumulados'] - $premio_info['puntos_requeridos'];
        $stmt_update_puntos = $conn->prepare("UPDATE usuarios SET puntos_acumulados = ? WHERE id_usuario = ?");
        $stmt_update_puntos->bind_param("is", $nuevos_puntos, $id_usuario_actual);
        if (!$stmt_update_puntos->execute()) {
            throw new Exception("Error al actualizar los puntos del usuario: " . $stmt_update_puntos->error);
        }
        $stmt_update_puntos->close();

        // 4. Disminuir stock del premio (si aplica)
        if ($premio_info['stock_disponible'] !== null) {
            $stmt_update_stock = $conn->prepare("UPDATE premios SET stock_disponible = stock_disponible - 1 WHERE id_premio = ?");
            $stmt_update_stock->bind_param("i", $id_premio_canjear);
            if (!$stmt_update_stock->execute()) {
                throw new Exception("Error al actualizar el stock del premio: " . $stmt_update_stock->error);
            }
            $stmt_update_stock->close();
        }

        // 5. Registrar canje
        $codigo_canje = uniqid('CANJE_'); // Generar un código único
        $stmt_insert_canje = $conn->prepare("INSERT INTO canjes_usuario (id_usuario, id_premio, puntos_usados, codigo_canje_fisico, estado_canje) VALUES (?, ?, ?, ?, 'pendiente_entrega')");
        $stmt_insert_canje->bind_param("siss", $id_usuario_actual, $id_premio_canjear, $premio_info['puntos_requeridos'], $codigo_canje);
        if (!$stmt_insert_canje->execute()) {
            throw new Exception("Error al registrar el canje: " . $stmt_insert_canje->error);
        }
        $stmt_insert_canje->close();

        $conn->commit(); // Confirmar la transacción
        $_SESSION['mensaje_premio'] = ['tipo' => 'success', 'texto' => "¡Has canjeado el premio '" . htmlspecialchars($premio_info['nombre_premio']) . "'! Tu código de canje es:{$codigo_canje} Presenta este código para redimir tu premio."];
        // Actualizar puntos en sesión para mostrar inmediatamente
        $_SESSION['user_puntos'] = $nuevos_puntos;

    } catch (Exception $e) {
        $conn->rollback(); // Revertir la transacción si algo falla
        $_SESSION['mensaje_premio'] = ['tipo' => 'error', 'texto' => "Error al canjear premio: " . $e->getMessage()];
    }
    header("Location: premios.php");
    exit();
}

if (isset($conn) && $conn && $conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premios - ReciclApp</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/panel_flujo_style.css"> <style>
        .premios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .premio-card {
            background-color: var(--flujo-white);
            border: 1px solid var(--flujo-border-color);
            border-radius: var(--flujo-border-radius);
            box-shadow: var(--flujo-box-shadow);
            padding: 20px;
            text-align: center;
            transition: var(--flujo-transition);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .premio-card:hover {
            box-shadow: var(--flujo-box-shadow-hover);
            transform: translateY(-5px);
        }

        .premio-card img {
            max-width: 100%;
            height: 150px;
            object-fit: contain; /* Para que la imagen no se recorte */
            margin-bottom: 15px;
            border-radius: var(--flujo-border-radius);
        }

        .premio-card h3 {
            font-size: 1.3rem;
            color: var(--flujo-dark-color);
            margin-bottom: 10px;
        }

        .premio-card p {
            font-size: 0.9rem;
            color: var(--flujo-text-light);
            margin-bottom: 15px;
            flex-grow: 1; /* Permite que el párrafo ocupe el espacio disponible */
        }

        .premio-card .puntos-requeridos {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--flujo-primary-color);
            margin-bottom: 15px;
        }

        .premio-card .btn-canjear {
            display: block;
            width: 100%;
            padding: 10px 15px;
            background-color: var(--flujo-primary-color);
            color: var(--flujo-white);
            text-decoration: none;
            border: none;
            border-radius: var(--flujo-border-radius);
            font-weight: 500;
            transition: background-color 0.2s ease, transform 0.2s ease;
            cursor: pointer;
            font-size: 0.95rem;
        }

        .premio-card .btn-canjear:hover {
            background-color: #27ae60;
            transform: translateY(-2px);
        }

        .premio-card .btn-canjear:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
            transform: none;
        }

        .user-puntos-info {
            text-align: center;
            margin-bottom: 30px;
            padding: 15px;
            background-color: #e8f5e9; /* Light green background */
            border-radius: var(--flujo-border-radius);
            border: 1px solid #c8e6c9;
            color: var(--flujo-dark-color);
        }
        .user-puntos-info h2 {
            margin: 0;
            font-size: 1.5rem;
            color: var(--flujo-primary-color);
        }
        .user-puntos-info p {
            margin: 5px 0 0;
            font-size: 1.1rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <header class="navbar">
        <div class="container">
            <div class="logo">
                <i class="fas fa-recycle"></i>
                <span>ReciclApp</span>
            </div>
            <nav>
                <ul class="nav-links">
                    <li><a href="panel_usuario_flujo.php" class="">Volver al Panel</a></li>
                    <li><a href="logout.php" class="btn-login">Cerrar Sesión</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="flujo-container">
        <div class="flujo-header">
            <h1>Premios Disponibles para Canjear</h1>
            <p>Usa tus puntos acumulados para obtener recompensas.</p>
        </div>

        <?php if ($mensaje_premio): ?>
            <div class="alert-flujo alert-flujo-<?php echo htmlspecialchars($mensaje_premio['tipo']); ?>">
                <?php echo htmlspecialchars($mensaje_premio['texto']); ?>
            </div>
        <?php endif; ?>

        <div class="user-puntos-info">
            <h2>Tus Puntos Acumulados:</h2>
            <p><?php echo htmlspecialchars($puntos_usuario); ?> <i class="fas fa-coins" style="color: gold;"></i></p>
        </div>

        <?php if (!empty($premios_disponibles)): ?>
            <div class="premios-grid">
                <?php foreach ($premios_disponibles as $premio): ?>
                    <div class="premio-card">
                        <?php if (!empty($premio['ruta_imagen_premio'])): ?>
                            <img src="<?php echo htmlspecialchars($premio['ruta_imagen_premio']); ?>" alt="<?php echo htmlspecialchars($premio['nombre_premio']); ?>">
                        <?php else: ?>
                            <img src="media/default_premio.png" alt="Imagen no disponible">
                        <?php endif; ?>
                        <h3><?php echo htmlspecialchars($premio['nombre_premio']); ?></h3>
                        <p><?php echo htmlspecialchars($premio['descripcion_premio']); ?></p>
                        <div class="puntos-requeridos">
                            <?php echo htmlspecialchars($premio['puntos_requeridos']); ?> Puntos
                            <?php if ($premio['stock_disponible'] !== null): ?>
                                <br><small>(Stock: <?php echo htmlspecialchars($premio['stock_disponible']); ?>)</small>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="premios.php">
                            <input type="hidden" name="action" value="canjear_premio">
                            <input type="hidden" name="id_premio" value="<?php echo htmlspecialchars($premio['id_premio']); ?>">
                            <button type="submit" class="btn-canjear"
                                <?php echo ($puntos_usuario < $premio['puntos_requeridos'] || ($premio['stock_disponible'] !== null && $premio['stock_disponible'] <= 0)) ? 'disabled' : ''; ?>>
                                Canjear
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align: center;">No hay premios disponibles en este momento. Vuelve pronto.</p>
        <?php endif; ?>

        <div style="text-align:center; margin-top:40px;">
            <a href="panel_usuario_flujo.php" class="btn-accion-flujo secondary"><i class="fas fa-arrow-left"></i> Volver al Panel</a>
        </div>
    </div>

    <footer><div class="container"><p>&copy; <?php echo date("Y"); ?> ReciclApp. Todos los derechos reservados.</p></div></footer>
</body>
</html>
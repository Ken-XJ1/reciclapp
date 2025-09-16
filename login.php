<?php
// login.php (para reciclapp_flujo_db)
session_start();
include 'conexion.php'; // Conecta a reciclapp_flujo_db

$error_message = "";
$email_form = ''; // Para repoblar el campo email en caso de error

// Reutilizar función de auditoría (si la necesitas aquí directamente)
// Por simplicidad, la auditoría se hace con el trigger en la BD para LOGIN EXITOSO/FALLIDO
// pero podrías añadir la función registrar_auditoria() aquí si la necesitas para detalles específicos de IP.

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($conn) || $conn === null) {
        $error_message = "Error crítico: No se pudo conectar a la base de datos.";
    } else {
        $email_form = $_POST['email'] ?? '';
        $password_form = $_POST['password'] ?? '';
        // $ip_publica_cliente = $_POST['ip_publica'] ?? ($_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN_IP'); // Si envías IP

        if (empty($email_form) || empty($password_form)) {
            $error_message = "Por favor, ingresa tu correo y contraseña.";
        } else {
            $stmt = $conn->prepare("SELECT id_usuario, nombre, apellido, email, contrasena_hash, rol, estado, intentos_fallidos, bloqueo_hasta FROM usuarios WHERE email = ?");
            if ($stmt) {
                $stmt->bind_param("s", $email_form);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();

                    // Verificar si la cuenta está bloqueada temporalmente
                    if ($user['bloqueo_hasta'] && strtotime($user['bloqueo_hasta']) > time()) {
                        $tiempo_restante = ceil((strtotime($user['bloqueo_hasta']) - time()) / 60);
                        $error_message = "Cuenta bloqueada. Intenta de nuevo en " . $tiempo_restante . " minuto(s).";
                        // AUDITORÍA: Intento de login en cuenta bloqueada (se podría hacer con trigger también o aquí con la función)
                    } elseif ($user['estado'] === 'inactivo') {
                        $error_message = "Tu cuenta está inactiva. Contacta al administrador.";
                        // AUDITORÍA: Intento de login en cuenta inactiva
                    } elseif (password_verify($password_form, $user['contrasena_hash'])) {
                        // Contraseña correcta
                        if ($user['intentos_fallidos'] > 0 || $user['bloqueo_hasta']) { // Resetear intentos si estaban bloqueados y ya pasó el tiempo
                            $update_stmt = $conn->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueo_hasta = NULL, ultimo_intento_fallido = NULL, estado = 'activo' WHERE id_usuario = ?");
                            if ($update_stmt) {
                                $update_stmt->bind_param("s", $user['id_usuario']);
                                $update_stmt->execute();
                                $update_stmt->close();
                            }
                        }

                        $_SESSION['user_id'] = $user['id_usuario'];
                        $_SESSION['user_name'] = $user['nombre']; // Guardar nombre para saludo
                        $_SESSION['user_apellido'] = $user['apellido']; // Guardar apellido
                        $_SESSION['user_role'] = $user['rol'];
                        $_SESSION['user_email'] = $user['email'];
                        
                        // AUDITORÍA: Login exitoso (se puede hacer con trigger o aquí)

                        if ($user['rol'] === 'administrador') {
                            header("Location: admin.php"); // Redirigir admin a su panel
                        } else {
                            header("Location: panel_usuario_flujo.php"); // Redirigir usuario al nuevo panel
                        }
                        exit();

                    } else {
                        // Contraseña incorrecta
                        $max_intentos = 5; 
                        $bloqueo_minutos = 15;
                        $nuevos_intentos = $user['intentos_fallidos'] + 1;

                        if ($nuevos_intentos >= $max_intentos) {
                            $bloqueo_hasta_ts = date('Y-m-d H:i:s', strtotime("+$bloqueo_minutos minutes"));
                            $stmt_block = $conn->prepare("UPDATE usuarios SET intentos_fallidos = ?, ultimo_intento_fallido = NOW(), bloqueo_hasta = ?, estado = 'bloqueado' WHERE id_usuario = ?");
                            if ($stmt_block) {
                                $stmt_block->bind_param("isss", $nuevos_intentos, $bloqueo_hasta_ts, $user['id_usuario']);
                                $stmt_block->execute();
                                $stmt_block->close();
                            }
                            $error_message = "Contraseña incorrecta. Tu cuenta ha sido bloqueada por $bloqueo_minutos minutos.";
                            // AUDITORÍA: Cuenta bloqueada por intentos
                        } else {
                            $stmt_fail = $conn->prepare("UPDATE usuarios SET intentos_fallidos = ?, ultimo_intento_fallido = NOW() WHERE id_usuario = ?");
                            if ($stmt_fail) {
                                $stmt_fail->bind_param("is", $nuevos_intentos, $user['id_usuario']);
                                $stmt_fail->execute();
                                $stmt_fail->close();
                            }
                            $intentos_restantes = $max_intentos - $nuevos_intentos;
                            $error_message = "Correo o contraseña incorrectos. Intentos restantes: " . $intentos_restantes . ".";
                        }
                        // AUDITORÍA: Login fallido
                    }
                } else {
                    $error_message = "Correo electrónico no registrado o contraseña incorrecta.";
                    // AUDITORÍA: Login fallido (email no existe)
                }
                $stmt->close();
            } else {
                $error_message = "Error en la preparación de la consulta de inicio de sesión.";
                error_log("Error en login (prepare): " . $conn->error);
            }
        }
    }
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
    <title>Iniciar Sesión - ReciclApp (Flujo)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/login_register_style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="logo"><i class="fas fa-recycle"></i> ReciclApp</div>
                <h2>Bienvenido de Nuevo</h2>
                <p>Ingresa tus credenciales para acceder a tu panel.</p>
            </div>

            <form class="auth-form" method="POST" action="login.php" novalidate>
                <?php if ($error_message): ?>
                    <div class="alert alert-error"><?php echo $error_message; ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="email">Correo Electrónico</label>
                    <input type="email" id="email" name="email" placeholder="tu@email.com" value="<?php echo htmlspecialchars($email_form); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                </div>
                <button type="submit" class="auth-btn">Iniciar Sesión</button>
            </form>
            <div class="auth-footer">
                <p>¿No tienes una cuenta? <a href="register.php">Regístrate aquí</a></p>
            </div>
        </div>
    </div>
     </body>
</html>
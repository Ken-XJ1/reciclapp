<?php
session_start();
include 'conexion.php'; // Conecta a reciclapp_flujo_db

$error_message = "";
$success_message = "";

$id_usuario_form = $_POST['id_usuario'] ?? '';
$nombre_form = $_POST['nombre'] ?? '';
$apellido_form = $_POST['apellido'] ?? '';
$email_form = $_POST['email'] ?? '';
$fecha_nacimiento_form = $_POST['fecha_nacimiento'] ?? '';
$rol_form = $_POST['rol'] ?? 'usuario'; // Rol por defecto 'usuario'

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($conn) || $conn === null) {
        $error_message = "Error crítico: No se pudo conectar a la base de datos.";
    } else {
        $id_usuario = $_POST['id_usuario'] ?? null;
        $nombre = $_POST['nombre'] ?? null;
        $apellido = $_POST['apellido'] ?? null;
        $email = $_POST['email'] ?? null;
        $password = $_POST['password'] ?? null;
        $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? null;
        $rol_seleccionado = $_POST['rol'] ?? 'usuario'; // Recibir el rol

        // Validar el rol seleccionado
        if (!in_array($rol_seleccionado, ['usuario', 'administrador'])) {
            $error_message = "Rol seleccionado no válido.";
        } elseif (empty($id_usuario) || empty($nombre) || empty($apellido) || empty($email) || empty($password)) {
            $error_message = "Todos los campos marcados con * son obligatorios.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "El formato del correo electrónico no es válido.";
        } elseif (strlen($password) < 6) {
            $error_message = "La contraseña debe tener al menos 6 caracteres.";
        } else {
            $stmt_check = $conn->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = ? OR email = ?");
            if ($stmt_check) {
                $stmt_check->bind_param("ss", $id_usuario, $email);
                $stmt_check->execute();
                $stmt_check->store_result();

                if ($stmt_check->num_rows > 0) {
                    $error_message = "El ID de usuario o el correo electrónico ya están registrados.";
                } else {
                    $contrasena_hash = password_hash($password, PASSWORD_DEFAULT);
                    $estado_default = 'activo';

                    $stmt_insert = $conn->prepare("INSERT INTO usuarios (id_usuario, nombre, apellido, email, contrasena_hash, rol, estado, fecha_nacimiento) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt_insert) {
                        $fecha_nac_param = !empty($fecha_nacimiento) ? $fecha_nacimiento : null;
                        
                        // Usar $rol_seleccionado aquí
                        $stmt_insert->bind_param("ssssssss", $id_usuario, $nombre, $apellido, $email, $contrasena_hash, $rol_seleccionado, $estado_default, $fecha_nac_param);
                        
                        if ($stmt_insert->execute()) {
                            $success_message = "¡Registro como " . htmlspecialchars($rol_seleccionado) . " exitoso! Ya puedes <a href='login.php'>iniciar sesión</a>.";
                            // Limpiar variables del formulario en caso de éxito para no repoblar
                            $id_usuario_form = $nombre_form = $apellido_form = $email_form = $fecha_nacimiento_form = '';
                            $rol_form = 'usuario';
                        } else {
                            $error_message = "Error al registrar el usuario: " . $stmt_insert->error;
                            error_log("Error en registro (insert): " . $stmt_insert->error);
                        }
                        $stmt_insert->close();
                    } else {
                        $error_message = "Error en la preparación de la consulta de registro: " . $conn->error;
                        error_log("Error en registro (prepare): " . $conn->error);
                    }
                }
                $stmt_check->close();
            } else {
                 $error_message = "Error al preparar la verificación de usuario: " . $conn->error;
                 error_log("Error en registro (prepare check): " . $conn->error);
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
    <title>Registro - ReciclApp (Flujo)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/login_register_style.css"> </head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="logo"><i class="fas fa-recycle"></i> ReciclApp</div>
                <h2>Crea tu Cuenta</h2>
                <p>Únete a la comunidad y empieza a reciclar.</p>
            </div>

            <form class="auth-form" method="POST" action="register.php" novalidate>
                <?php if ($error_message): ?>
                    <div class="alert alert-error"><?php echo $error_message; ?></div>
                <?php endif; ?>
                <?php if ($success_message): ?>
                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="id_usuario">ID / Cédula *</label>
                    <input type="text" id="id_usuario" name="id_usuario" placeholder="Tu número de identificación" value="<?php echo htmlspecialchars($id_usuario_form); ?>" required>
                </div>
                <div class="form-group">
                    <label for="nombre">Nombre *</label>
                    <input type="text" id="nombre" name="nombre" placeholder="Tu nombre" value="<?php echo htmlspecialchars($nombre_form); ?>" required>
                </div>
                <div class="form-group">
                    <label for="apellido">Apellido *</label>
                    <input type="text" id="apellido" name="apellido" placeholder="Tu apellido" value="<?php echo htmlspecialchars($apellido_form); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Correo Electrónico *</label>
                    <input type="email" id="email" name="email" placeholder="tu@email.com" value="<?php echo htmlspecialchars($email_form); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña *</label>
                    <input type="password" id="password" name="password" placeholder="Mínimo 6 caracteres" required>
                </div>
                 <div class="form-group">
                    <label for="fecha_nacimiento">Fecha de Nacimiento (Opcional)</label>
                    <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" value="<?php echo htmlspecialchars($fecha_nacimiento_form); ?>">
                </div>
                
                <div class="form-group">
                    <label for="rol">Tipo de Cuenta *</label>
                    <select id="rol" name="rol" required>
                        <option value="usuario" <?php echo ($rol_form === 'usuario') ? 'selected' : ''; ?>>Usuario</option>
                        <option value="administrador" <?php echo ($rol_form === 'administrador') ? 'selected' : ''; ?>>Administrador</option>
                    </select>
                </div>
                <button type="submit" class="auth-btn">Registrarse</button>
            </form>
            <div class="auth-footer">
                <p>¿Ya tienes una cuenta? <a href="login.php">Inicia Sesión aquí</a></p>
            </div>
        </div>
    </div>
</body>
</html>
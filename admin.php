<?php
// admin.php
$titulo_pagina = "Dashboard Principal"; // Set the page title
$pagina_actual = "admin.php"; // Set the current page for sidebar highlighting

include 'admin_layout.php'; // Include the admin layout
include 'conexion.php'; // Incluir la conexión para posibles consultas a la base de datos

// Opcional: Obtener algunas estadísticas dinámicas para el dashboard
$total_usuarios = 0;
$puntos_activos = 0;
$reportes_pendientes_recoleccion = 0;

if (isset($conn) && $conn && !$conn->connect_error) {
    // Total de usuarios activos
    $stmt_users = $conn->prepare("SELECT COUNT(*) AS total FROM usuarios WHERE estado = 'activo'");
    if ($stmt_users) {
        $stmt_users->execute();
        $result = $stmt_users->get_result();
        $row = $result->fetch_assoc();
        $total_usuarios = $row['total'];
        $stmt_users->close();
    }

    // Puntos de reciclaje activos
    $stmt_puntos = $conn->prepare("SELECT COUNT(*) AS total FROM puntos_de_reciclaje WHERE estado_punto = 'activo'");
    if ($stmt_puntos) {
        $stmt_puntos->execute();
        $result = $stmt_puntos->get_result();
        $row = $result->fetch_assoc();
        $puntos_activos = $row['total'];
        $stmt_puntos->close();
    }

    // Reportes de recolección pendientes
    $stmt_recolecciones = $conn->prepare("SELECT COUNT(*) AS total FROM reportes_recoleccion_usuario WHERE estado_validacion_admin = 'pendiente'");
    if ($stmt_recolecciones) {
        $stmt_recolecciones->execute();
        $result = $stmt_recolecciones->get_result();
        $row = $result->fetch_assoc();
        $reportes_pendientes_recoleccion = $row['total'];
        $stmt_recolecciones->close();
    }
}
?>

<div class="card">
    <h2>Bienvenido al Panel de Administración</h2>
    <p>Desde aquí podrás gestionar usuarios, propuestas de puntos, reportes y más.</p>
    <p>Usa el menú lateral para navegar por las diferentes secciones del panel.</p>
    <br>
    <h3>Estadísticas Rápidas</h3>
    <div class="stats-grid">
        <div class="stat-card">
            <h4>Usuarios Activos</h4>
            <p><?php echo htmlspecialchars($total_usuarios); ?></p>
        </div>
        <div class="stat-card">
            <h4>Puntos de Reciclaje Activos</h4>
            <p><?php echo htmlspecialchars($puntos_activos); ?></p>
        </div>
        <div class="stat-card">
            <h4>Reportes Recolección Pendientes</h4>
            <p><?php echo htmlspecialchars($reportes_pendientes_recoleccion); ?></p>
        </div>
         <div class="stat-card">
            <h4>Propuestas de Puntos Pendientes</h4>
            <?php
            $propuestas_puntos_pendientes = 0;
            if (isset($conn) && $conn && !$conn->connect_error) {
                 $stmt_prop_puntos = $conn->prepare("SELECT COUNT(*) AS total FROM puntos_de_reciclaje WHERE estado_punto = 'pendiente_aprobacion'");
                 if ($stmt_prop_puntos) {
                     $stmt_prop_puntos->execute();
                     $result = $stmt_prop_puntos->get_result();
                     $row = $result->fetch_assoc();
                     $propuestas_puntos_pendientes = $row['total'];
                     $stmt_prop_puntos->close();
                 }
            }
            ?>
            <p><?php echo htmlspecialchars($propuestas_puntos_pendientes); ?></p>
        </div>
    </div>
</div>

<?php
if (isset($conn) && $conn && $conn->ping()) {
    $conn->close();
}
// El cierre de las etiquetas HTML está en admin_layout.php
?>
<?php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'administrador')) {
    
    header("Location: login.php");
    exit();
}

$admin_nombre = $_SESSION['user_name'] ?? 'Admin';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($titulo_pagina ?? 'Panel de Administración'); ?> - ReciclApp (Flujo)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin_style.css"> </head>
<body class="admin-page-body">
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div class="logo">
                <i class="fas fa-recycle"></i>
                <span>ReciclApp Admin</span>
            </div>
            <ul class="nav-links">
                <li>
                    <a href="admin.php" class="<?php echo (isset($pagina_actual) && $pagina_actual == 'admin.php') ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="admin_gestion_usuarios.php" class="<?php echo (isset($pagina_actual) && $pagina_actual == 'admin_gestion_usuarios.php') ? 'active' : ''; ?>">
                        <i class="fas fa-users-cog"></i> Gestión Usuarios
                    </a>
                </li>
                <li>
                    <a href="admin_propuestas_puntos.php" class="<?php echo (isset($pagina_actual) && $pagina_actual == 'admin_propuestas_puntos.php') ? 'active' : ''; ?>">
                        <i class="fas fa-map-pin"></i> Propuestas de Puntos
                    </a>
                </li>
                <li>
                    <a href="admin_reportes_problemas.php" class="<?php echo (isset($pagina_actual) && $pagina_actual == 'admin_reportes_problemas.php') ? 'active' : ''; ?>">
                        <i class="fas fa-flag"></i> Reportes de Problemas
                    </a>
                </li>
                <li>
                    <a href="admin_validaciones_recoleccion.php" class="<?php echo (isset($pagina_actual) && $pagina_actual == 'admin_validaciones_recoleccion.php') ? 'active' : ''; ?>">
                        <i class="fas fa-clipboard-check"></i> Validar Recolecciones
                    </a>
                </li>
                <li>
                    <a href="admin_actividades_flujo.php" class="<?php echo (isset($pagina_actual) && $pagina_actual == 'admin_actividades_flujo.php') ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-alt"></i> Actividades (Flujo)
                    </a>
                 </li>
                 <li>
                    <a href="admin_premios_flujo.php" class="<?php echo (isset($pagina_actual) && $pagina_actual == 'admin_premios_flujo.php') ? 'active' : ''; ?>">
                        <i class="fas fa-gift"></i> Gestión de Premios
                    </a>
                </li>
                <li>
                    <a href="admin_logros_flujo.php" class="<?php echo (isset($pagina_actual) && $pagina_actual == 'admin_logros_flujo.php') ? 'active' : ''; ?>">
                        <i class="fas fa-trophy"></i> Gestión de Logros
                    </a>
                </li>
                <li>
                    <a href="admin_auditoria_flujo.php" class="<?php echo (isset($pagina_actual) && $pagina_actual == 'admin_auditoria_flujo.php') ? 'active' : ''; ?>">
                        <i class="fas fa-archive"></i> Auditoría (Flujo)
                    </a>
                </li>
                <li>
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                    </a>
                </li>
            </ul>
        </aside>

        <div class="admin-content-area">
            <header class="admin-header">
                 <h1><?php echo htmlspecialchars($titulo_pagina ?? 'Panel'); ?></h1>
                <div class="admin-user-info">
                    <span>Hola, <?php echo htmlspecialchars($admin_nombre); ?></span> |
                    <a href="logout.php">Cerrar Sesión</a>
                </div>
            </header>

            <main class="main-content-wrapper">
                <div class="page-title-container">
                    </div>
                <?php 
                      
                ?>
<?php
// Calcular la ruta base según desde dónde se incluye este header
// El header está en includes/, la raíz del proyecto está en el directorio padre
$project_root = dirname(__DIR__); // Raíz del proyecto
$current_dir = dirname($_SERVER['SCRIPT_FILENAME']); // Directorio del archivo actual

// Normalizar separadores de directorio para comparación
$project_root_normalized = str_replace('\\', '/', $project_root);
$current_dir_normalized = str_replace('\\', '/', $current_dir);

// Si el archivo actual está en la raíz, base_path es './'
if ($current_dir_normalized === $project_root_normalized) {
    $base_path = './';
    $modules_path = 'modules/';
} else {
    // Calcular cuántos niveles de directorio hay entre el directorio actual y la raíz
    $relative_path = str_replace($project_root_normalized . '/', '', $current_dir_normalized);
    $depth = substr_count($relative_path, '/') + 1;
    $base_path = str_repeat('../', $depth);
    
    // Si estamos en modules/, los enlaces dentro de modules/ no necesitan base_path
    if (strpos($current_dir_normalized, '/modules') !== false && 
        basename($current_dir_normalized) === 'modules') {
        $modules_path = './';
    } else {
        $modules_path = $base_path . 'modules/';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - COSTEX' : 'COSTEX - Cost Explorer Platform'; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo $base_path; ?>assets/images/favicon.ico">
    
    <!-- Fix para navbar - asegurar texto oscuro visible -->
    <style>
    .navbar-light .navbar-brand,
    .navbar-light .nav-link,
    .navbar-light .navbar-nav .nav-link,
    .navbar-light .dropdown-toggle {
        color: #4B5563 !important;
    }
    
    .navbar-light .nav-link:hover,
    .navbar-light .navbar-nav .nav-link:hover {
        color: #8B5CF6 !important;
    }
    
    .navbar-light .dropdown-menu {
        background: white !important;
        border: 1px solid #E5E7EB;
    }
    
    .navbar-light .dropdown-item {
        color: #374151 !important;
    }
    
    .navbar-light .dropdown-item:hover {
        background-color: #F3F4F6 !important;
        color: #8B5CF6 !important;
    }
    
    .navbar-light .navbar-toggler {
        border-color: #D1D5DB;
    }
    
    .navbar-light .navbar-toggler-icon {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(75, 85, 99, 1)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
    }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top" id="mainNav">
        <div class="container">
            <a class="navbar-brand" href="<?php echo $base_path; ?>index.php">
                <i class="fas fa-chart-line me-2"></i>
                <span class="brand-text">COSTEX</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Usuario logueado -->
                        <li class="nav-item">
                            <?php 
                            // Si el usuario viene de COSTEXPEQ, redirigir al dashboard de COSTEXPEQ
                            if (isset($_SESSION['costexpeq_login']) && $_SESSION['costexpeq_login']) {
                                // Verificar si estamos dentro de costexpeq
                                if (strpos($current_dir, DIRECTORY_SEPARATOR . 'costexpeq') !== false || 
                                    strpos($_SERVER['PHP_SELF'], '/costexpeq/') !== false) {
                                    // Ya estamos en costexpeq, usar ruta relativa
                                    $dashboard_url = 'dashboard.php';
                                } else {
                                    // Estamos fuera de costexpeq, construir ruta desde base_path
                                    $dashboard_url = $base_path . 'modules/costexpeq/dashboard.php';
                                }
                            } else {
                                $dashboard_url = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin' 
                                    ? $modules_path . 'admin_dashboard.php' 
                                    : $modules_path . 'dashboard.php';
                            }
                            ?>
                            <a class="nav-link" href="<?php echo $dashboard_url; ?>">Panel de Control</a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Usuario'); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                                    <li><a class="dropdown-item text-danger" href="<?php echo $modules_path; ?>admin_dashboard.php">
                                        <i class="fas fa-user-shield me-2"></i>Dashboard Admin</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="<?php 
                                    if (isset($_SESSION['costexpeq_login']) && $_SESSION['costexpeq_login']) {
                                        if (strpos($current_dir, DIRECTORY_SEPARATOR . 'costexpeq') !== false || 
                                            strpos($_SERVER['PHP_SELF'], '/costexpeq/') !== false) {
                                            echo 'dashboard.php';
                                        } else {
                                            echo $base_path . 'modules/costexpeq/dashboard.php';
                                        }
                                    } else {
                                        echo $modules_path . 'dashboard.php';
                                    }
                                ?>">
                                    <i class="fas fa-tachometer-alt me-2"></i>Panel de Control</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?php echo $base_path; ?>auth/logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- Usuario NO logueado -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_path; ?>index.php#features">Características</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_path; ?>index.php#about">Acerca de</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $base_path; ?>login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>
                                Iniciar Sesión
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>


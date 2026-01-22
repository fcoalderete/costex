<?php
session_start();

// Verificar si el usuario está logueado y es admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Obtener estadísticas globales
$stats = [];

// Total de usuarios
$stmt_users = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$stats['total_users'] = $stmt_users->fetch()['total'];

// Total de empresas
$stmt_companies = $db->query("SELECT COUNT(*) as total FROM costexpeq_companies WHERE status = 'active'");
$stats['total_companies'] = $stmt_companies->fetch()['total'];

// Total de proyectos
$stmt_projects = $db->query("SELECT COUNT(*) as total FROM costexpeq_projects WHERE status != 'archivado'");
$stats['total_projects'] = $stmt_projects->fetch()['total'];

// Total de insumos
$stmt_ingredients = $db->query("SELECT COUNT(*) as total FROM costexpeq_ingredients");
$stats['total_ingredients'] = $stmt_ingredients->fetch()['total'];

// Total de unidades de medida
$stmt_units = $db->query("SELECT COUNT(*) as total FROM measurement_units");
$stats['total_units'] = $stmt_units->fetch()['total'];

// Total de empaques
$stmt_presentations = $db->query("SELECT COUNT(*) as total FROM presentation_types");
$stats['total_presentations'] = $stmt_presentations->fetch()['total'];

$page_title = "Dashboard Administrador";
include '../includes/header.php';
?>

<!-- Admin Dashboard Content -->
<div class="container-fluid py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <!-- Admin Profile -->
                    <div class="bg-danger text-white p-4 rounded-top">
                        <div class="d-flex align-items-center">
                            <div class="bg-white bg-opacity-20 rounded-circle p-3 me-3">
                                <i class="fas fa-user-shield text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h6>
                                <small class="opacity-75">Administrador</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Navigation Menu -->
                    <div class="p-3">
                        <nav class="nav flex-column">
                            <a class="nav-link active" href="admin_dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>
                                Dashboard Admin
                            </a>
                            <a class="nav-link" href="admin_users.php">
                                <i class="fas fa-users me-2"></i>
                                Gestión de Usuarios
                            </a>
                            <a class="nav-link" href="admin_units.php">
                                <i class="fas fa-ruler me-2"></i>
                                Unidades de Medida
                            </a>
                            <a class="nav-link" href="admin_conversions.php">
                                <i class="fas fa-exchange-alt me-2"></i>
                                Conversiones
                            </a>
                            <a class="nav-link" href="admin_presentations.php">
                                <i class="fas fa-box me-2"></i>
                                Tipos de Empaque
                            </a>
                            <a class="nav-link" href="admin_companies.php">
                                <i class="fas fa-building me-2"></i>
                                Empresas
                            </a>
                            <a class="nav-link" href="admin_projects.php">
                                <i class="fas fa-project-diagram me-2"></i>
                                Proyectos
                            </a>
                            <hr class="my-3">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-user me-2"></i>
                                Modo Usuario
                            </a>
                            <a class="nav-link text-danger" href="../auth/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>
                                Cerrar Sesión
                            </a>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-9 col-md-8">
            <!-- Welcome Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="bg-gradient-danger text-white rounded-4 p-4">
                        <h2 class="mb-2">
                            <i class="fas fa-user-shield me-2"></i>
                            Panel de Administración COSTEX
                        </h2>
                        <p class="mb-0 opacity-90">
                            Gestión completa del sistema y configuración maestra
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="row g-4 mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-primary bg-opacity-10 rounded-circle p-3 mx-auto mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-users text-primary fs-4"></i>
                            </div>
                            <h4 class="fw-bold mb-1"><?php echo number_format($stats['total_users']); ?></h4>
                            <p class="text-muted mb-0">Usuarios Activos</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-success bg-opacity-10 rounded-circle p-3 mx-auto mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-building text-success fs-4"></i>
                            </div>
                            <h4 class="fw-bold mb-1"><?php echo number_format($stats['total_companies']); ?></h4>
                            <p class="text-muted mb-0">Empresas</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-warning bg-opacity-10 rounded-circle p-3 mx-auto mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-project-diagram text-warning fs-4"></i>
                            </div>
                            <h4 class="fw-bold mb-1"><?php echo number_format($stats['total_projects']); ?></h4>
                            <p class="text-muted mb-0">Proyectos</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-info bg-opacity-10 rounded-circle p-3 mx-auto mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-flask text-info fs-4"></i>
                            </div>
                            <h4 class="fw-bold mb-1"><?php echo number_format($stats['total_ingredients']); ?></h4>
                            <p class="text-muted mb-0">Insumos</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="row g-4 mb-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0 pb-0">
                            <h5 class="fw-bold mb-0">Acciones Rápidas</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <a href="admin_users.php" class="btn btn-outline-primary w-100 p-3 text-start">
                                        <i class="fas fa-users me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Gestión de Usuarios</h6>
                                            <small class="text-muted">Administrar usuarios del sistema</small>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="admin_units.php" class="btn btn-outline-success w-100 p-3 text-start">
                                        <i class="fas fa-ruler me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Unidades de Medida</h6>
                                            <small class="text-muted">Gestionar unidades y símbolos</small>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="admin_conversions.php" class="btn btn-outline-info w-100 p-3 text-start">
                                        <i class="fas fa-exchange-alt me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Conversiones</h6>
                                            <small class="text-muted">Configurar equivalencias</small>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="admin_presentations.php" class="btn btn-outline-warning w-100 p-3 text-start">
                                        <i class="fas fa-box me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Tipos de Empaque</h6>
                                            <small class="text-muted">Gestionar empaques</small>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="admin_companies.php" class="btn btn-outline-secondary w-100 p-3 text-start">
                                        <i class="fas fa-building me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Empresas</h6>
                                            <small class="text-muted">Consultar empresas registradas</small>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="admin_projects.php" class="btn btn-outline-primary w-100 p-3 text-start">
                                        <i class="fas fa-project-diagram me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Proyectos</h6>
                                            <small class="text-muted">Consultar proyectos del sistema</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0 pb-0">
                            <h5 class="fw-bold mb-0">Configuración Maestra</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <i class="fas fa-ruler text-primary me-2"></i>
                                        <strong>Unidades</strong>
                                    </div>
                                    <span class="badge bg-primary"><?php echo $stats['total_units']; ?></span>
                                </div>
                                <small class="text-muted">Unidades de medida base</small>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <i class="fas fa-box text-success me-2"></i>
                                        <strong>Empaques</strong>
                                    </div>
                                    <span class="badge bg-success"><?php echo $stats['total_presentations']; ?></span>
                                </div>
                                <small class="text-muted">Tipos de empaque</small>
                            </div>
                            
                            <div class="mb-0">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <i class="fas fa-flask text-info me-2"></i>
                                        <strong>Insumos</strong>
                                    </div>
                                    <span class="badge bg-info"><?php echo $stats['total_ingredients']; ?></span>
                                </div>
                                <small class="text-muted">Insumos registrados</small>
                            </div>
                            
                            <hr class="my-3">
                            
                            <a href="admin_reports.php" class="btn btn-danger w-100">
                                <i class="fas fa-file-alt me-2"></i>
                                Reportes del Sistema
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0 pb-0">
                            <h5 class="fw-bold mb-0">Resumen del Sistema</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-primary mb-3">
                                        <i class="fas fa-chart-pie me-2"></i>
                                        Distribución de Usuarios
                                    </h6>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small>Usuarios Normales</small>
                                            <strong><?php echo $stats['total_users']; ?></strong>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-primary" style="width: 100%"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-success mb-3">
                                        <i class="fas fa-project-diagram me-2"></i>
                                        Estado de Proyectos
                                    </h6>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small>Proyectos Activos</small>
                                            <strong><?php echo $stats['total_projects']; ?></strong>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-success" style="width: 100%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Admin Dashboard Styles */
.nav-link {
    color: var(--gray-600);
    transition: all 0.3s ease;
    border-radius: 8px;
    margin-bottom: 4px;
}

.nav-link:hover {
    background-color: var(--gray-100);
    color: var(--primary-color);
}

.nav-link.active {
    background-color: var(--primary-color);
    color: white;
}

.bg-gradient-danger {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
}

/* Responsive */
@media (max-width: 768px) {
    .container-fluid {
        padding: 1rem;
    }
    
    .card-body {
        padding: 1rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>





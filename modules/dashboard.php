<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$page_title = "Dashboard";
include '../includes/header.php';
?>

<!-- Dashboard Content -->
<div class="container-fluid py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <!-- User Profile -->
                    <div class="bg-primary text-white p-4 rounded-top">
                        <div class="d-flex align-items-center">
                            <div class="bg-white bg-opacity-20 rounded-circle p-3 me-3">
                                <i class="fas fa-user text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h6>
                                <small class="opacity-75"><?php echo htmlspecialchars($_SESSION['user_email']); ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Navigation Menu -->
                    <div class="p-3">
                        <nav class="nav flex-column">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>
                                Dashboard
                            </a>
                            <div class="nav-link" style="opacity: 0.7;">
                                <i class="fas fa-calculator me-2"></i>
                                Módulo de Costos
                                <span class="badge bg-warning text-dark ms-2">En desarrollo</span>
                            </div>
                            <div class="nav-link" style="opacity: 0.7;">
                                <i class="fas fa-chart-line me-2"></i>
                                Reportes
                                <span class="badge bg-warning text-dark ms-2">En desarrollo</span>
                            </div>
                            <div class="nav-link" style="opacity: 0.7;">
                                <i class="fas fa-cog me-2"></i>
                                Configuración
                                <span class="badge bg-warning text-dark ms-2">En desarrollo</span>
                            </div>
                            <hr class="my-3">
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
                    <div class="bg-gradient-primary text-white rounded-4 p-4">
                        <h2 class="mb-2">¡Bienvenido a COSTEX!</h2>
                        <p class="mb-0 opacity-90">
                            Plataforma integral para el análisis financiero de proyectos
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
                                <i class="fas fa-chart-pie text-primary fs-4"></i>
                            </div>
                            <h4 class="fw-bold mb-1">$12,450</h4>
                            <p class="text-muted mb-0">Costos Fijos</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-success bg-opacity-10 rounded-circle p-3 mx-auto mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-chart-bar text-success fs-4"></i>
                            </div>
                            <h4 class="fw-bold mb-1">$8,230</h4>
                            <p class="text-muted mb-0">Costos Variables</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-warning bg-opacity-10 rounded-circle p-3 mx-auto mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-balance-scale text-warning fs-4"></i>
                            </div>
                            <h4 class="fw-bold mb-1">$15,680</h4>
                            <p class="text-muted mb-0">Punto de Equilibrio</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-info bg-opacity-10 rounded-circle p-3 mx-auto mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-percentage text-info fs-4"></i>
                            </div>
                            <h4 class="fw-bold mb-1">78%</h4>
                            <p class="text-muted mb-0">Margen de Utilidad</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="row g-4 mb-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0 pb-0">
                            <h5 class="fw-bold mb-0">Módulos Disponibles</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="btn btn-outline-secondary w-100 p-3 text-start disabled" style="opacity: 0.7;">
                                        <i class="fas fa-calculator me-3"></i>
                                        <div>
                                            <h6 class="mb-1">
                                                Módulo de Costos
                                                <span class="badge bg-warning text-dark ms-2">En desarrollo</span>
                                            </h6>
                                            <small class="text-muted">Próximamente disponible</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="btn btn-outline-secondary w-100 p-3 text-start disabled" style="opacity: 0.7;">
                                        <i class="fas fa-chart-line me-3"></i>
                                        <div>
                                            <h6 class="mb-1">
                                                Reportes
                                                <span class="badge bg-warning text-dark ms-2">En desarrollo</span>
                                            </h6>
                                            <small class="text-muted">Próximamente disponible</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="btn btn-outline-secondary w-100 p-3 text-start disabled" style="opacity: 0.7;">
                                        <i class="fas fa-cog me-3"></i>
                                        <div>
                                            <h6 class="mb-1">
                                                Configuración
                                                <span class="badge bg-warning text-dark ms-2">En desarrollo</span>
                                            </h6>
                                            <small class="text-muted">Próximamente disponible</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0 pb-0">
                            <h5 class="fw-bold mb-0">Progreso del Proyecto</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Configuración Inicial</small>
                                    <small class="text-muted">100%</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-success" style="width: 100%"></div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Datos de Costos</small>
                                    <small class="text-muted">75%</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-primary" style="width: 75%"></div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Análisis Financiero</small>
                                    <small class="text-muted">50%</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-warning" style="width: 50%"></div>
                                </div>
                            </div>
                            
                            <div class="mb-0">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Reportes</small>
                                    <small class="text-muted">25%</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-info" style="width: 25%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0 pb-0">
                            <h5 class="fw-bold mb-0">Actividad Reciente</h5>
                        </div>
                        <div class="card-body">
                            <div class="timeline">
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-primary"></div>
                                    <div class="timeline-content">
                                        <h6 class="mb-1">Sesión iniciada</h6>
                                        <p class="text-muted mb-0 small">Hace 2 minutos</p>
                                    </div>
                                </div>
                                
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-success"></div>
                                    <div class="timeline-content">
                                        <h6 class="mb-1">Configuración completada</h6>
                                        <p class="text-muted mb-0 small">Hace 1 hora</p>
                                    </div>
                                </div>
                                
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-warning"></div>
                                    <div class="timeline-content">
                                        <h6 class="mb-1">Primer proyecto creado</h6>
                                        <p class="text-muted mb-0 small">Hace 3 horas</p>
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
/* Dashboard Styles */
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

.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: var(--gray-200);
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -22px;
    top: 5px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 3px solid white;
    box-shadow: 0 0 0 2px var(--gray-200);
}

.timeline-content {
    background: var(--gray-50);
    padding: 15px;
    border-radius: 8px;
    border-left: 3px solid var(--primary-color);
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


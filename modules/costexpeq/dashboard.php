<?php
/**
 * COSTEXPEQ - Módulo de Proyección de Costos y Punto de Equilibrio
 * Dashboard Principal
 */

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once '../../config/database.php';

$page_title = "COSTEXPEQ - Dashboard";
include '../../includes/header.php';

// Conectar a la base de datos
$database = new Database();
$db = $database->getConnection();

// Obtener estadísticas del usuario
$user_id = $_SESSION['user_id'];

// Contar empresas
$stmt_companies = $db->prepare("SELECT COUNT(*) as total FROM costexpeq_companies WHERE user_id = :user_id AND status = 'active'");
$stmt_companies->bindParam(':user_id', $user_id);
$stmt_companies->execute();
$total_companies = $stmt_companies->fetch()['total'];

// Contar proyectos
$stmt_projects = $db->prepare("
    SELECT COUNT(*) as total 
    FROM costexpeq_projects cp
    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
    WHERE cc.user_id = :user_id AND cp.status != 'archivado'
");
$stmt_projects->bindParam(':user_id', $user_id);
$stmt_projects->execute();
$total_projects = $stmt_projects->fetch()['total'];

// Contar proyectos activos
$stmt_active = $db->prepare("
    SELECT COUNT(*) as total 
    FROM costexpeq_projects cp
    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
    WHERE cc.user_id = :user_id AND cp.status = 'en_proceso'
");
$stmt_active->bindParam(':user_id', $user_id);
$stmt_active->execute();
$active_projects = $stmt_active->fetch()['total'];

// Obtener promedio de PEQ
$stmt_peq = $db->prepare("
    SELECT AVG(break_even_amount) as avg_peq
    FROM costexpeq_break_even_analysis bea
    INNER JOIN costexpeq_projects cp ON bea.project_id = cp.id
    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
    WHERE cc.user_id = :user_id AND bea.product_id IS NULL
");
$stmt_peq->bindParam(':user_id', $user_id);
$stmt_peq->execute();
$avg_peq = $stmt_peq->fetch()['avg_peq'] ?? 0;

// Obtener empresas con sus proyectos
$stmt_companies_list = $db->prepare("
    SELECT 
        cc.id,
        cc.name as company_name,
        cc.description,
        cc.created_at,
        COUNT(cp.id) as total_projects,
        SUM(CASE WHEN cp.status = 'en_proceso' THEN 1 ELSE 0 END) as active_projects
    FROM costexpeq_companies cc
    LEFT JOIN costexpeq_projects cp ON cc.id = cp.company_id AND cp.status != 'archivado'
    WHERE cc.user_id = :user_id AND cc.status = 'active'
    GROUP BY cc.id
    ORDER BY cc.created_at DESC
    LIMIT 10
");
$stmt_companies_list->bindParam(':user_id', $user_id);
$stmt_companies_list->execute();
$companies = $stmt_companies_list->fetchAll();

// Obtener proyectos recientes
$stmt_recent = $db->prepare("
    SELECT 
        cp.id,
        cp.name as project_name,
        cp.status,
        cc.name as company_name,
        cp.created_at,
        (SELECT COUNT(*) FROM costexpeq_products WHERE project_id = cp.id) as total_products
    FROM costexpeq_projects cp
    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
    WHERE cc.user_id = :user_id AND cp.status != 'archivado'
    ORDER BY cp.updated_at DESC
    LIMIT 5
");
$stmt_recent->bindParam(':user_id', $user_id);
$stmt_recent->execute();
$recent_projects = $stmt_recent->fetchAll();

// Obtener proyectos en desarrollo (no completados)
$stmt_in_progress = $db->prepare("
    SELECT 
        cp.id,
        cp.name as project_name,
        cp.description,
        cp.status,
        cc.name as company_name,
        cp.created_at,
        cp.updated_at,
        (SELECT COUNT(*) FROM costexpeq_products WHERE project_id = cp.id) as total_products,
        (SELECT COUNT(*) FROM costexpeq_fixed_costs WHERE project_id = cp.id) as total_fixed_costs,
        (SELECT COUNT(DISTINCT cpi.ingredient_id) 
         FROM costexpeq_product_ingredients cpi
         INNER JOIN costexpeq_products cp2 ON cpi.product_id = cp2.id
         WHERE cp2.project_id = cp.id) as total_ingredients_used
    FROM costexpeq_projects cp
    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
    WHERE cc.user_id = :user_id 
    AND cp.status != 'completado' 
    AND cp.status != 'archivado'
    ORDER BY cp.updated_at DESC
    LIMIT 10
");
$stmt_in_progress->bindParam(':user_id', $user_id);
$stmt_in_progress->execute();
$projects_in_progress = $stmt_in_progress->fetchAll();

// Obtener proyectos completados
$stmt_completed = $db->prepare("
    SELECT 
        cp.id,
        cp.name as project_name,
        cp.description,
        cp.status,
        cc.name as company_name,
        cp.created_at,
        cp.updated_at,
        (SELECT COUNT(*) FROM costexpeq_products WHERE project_id = cp.id) as total_products,
        (SELECT COUNT(*) FROM costexpeq_fixed_costs WHERE project_id = cp.id) as total_fixed_costs
    FROM costexpeq_projects cp
    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
    WHERE cc.user_id = :user_id 
    AND cp.status = 'completado'
    ORDER BY cp.updated_at DESC
    LIMIT 10
");
$stmt_completed->bindParam(':user_id', $user_id);
$stmt_completed->execute();
$projects_completed = $stmt_completed->fetchAll();
?>

<!-- Dashboard COSTEXPEQ -->
<div class="container-fluid" style="padding-top: 100px; padding-bottom: 40px;">
    <?php if (isset($_SESSION['company_updated']) && $_SESSION['company_updated']): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="margin-top: 20px;">
            <i class="fas fa-check-circle me-2"></i>
            <strong>¡Empresa actualizada exitosamente!</strong> Los datos de la empresa "<?php echo htmlspecialchars($_SESSION['company_name'] ?? ''); ?>" han sido actualizados correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php 
        unset($_SESSION['company_updated']);
        unset($_SESSION['company_name']);
        ?>
    <?php endif; ?>
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <h1 class="h3 mb-2 fw-bold">
                        <i class="fas fa-chart-line text-primary me-2"></i>
                        COSTEXPEQ
                    </h1>
                    <p class="text-muted mb-0">Módulo de Proyección de Costos y Punto de Equilibrio</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="#paso-1-crear-empresa" class="btn btn-primary" id="mis-primeros-pasos-btn">
                        <i class="fas fa-route me-2"></i>
                        Mis Primeros Pasos
                    </a>
                    <a href="../../auth/logout.php" class="btn btn-outline-danger">
                        <i class="fas fa-sign-out-alt me-2"></i>
                        Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Guía de Pasos para Crear un PEQ -->
    <div class="row mb-4">
        <div class="col-12">
            <!-- Texto indicador de la guía -->
            <div class="alert alert-info border-0 mb-3 shadow-sm" style="background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(37, 99, 235, 0.15) 100%); border-left: 4px solid #3B82F6 !important;">
                <div class="d-flex align-items-center flex-wrap">
                    <i class="fas fa-lightbulb text-primary me-3" style="font-size: 1.8rem; flex-shrink: 0;"></i>
                    <div class="flex-grow-1">
                        <strong class="text-primary d-block mb-1" style="font-size: 1.05rem;">
                            <i class="fas fa-book me-2"></i>Guía Disponible: Cómo Crear un Punto de Equilibrio (PEQ)
                        </strong> 
                        <p class="mb-0 text-dark" style="font-size: 0.95rem; line-height: 1.6;">
                            A continuación encontrarás una <strong>guía paso a paso</strong> para crear tu análisis de PEQ. 
                            <span class="text-primary"><i class="fas fa-info-circle me-1"></i>Puedes contraerla cuando no la necesites</span> 
                            y <span class="text-warning"><i class="fas fa-clock me-1"></i>se ocultará automáticamente después de 30 segundos de inactividad</span>.
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0 fw-bold">
                                <i class="fas fa-book me-2"></i>
                                Guía: Cómo Crear un Punto de Equilibrio (PEQ)
                            </h5>
                            <small class="opacity-90">Sigue estos pasos para realizar tu análisis completo</small>
                        </div>
                        <button class="btn btn-light btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse" aria-expanded="false" aria-controls="guideCollapse" id="guideToggleBtn">
                            <i class="fas fa-chevron-down" id="guideToggleIcon"></i>
                            <span class="ms-2 d-none d-md-inline">Expandir</span>
                        </button>
                    </div>
                </div>
                <div class="collapse" id="guideCollapse">
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <!-- Paso 1: Crear Empresa -->
                            <div class="col-lg-4" id="paso-1-crear-empresa">
                                <div class="guide-step h-100 p-4 rounded-3 border" style="background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%); border: 2px solid rgba(102, 126, 234, 0.3) !important;">
                                    <div class="text-center mb-3">
                                        <div class="step-icon-circle mx-auto mb-3" style="width: 80px; height: 80px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);">
                                            <i class="fas fa-building text-white" style="font-size: 2rem;"></i>
                                        </div>
                                        <span class="badge bg-primary mb-2">Paso 1</span>
                                        <h6 class="fw-bold mb-2">Crear Empresa</h6>
                                    </div>
                                    <p class="text-muted small mb-3 text-center">
                                        Primero necesitas registrar una empresa. Esta será la entidad para la cual realizarás el análisis de punto de equilibrio.
                                    </p>
                                    <div class="d-grid">
                                        <?php if ($total_companies > 0): ?>
                                            <div class="mb-2 text-center">
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check me-1"></i>
                                                    Ya tienes <?php echo $total_companies; ?> empresa(s)
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        <a href="create_company.php" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus me-2"></i>
                                            Crear Empresa
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Paso 2: Crear Nuevo Proyecto con Wizard -->
                            <div class="col-lg-8">
                                <div class="guide-step h-100 p-4 rounded-3 border" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.1) 100%); border: 2px solid rgba(16, 185, 129, 0.3) !important;">
                                    <div class="row align-items-center">
                                        <div class="col-md-4 text-center mb-3 mb-md-0">
                                            <div class="step-icon-circle mx-auto mb-3" style="width: 80px; height: 80px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);">
                                                <i class="fas fa-magic text-white" style="font-size: 2rem;"></i>
                                            </div>
                                            <span class="badge bg-success mb-2">Paso 2</span>
                                            <h6 class="fw-bold mb-2">Crear Nuevo Proyecto</h6>
                                        </div>
                                        <div class="col-md-8">
                                            <p class="text-muted mb-3">
                                                Una vez que tengas una empresa, crea un nuevo proyecto para comenzar tu análisis de punto de equilibrio. 
                                                <strong class="text-success">Al crear un nuevo proyecto, se abrirá un wizard interactivo</strong> que te guiará paso a paso para:
                                            </p>
                                            <ul class="small text-muted mb-3">
                                                <li>Configurar productos o servicios</li>
                                                <li>Gestionar insumos y materias primas</li>
                                                <li>Establecer costos fijos y variables</li>
                                                <li>Calcular automáticamente el punto de equilibrio</li>
                                            </ul>
                                            <div class="d-grid">
                                                <?php if ($total_companies == 0): ?>
                                                    <button class="btn btn-secondary btn-sm" disabled>
                                                        <i class="fas fa-lock me-2"></i>
                                                        Primero crea una empresa
                                                    </button>
                                                <?php else: ?>
                                                    <a href="create_project.php" class="btn btn-success btn-sm">
                                                        <i class="fas fa-magic me-2"></i>
                                                        Crear Nuevo Proyecto (Wizard)
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Información adicional -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="alert alert-info border-0" style="background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(37, 99, 235, 0.1) 100%);">
                                    <div class="d-flex align-items-start">
                                        <i class="fas fa-info-circle text-primary me-3 mt-1" style="font-size: 1.5rem;"></i>
                                        <div>
                                            <h6 class="fw-bold mb-2">¿Qué incluye el Wizard del Proyecto?</h6>
                                            <ul class="mb-0 small">
                                                <li><strong>Configuración de Productos:</strong> Define los productos o servicios que ofrecerás</li>
                                                <li><strong>Gestión de Insumos:</strong> Registra los insumos necesarios para cada producto</li>
                                                <li><strong>Costos Fijos:</strong> Establece los costos fijos de tu proyecto</li>
                                                <li><strong>Cálculo Automático:</strong> El sistema calculará automáticamente el punto de equilibrio</li>
                                                <li><strong>Análisis Visual:</strong> Visualiza gráficos y reportes detallados del PEQ</li>
                                            </ul>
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

    <!-- Acciones Rápidas -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pb-3 pt-4">
                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-bolt me-2 text-primary"></i>
                        Acciones Rápidas
                    </h5>
                </div>
                <div class="card-body pt-0">
                    <div class="d-grid gap-2 d-md-flex flex-md-row">
                        <a href="create_company.php" class="btn btn-outline-primary flex-fill">
                            <i class="fas fa-building me-2"></i>
                            Nueva Empresa
                        </a>
                        <a href="create_project.php" class="btn btn-outline-success flex-fill">
                            <i class="fas fa-project-diagram me-2"></i>
                            Nuevo Proyecto
                        </a>
                        <a href="ingredients.php" class="btn btn-outline-info flex-fill">
                            <i class="fas fa-boxes me-2"></i>
                            Gestionar Insumos
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Estadísticas principales -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
            <div class="card border-0 shadow-sm h-100" data-aos="fade-up" data-aos-delay="100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 rounded-circle p-3 me-3 flex-shrink-0">
                            <i class="fas fa-building text-primary fs-4"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-2 small fw-semibold">Total Empresas</h6>
                            <h3 class="mb-0 fw-bold"><?php echo $total_companies; ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
            <div class="card border-0 shadow-sm h-100" data-aos="fade-up" data-aos-delay="200">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center">
                        <div class="bg-success bg-opacity-10 rounded-circle p-3 me-3 flex-shrink-0">
                            <i class="fas fa-project-diagram text-success fs-4"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-2 small fw-semibold">Total Proyectos</h6>
                            <h3 class="mb-0 fw-bold"><?php echo $total_projects; ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
            <div class="card border-0 shadow-sm h-100" data-aos="fade-up" data-aos-delay="300">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center">
                        <div class="bg-warning bg-opacity-10 rounded-circle p-3 me-3 flex-shrink-0">
                            <i class="fas fa-play-circle text-warning fs-4"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-2 small fw-semibold">Proyectos Activos</h6>
                            <h3 class="mb-0 fw-bold"><?php echo $active_projects; ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
            <div class="card border-0 shadow-sm h-100" data-aos="fade-up" data-aos-delay="400">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center">
                        <div class="bg-info bg-opacity-10 rounded-circle p-3 me-3 flex-shrink-0">
                            <i class="fas fa-balance-scale text-info fs-4"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="text-muted mb-2 small fw-semibold">PEQ Promedio</h6>
                            <h3 class="mb-0 fw-bold">$<?php echo number_format($avg_peq, 2); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Acciones rápidas -->
    <div class="row g-3 mb-4">
        <div class="col-lg-8 mb-3 mb-lg-0">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pb-3 pt-4">
                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-building me-2 text-primary"></i>
                        Empresas Registradas
                    </h5>
                </div>
                <div class="card-body pt-0">
                    <?php if (count($companies) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Empresa</th>
                                        <th>Descripción</th>
                                        <th>Proyectos</th>
                                        <th>Activos</th>
                                        <th>Fecha Creación</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($companies as $company): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($company['company_name']); ?></strong>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars(substr($company['description'] ?? 'Sin descripción', 0, 50)); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo $company['total_projects']; ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success"><?php echo $company['active_projects']; ?></span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($company['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="company_projects.php?id=<?php echo $company['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary"
                                                       title="Ver proyectos">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="edit_company.php?id=<?php echo $company['id']; ?>" 
                                                       class="btn btn-sm btn-outline-warning"
                                                       title="Editar empresa">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="create_project.php?company_id=<?php echo $company['id']; ?>" 
                                                       class="btn btn-sm btn-success"
                                                       title="Crear proyecto">
                                                        <i class="fas fa-plus"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-building fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No tienes empresas registradas aún</p>
                            <a href="create_company.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>
                                Crear Primera Empresa
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-0 pb-3 pt-4">
                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-clock me-2 text-warning"></i>
                        Proyectos Recientes
                    </h5>
                </div>
                <div class="card-body pt-0">
                    <?php if (count($recent_projects) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_projects as $project): ?>
                                <div class="list-group-item border-0 px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($project['project_name']); ?></h6>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($project['company_name']); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php 
                                            echo $project['status'] == 'en_proceso' ? 'success' : 
                                                ($project['status'] == 'completado' ? 'info' : 'secondary'); 
                                        ?>">
                                            <?php 
                                                echo ucfirst(str_replace('_', ' ', $project['status'])); 
                                            ?>
                                        </span>
                                    </div>
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <i class="fas fa-box me-1"></i>
                                            <?php echo $project['total_products']; ?> productos
                                        </small>
                                        <a href="project_detail.php?id=<?php echo $project['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary float-end">
                                            Ver
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-folder-open fa-2x text-muted mb-2"></i>
                            <p class="text-muted small">No hay proyectos recientes</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Proyectos en Desarrollo -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pb-3 pt-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold mb-0">
                                <i class="fas fa-tasks text-warning me-2"></i>
                                Proyectos en Desarrollo
                            </h5>
                            <small class="text-muted">Proyectos que aún están en proceso de creación</small>
                        </div>
                        <span class="badge bg-warning text-dark"><?php echo count($projects_in_progress); ?></span>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <?php if (count($projects_in_progress) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Proyecto</th>
                                        <th>Empresa</th>
                                        <th>Progreso</th>
                                        <th>Última Actualización</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($projects_in_progress as $project): 
                                        // Determinar paso actual
                                        $current_step = 1;
                                        if ($project['total_ingredients_used'] > 0) {
                                            $current_step = 2;
                                        }
                                        if ($project['total_products'] > 0) {
                                            $current_step = 3;
                                        }
                                        if ($project['total_fixed_costs'] > 0) {
                                            $current_step = 4;
                                        }
                                        
                                        // Calcular progreso
                                        $progress = ($current_step / 4) * 100;
                                        $step_names = [1 => 'Empresa', 2 => 'Insumos', 3 => 'Productos', 4 => 'Costos Fijos'];
                                    ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($project['project_name']); ?></strong>
                                                    <?php if ($project['description']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($project['description'], 0, 50)); ?><?php echo strlen($project['description']) > 50 ? '...' : ''; ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($project['company_name']); ?></span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="flex-grow-1 me-2">
                                                        <div class="progress" style="height: 20px;">
                                                            <div class="progress-bar bg-<?php echo $current_step == 4 ? 'success' : 'warning'; ?>" 
                                                                 role="progressbar" 
                                                                 style="width: <?php echo $progress; ?>%"
                                                                 aria-valuenow="<?php echo $progress; ?>" 
                                                                 aria-valuemin="0" 
                                                                 aria-valuemax="100">
                                                                <?php echo round($progress); ?>%
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted">Paso <?php echo $current_step; ?>: <?php echo $step_names[$current_step]; ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y H:i', strtotime($project['updated_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <a href="create_project.php?project_id=<?php echo $project['id']; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-play me-1"></i>
                                                    Continuar
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                            <p class="text-muted mb-0">No tienes proyectos en desarrollo</p>
                            <a href="create_project.php" class="btn btn-primary mt-3">
                                <i class="fas fa-plus me-2"></i>
                                Crear Nuevo Proyecto
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Proyectos Completados -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pb-3 pt-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold mb-0">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Proyectos Completados
                            </h5>
                            <small class="text-muted">Proyectos finalizados listos para consulta</small>
                        </div>
                        <span class="badge bg-success"><?php echo count($projects_completed); ?></span>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <?php if (count($projects_completed) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Proyecto</th>
                                        <th>Empresa</th>
                                        <th>Productos</th>
                                        <th>Costos Fijos</th>
                                        <th>Fecha de Finalización</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($projects_completed as $project): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($project['project_name']); ?></strong>
                                                    <?php if ($project['description']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($project['description'], 0, 50)); ?><?php echo strlen($project['description']) > 50 ? '...' : ''; ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($project['company_name']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $project['total_products']; ?> producto(s)</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $project['total_fixed_costs']; ?> costo(s)</span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($project['updated_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="project_detail.php?id=<?php echo $project['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye me-1"></i>
                                                        Ver Detalles
                                                    </a>
                                                    <a href="create_project.php?project_id=<?php echo $project['id']; ?>" 
                                                       class="btn btn-sm btn-outline-warning">
                                                        <i class="fas fa-edit me-1"></i>
                                                        Editar
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-check-circle fa-3x text-muted mb-3"></i>
                            <p class="text-muted mb-0">No tienes proyectos completados aún</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Asegurar que el contenido no se superponga con el navbar fijo */
body {
    padding-top: 0 !important;
    overflow-x: hidden;
}

/* Navbar debe tener fondo sólido y z-index alto para ocultar contenido debajo */
#mainNav.navbar {
    background: rgba(255, 255, 255, 0.98) !important;
    backdrop-filter: blur(10px);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    z-index: 1030 !important;
    position: fixed !important;
    top: 0;
    left: 0;
    right: 0;
    width: 100%;
}

/* Ocultar cualquier contenido que pase por debajo del navbar */
.container-fluid {
    position: relative;
    z-index: 1;
    overflow: hidden;
}

/* Asegurar que el contenido principal esté debajo del navbar */
.container-fluid::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 100px;
    background: rgba(255, 255, 255, 0.98);
    z-index: -1;
    pointer-events: none;
}

.card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    margin-bottom: 0;
    position: relative;
    z-index: 1;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1) !important;
}

.card-header {
    padding-top: 1.25rem !important;
    padding-bottom: 0.75rem !important;
    background: white !important;
    position: relative;
    z-index: 2;
}

.card-body {
    padding-top: 1rem !important;
    position: relative;
    z-index: 1;
}

.table-hover tbody tr:hover {
    background-color: rgba(139, 92, 246, 0.05);
}

/* Mejorar espaciado de botones */
.btn {
    white-space: nowrap;
    padding: 0.5rem 1rem;
}

/* Asegurar que los textos no se superpongan */
h1, h2, h3, h4, h5, h6 {
    line-height: 1.3;
    margin-bottom: 0.5rem;
    position: relative;
    z-index: 1;
}

p {
    line-height: 1.6;
    margin-bottom: 0.5rem;
    position: relative;
    z-index: 1;
}

/* Mejorar espaciado en cards de estadísticas */
.card-body .d-flex {
    min-height: 60px;
}

/* Ocultar cualquier contenido que esté por encima del padding-top */
.container-fluid > * {
    position: relative;
    z-index: 1;
}

/* Responsive para botones del header */
@media (max-width: 768px) {
    .container-fluid {
        padding-top: 120px !important;
    }
    
    .container-fluid::before {
        height: 120px;
    }
    
    .d-flex.flex-column.flex-md-row {
        gap: 1rem;
    }
    
    #mainNav.navbar {
        min-height: 70px;
    }
}

/* Asegurar que el navbar cubra completamente el área superior */
.navbar-collapse {
    background: transparent;
}

/* Prevenir que elementos floten sobre el navbar */
* {
    max-width: 100%;
}

/* Estilos para la guía */
.guide-step {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.guide-step:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15) !important;
}

#guideCollapse {
    transition: all 0.3s ease;
}

#guideToggleIcon {
    transition: transform 0.3s ease;
}

#guideCollapse.show ~ .card-header button #guideToggleIcon,
.card-header button[aria-expanded="true"] #guideToggleIcon {
    transform: rotate(180deg);
}

.step-icon-circle {
    transition: transform 0.3s ease;
}

.guide-step:hover .step-icon-circle {
    transform: scale(1.1);
}
</style>

<script>
// Animación del icono del toggle y auto-contraer
document.addEventListener('DOMContentLoaded', function() {
    const collapseElement = document.getElementById('guideCollapse');
    const toggleIcon = document.getElementById('guideToggleIcon');
    const toggleBtn = document.getElementById('guideToggleBtn');
    let inactivityTimer;
    let isUserInteracting = false;
    
    // Función para actualizar el icono y texto del botón
    function updateToggleButton(isExpanded) {
        if (toggleIcon) {
            toggleIcon.className = isExpanded ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
        }
        if (toggleBtn) {
            const textSpan = toggleBtn.querySelector('span');
            if (textSpan) {
                textSpan.textContent = isExpanded ? 'Contraer' : 'Expandir';
            }
            // Actualizar aria-expanded
            toggleBtn.setAttribute('aria-expanded', isExpanded);
        }
    }
    
    // Inicializar el estado del botón (contraído por defecto)
    if (collapseElement) {
        updateToggleButton(collapseElement.classList.contains('show'));
    }
    
    // Función para reiniciar el timer de inactividad
    function resetInactivityTimer() {
        clearTimeout(inactivityTimer);
        if (collapseElement && collapseElement.classList.contains('show')) {
            inactivityTimer = setTimeout(function() {
                if (!isUserInteracting) {
                    const bsCollapse = new bootstrap.Collapse(collapseElement, {
                        toggle: false
                    });
                    bsCollapse.hide();
                    updateToggleButton(false);
                }
            }, 30000); // 30 segundos
        }
    }
    
    if (collapseElement) {
        // Event listeners para expandir/colapsar
        collapseElement.addEventListener('show.bs.collapse', function() {
            updateToggleButton(true);
            resetInactivityTimer();
        });
        
        collapseElement.addEventListener('hide.bs.collapse', function() {
            updateToggleButton(false);
            clearTimeout(inactivityTimer);
        });
        
        // Detectar interacción del usuario
        collapseElement.addEventListener('mouseenter', function() {
            isUserInteracting = true;
            clearTimeout(inactivityTimer);
        });
        
        collapseElement.addEventListener('mouseleave', function() {
            isUserInteracting = false;
            resetInactivityTimer();
        });
        
        collapseElement.addEventListener('click', function() {
            isUserInteracting = true;
            clearTimeout(inactivityTimer);
            resetInactivityTimer();
        });
        
        // Iniciar el timer cuando la página carga
        if (collapseElement.classList.contains('show')) {
            resetInactivityTimer();
        }
    }
    
    // Detectar actividad general en la página
    let pageActivityTimer;
    ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'].forEach(function(event) {
        document.addEventListener(event, function() {
            if (collapseElement && collapseElement.classList.contains('show')) {
                clearTimeout(pageActivityTimer);
                pageActivityTimer = setTimeout(function() {
                    resetInactivityTimer();
                }, 1000);
            }
        });
    });
    
    // Funcionalidad del botón "Mis Primeros Pasos"
    const misPrimerosPasosBtn = document.getElementById('mis-primeros-pasos-btn');
    if (misPrimerosPasosBtn) {
        misPrimerosPasosBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Asegurar que la guía esté expandida
            if (collapseElement && !collapseElement.classList.contains('show')) {
                const bsCollapse = new bootstrap.Collapse(collapseElement, {
                    toggle: false
                });
                bsCollapse.show();
                updateToggleButton(true);
            }
            
            // Esperar un momento para que la guía se expanda, luego hacer scroll
            setTimeout(function() {
                const paso1Element = document.getElementById('paso-1-crear-empresa');
                if (paso1Element) {
                    // Calcular la posición considerando el navbar fijo
                    const navbar = document.querySelector('.navbar');
                    const navbarHeight = navbar ? navbar.offsetHeight : 80;
                    const elementPosition = paso1Element.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - navbarHeight - 20;
                    
                    window.scrollTo({
                        top: offsetPosition,
                        behavior: 'smooth'
                    });
                }
            }, collapseElement && collapseElement.classList.contains('show') ? 0 : 300);
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>


<?php
/**
 * COSTEXPEQ - Crear Nuevo Proyecto
 * Wizard multi-paso para crear proyecto completo
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

require_once '../../config/database.php';

$page_title = "Nuevo Proyecto - COSTEXPEQ";
include '../../includes/header.php';

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Obtener empresas del usuario
$stmt_companies = $db->prepare("
    SELECT id, name 
    FROM costexpeq_companies 
    WHERE user_id = :user_id AND status = 'active'
    ORDER BY name
");
$stmt_companies->bindParam(':user_id', $user_id);
$stmt_companies->execute();
$companies = $stmt_companies->fetchAll();

// Obtener company_id de parámetro si existe
$selected_company_id = $_GET['company_id'] ?? null;

// Obtener project_id de parámetro si existe (para continuar edición)
$editing_project_id = $_GET['project_id'] ?? null;

// Si hay company_id, verificar si tiene proyectos
$existing_projects = [];
if ($selected_company_id) {
    $stmt_existing = $db->prepare("
        SELECT 
            id, name, description, status, created_at,
            (SELECT COUNT(*) FROM costexpeq_products WHERE project_id = cp.id) as total_products,
            (SELECT COUNT(*) FROM costexpeq_fixed_costs WHERE project_id = cp.id) as total_fixed_costs
        FROM costexpeq_projects cp
        WHERE cp.company_id = :company_id
        ORDER BY cp.created_at DESC
    ");
    $stmt_existing->bindParam(':company_id', $selected_company_id);
    $stmt_existing->execute();
    $existing_projects = $stmt_existing->fetchAll();
}
?>

<!-- Overlay de carga global -->
<div id="globalLoadingOverlay" class="global-loading-overlay" style="display: none;">
    <div class="loading-content">
        <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Cargando...</span>
        </div>
        <div class="loading-text">Cargando... ⏱</div>
        <div class="loading-subtext text-muted small mt-2">Por favor espere mientras se procesan los datos</div>
    </div>
</div>

<style>
.global-loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(255, 255, 255, 0.85);
    z-index: 9999;
    display: flex;
    justify-content: center;
    align-items: center;
    backdrop-filter: blur(2px);
}
.global-loading-overlay .loading-content {
    text-align: center;
    padding: 2rem;
    background: white;
    border-radius: 1rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}
.global-loading-overlay .loading-text {
    font-size: 1.25rem;
    font-weight: 600;
    color: #333;
}

/* Botón flotante de guardar cambios */
.floating-save-container {
    position: fixed;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    z-index: 1000;
    display: none; /* Se muestra solo en paso 3 */
}
.floating-save-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 15px 20px;
    background: linear-gradient(135deg, #198754 0%, #157347 100%);
    color: white;
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(25, 135, 84, 0.4);
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 500;
}
.floating-save-btn:hover {
    transform: scale(1.05);
    box-shadow: 0 6px 20px rgba(25, 135, 84, 0.5);
}
.floating-save-btn:active {
    transform: scale(0.98);
}
.floating-save-btn i {
    font-size: 1.5rem;
}
.floating-save-btn .btn-text {
    font-size: 0.85rem;
    white-space: nowrap;
}

/* Indicador de estado de guardado */
.save-status-indicator {
    position: fixed;
    left: 20px;
    top: calc(50% + 80px);
    transform: translateY(-50%);
    z-index: 1000;
    padding: 10px 15px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 500;
    display: none; /* Se muestra solo en paso 3 */
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
}
.save-status-indicator.status-saved {
    background: #d1e7dd;
    color: #0f5132;
    border: 1px solid #badbcc;
}
.save-status-indicator.status-unsaved {
    background: #fff3cd;
    color: #664d03;
    border: 1px solid #ffecb5;
}
.save-status-indicator.status-saving {
    background: #e2e3e5;
    color: #41464b;
    border: 1px solid #d3d6d8;
}
.save-status-indicator.status-error {
    background: #f8d7da;
    color: #842029;
    border: 1px solid #f5c2c7;
}
.save-status-indicator i {
    margin-right: 6px;
}
.save-status-indicator .spinner-border-sm {
    width: 14px;
    height: 14px;
    margin-right: 6px;
}

/* Indicador de último autoguardado */
.auto-save-indicator {
    position: fixed;
    left: 20px;
    top: calc(50% + 130px);
    transform: translateY(-50%);
    z-index: 1000;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 500;
    background: #f8f9fa;
    color: #6c757d;
    border: 1px solid #e9ecef;
    display: none;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}
.auto-save-indicator i {
    margin-right: 6px;
}

/* Responsive: ocultar en pantallas pequeñas */
@media (max-width: 991px) {
    .floating-save-container,
    .save-status-indicator,
    .auto-save-indicator {
        left: 10px;
    }
    .floating-save-btn {
        padding: 12px 15px;
    }
    .floating-save-btn i {
        font-size: 1.2rem;
    }
    .floating-save-btn .btn-text {
        font-size: 0.75rem;
    }
}
@media (max-width: 767px) {
    .floating-save-container {
        left: auto;
        right: 15px;
        top: auto;
        bottom: 80px;
        transform: none;
    }
    .save-status-indicator {
        left: auto;
        right: 15px;
        top: auto;
        bottom: 20px;
        transform: none;
    }
    .auto-save-indicator {
        left: auto;
        right: 15px;
        top: auto;
        bottom: 50px;
        transform: none;
    }
}
</style>

<!-- Botón flotante de guardar cambios -->
<div id="floatingSaveContainer" class="floating-save-container">
    <button type="button" class="floating-save-btn" onclick="manualSaveProducts()" title="Guardar cambios">
        <i class="fas fa-save"></i>
        <span class="btn-text">Guardar Cambios</span>
    </button>
</div>

<!-- Indicador de estado de guardado -->
<div id="saveStatusIndicator" class="save-status-indicator status-saved">
    <i class="fas fa-check-circle"></i>
    <span id="saveStatusText">Guardado</span>
</div>

<!-- Indicador de último autoguardado -->
<div id="autoSaveIndicator" class="auto-save-indicator">
    <i class="fas fa-clock"></i>
    <span id="autoSaveText">Autoguardado en: 00:01:00.0 ⏱</span>
</div>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <?php if ($selected_company_id && count($existing_projects) > 0): ?>
                <!-- Mostrar proyectos existentes si los hay -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 pb-0">
                        <div class="d-flex align-items-center">
                            <a href="dashboard.php" class="btn btn-sm btn-outline-secondary me-3">
                                <i class="fas fa-arrow-left"></i>
                            </a>
                            <div>
                                <h4 class="mb-0">Proyectos Existentes</h4>
                                <small class="text-muted">Selecciona un proyecto para continuar o crea uno nuevo</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nombre del Proyecto</th>
                                        <th>Descripción</th>
                                        <th>Productos</th>
                                        <th>Costos Fijos</th>
                                        <th>Estado</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($existing_projects as $proj): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($proj['name']); ?></strong></td>
                                            <td><small class="text-muted"><?php echo htmlspecialchars(substr($proj['description'] ?? 'Sin descripción', 0, 40)); ?></small></td>
                                            <td><span class="badge bg-primary"><?php echo $proj['total_products']; ?></span></td>
                                            <td><span class="badge bg-secondary"><?php echo $proj['total_fixed_costs']; ?></span></td>
                                            <td>
                                                <?php
                                                $status_badges = ['borrador' => 'secondary', 'en_proceso' => 'success', 'completado' => 'info', 'archivado' => 'dark'];
                                                $badge_class = $status_badges[$proj['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $badge_class; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $proj['status'])); ?>
                                                </span>
                                            </td>
                                            <td><small class="text-muted"><?php echo date('d/m/Y', strtotime($proj['created_at'])); ?></small></td>
                                            <td>
                                                <button class="btn btn-sm btn-success" onclick="editProject(<?php echo $proj['id']; ?>)">
                                                    <i class="fas fa-edit"></i> Continuar
                                                </button>
                                                <a href="project_detail.php?id=<?php echo $proj['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> Ver
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <hr class="my-4">
                        <div class="text-center">
                            <button type="button" class="btn btn-success" id="create-new-project-btn" onclick="document.getElementById('wizard-section').scrollIntoView({behavior: 'smooth'});">
                                <i class="fas fa-plus me-2"></i>
                                Crear Nuevo Proyecto
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Wizard para crear nuevo proyecto -->
            <div class="card border-0 shadow-sm" id="wizard-section">
                <div class="card-header bg-white border-0 pb-0">
                    <div class="d-flex align-items-center">
                        <a href="index.php" class="btn btn-sm btn-outline-secondary me-3">
                            <i class="fas fa-arrow-left"></i>
                        </a>
                        <div>
                            <h4 class="mb-0" id="projectTitle">Nuevo Proyecto - COSTEXPEQ</h4>
                            <small class="text-muted" id="projectSubtitle">Wizard paso a paso para crear un análisis completo</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($_SESSION['company_created']) && $_SESSION['company_created']): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>¡Empresa creada exitosamente!</strong> La empresa "<?php echo htmlspecialchars($_SESSION['company_name'] ?? ''); ?>" ha sido registrada correctamente. Ahora puedes crear un proyecto para esta empresa.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php 
                        // Limpiar la variable de sesión después de mostrarla
                        unset($_SESSION['company_created']);
                        unset($_SESSION['company_name']);
                        ?>
                    <?php endif; ?>
                    <!-- Wizard Steps -->
                    <div class="wizard-steps mb-4">
                        <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-xl-5">
                            <div class="col text-center">
                                <div class="step active" data-step="1" onclick="if(currentProjectId || currentStep >= 1) goToStep(1)">
                                    <div class="step-number">1</div>
                                    <div class="step-label">Empresa</div>
                                </div>
                            </div>
                            <div class="col text-center">
                                <div class="step" data-step="2" onclick="navigateToStep(2)">
                                    <div class="step-number">2</div>
                                    <div class="step-label">Insumos</div>
                                </div>
                            </div>
                            <div class="col text-center">
                                <div class="step" data-step="3" onclick="navigateToStep(3)">
                                    <div class="step-number">3</div>
                                    <div class="step-label">Productos</div>
                                </div>
                            </div>
                            <div class="col text-center">
                                <div class="step" data-step="4" onclick="navigateToStep(4)">
                                    <div class="step-number">4</div>
                                    <div class="step-label">Costos Fijos</div>
                                </div>
                            </div>
                            <div class="col text-center">
                                <div class="step" data-step="5" onclick="navigateToStep(5)">
                                    <div class="step-number">5</div>
                                    <div class="step-label">Resultados</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 1: Seleccionar/Crear Empresa y Configurar Proyecto -->
                    <div id="step-1" class="wizard-content">
                        <h5 class="mb-4">Paso 1: Seleccionar Empresa y Configurar Proyecto</h5>
                        
                        <?php if (count($companies) > 0): ?>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Seleccionar Empresa Existente <span class="text-danger">*</span></label>
                                <select class="form-select form-select-lg" id="company_select" required>
                                    <option value="">-- Seleccione una empresa --</option>
                                    <?php foreach ($companies as $company): ?>
                                        <option value="<?php echo $company['id']; ?>" 
                                                <?php echo ($selected_company_id == $company['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($company['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No tienes empresas registradas. Por favor <a href="create_company.php" class="alert-link">crea una empresa</a> primero.
                            </div>
                        <?php endif; ?>
                        
                        <hr class="my-4">
                        
                        <h6 class="mb-3">Información del Proyecto</h6>
                        
                        <div class="mb-3">
                            <label for="project_name" class="form-label">Nombre del Proyecto <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="project_name" placeholder="Ej: Análisis de Costos Q1 2024" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="project_description" class="form-label">Descripción</label>
                            <textarea class="form-control" id="project_description" rows="2" placeholder="Descripción del proyecto..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="period_type" class="form-label">Tipo de Periodo <span class="text-danger">*</span></label>
                                <select class="form-select" id="period_type" required>
                                    <option value="mensual">Mensual</option>
                                    <option value="anual">Anual</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="period_value" class="form-label">Cantidad de Periodos <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="period_value" value="12" min="1" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="start_date" class="form-label">Fecha de Inicio <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="button" class="btn btn-primary" onclick="saveStep1()" id="btn-next-1" disabled>
                                Continuar <i class="fas fa-arrow-right ms-2"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Insumos (se cargará dinámicamente) -->
                    <div id="step-2" class="wizard-content" style="display: none;"></div>

                    <!-- Step 3: Productos -->
                    <div id="step-3" class="wizard-content" style="display: none;"></div>

                    <!-- Step 4: Costos Fijos -->
                    <div id="step-4" class="wizard-content" style="display: none;"></div>

                    <!-- Step 5: Resultados del PEQ -->
                    <div id="step-5" class="wizard-content" style="display: none;">
                        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
                            <div>
                                <h5 class="mb-1">Paso 5: Resultados del PEQ</h5>
                                <p class="text-muted mb-0">Visualiza el punto de equilibrio ponderado y la contribución de cada producto.</p>
                </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-outline-secondary" onclick="prevStep(4)">
                                    <i class="fas fa-arrow-left me-2"></i> Regresar a Costos
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-export-project" id="btn-export-summary" onclick="exportProjectReport('summary')" disabled>
                                    <i class="fas fa-file-export me-2"></i> Reporte Resumen
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-export-project" id="btn-export-detail" onclick="exportProjectReport('detail')" disabled>
                                    <i class="fas fa-file-export me-2"></i> Reporte Detallado
                                </button>
                                <button type="button" class="btn btn-success" id="btn-finalize-results" onclick="finishProject()" disabled>
                                    <i class="fas fa-check me-2"></i> Finalizar Proyecto
                                </button>
            </div>
        </div>

                        <div id="resultsLoading" class="text-center py-5">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="text-muted mt-3 mb-0">Calculando resultados del proyecto...</p>
                        </div>

                        <div id="resultsEmpty" class="alert alert-info d-none"></div>

                        <div id="resultsContent" style="display: none;">
                            <div class="row g-3 mb-4" id="resultsSummaryCards">
                                <div class="col-12 col-md-6 col-xl-3">
                                    <div class="results-card h-100">
                                        <span class="label">Costos Fijos Mensuales</span>
                                        <h3 class="value" id="cardFixedCosts">$0.00</h3>
                                        <small class="text-muted">Sumatoria ajustada de todos los costos fijos</small>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-xl-3">
                                    <div class="results-card h-100">
                                        <span class="label">CMG Ponderado Total</span>
                                        <h3 class="value" id="cardWeightedCMG">$0.00</h3>
                                        <small class="text-muted">Margen de contribución combinado de los productos</small>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-xl-3">
                                    <div class="results-card h-100">
                                        <span class="label">PEQ Unidades</span>
                                        <h3 class="value" id="cardPeqUnits">0</h3>
                                        <small class="text-muted">Unidades totales necesarias para cubrir los costos fijos</small>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-xl-3">
                                    <div class="results-card h-100">
                                        <span class="label">PEQ Dinero</span>
                                        <h3 class="value" id="cardPeqRevenue">$0.00</h3>
                                        <small class="text-muted">Ingresos estimados al punto de equilibrio</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white border-0">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <h6 class="mb-0">
                                            <i class="fas fa-layer-group me-2 text-primary"></i>
                                            Detalle por producto
                                        </h6>
                                        <span class="badge bg-primary-subtle text-primary" id="resultsLastUpdated">Actualizado al instante</span>
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Producto</th>
                                                    <th class="text-end">Precio</th>
                                                    <th class="text-end">Costo Variable</th>
                                                    <th class="text-end">Ponderación</th>
                                                    <th class="text-end">CMG Unitaria</th>
                                                    <th class="text-end">CMG Ponderada</th>
                                                </tr>
                                            </thead>
                                            <tbody id="resultsProductsTable">
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-4">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        Completa los pasos anteriores para visualizar la información.
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-4 mb-4">
                                <div class="col-xl-6">
                                    <div class="card shadow-sm">
                                        <div class="card-header bg-white border-0">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <h6 class="mb-0">
                                                    <i class="fas fa-chart-bar me-2 text-primary"></i>
                                                    CMG ponderado por producto
                                                </h6>
                                                <span class="badge bg-light text-dark" id="cmgAverageBadge">Promedio: $0.00</span>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <canvas id="cmgBarChart" height="260"></canvas>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-xl-6">
                                    <div class="card shadow-sm">
                                        <div class="card-header bg-white border-0">
                                            <h6 class="mb-0">
                                                <i class="fas fa-chart-pie me-2 text-primary"></i>
                                                Distribución de ventas al PEQ
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <canvas id="revenuePieChart" height="260"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-4 mb-4">
                                <div class="col-xl-6">
                                    <div class="card shadow-sm">
                                        <div class="card-header bg-white border-0">
                                            <h6 class="mb-0">
                                                <i class="fas fa-chart-line me-2 text-success"></i>
                                                Cantidad vendida al PEQ
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <canvas id="quantityBarChart" height="260"></canvas>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-xl-6 d-flex flex-column gap-4">
                                    <div class="card shadow-sm results-highlight mb-0">
                                        <div class="card-body" id="resultsInsights">
                                            <h6 class="text-uppercase text-muted mb-2">Insights rápidos</h6>
                                            <p class="mb-1">Aún no hay datos para mostrar. Completa los pasos anteriores para generar los resultados.</p>
                                        </div>
                                    </div>
                                    <div class="card shadow-sm results-highlight mb-0">
                                        <div class="card-body" id="resultsInsightsSecondary">
                                            <h6 class="text-uppercase text-muted mb-2">Insights adicionales</h6>
                                            <p class="mb-1">Aún no hay datos para mostrar.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        <div class="card shadow-sm mt-4">
                            <div class="card-header bg-white border-0">
                                <h6 class="mb-0">
                                    <i class="fas fa-check-double me-2 text-primary"></i>
                                    Comprobación
                                </h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead class="table-primary text-uppercase">
                                            <tr>
                                                <th>Producto</th>
                                                <th class="text-end">Cantidad Vendida</th>
                                                <th class="text-end">Precio</th>
                                                <th class="text-end">Venta Total</th>
                                                <th class="text-end">CMG Total Obtenida</th>
                                            </tr>
                                        </thead>
                                        <tbody id="resultsVerificationTable">
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">
                                                    Completa los pasos anteriores para generar la comprobación.
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot class="table-light fw-semibold">
                                            <tr>
                            <td colspan="3" class="text-end">Totales</td>
                            <td class="text-end" id="verificationSaleTotal">$0.00</td>
                            <td class="text-end" id="verificationCmgTotal">$0.00</td>
                        </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="card shadow-sm mt-4">
                            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">
                                    <i class="fas fa-equals me-2 text-primary"></i>
                                    Indicadores PEQ Totales
                                </h6>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#calculationsModal">
                                    <i class="fas fa-question-circle me-1"></i>
                                    ¿Cómo se calcula?
                                </button>
                            </div>
                            <div class="card-body p-0">
                                <table class="table mb-0">
                                    <tbody>
                                        <tr>
                                            <th>PEQ Unidades</th>
                                            <td class="text-end fw-semibold" id="totalPeqUnitsValue">0</td>
                                        </tr>
                                        <tr>
                                            <th>PEQ Dinero</th>
                                            <td class="text-end fw-semibold" id="totalPeqRevenueValue">$0.00</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#calculationsModal">
                                <i class="fas fa-info-circle me-2"></i>
                                Explicación de indicadores y fórmulas
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.wizard-steps {
    padding: 20px 0;
}

.step {
    position: relative;
    padding: 10px;
    cursor: pointer;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.step:hover:not(.active):not(.completed) {
    background-color: rgba(0, 0, 0, 0.02);
}

.step-number {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: #e9ecef;
    color: #6c757d;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin: 0 auto 10px;
    transition: all 0.3s ease;
}

.step.active .step-number {
    background: var(--primary-color);
    color: white;
    box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
}

.step.completed .step-number {
    background: var(--success-color);
    color: white;
}

.step-label {
    font-size: 0.875rem;
    color: #6c757d;
    font-weight: 500;
}

.step.active .step-label {
    color: var(--primary-color);
    font-weight: 600;
}

.wizard-content {
    min-height: 400px;
    padding: 20px 0;
}

#step-5 .results-card {
    background: #fff;
    border-radius: 18px;
    padding: 20px;
    border: 1px solid rgba(15, 23, 42, 0.08);
    box-shadow: 0 20px 45px -20px rgba(15, 23, 42, 0.3);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

#step-5 .results-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 30px 60px -30px rgba(15, 23, 42, 0.45);
}

#step-5 .results-card .label {
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #6c757d;
}

#step-5 .results-card .value {
    font-weight: 700;
    font-size: clamp(1.35rem, 2.1vw, 1.9rem);
    margin: 8px 0;
    color: #111827;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

#step-5 .results-card small {
    font-size: 0.85rem;
}

#step-5 .results-highlight {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.12), rgba(16, 185, 129, 0.12));
    border: none;
}

#step-5 canvas {
    width: 100% !important;
}

#step-5 .sparkline-card {
    background: rgba(59, 130, 246, 0.08);
    border-radius: 16px;
    border: 1px solid rgba(59, 130, 246, 0.15);
    min-height: 180px;
}

#step-5 .sparkline-card canvas {
    width: 100% !important;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<!-- Modal de explicación de cálculos -->
<div class="modal fade" id="calculationsModal" tabindex="-1" aria-labelledby="calculationsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="calculationsModalLabel">¿Cómo se calculan los indicadores?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="list-group">
                    <div class="list-group-item">
                        <h6 class="fw-bold mb-1"><i class="fas fa-chart-line me-2 text-primary"></i>CMG unitario</h6>
                        <p class="mb-0">Precio de venta del producto menos su costo variable unitario.</p>
                    </div>
                    <div class="list-group-item">
                        <h6 class="fw-bold mb-1"><i class="fas fa-percent me-2 text-primary"></i>Ponderación</h6>
                        <p class="mb-0">Participación en ventas del producto (porcentaje capturado en el paso de productos).</p>
                    </div>
                    <div class="list-group-item">
                        <h6 class="fw-bold mb-1"><i class="fas fa-layer-group me-2 text-primary"></i>CMG ponderado</h6>
                        <p class="mb-0">CMG unitario multiplicado por la ponderación del producto.</p>
                    </div>
                    <div class="list-group-item">
                        <h6 class="fw-bold mb-1"><i class="fas fa-balance-scale me-2 text-primary"></i>PEQ unidades</h6>
                        <p class="mb-0">Suma de costos fijos mensuales dividida entre el CMG ponderado total.</p>
                    </div>
                    <div class="list-group-item">
                        <h6 class="fw-bold mb-1"><i class="fas fa-dollar-sign me-2 text-primary"></i>PEQ dinero</h6>
                        <p class="mb-0">PEQ unidades multiplicado por la ponderación y el precio de cada producto; sumado da el total del proyecto.</p>
                    </div>
                    <div class="list-group-item">
                        <h6 class="fw-bold mb-1"><i class="fas fa-check-double me-2 text-primary"></i>Comprobación</h6>
                        <p class="mb-0">Cantidad vendida = PEQ unidades × ponderación. Venta total = cantidad × precio. CMG total obtenida = cantidad × CMG unitario.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentStep = 1;
let selectedCompanyId = null;
let currentProjectId = null;
let ingredientsList = [];
let unitsDataCache = null;
let unitsDataPromise = null;
let productsList = [];
let peqCharts = { cmg: null, revenue: null, quantity: null };
let lastResultsData = null;
let isLoadingResults = false;
let fixedCostsData = [];
let fixedCostCounter = 0;
let resultsAvailable = false;
let skipResultsSync = false;
let quantityChart = null;

// =====================================================
// SISTEMA DE AUTOGUARDADO Y GUARDADO DE BORRADORES
// =====================================================
let hasUnsavedChanges = false;
let autoSaveInterval = null;
let lastSavedData = null;
let lastAutoSaveTime = null;
let suppressUnsavedChanges = false;
let isInitializingProducts = false;
let countdownInterval = null;
let countdownRemainingMs = 60000;
const COUNTDOWN_MS = 60000;
const AUTO_SAVE_DELAY = 60000; // 60 segundos

// Función para mostrar/ocultar el botón flotante según el paso actual
function toggleFloatingSaveButton(show) {
    const container = document.getElementById('floatingSaveContainer');
    const indicator = document.getElementById('saveStatusIndicator');
    const autoIndicator = document.getElementById('autoSaveIndicator');
    if (container) {
        container.style.display = show ? 'block' : 'none';
    }
    if (indicator) {
        indicator.style.display = show ? 'block' : 'none';
    }
    if (autoIndicator) {
        autoIndicator.style.display = show ? 'block' : 'none';
    }
    if (show) {
        updateAutoSaveCountdownStatic();
    }
}

// Función para actualizar el indicador de estado de guardado
function updateSaveStatus(status, message = null) {
    const indicator = document.getElementById('saveStatusIndicator');
    const textSpan = document.getElementById('saveStatusText');
    if (!indicator || !textSpan) return;
    
    // Remover todas las clases de estado
    indicator.classList.remove('status-saved', 'status-unsaved', 'status-saving', 'status-error');
    
    switch(status) {
        case 'saved':
            indicator.classList.add('status-saved');
            indicator.innerHTML = '<i class="fas fa-check-circle"></i><span id="saveStatusText">' + (message || 'Guardado') + '</span>';
            break;
        case 'unsaved':
            indicator.classList.add('status-unsaved');
            indicator.innerHTML = '<i class="fas fa-exclamation-circle"></i><span id="saveStatusText">' + (message || 'Cambios sin guardar') + '</span>';
            break;
        case 'saving':
            indicator.classList.add('status-saving');
            indicator.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"></div><span id="saveStatusText">' + (message || 'Guardando...') + '</span>';
            break;
        case 'error':
            indicator.classList.add('status-error');
            indicator.innerHTML = '<i class="fas fa-times-circle"></i><span id="saveStatusText">' + (message || 'Error al guardar') + '</span>';
            break;
    }
}

// Función para marcar que hay cambios sin guardar
function markUnsavedChanges() {
    if (suppressUnsavedChanges) {
        return;
    }
    // Siempre marcar como cambios sin guardar y actualizar indicador
    hasUnsavedChanges = true;
    updateSaveStatus('unsaved', 'Cambios sin guardar');
    startAutoSaveCountdown();
}

// Función para formatear hora HH:MM
function formatTime(date) {
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${hours}:${minutes}`;
}

// Función para formatear cuenta regresiva 00:00:SS.t
function formatCountdown(ms) {
    const totalSeconds = Math.max(0, ms) / 1000;
    const seconds = Math.floor(totalSeconds);
    const tenths = Math.floor((totalSeconds - seconds) * 10);
    const ss = String(seconds).padStart(2, '0');
    return `00:00:${ss}.${tenths}`;
}

// Función para actualizar el indicador de cuenta regresiva
function updateAutoSaveCountdown() {
    const autoSaveText = document.getElementById('autoSaveText');
    if (!autoSaveText) return;
    autoSaveText.textContent = `Autoguardado en: ${formatCountdown(countdownRemainingMs)} ⏱`;
}

// Mostrar el reloj en estado estático cuando no hay cambios
function updateAutoSaveCountdownStatic() {
    const autoSaveText = document.getElementById('autoSaveText');
    if (!autoSaveText) return;
    autoSaveText.textContent = 'Autoguardado en: 00:01:00.0 ⏱';
}

// Iniciar cuenta regresiva cuando hay cambios
function startAutoSaveCountdown() {
    if (!hasUnsavedChanges) {
        return;
    }
    if (countdownInterval) {
        return;
    }
    stopAutoSaveCountdown();
    countdownRemainingMs = COUNTDOWN_MS;
    updateAutoSaveCountdown();
    countdownInterval = setInterval(() => {
        countdownRemainingMs -= 100;
        if (countdownRemainingMs <= 0) {
            countdownRemainingMs = 0;
            updateAutoSaveCountdown();
            clearInterval(countdownInterval);
            countdownInterval = null;
            return;
        }
        updateAutoSaveCountdown();
    }, 100);
}

// Detener cuenta regresiva y dejar reloj estático
function stopAutoSaveCountdown() {
    if (countdownInterval) {
        clearInterval(countdownInterval);
        countdownInterval = null;
    }
    updateAutoSaveCountdownStatic();
}

// Función para obtener el hash de los datos actuales (para detectar cambios)
function getCurrentProductsHash() {
    const products = document.querySelectorAll('[id^="product_"]');
    let dataString = '';
    
    products.forEach(productCard => {
        const name = productCard.querySelector('.product-name')?.value || '';
        const price = productCard.querySelector('.product-price')?.value || '';
        const description = productCard.querySelector('.product-description')?.value || '';
        const mix = productCard.querySelector('.product-mix')?.value || '';
        
        dataString += `${name}|${price}|${description}|${mix}|`;
        
        // Incluir ingredientes
        const ingredients = productCard.querySelectorAll('.ingredient-item');
        ingredients.forEach(ing => {
            const select = ing.querySelector('.ingredient-select')?.value || '';
            const qty = ing.querySelector('.ingredient-quantity')?.value || '';
            const unit = ing.querySelector('.ingredient-unit')?.value || '';
            const accepted = ing.getAttribute('data-accepted') || 'false';
            dataString += `${select}-${qty}-${unit}-${accepted},`;
        });
        dataString += '||';
    });
    
    return dataString;
}

// Función para guardar borrador (validaciones mínimas)
async function saveProductsDraft(showAlert = false, isAutoSave = false) {
    // Validar que existe un proyecto
    if (!currentProjectId) {
        if (showAlert) {
            alert('Primero debes crear el proyecto (completar el paso 1)');
        }
        return false;
    }
    
    const products = document.querySelectorAll('[id^="product_"]');
    
    // Validar que hay al menos un producto
    if (products.length === 0) {
        if (showAlert) {
            alert('No hay productos para guardar');
        }
        return false;
    }
    
    // Verificar si hay al menos un producto con nombre
    let hasValidProduct = false;
    products.forEach(productCard => {
        const name = productCard.querySelector('.product-name')?.value?.trim();
        if (name) {
            hasValidProduct = true;
        }
    });
    
    if (!hasValidProduct) {
        if (showAlert) {
            alert('Debes agregar al menos un producto con nombre');
        }
        return false;
    }
    
    updateSaveStatus('saving');
    
    try {
        const productsToSave = [];
        
        products.forEach(productCard => {
            const productIndex = productCard.id.replace('product_', '');
            const productData = productsData.find(p => p.id === `product_${productIndex}`);
            
            const name = productCard.querySelector('.product-name')?.value?.trim() || '';
            const price = parseFloat(productCard.querySelector('.product-price')?.value) || 0;
            const description = productCard.querySelector('.product-description')?.value?.trim() || '';
            const mix = parseFloat(productCard.querySelector('.product-mix')?.value) || 0;
            
            // Solo guardar productos que tengan al menos nombre
            if (!name) return;
            
            // Recopilar ingredientes (solo los aceptados)
            const ingredients = [];
            const ingredientItems = productCard.querySelectorAll('.ingredient-item');
            
            ingredientItems.forEach(item => {
                const isAccepted = item.getAttribute('data-accepted') === 'true';
                if (!isAccepted) return;
                
                const select = item.querySelector('.ingredient-select');
                const quantity = parseFloat(item.querySelector('.ingredient-quantity')?.value) || 0;
                const unitSelect = item.querySelector('.ingredient-unit');
                
                if (select?.value && quantity > 0 && unitSelect?.value) {
                    ingredients.push({
                        ingredient_id: parseInt(select.value),
                        quantity: quantity,
                        unit_id: parseInt(unitSelect.value)
                    });
                }
            });
            
            const dbProductId = productData?.db_id || null;
            
            productsToSave.push({
                client_id: productData?.id || `product_${productIndex}`,
                id: dbProductId,
                name: name,
                description: description,
                sale_price: price,
                expected_sales_mix_percentage: mix,
                ingredients: ingredients
            });
        });
        
        if (productsToSave.length === 0) {
            updateSaveStatus('saved', 'Sin cambios');
            return true;
        }
        
        // Guardar productos uno por uno
        let savedCount = 0;
        let hasError = false;
        
        for (const product of productsToSave) {
            const method = product.id ? 'PUT' : 'POST';
            const { client_id, ...productPayload } = product;
            
            try {
                const response = await fetch('api/products.php', {
                    method: method,
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        project_id: currentProjectId,
                        ...productPayload
                    })
                });
                
                const data = await response.json();
                
                if (data && data.id) {
                    // Actualizar db_id en productsData
                    const productEntry = productsData.find(p => p.id === client_id);
                    if (productEntry) {
                        productEntry.db_id = data.id;
                    }
                }
                savedCount++;
            } catch (error) {
                console.error('Error guardando producto:', error);
                hasError = true;
            }
        }
        
        // Actualizar estado del proyecto a 'en_proceso'
        try {
            await fetch('api/projects.php', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    id: currentProjectId,
                    status: 'en_proceso'
                })
            });
        } catch (error) {
            console.error('Error actualizando estado del proyecto:', error);
        }
        
        if (hasError) {
            updateSaveStatus('error', 'Error parcial');
            return false;
        }
        
        hasUnsavedChanges = false;
        lastSavedData = getCurrentProductsHash();
        
        if (showAlert) {
            // Mostrar mensaje de éxito temporalmente
            updateSaveStatus('saved', '✓ Guardado');
            // Después de 2 segundos, mostrar solo "Guardado"
            setTimeout(() => {
                if (!hasUnsavedChanges) {
                    updateSaveStatus('saved', 'Guardado');
                }
            }, 2000);
        } else {
            updateSaveStatus('saved', 'Guardado');
        }
        
        // Actualizar indicador de autoguardado si aplica
        if (isAutoSave) {
            lastAutoSaveTime = new Date();
            stopAutoSaveCountdown();
        } else {
            stopAutoSaveCountdown();
        }
        
        return true;
        
    } catch (error) {
        console.error('Error en saveProductsDraft:', error);
        updateSaveStatus('error', 'Error al guardar');
        return false;
    }
}

// Función para guardar manualmente (botón flotante)
async function manualSaveProducts() {
    await saveProductsDraft(true, false);
}

// Función para iniciar el autoguardado
function startAutoSave() {
    if (autoSaveInterval) {
        clearInterval(autoSaveInterval);
    }
    
    autoSaveInterval = setInterval(async () => {
        // Solo autoguardar si hay cambios y estamos en el paso 3
        if (hasUnsavedChanges && currentStep === 3 && currentProjectId) {
            const currentHash = getCurrentProductsHash();
            if (currentHash !== lastSavedData) {
                console.log('Autoguardado: Detectados cambios, guardando...');
                await saveProductsDraft(false, true);
            }
        }
    }, AUTO_SAVE_DELAY);
}

// Función para detener el autoguardado
function stopAutoSave() {
    if (autoSaveInterval) {
        clearInterval(autoSaveInterval);
        autoSaveInterval = null;
    }
}

// Función para manejar la confirmación al salir (deshabilitada: usamos modal interno)
function setupBeforeUnloadHandler() {
    return;
}

// Interceptar salidas desde el paso 3 para usar el modal interno
function setupExitInterceptors() {
    document.addEventListener('click', function(e) {
        if (currentStep !== 3 || !hasUnsavedChanges) {
            return;
        }
        const link = e.target.closest('a[href]');
        const dataLink = e.target.closest('[data-href]');
        let href = null;
        if (link) {
            href = link.getAttribute('href');
        } else if (dataLink) {
            href = dataLink.getAttribute('data-href');
        }
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) {
            return;
        }
        e.preventDefault();
        confirmExit((shouldLeave) => {
            if (shouldLeave) {
                window.location.href = href;
            }
        });
    }, true);
}

// Función para mostrar diálogo de confirmación personalizado al salir
function confirmExit(callback) {
    if (!hasUnsavedChanges) {
        callback(true);
        return;
    }
    
    // Crear modal de confirmación
    const modalHtml = `
        <div class="modal fade" id="exitConfirmModal" tabindex="-1" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Cambios sin guardar
                        </h5>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">Tienes cambios sin guardar. Si sales ahora, <strong>se perderán los cambios</strong>.</p>
                        <p class="mb-0 text-muted small">¿Qué deseas hacer?</p>
                    </div>
                    <div class="modal-footer d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-secondary" data-action="cancel">
                            <i class="fas fa-times me-1"></i>Cancelar
                        </button>
                        <div>
                            <button type="button" class="btn btn-danger me-2" data-action="discard">
                                <i class="fas fa-trash me-1"></i>Salir sin guardar
                            </button>
                            <button type="button" class="btn btn-success" data-action="save">
                                <i class="fas fa-save me-1"></i>Guardar y salir
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remover modal existente si hay
    const existingModal = document.getElementById('exitConfirmModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    const modal = new bootstrap.Modal(document.getElementById('exitConfirmModal'));
    
    document.getElementById('exitConfirmModal').addEventListener('click', async function(e) {
        const action = e.target.closest('button')?.dataset?.action;
        if (!action) return;
        
        modal.hide();
        
        if (action === 'cancel') {
            callback(false);
        } else if (action === 'discard') {
            hasUnsavedChanges = false;
            callback(true);
        } else if (action === 'save') {
            const saved = await saveProductsDraft(false);
            if (saved) {
                callback(true);
            } else {
                alert('Error al guardar. Por favor intenta de nuevo.');
                callback(false);
            }
        }
    });
    
    document.getElementById('exitConfirmModal').addEventListener('hidden.bs.modal', function() {
        this.remove();
    });
    
    modal.show();
}

// Función para navegar entre pasos con validaciones
function navigateToStep(targetStep) {
    // Verificar si se puede navegar a ese paso
    const canNavigate = currentProjectId || targetStep <= currentStep;
    
    if (!canNavigate) {
        return; // No se puede navegar a pasos futuros sin proyecto
    }
    
    // Caso especial: ir al paso 5 (resultados)
    if (targetStep === 5) {
        // Si estamos en paso 3 con cambios sin guardar
        if (currentStep === 3 && hasUnsavedChanges) {
            confirmExit((shouldProceed) => {
                if (shouldProceed) {
                    handleResultsStepNavigation();
                }
            });
        } else {
            handleResultsStepNavigation();
        }
        return;
    }
    
    // Si estamos en el paso 3
    if (currentStep === 3) {
        // Si vamos al paso 4, verificar 100%
        if (targetStep === 4) {
            const total = calculateTotalMixPercentage();
            if (total !== 100) {
                alert('La suma de porcentajes de participación debe ser 100% para continuar al paso 4.\n\nActualmente tienes: ' + total.toFixed(2) + '%');
                return;
            }
            // Verificar insumos aceptados
            if (!validateProductsForContinue()) {
                alert('Debes aceptar todos los insumos de los productos antes de continuar al paso 4.');
                return;
            }
        }
        
        // Si hay cambios sin guardar, preguntar
        if (hasUnsavedChanges) {
            confirmExit((shouldProceed) => {
                if (shouldProceed) {
                    goToStep(targetStep);
                }
            });
            return;
        }
    }
    
    // Navegar al paso
    goToStep(targetStep);
}

// Agregar listeners para detectar cambios en productos
function setupProductChangeListeners(productIndex) {
    const productCard = document.getElementById(`product_${productIndex}`);
    if (!productCard) return;
    
    // Listeners para campos del producto
    const fields = productCard.querySelectorAll('.product-name, .product-price, .product-description, .product-mix');
    fields.forEach(field => {
        field.addEventListener('input', markUnsavedChanges);
        field.addEventListener('change', markUnsavedChanges);
    });
}

// Función para agregar listener a ingredientes
function setupIngredientChangeListeners(ingredientElement) {
    if (!ingredientElement) return;
    
    const fields = ingredientElement.querySelectorAll('.ingredient-select, .ingredient-quantity, .ingredient-unit');
    fields.forEach(field => {
        field.addEventListener('change', markUnsavedChanges);
        field.addEventListener('input', markUnsavedChanges);
    });
}

<?php if ($selected_company_id): ?>
selectedCompanyId = <?php echo $selected_company_id; ?>;
document.addEventListener('DOMContentLoaded', function() {
    // Solo establecer el valor si no hay un proyecto cargado (para evitar sobrescribir datos del proyecto)
    if (!currentProjectId) {
    const companySelect = document.getElementById('company_select');
    if (companySelect) {
        companySelect.value = selectedCompanyId;
        enableNextButton(1);
        }
    }
});
<?php endif; ?>

// Variable global para el intervalo de verificación del paso 1
let step1CheckInterval = null;

function getUnitsData() {
    if (unitsDataCache) {
        return Promise.resolve(unitsDataCache);
    }
    if (unitsDataPromise) {
        return unitsDataPromise;
    }
    unitsDataPromise = fetch('api/units.php')
        .then(response => response.json())
        .then(data => {
            unitsDataCache = data;
            return data;
        })
        .catch(error => {
            unitsDataPromise = null;
            throw error;
        });
    return unitsDataPromise;
}

function setProductLoading(productIndex, isLoading) {
    const productCard = document.getElementById(`product_${productIndex}`);
    if (!productCard) return;
    
    productCard.dataset.loading = isLoading ? 'true' : 'false';
    // Ya no mostramos "Cargando..." en el cuadro azul, usamos el overlay global
}

function setGlobalLoading(isLoading) {
    const overlay = document.getElementById('globalLoadingOverlay');
    
    if (isLoading) {
        if (overlay) {
            overlay.style.display = 'flex';
        }
    } else {
        if (overlay) {
            overlay.style.display = 'none';
        }
        // Actualizar todos los productos después de ocultar el loading
        const productCards = document.querySelectorAll('[id^="product_"]');
        productCards.forEach(card => {
            const index = card.id.replace('product_', '');
            updateTotalProductCost(index);
        });
        updateProductsSummary();
        
        // Finalizar inicialización sin marcar cambios
        if (isInitializingProducts) {
            hasUnsavedChanges = false;
            lastSavedData = getCurrentProductsHash();
            updateSaveStatus('saved', 'Guardado');
            updateAutoSaveCountdownStatic();
            suppressUnsavedChanges = false;
            isInitializingProducts = false;
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Configurar confirmación al salir de la página
    setupBeforeUnloadHandler();
    setupExitInterceptors();
    
    const companySelect = document.getElementById('company_select');
    const projectNameInput = document.getElementById('project_name');
    
    if (companySelect) {
        companySelect.addEventListener('change', function() {
            selectedCompanyId = this.value;
            enableNextButton(1);
        });
    }
    
    if (projectNameInput) {
        projectNameInput.addEventListener('input', function() {
            enableNextButton(1);
        });
    }
    
    // Observador para detectar cuando el paso 1 se hace visible
    const step1Element = document.getElementById('step-1');
    if (step1Element) {
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                    const timestamp = new Date().toISOString();
                    const step1 = document.getElementById('step-1');
                    const oldDisplay = mutation.oldValue || 'unknown';
                    const newDisplay = step1 ? step1.style.display : 'unknown';
                    
                    console.log(`[${timestamp}] MutationObserver: Cambio detectado en paso 1 - style cambió de "${oldDisplay}" a "${newDisplay}"`);
                    
                    if (step1 && step1.style.display !== 'none' && currentProjectId && window.currentProjectData) {
                        console.log(`[${timestamp}] MutationObserver: ⚡ Paso 1 se hizo visible, rellenando campos...`);
                        
                        // Verificar valores ANTES de rellenar
                        const companySelect = document.getElementById('company_select');
                        const projectName = document.getElementById('project_name');
                        console.log(`[${timestamp}] MutationObserver: Valores ANTES de rellenar:`, {
                            companySelect: companySelect ? companySelect.value : 'N/A',
                            projectName: projectName ? projectName.value : 'N/A'
                        });
                        
                        fillStep1Fields(true);
                        
                        // Verificar valores DESPUÉS de rellenar
                        setTimeout(() => {
                            console.log(`[${timestamp}] MutationObserver: Valores DESPUÉS de rellenar (después de 100ms):`, {
                                companySelect: companySelect ? companySelect.value : 'N/A',
                                projectName: projectName ? projectName.value : 'N/A'
                            });
                        }, 100);
                    }
                }
            });
        });
        
        observer.observe(step1Element, {
            attributes: true,
            attributeFilter: ['style'],
            attributeOldValue: true
        });
    }
    
    // Iniciar intervalo para verificar y rellenar campos del paso 1 cada 1000ms
    // Este intervalo asegura que los campos siempre estén llenos cuando el paso 1 está visible
    step1CheckInterval = setInterval(() => {
        if (currentProjectId && window.currentProjectData) {
            const step1Element = document.getElementById('step-1');
            if (step1Element && step1Element.style.display !== 'none') {
                // Verificar si los campos están vacíos o tienen valores incorrectos
                const project = window.currentProjectData;
                const companySelect = document.getElementById('company_select');
                const projectName = document.getElementById('project_name');
                const periodType = document.getElementById('period_type');
                const periodValue = document.getElementById('period_value');
                const startDate = document.getElementById('start_date');
                
                // Verificar múltiples campos para detectar si se borraron
                let needsRefill = false;
                const issues = [];
                
                if (companySelect && companySelect.value != project.company_id) {
                    needsRefill = true;
                    issues.push(`companySelect: "${companySelect.value}" != "${project.company_id}"`);
                }
                if (projectName && projectName.value !== project.name) {
                    needsRefill = true;
                    issues.push(`projectName: "${projectName.value}" != "${project.name}"`);
                }
                if (periodType && periodType.value !== project.period_type) {
                    needsRefill = true;
                    issues.push(`periodType: "${periodType.value}" != "${project.period_type}"`);
                }
                if (periodValue && periodValue.value != project.period_value) {
                    needsRefill = true;
                    issues.push(`periodValue: "${periodValue.value}" != "${project.period_value}"`);
                }
                if (startDate && startDate.value !== project.start_date) {
                    needsRefill = true;
                    issues.push(`startDate: "${startDate.value}" != "${project.start_date}"`);
                }
                
                if (needsRefill) {
                    const timestamp = new Date().toISOString();
                    console.log(`[${timestamp}] step1CheckInterval: ⚠️ DETECTADOS CAMPOS VACÍOS O INCORRECTOS:`, issues);
                    console.log(`[${timestamp}] step1CheckInterval: Valores actuales en DOM:`, {
                        companySelect: companySelect ? companySelect.value : 'N/A',
                        projectName: projectName ? projectName.value : 'N/A',
                        periodType: periodType ? periodType.value : 'N/A',
                        periodValue: periodValue ? periodValue.value : 'N/A',
                        startDate: startDate ? startDate.value : 'N/A'
                    });
                    fillStep1Fields(true);
                }
            }
        }
    }, 1000);
    
    // Si hay project_id en la URL, cargar el proyecto automáticamente
    <?php if ($editing_project_id): ?>
    const urlParams = new URLSearchParams(window.location.search);
    const projectId = urlParams.get('project_id');
    if (projectId) {
        editProject(parseInt(projectId));
    }
    <?php endif; ?>
});

function editProject(projectId) {
    console.log('editProject: Cargando proyecto', projectId);
    
    // Cargar datos completos del proyecto
    fetch(`api/projects.php?id=${projectId}&full=1`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Error al cargar el proyecto: ' + response.status);
            }
            return response.json();
        })
        .then(project => {
            console.log('editProject: Proyecto cargado', project);
            
            if (!project || !project.id) {
                throw new Error('Proyecto no encontrado o datos inválidos');
            }
            
            // Establecer company_id
            selectedCompanyId = project.company_id;
            currentProjectId = project.id;
            
            // Guardar los datos del proyecto en una variable global para reutilizarlos
            window.currentProjectData = project;
            
            console.log('editProject: currentProjectId establecido a', currentProjectId);
            console.log('editProject: current_step del proyecto:', project.current_step);
            
            // Función para llenar el formulario del paso 1 (usa la función global)
            const fillStep1Form = (force = false) => {
                console.log('fillStep1Form: Iniciando llenado del formulario', force ? '(forzado)' : '');
                fillStep1Fields(force);
                console.log('fillStep1Form: Formulario del paso 1 llenado completamente');
            };
            
            // Determinar el paso actual (última acción completada)
            const currentStep = project.current_step || 1;
            console.log('editProject: Navegando al paso', currentStep);
            
            // Llenar formulario del paso 1 siempre (forzado para asegurar que se llene incluso si no está visible)
            fillStep1Form(true);
            
            // Marcar pasos completados
            for (let i = 1; i < currentStep; i++) {
                const stepElement = document.querySelector(`.step[data-step="${i}"]`);
                if (stepElement) {
                    stepElement.classList.add('completed');
                }
            }
            
            // Cargar datos de pasos anteriores si existen
            if (project.products && project.products.length > 0) {
                // Los productos se cargarán cuando se acceda al paso 3
                window.projectProducts = project.products;
                console.log('editProject: Productos pre-cargados:', project.products.length);
            }
            if (project.fixed_costs && project.fixed_costs.length > 0) {
                // Los costos fijos se cargarán cuando se acceda al paso 4
                window.projectFixedCosts = project.fixed_costs;
                console.log('editProject: Costos fijos pre-cargados:', project.fixed_costs.length);
            }
            
            // Asegurar que el paso 1 esté visible inicialmente para llenar los datos
            const step1Element = document.getElementById('step-1');
            if (step1Element) {
                step1Element.style.display = 'block';
            }
            
            // Llenar el formulario inmediatamente (forzado)
            fillStep1Form(true);
            
            // Re-llenar el formulario después de un pequeño delay para asegurar que el DOM esté listo
            setTimeout(() => {
                fillStep1Form(true);
                console.log('editProject: Formulario del paso 1 re-llenado después del delay 200ms');
            }, 200);
            
            // Re-llenar el formulario una vez más después de un delay más largo
            setTimeout(() => {
                fillStep1Form(true);
                console.log('editProject: Formulario del paso 1 re-llenado después del delay 500ms');
            }, 500);
            
            // Navegar al paso actual después de un delay más largo para asegurar que el DOM esté completamente listo
            setTimeout(() => {
                // Si el paso actual es el 1, asegurar que esté visible y activo
                if (currentStep === 1) {
                    console.log('editProject: El paso actual es 1, asegurando visibilidad');
                    // Asegurar que el paso 1 esté activo
                    document.querySelector('.step[data-step="1"]')?.classList.add('active');
                    // Ocultar otros pasos
                    for (let i = 2; i <= 4; i++) {
                        const stepElement = document.getElementById(`step-${i}`);
                        if (stepElement) {
                            stepElement.style.display = 'none';
                        }
                        document.querySelector(`.step[data-step="${i}"]`)?.classList.remove('active');
                    }
                    // Asegurar que el paso 1 esté visible
                    if (step1Element) {
                        step1Element.style.display = 'block';
                    }
                    // Re-llenar el formulario una vez más para asegurar que los datos se muestren
                    fillStep1Form();
                } else {
                    // Si el paso actual no es el 1, navegar a ese paso
                    console.log('editProject: Navegando al paso', currentStep);
                    goToStep(currentStep, false);
                    // Re-llenar el formulario del paso 1 después de navegar para asegurar que los datos se mantengan
                    setTimeout(() => {
                        fillStep1Form(true);
                        console.log('editProject: Formulario del paso 1 re-llenado después de navegar al paso', currentStep);
                    }, 300);
            }
            
            // Scroll a wizard
                const wizardSection = document.getElementById('wizard-section');
                if (wizardSection) {
                    wizardSection.scrollIntoView({behavior: 'smooth'});
                }
                
                // Hacer clic automático en el botón del paso correspondiente para disparar todos los eventos
                setTimeout(() => {
                    const stepButton = document.querySelector(`.step[data-step="${currentStep}"]`);
                    if (stepButton) {
                        console.log(`editProject: Haciendo clic automático en el botón del paso ${currentStep} para disparar eventos`);
                        stepButton.click();
                    }
                }, 1000);
            }, 800);
        })
        .catch(error => {
            console.error('Error al cargar el proyecto:', error);
            alert('Error al cargar el proyecto: ' + error.message);
        });
}

// Función helper global para rellenar los campos del paso 1
// force: si es true, rellena los campos incluso si el paso 1 no está visible
function fillStep1Fields(force = false) {
    const timestamp = new Date().toISOString();
    console.log(`[${timestamp}] fillStep1Fields: INICIO - force=${force}`);
    
    if (!currentProjectId || !window.currentProjectData) {
        console.log(`[${timestamp}] fillStep1Fields: SALIDA TEMPRANA - No hay proyecto cargado (currentProjectId=${currentProjectId}, currentProjectData=${!!window.currentProjectData})`);
        return;
    }
    
    const project = window.currentProjectData;
    const companySelect = document.getElementById('company_select');
    const projectName = document.getElementById('project_name');
    const projectDescription = document.getElementById('project_description');
    const periodType = document.getElementById('period_type');
    const periodValue = document.getElementById('period_value');
    const startDate = document.getElementById('start_date');
    
    // Log de elementos encontrados
    console.log(`[${timestamp}] fillStep1Fields: Elementos encontrados:`, {
        companySelect: !!companySelect,
        projectName: !!projectName,
        projectDescription: !!projectDescription,
        periodType: !!periodType,
        periodValue: !!periodValue,
        startDate: !!startDate
    });
    
    // Verificar que los elementos existan antes de establecer valores
    if (!companySelect || !projectName || !periodType || !periodValue || !startDate) {
        console.log(`[${timestamp}] fillStep1Fields: SALIDA - Faltan elementos del DOM`);
        return;
    }
    
    // Verificar visibilidad del paso 1
    const step1Element = document.getElementById('step-1');
    const isStep1Visible = step1Element && step1Element.style.display !== 'none';
    console.log(`[${timestamp}] fillStep1Fields: Paso 1 visible=${isStep1Visible}, force=${force}`);
    
    // Si no es forzado, verificar que el paso 1 esté visible
    if (!force) {
        if (!isStep1Visible) {
            console.log(`[${timestamp}] fillStep1Fields: SALIDA - Paso 1 no visible y force=false`);
            return;
        }
    }
    
    // Log de valores ANTES de establecerlos
    console.log(`[${timestamp}] fillStep1Fields: Valores ANTES:`, {
        companySelect: companySelect.value,
        projectName: projectName.value,
        projectDescription: projectDescription ? projectDescription.value : 'N/A',
        periodType: periodType.value,
        periodValue: periodValue.value,
        startDate: startDate.value
    });
    
    // Log de valores que se van a establecer
    console.log(`[${timestamp}] fillStep1Fields: Valores a establecer desde proyecto:`, {
        company_id: project.company_id,
        name: project.name,
        description: project.description,
        period_type: project.period_type,
        period_value: project.period_value,
        start_date: project.start_date
    });
    
    // Establecer valores sin disparar eventos que puedan limpiar los campos
    if (project.company_id) {
        const oldValue = companySelect.value;
        companySelect.value = project.company_id;
        selectedCompanyId = project.company_id;
        console.log(`[${timestamp}] fillStep1Fields: companySelect.value cambiado de "${oldValue}" a "${companySelect.value}"`);
    }
    if (project.name) {
        const oldValue = projectName.value;
        projectName.value = project.name;
        console.log(`[${timestamp}] fillStep1Fields: projectName.value cambiado de "${oldValue}" a "${projectName.value}"`);
    }
    if (projectDescription) {
        const oldValue = projectDescription.value;
        projectDescription.value = project.description || '';
        console.log(`[${timestamp}] fillStep1Fields: projectDescription.value cambiado de "${oldValue}" a "${projectDescription.value}"`);
    }
    if (project.period_type) {
        const oldValue = periodType.value;
        periodType.value = project.period_type;
        console.log(`[${timestamp}] fillStep1Fields: periodType.value cambiado de "${oldValue}" a "${periodType.value}"`);
    }
    if (project.period_value) {
        const oldValue = periodValue.value;
        periodValue.value = project.period_value;
        console.log(`[${timestamp}] fillStep1Fields: periodValue.value cambiado de "${oldValue}" a "${periodValue.value}"`);
    }
    if (project.start_date) {
        const oldValue = startDate.value;
        startDate.value = project.start_date;
        console.log(`[${timestamp}] fillStep1Fields: startDate.value cambiado de "${oldValue}" a "${startDate.value}"`);
    }
    
    // Log de valores DESPUÉS de establecerlos
    console.log(`[${timestamp}] fillStep1Fields: Valores DESPUÉS:`, {
        companySelect: companySelect.value,
        projectName: projectName.value,
        projectDescription: projectDescription ? projectDescription.value : 'N/A',
        periodType: periodType.value,
        periodValue: periodValue.value,
        startDate: startDate.value
    });
    
    // Actualizar título y subtítulo si existen
    const projectTitle = document.getElementById('projectTitle');
    const projectSubtitle = document.getElementById('projectSubtitle');
    if (projectTitle && project.name) {
        projectTitle.textContent = 'Editar Proyecto: ' + project.name;
        console.log(`[${timestamp}] fillStep1Fields: Título actualizado`);
    }
    if (projectSubtitle && project.company_name) {
        projectSubtitle.textContent = 'Empresa: ' + project.company_name;
        console.log(`[${timestamp}] fillStep1Fields: Subtítulo actualizado`);
    }
    
    enableNextButton(1);
    console.log(`[${timestamp}] fillStep1Fields: FIN - Campos rellenados exitosamente`);
}

function goToStep(step, saveCurrentStep = true) {
    const timestamp = new Date().toISOString();
    const previousStep = currentStep;
    console.log(`[${timestamp}] goToStep: INICIO - Navegando del paso ${previousStep} al paso ${step}, saveCurrentStep=${saveCurrentStep}`);
    
    // Verificar valores del paso 1 ANTES de ocultar
    if (previousStep === 1 || step === 1) {
        const companySelect = document.getElementById('company_select');
        const projectName = document.getElementById('project_name');
        console.log(`[${timestamp}] goToStep: Valores del paso 1 ANTES de navegar:`, {
            companySelect: companySelect ? companySelect.value : 'N/A',
            projectName: projectName ? projectName.value : 'N/A',
            paso1Visible: document.getElementById('step-1') ? (document.getElementById('step-1').style.display !== 'none') : 'N/A'
        });
    }
    
    // Ocultar paso actual
    if (currentStep > 0) {
        const currentStepElement = document.getElementById('step-' + currentStep);
        if (currentStepElement) {
            console.log(`[${timestamp}] goToStep: Ocultando paso ${currentStep}`);
            currentStepElement.style.display = 'none';
        }
        document.querySelector(`.step[data-step="${currentStep}"]`)?.classList.remove('active');
    }
    
    // Ir al nuevo paso
    currentStep = step;
    const stepElement = document.getElementById('step-' + currentStep);
    if (stepElement) {
        console.log(`[${timestamp}] goToStep: Mostrando paso ${currentStep}`);
        stepElement.style.display = 'block';
    }
    document.querySelector(`.step[data-step="${currentStep}"]`)?.classList.add('active');
    
    // Verificar valores del paso 1 DESPUÉS de mostrar el nuevo paso
    if (step === 1) {
        // Verificar inmediatamente
        setTimeout(() => {
            const companySelect = document.getElementById('company_select');
            const projectName = document.getElementById('project_name');
            const periodType = document.getElementById('period_type');
            const periodValue = document.getElementById('period_value');
            const startDate = document.getElementById('start_date');
            console.log(`[${timestamp}] goToStep: Valores del paso 1 DESPUÉS de navegar (después de 50ms):`, {
                companySelect: companySelect ? companySelect.value : 'N/A',
                projectName: projectName ? projectName.value : 'N/A',
                periodType: periodType ? periodType.value : 'N/A',
                periodValue: periodValue ? periodValue.value : 'N/A',
                startDate: startDate ? startDate.value : 'N/A',
                paso1Visible: document.getElementById('step-1') ? (document.getElementById('step-1').style.display !== 'none') : 'N/A'
            });
            
            // Si los valores están vacíos, rellenar inmediatamente
            if (currentProjectId && window.currentProjectData) {
                const project = window.currentProjectData;
                if ((companySelect && companySelect.value != project.company_id) || 
                    (projectName && projectName.value !== project.name)) {
                    console.log(`[${timestamp}] goToStep: ⚠️ Campos vacíos detectados al mostrar paso 1, rellenando...`);
                    fillStep1Fields(true);
                }
            }
        }, 50);
        
        // Verificar después de más tiempo
        setTimeout(() => {
            const companySelect = document.getElementById('company_select');
            const projectName = document.getElementById('project_name');
            console.log(`[${timestamp}] goToStep: Valores del paso 1 DESPUÉS de navegar (después de 500ms):`, {
                companySelect: companySelect ? companySelect.value : 'N/A',
                projectName: projectName ? projectName.value : 'N/A'
            });
        }, 500);
    }
    
    // Verificar valores del paso 1 cuando se oculta (al navegar a otro paso)
    if (previousStep === 1 && step !== 1) {
        setTimeout(() => {
            const companySelect = document.getElementById('company_select');
            const projectName = document.getElementById('project_name');
            console.log(`[${timestamp}] goToStep: Valores del paso 1 DESPUÉS de ocultarlo (después de 100ms):`, {
                companySelect: companySelect ? companySelect.value : 'N/A',
                projectName: projectName ? projectName.value : 'N/A',
                paso1Visible: document.getElementById('step-1') ? (document.getElementById('step-1').style.display !== 'none') : 'N/A'
            });
        }, 100);
    }
    
    // Marcar pasos anteriores como completados
    for (let i = 1; i < step; i++) {
        const stepElement = document.querySelector(`.step[data-step="${i}"]`);
        if (stepElement) {
            stepElement.classList.add('completed');
        }
    }
    
    // Ocultar o mostrar el botón "Crear Nuevo Proyecto" según el paso
    const createBtn = document.getElementById('create-new-project-btn');
    if (createBtn) {
        if (step === 1) {
            createBtn.style.display = '';
        } else {
            createBtn.style.display = 'none';
        }
    }
    
    // Si hay un proyecto cargado y se navega al paso 1, asegurar que los campos estén llenos
    if (step === 1 && currentProjectId && window.currentProjectData) {
        console.log(`[${timestamp}] goToStep: Navegando al paso 1, verificando valores ANTES de rellenar...`);
        const companySelectBefore = document.getElementById('company_select');
        const projectNameBefore = document.getElementById('project_name');
        console.log(`[${timestamp}] goToStep: Valores del paso 1 ANTES de rellenar en goToStep:`, {
            companySelect: companySelectBefore ? companySelectBefore.value : 'N/A',
            projectName: projectNameBefore ? projectNameBefore.value : 'N/A'
        });
        
        // Rellenar inmediatamente (forzado)
        fillStep1Fields(true);
        
        // Verificar valores después de rellenar
        setTimeout(() => {
            const companySelectAfter = document.getElementById('company_select');
            const projectNameAfter = document.getElementById('project_name');
            console.log(`[${timestamp}] goToStep: Valores del paso 1 DESPUÉS de rellenar (después de 50ms):`, {
                companySelect: companySelectAfter ? companySelectAfter.value : 'N/A',
                projectName: projectNameAfter ? projectNameAfter.value : 'N/A'
            });
        }, 50);
        
        // Re-llenar después de delays para asegurar que los valores se mantengan
        setTimeout(() => {
            fillStep1Fields(true);
        }, 100);
        
        setTimeout(() => {
            fillStep1Fields(true);
        }, 300);
        
        setTimeout(() => {
            fillStep1Fields(true);
            // Verificar valores una última vez
            const companySelectFinal = document.getElementById('company_select');
            const projectNameFinal = document.getElementById('project_name');
            console.log(`[${timestamp}] goToStep: Valores del paso 1 FINALES (después de 500ms):`, {
                companySelect: companySelectFinal ? companySelectFinal.value : 'N/A',
                projectName: projectNameFinal ? projectNameFinal.value : 'N/A'
            });
        }, 500);
    }
    
    // Cargar contenido del paso
    if (step === 2) {
        loadIngredientsStep();
        // Ocultar botón de guardar en paso 2
        toggleFloatingSaveButton(false);
        stopAutoSave();
    } else if (step === 3) {
        // Solo cargar si no se está cargando actualmente
        console.log('goToStep: Navegando al paso 3. isLoadingProducts:', isLoadingProducts);
        if (!isLoadingProducts) {
        loadProductsStep();
        } else {
            console.log('goToStep: Paso 3 ya se está cargando, omitiendo llamada a loadProductsStep()');
        }
        // Mostrar botón de guardar e iniciar autoguardado en paso 3
        toggleFloatingSaveButton(true);
        startAutoSave();
        // Inicializar estado de guardado
        updateSaveStatus('saved');
        updateAutoSaveCountdownStatic();
    } else if (step === 4) {
        console.log(`[${timestamp}] goToStep: Llamando a loadFixedCostsStep()`);
        loadFixedCostsStep();
        
        // Ocultar botón de guardar y detener autoguardado al salir del paso 3
        toggleFloatingSaveButton(false);
        stopAutoSave();
        
        // Verificar valores del paso 1 después de llamar a loadFixedCostsStep
        setTimeout(() => {
            const companySelect = document.getElementById('company_select');
            const projectName = document.getElementById('project_name');
            console.log(`[${timestamp}] goToStep: Valores del paso 1 DESPUÉS de loadFixedCostsStep (después de 50ms):`, {
                companySelect: companySelect ? companySelect.value : 'N/A',
                projectName: projectName ? projectName.value : 'N/A'
            });
        }, 50);
    } else if (step === 5) {
        const shouldSyncFixedCosts = previousStep === 4;
        loadResultsStep(shouldSyncFixedCosts);
        // Ocultar botón de guardar en paso 5
        toggleFloatingSaveButton(false);
        stopAutoSave();
    } else if (step === 1) {
        // Ocultar botón de guardar en paso 1
        toggleFloatingSaveButton(false);
        stopAutoSave();
    }
    
    // Guardar el paso actual en el proyecto si existe
    if (saveCurrentStep && currentProjectId) {
        fetch('api/projects.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: currentProjectId,
                current_step: step
            })
        }).catch(error => console.error('Error al guardar paso:', error));
    }
}

function handleResultsStepNavigation() {
    if (!currentProjectId) {
        alert('Debes guardar el proyecto antes de consultar los resultados.');
        return;
    }
    if (!resultsAvailable && currentStep < 4) {
        alert('Completa el paso 4 antes de continuar con los resultados.');
        return;
    }
    goToStep(5);
}

function enableNextButton(step) {
    const btnId = 'btn-next-' + step;
    const btn = document.getElementById(btnId);
    if (btn) {
        if (step === 1) {
            const projectName = document.getElementById('project_name').value.trim();
            btn.disabled = !selectedCompanyId || !projectName;
        } else {
            btn.disabled = false;
        }
    }
}

function saveStep1(skipNext = false) {
    const projectData = {
        company_id: selectedCompanyId,
        name: document.getElementById('project_name').value.trim(),
        description: document.getElementById('project_description').value.trim(),
        period_type: document.getElementById('period_type').value,
        period_value: parseInt(document.getElementById('period_value').value),
        start_date: document.getElementById('start_date').value
    };
    
    if (!projectData.name || !projectData.company_id) {
        alert('Por favor completa todos los campos obligatorios');
        return;
    }
    
    // Si ya existe currentProjectId, actualizar en lugar de crear
    const method = currentProjectId ? 'PUT' : 'POST';
    const url = 'api/projects.php';
    const body = currentProjectId ? 
        JSON.stringify({id: currentProjectId, ...projectData}) : 
        JSON.stringify(projectData);
    
    fetch(url, {
        method: method,
        headers: {'Content-Type': 'application/json'},
        body: body
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json().then(data => ({ status: response.status, data }));
    })
    .then(({ status, data }) => {
        console.log('Response data:', data);
        if (data.success) {
            if (!currentProjectId) {
                currentProjectId = data.id;
            }
            if (!skipNext) {
                nextStep(2);
            }
        } else {
            alert('Error: ' + (data.error || 'Error al guardar el proyecto'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión: ' + error.message);
    });
}

async function loadIngredientsList() {
    try {
        const response = await fetch('api/ingredients.php');
        const data = await response.json();
        
        ingredientsList = data;
        const tbody = document.getElementById('ingredientsList');
        const btnNext2 = document.getElementById('btn-next-2');
        if (!tbody) return;
        
        tbody.innerHTML = '';
        
        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No hay insumos registrados. Agrega el primero.</td></tr>';
            // Deshabilitar botón continuar si no hay insumos
            if (btnNext2) {
                btnNext2.disabled = true;
                btnNext2.title = 'Debes registrar al menos un insumo para continuar';
            }
            return;
        }
        
        // Habilitar botón continuar si hay insumos
        if (btnNext2) {
            btnNext2.disabled = false;
            btnNext2.title = '';
        }
        
        data.forEach(ingredient => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><strong>${ingredient.name}</strong></td>
                <td>${ingredient.presentation_type_name}</td>
                <td>${ingredient.unit_symbol}</td>
                <td>$${parseFloat(ingredient.unit_price).toFixed(2)}</td>
                <td>
                    <button class="btn btn-sm btn-outline-danger" onclick="removeIngredient(${ingredient.id})">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Error:', error);
        const tbody = document.getElementById('ingredientsList');
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Error al cargar los insumos</td></tr>';
        }
        const btnNext2 = document.getElementById('btn-next-2');
        if (btnNext2) {
            btnNext2.disabled = true;
        }
    }
}

function showIngredientModal() {
    // Construir URL con parámetros de retorno
    let url = 'ingredients.php?return_to=create_project';
    
    // Agregar project_id si existe
    if (currentProjectId) {
        url += '&project_id=' + encodeURIComponent(currentProjectId);
    }
    
    // Agregar company_id si existe
    if (selectedCompanyId) {
        url += '&company_id=' + encodeURIComponent(selectedCompanyId);
    }
    
    window.open(url, '_blank');
}

function removeIngredient(id) {
    if (!confirm('¿Eliminar este insumo de la lista?')) {
        return;
    }
    loadIngredientsList();
}

function nextStep(step) {
    if (step === 2 && !currentProjectId) {
        alert('Por favor completa el paso 1 primero');
        return;
    }
    
    // Si estamos en el paso 3 y vamos al paso 4, guardar productos primero
    if (currentStep === 3 && step === 4) {
        saveProductsSilently().then(() => {
            if (currentProjectId || step <= currentStep) {
                goToStep(step);
            } else {
                alert('Por favor completa los pasos anteriores primero');
            }
        }).catch(() => {
            // Si hay error, no cambiar de paso
            alert('No se pudo guardar los productos. Por favor verifica que todos los insumos estén aceptados y que la suma de porcentajes sea 100%.');
        });
    } else {
    // Permitir navegar a cualquier paso si el proyecto ya existe
    // o si es un paso anterior al actual
    if (currentProjectId || step <= currentStep) {
        goToStep(step);
    } else {
        alert('Por favor completa los pasos anteriores primero');
        }
    }
}

function prevStep(step) {
    // Si estamos en el paso 3 y hay cambios sin guardar, preguntar
    if (currentStep === 3 && hasUnsavedChanges) {
        confirmExit(async (shouldProceed) => {
            if (shouldProceed) {
                goToStep(step);
            }
        });
    } else {
        // Permitir navegar libremente entre pasos si el proyecto ya existe
        if (currentProjectId || step < currentStep) {
            goToStep(step);
        }
    }
}

function loadIngredientsStep() {
    const step2Content = document.getElementById('step-2');
    step2Content.innerHTML = `
        <h5 class="mb-4">Paso 2: Registrar Insumos</h5>
        <p class="text-muted mb-3">Registra los insumos que utilizarás en tus productos. Puedes agregar todos los que necesites.</p>
        
        <div class="alert alert-info mb-4">
            <i class="fas fa-info-circle me-2"></i>
            Los insumos registrados aquí estarán disponibles para todos tus proyectos. 
            Puedes gestionarlos también desde el menú principal.
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0">Insumos Registrados</h6>
            <button type="button" class="btn btn-sm btn-primary" onclick="showIngredientModal()">
                <i class="fas fa-plus me-2"></i>
                Agregar/modificar Insumos
            </button>
        </div>
        
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Presentación</th>
                        <th>Unidad</th>
                        <th>Precio Unitario</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="ingredientsList">
                    <tr>
                        <td colspan="5" class="text-center text-muted">
                            <div class="spinner-border spinner-border-sm" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="d-grid gap-2 d-md-flex justify-content-md-between mt-4">
            <button type="button" class="btn btn-outline-secondary" onclick="prevStep(1)">
                <i class="fas fa-arrow-left me-2"></i> Anterior
            </button>
            <button type="button" class="btn btn-primary" onclick="nextStep(3)" id="btn-next-2">
                Continuar <i class="fas fa-arrow-right ms-2"></i>
            </button>
        </div>
    `;
    
    // Reiniciar el resumen mensual
    updateFixedCostsMonthlySummary();
    
    loadIngredientsList();
}

function loadProductsStep() {
    console.log('loadProductsStep: Iniciando carga del paso 3. currentProjectId:', currentProjectId);
    
    // Mostrar indicador de carga global
    isInitializingProducts = true;
    suppressUnsavedChanges = true;
    setGlobalLoading(true);
    
    // Evitar cargar múltiples veces si ya se está cargando
    if (isLoadingProducts) {
        console.log('loadProductsStep: Ya se está cargando el paso 3, cancelando');
        setGlobalLoading(false);
        return;
    }
    
    // Verificar si el paso 3 ya tiene productos cargados ANTES de reiniciar
    const existingContainer = document.getElementById('productsContainer');
    const existingProductsCount = existingContainer ? existingContainer.querySelectorAll('[id^="product_"]').length : 0;
    const hasExistingProducts = existingProductsCount > 0;
    
    console.log('loadProductsStep: Verificación de productos existentes. Contenedor existe:', !!existingContainer, 'Productos encontrados:', existingProductsCount);
    
    if (hasExistingProducts) {
        console.log('loadProductsStep: Ya hay productos cargados en el DOM, no reiniciar. Productos existentes:', existingProductsCount);
        // Solo actualizar indicadores y resumen
        setTimeout(() => {
            updateMixPercentageIndicator();
            updateProductsSummary();
            setGlobalLoading(false);
        }, 100);
        return; // No recargar si ya hay productos
    }
    
    // Solo reiniciar si no hay productos existentes
    console.log('loadProductsStep: No hay productos existentes, reiniciando contador y datos. Contador anterior:', productCounter);
    productCounter = 0;
    productsData = [];
    
    // Limpiar completamente el contenedor de productos si existe ANTES de crear el HTML
    if (existingContainer) {
        // Remover todos los productos existentes del DOM
        const existingProducts = existingContainer.querySelectorAll('[id^="product_"]');
        existingProducts.forEach(product => product.remove());
        // Limpiar también el botón "Agregar Producto" si existe
        const addBtnContainer = document.getElementById('addProductBtnContainer');
        if (addBtnContainer) {
            addBtnContainer.remove();
        }
    }
    
    const step3Content = document.getElementById('step-3');
    step3Content.innerHTML = `
        <h5 class="mb-4">Paso 3: Registrar Productos</h5>
        <p class="text-muted mb-3">Define los productos que vas a analizar. Para cada producto, selecciona los insumos necesarios.</p>
        
        <div class="alert alert-warning mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Asegúrate de haber registrado los insumos en el paso anterior antes de continuar.
        </div>
        
        <div class="row">
            <!-- Columna izquierda: Formulario de productos -->
            <div class="col-lg-8">
        <div id="productsContainer">
            <div class="text-center py-4">
                <button type="button" class="btn btn-primary" onclick="addProduct()">
                    <i class="fas fa-plus me-2"></i>
                    Agregar Primer Producto
                </button>
                    </div>
                </div>
            </div>
            
            <!-- Columna derecha: Resumen de productos -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm sticky-top" style="top: 100px;">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0">
                            <i class="fas fa-list me-2"></i>
                            Resumen de Productos
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <div id="productsSummary" style="max-height: 600px; overflow-y: auto;">
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-box-open fa-2x mb-2"></i>
                                <p class="mb-0 small">No hay productos registrados</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="d-grid gap-2 d-md-flex justify-content-md-between mt-4 align-items-center">
            <button type="button" class="btn btn-outline-secondary" onclick="prevStep(2)">
                <i class="fas fa-arrow-left me-2"></i> Anterior
            </button>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div id="mixPercentageIndicator" class="d-flex align-items-center">
                    <span class="badge" id="mixPercentageBadge" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                        <i class="fas fa-percentage me-1"></i>
                        <span id="mixPercentageText">Total: 0% / 100%</span>
                    </span>
                </div>
                <div id="validationErrors" class="d-flex flex-column gap-1" style="display: none !important;">
                    <div id="percentageError" class="text-danger small" style="display: none;">
                    <i class="fas fa-exclamation-circle me-1"></i>
                        <span>La suma de porcentajes debe ser 100%</span>
                    </div>
                    <div id="ingredientsError" class="text-danger small" style="display: none;">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        <span>Debes aceptar todos los insumos antes de continuar</span>
                    </div>
                </div>
                <button type="button" class="btn btn-primary" onclick="saveProducts()" id="btn-next-3" disabled>
                    Continuar <i class="fas fa-arrow-right ms-2"></i>
                </button>
            </div>
        </div>
    `;
    
    // Inicializar indicador de porcentajes
    setTimeout(() => {
        updateMixPercentageIndicator();
    }, 100);
    
    // Función para cargar productos una sola vez
    const loadProductsOnce = () => {
        console.log('loadProductsOnce: Iniciando verificación. currentProjectId:', currentProjectId, 'isLoadingProducts:', isLoadingProducts);
        
        // Verificar que no se esté cargando ya
        if (isLoadingProducts) {
            console.log('loadProductsOnce: Ya se están cargando productos, cancelando carga adicional');
            return;
        }
        
        // Verificar si ya hay productos en el DOM antes de cargar (después de crear el HTML)
        const productsContainer = document.getElementById('productsContainer');
        if (!productsContainer) {
            console.log('loadProductsOnce: Contenedor no existe aún, esperando 500ms...');
            setTimeout(() => {
                console.log('loadProductsOnce: Reintentando después de esperar...');
                loadProductsOnce();
            }, 500);
            return;
        }
        
        const existingProductsInDOM = productsContainer.querySelectorAll('[id^="product_"]');
        
        // Si ya hay productos en el DOM (que no sean el botón inicial), no cargar de nuevo (evitar duplicados)
        if (existingProductsInDOM.length > 0) {
            console.log('loadProductsOnce: Ya hay productos en el DOM, no recargar. Productos existentes:', existingProductsInDOM.length);
            // Solo actualizar el resumen y el indicador
            updateMixPercentageIndicator();
            updateProductsSummary();
            return;
        }
        
        // Si hay un proyecto cargado, SIEMPRE cargar desde la API (más confiable y actualizado)
        if (currentProjectId) {
            console.log('loadProductsOnce: Cargando desde API para proyecto', currentProjectId);
            // Limpiar window.projectProducts después de decidir cargar desde API
            if (window.projectProducts) {
                window.projectProducts = null;
            }
            // Llamar a loadProducts con un pequeño delay para asegurar que el DOM esté listo
            setTimeout(() => {
                loadProducts();
            }, 100);
        } else {
            // Solo usar productos pre-cargados si NO hay currentProjectId (caso de creación nueva)
            const hasPreloadedProducts = window.projectProducts && window.projectProducts.length > 0;
            const preloadedProducts = hasPreloadedProducts ? window.projectProducts : null;
            
            // Limpiar window.projectProducts después de leerlo
            if (window.projectProducts) {
                window.projectProducts = null;
            }
            
            if (preloadedProducts) {
                console.log('loadProductsOnce: Cargando desde datos pre-cargados (sin proyecto guardado)');
                setTimeout(() => {
                    loadProductsFromData(preloadedProducts);
                }, 100);
            } else {
                console.log('loadProductsOnce: No hay productos para cargar');
                setGlobalLoading(false);
            }
        }
    };
    
    // Cargar insumos primero para que estén disponibles al cargar productos
    if (!ingredientsList || ingredientsList.length === 0) {
        console.log('loadProductsStep: Cargando insumos primero...');
        loadIngredientsList().then(() => {
            console.log('loadProductsStep: Insumos cargados, procediendo a cargar productos...');
            // Cargar productos después de cargar insumos
            // Delay adicional para asegurar que el DOM esté completamente listo
            setTimeout(() => {
                console.log('loadProductsStep: Ejecutando loadProductsOnce después de cargar insumos');
                loadProductsOnce();
            }, 500);
        }).catch(() => {
            console.log('loadProductsStep: Error al cargar insumos, intentando cargar productos de todas formas...');
            // Si falla cargar insumos, intentar cargar productos de todas formas
            setTimeout(() => {
                console.log('loadProductsStep: Ejecutando loadProductsOnce después de error en insumos');
                loadProductsOnce();
            }, 500);
        });
    } else {
        console.log('loadProductsStep: Ya hay insumos cargados, cargando productos directamente...');
        // Si ya hay insumos cargados, cargar productos directamente
        // Delay más largo para asegurar que el DOM esté completamente listo (especialmente cuando se viene del dashboard)
        setTimeout(() => {
            console.log('loadProductsStep: Ejecutando loadProductsOnce (insumos ya cargados)');
            loadProductsOnce();
        }, 600);
    }
}

function loadFixedCostsStep() {
    const timestamp = new Date().toISOString();
    console.log(`[${timestamp}] loadFixedCostsStep: Iniciando carga del paso 4`);
    
    // Verificar valores del paso 1 ANTES de cargar el paso 4
    const companySelect = document.getElementById('company_select');
    const projectName = document.getElementById('project_name');
    console.log(`[${timestamp}] loadFixedCostsStep: Valores del paso 1 ANTES de cargar paso 4:`, {
        companySelect: companySelect ? companySelect.value : 'N/A',
        projectName: projectName ? projectName.value : 'N/A'
    });
    
    // Verificar si ya hay costos fijos cargados en el DOM
    const existingContainer = document.getElementById('fixedCostsContainer');
    const hasExistingCosts = existingContainer ? existingContainer.querySelectorAll('[id^="fixed_cost_"]').length > 0 : false;
    
    if (hasExistingCosts) {
        console.log(`[${timestamp}] loadFixedCostsStep: Ya hay costos fijos cargados en el DOM, no recargar`);
        return; // No recargar si ya hay costos fijos
    }
    
    const step4Content = document.getElementById('step-4');
    step4Content.innerHTML = `
        <h5 class="mb-4">Paso 4: Registrar Costos Fijos</h5>
        <p class="text-muted mb-3">Captura los costos fijos del proyecto. Estos son gastos que no varían con la producción.</p>
        
        <div id="fixedCostsContainer">
            <div class="text-center py-4">
                <button type="button" class="btn btn-primary" onclick="addFixedCost()" id="btn-add-first-cost">
                    <i class="fas fa-plus me-2"></i>
                    Agregar Primer Costo Fijo
                </button>
            </div>
        </div>
        
        <div class="text-center mb-3" id="addCostButtonContainer" style="display: none;">
            <button type="button" class="btn btn-primary" onclick="addFixedCost()" id="btn-add-cost" disabled>
                <i class="fas fa-plus me-2"></i>
                Agregar Costo Fijo
            </button>
        </div>
        
        <div class="alert alert-info d-flex justify-content-between align-items-center" id="fixedCostsMonthlySummary" style="display: none;">
            <div>
                <strong>Total mensual equivalente de los costos capturados</strong>
                <p class="mb-0 small text-muted">Convertimos cada periodicidad a su valor mensual para ayudarte a dimensionar el gasto fijo.</p>
            </div>
            <div class="fs-4 fw-bold text-primary" id="monthlyTotalAmount">$0.00</div>
        </div>
        
        <div class="d-grid gap-2 d-md-flex justify-content-md-between mt-4 align-items-center">
            <button type="button" class="btn btn-outline-secondary" onclick="prevStep(3)">
                <i class="fas fa-arrow-left me-2"></i> Anterior
            </button>
            <div class="d-flex flex-column flex-md-row gap-2">
                <button type="button" class="btn btn-primary" onclick="goToResultsStep()" id="btn-go-results" disabled>
                    <i class="fas fa-calculator me-2"></i>
                    Realizar cálculos PEQ y CMG
                </button>
            </div>
        </div>
    `;
    
    // Verificar valores del paso 1 DESPUÉS de establecer innerHTML
    setTimeout(() => {
        const companySelect = document.getElementById('company_select');
        const projectName = document.getElementById('project_name');
        console.log(`[${timestamp}] loadFixedCostsStep: Valores del paso 1 DESPUÉS de establecer innerHTML (después de 10ms):`, {
            companySelect: companySelect ? companySelect.value : 'N/A',
            projectName: projectName ? projectName.value : 'N/A'
        });
    }, 10);
    
    // Función para cargar costos fijos una sola vez
    const loadFixedCostsOnce = () => {
        console.log('loadFixedCostsOnce: Iniciando verificación. currentProjectId:', currentProjectId);
        
        // Verificar que el contenedor existe
        const fixedCostsContainer = document.getElementById('fixedCostsContainer');
        if (!fixedCostsContainer) {
            console.log('loadFixedCostsOnce: Contenedor no existe aún, esperando 500ms...');
            setTimeout(() => {
                console.log('loadFixedCostsOnce: Reintentando después de esperar...');
                loadFixedCostsOnce();
            }, 500);
            return;
        }
        
        // Verificar si ya hay costos fijos en el DOM
        const existingCosts = fixedCostsContainer.querySelectorAll('[id^="fixed_cost_"]');
        if (existingCosts.length > 0) {
            console.log('loadFixedCostsOnce: Ya hay costos fijos en el DOM, no recargar. Costos existentes:', existingCosts.length);
            return;
        }
        
        // Si hay un proyecto cargado, SIEMPRE cargar desde la API (más confiable y actualizado)
        if (currentProjectId) {
            console.log('loadFixedCostsOnce: Cargando desde API para proyecto', currentProjectId);
            // Limpiar window.projectFixedCosts después de decidir cargar desde API
            if (window.projectFixedCosts) {
                window.projectFixedCosts = null;
            }
            // Delay para asegurar que el DOM esté listo
            setTimeout(() => {
        loadFixedCosts();
            }, 200);
        } else {
            // Solo usar costos fijos pre-cargados si NO hay currentProjectId (caso de creación nueva)
            const hasPreloadedCosts = window.projectFixedCosts && window.projectFixedCosts.length > 0;
            const preloadedCosts = hasPreloadedCosts ? window.projectFixedCosts : null;
            
            // Limpiar window.projectFixedCosts después de leerlo
            if (window.projectFixedCosts) {
                window.projectFixedCosts = null;
            }
            
            if (preloadedCosts) {
                console.log('loadFixedCostsOnce: Cargando desde datos pre-cargados (sin proyecto guardado)');
                setTimeout(() => {
                    loadFixedCostsFromData(preloadedCosts);
                }, 200);
            } else {
                console.log('loadFixedCostsOnce: No hay costos fijos para cargar');
            }
        }
    };
    
    // Cargar costos fijos después de un delay para asegurar que el DOM esté completamente listo
    // Delay más largo cuando se viene del dashboard
    setTimeout(() => {
        loadFixedCostsOnce();
        
        // Verificar valores del paso 1 después de cargar costos fijos
        setTimeout(() => {
            const companySelect = document.getElementById('company_select');
            const projectName = document.getElementById('project_name');
            console.log(`[${timestamp}] loadFixedCostsStep: Valores del paso 1 DESPUÉS de loadFixedCostsOnce (después de 100ms):`, {
                companySelect: companySelect ? companySelect.value : 'N/A',
                projectName: projectName ? projectName.value : 'N/A'
            });
        }, 100);
    }, 500);
}

// Funciones para productos
let productCounter = 0;
let productsData = [];
let isLoadingProducts = false; // Bandera para evitar cargas duplicadas
let isAddingProduct = false; // Previene llamadas duplicadas al crear un producto

function addProduct(force = false) {
    if (!force && isAddingProduct) {
        console.warn('addProduct: se ignoró una llamada duplicada');
        return;
    }
    isAddingProduct = true;

    try {
    productCounter++;
    const productId = 'product_' + productCounter;
    
    const productHtml = `
        <div class="card mb-4" id="${productId}">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Producto ${productCounter}</h6>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeProduct('${productId}')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nombre del Producto <span class="text-danger">*</span></label>
                        <input type="text" class="form-control product-name" placeholder="Ej: Sandwich Clásico" required oninput="updateTotalProductCost(${productCounter})">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Precio de Venta (MXN) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control product-price" step="0.01" min="0.01" required 
                                   oninput="updateTotalProductCost(${productCounter})" 
                                   onchange="updateTotalProductCost(${productCounter})">
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Descripción</label>
                    <textarea class="form-control product-description" rows="2" placeholder="Descripción del producto..."></textarea>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Porcentaje de Participación en Ventas (%) <span class="text-danger">*</span></label>
                    <input type="number" 
                           class="form-control product-mix" 
                           step="0.01" 
                           min="0.01" 
                           max="100" 
                           value="0" 
                           placeholder="0"
                           data-product-index="${productCounter}"
                           data-auto-completed="false"
                           data-suggested-value="0"
                           oninput="validateMixPercentage(${productCounter}, this)"
                           onchange="validateMixPercentage(${productCounter}, this)">
                    <small class="text-muted d-block mb-1">
                        <span class="validation-text-${productCounter}">El porcentaje debe ser mayor a 0% y menor o igual a 100%</span>
                    </small>
                    <small class="text-primary fw-bold" id="remaining-percentage-${productCounter}"></small>
                </div>
                
                <hr>
                
                <h6 class="mb-3">Insumos del Producto</h6>
                <div id="ingredients-warning-${productCounter}" class="alert alert-warning mb-2" style="display: none;">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Recuerda aceptar cada insumo antes de continuar dando clic en la palomita</strong>
                </div>
                <div id="ingredients-pending-${productCounter}" class="mb-2" style="display: none;">
                    <span class="badge bg-warning">
                        <i class="fas fa-clock me-1"></i>
                        <span id="pending-count-${productCounter}">0</span> insumo(s) pendiente(s) de aceptar
                    </span>
                </div>
                <div class="ingredients-list-${productCounter} mb-3"></div>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addIngredientToProduct('${productCounter}')" id="addIngredientBtn-${productCounter}">
                    <i class="fas fa-plus me-2"></i>
                    Agregar Insumo
                </button>
                
                <div class="mt-3 alert alert-info" id="product-cost-alert-${productCounter}">
                    <div style="display: none;">
                        <strong class="product-cost-label">Costo Variable Total del Producto:</strong> 
                        <span class="product-total-cost-${productCounter}">$0.00</span>
                        <span class="product-sale-price-info-${productCounter}" style="display: none;"></span>
                    </div>
                    <div id="cost-warning-${productCounter}" class="mt-2">
                        <div class="fw-bold text-primary mb-2">Resumen financiero del producto: Producto</div>
                        <div class="mb-2">
                            <div class="fw-semibold">Precio de Venta (PV): $0.00</div>
                            <div class="small fst-italic text-muted">Importe que paga el cliente por 1 unidad.</div>
                        </div>
                        <div class="mb-2">
                            <div class="fw-semibold">Costo Variable Unitario (CVu): $0.00</div>
                            <div class="small fst-italic text-muted">Costo de insumos por 1 unidad (ingredientes/consumibles). No incluye costos fijos.</div>
                        </div>
                        <div class="mb-2">
                            <div class="fw-semibold">Participación del Costo Variable en el Precio (CVu / PV): 0.00%</div>
                            <div class="small fst-italic text-muted">Indica qué parte del precio de venta (PV) se destina a cubrir el costo de insumos (CVu).</div>
                        </div>
                        <div class="mb-2">
                            <div class="fw-semibold">Utilidad antes de Costos Fijos (UACF): $0.00</div>
                            <div class="small fst-italic text-muted">Es lo que queda por unidad después de pagar insumos (CVu); sirve para cubrir costos fijos y, si sobra, se convierte en utilidad neta.</div>
                        </div>
                        <div class="mb-2">
                            <div class="fw-semibold">Utilidad antes de Costos Fijos sobre Venta (UACF / PV): 0.00%</div>
                            <div class="small fst-italic text-muted">Indica el porcentaje del precio de venta (PV) que queda disponible tras cubrir los insumos (CVu).</div>
                        </div>
                        <div>
                            <div class="fw-semibold">Markup o Margen sobre Costo (MK): 0.00%</div>
                            <div class="small fst-italic text-muted">Indica cuánto se incrementa el costo de insumos (CVu) para formar el precio de venta (PV). (Se calcula sobre costo: (PV - CVu) / CVu).</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const container = document.getElementById('productsContainer');
    
    // Solo limpiar si existe el botón "Agregar Primer Producto" (no el botón "Agregar Producto")
    // Buscar el botón "Agregar Primer Producto" específicamente
    const allButtons = container.querySelectorAll('button');
    let hasFirstProductBtn = false;
    let firstBtnElement = null;
    
    allButtons.forEach(btn => {
        if (btn.textContent.includes('Agregar Primer Producto')) {
            hasFirstProductBtn = true;
            firstBtnElement = btn;
        }
    });
    
    // Solo limpiar el contenedor si es el primer producto (cuando hay botón "Agregar Primer Producto")
    if (hasFirstProductBtn && firstBtnElement) {
        container.innerHTML = '';
    }
    
    // Remover el botón "Agregar Producto" si existe para moverlo al final después
    const addBtnContainer = document.getElementById('addProductBtnContainer');
    if (addBtnContainer) {
        addBtnContainer.remove();
    }
    
    container.insertAdjacentHTML('beforeend', productHtml);
    
    // Calcular el resto del porcentaje disponible para auto-llenar como sugerencia
    const total = calculateTotalMixPercentage();
    const remaining = 100 - total;
    const suggestedPercentage = remaining > 0 ? remaining.toFixed(2) : 0;
    
    // Agregar botón "Agregar Producto" siempre al final de la lista
    const addProductBtnHtml = `
        <div class="text-center my-3" id="addProductBtnContainer">
            <button type="button" class="btn btn-outline-primary" onclick="addProduct()" id="addProductBtn" disabled>
                <i class="fas fa-plus me-2"></i>
                Agregar Producto
            </button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', addProductBtnHtml);
    
    // Actualizar el campo de porcentaje con la sugerencia
    const mixInput = document.querySelector(`#${productId} .product-mix`);
    if (mixInput) {
        mixInput.setAttribute('data-suggested-value', suggestedPercentage);
        mixInput.placeholder = suggestedPercentage > 0 ? `Sugerencia: ${suggestedPercentage}%` : '0';
        
        // Mostrar sugerencia en el texto pequeño (se actualizará en tiempo real)
        const suggestedText = document.querySelector(`.suggested-percentage-${productCounter}`);
        if (suggestedText && suggestedPercentage > 0) {
            suggestedText.textContent = `Sugerencia: ${suggestedPercentage}% (resto disponible). `;
            suggestedText.className = `text-primary fw-bold suggested-percentage-${productCounter}`;
        }
        
        // Si es el primer producto, auto-completar a 100%
        if (productCounter === 1) {
            mixInput.value = 100;
            mixInput.setAttribute('data-auto-completed', 'true');
            mixInput.setAttribute('data-last-auto-value', '100');
            validateMixPercentage(productCounter, mixInput);
        } else if (suggestedPercentage > 0) {
            // Para productos siguientes, solo mostrar como sugerencia (placeholder)
            mixInput.value = '';
        }
    }
    
    // Agregar event listeners para validar cuando se complete el producto
    const productCard = document.getElementById(productId);
    if (productCard) {
        const nameInput = productCard.querySelector('.product-name');
        const priceInput = productCard.querySelector('.product-price');
        const descriptionInput = productCard.querySelector('.product-description');
        const mixInput = productCard.querySelector('.product-mix');
        
        const validateProductComplete = () => {
            // Usar la función global para validar el último producto
            validateLastProductComplete();
        };
        
        if (nameInput) {
            nameInput.addEventListener('input', function() {
                markUnsavedChanges();
                validateProductComplete();
                updateTotalProductCost(productCounter); // Actualizar resumen financiero
                updateProductsSummary(); // Actualizar resumen cuando cambia el nombre
            });
        }
        if (priceInput) {
            priceInput.addEventListener('input', function() {
                markUnsavedChanges();
                validateProductComplete();
                calculateProductCost(productCounter); // Recalcular costos y resumen
                updateProductsSummary(); // Actualizar resumen cuando cambia el precio
            });
            priceInput.addEventListener('change', function() {
                markUnsavedChanges();
                validateProductComplete();
                calculateProductCost(productCounter); // Recalcular costos y resumen
                updateProductsSummary(); // Actualizar resumen cuando cambia el precio
            });
        }
        if (descriptionInput) {
            descriptionInput.addEventListener('input', function() {
                markUnsavedChanges();
                validateProductComplete();
            });
        }
        if (mixInput) {
            mixInput.addEventListener('input', function() {
                markUnsavedChanges();
                validateProductComplete();
                validateMixPercentage(productCounter, this);
                updateSuggestedPercentage(); // Actualizar porcentaje restante en tiempo real
            });
            mixInput.addEventListener('change', function() {
                markUnsavedChanges();
                validateProductComplete();
                validateMixPercentage(productCounter, this);
                updateSuggestedPercentage(); // Actualizar porcentaje restante en tiempo real
            });
        }
        
        // Observar cambios en los insumos para validar
        const ingredientsContainer = productCard.querySelector(`.ingredients-list-${productCounter}`);
        if (ingredientsContainer) {
            // Usar MutationObserver para detectar cuando se agregan o eliminan insumos
            const observer = new MutationObserver(() => {
                validateLastProductComplete();
            });
            observer.observe(ingredientsContainer, { childList: true, subtree: true });
        }
    }
    
    // Mover el botón "Agregar Producto" al final de la lista
    moveAddProductButtonToEnd();
    
    // Inicializar indicador después de agregar producto
    setTimeout(() => {
        updateMixPercentageIndicator();
        updateSuggestedPercentage();
        validateLastProductComplete();
        updateProductsSummary(); // Actualizar resumen
    }, 50);
    
    // Configurar listeners para detectar cambios (autoguardado)
    setupProductChangeListeners(productCounter);
    
    productsData.push({
        id: productId,
        name: '',
        description: '',
        sale_price: 0,
        mix_percentage: 0,
        ingredients: []
    });

    } finally {
        setTimeout(() => {
            isAddingProduct = false;
        }, 50);
    }
}

function removeProduct(productId) {
    if (!confirm('¿Eliminar este producto?')) {
        return;
    }
    
    // Buscar el producto en productsData para obtener su db_id
    const productData = productsData.find(p => p.id === productId);
    const dbProductId = productData ? productData.db_id : null;
    
    // Si el producto existe en la base de datos, eliminarlo
    if (dbProductId && currentProjectId) {
        fetch(`api/products.php?id=${dbProductId}`, {
            method: 'DELETE',
            headers: {'Content-Type': 'application/json'}
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Producto eliminado de la base de datos:', dbProductId);
            } else {
                console.error('Error al eliminar producto de la base de datos:', data.error);
                alert('El producto se eliminó de la vista, pero hubo un error al eliminarlo de la base de datos. Recarga la página.');
            }
        })
        .catch(error => {
            console.error('Error al eliminar producto:', error);
            alert('El producto se eliminó de la vista, pero hubo un error al eliminarlo de la base de datos. Recarga la página.');
        });
    }
    
    // Eliminar del DOM
    const productElement = document.getElementById(productId);
    if (productElement) {
        productElement.remove();
    }
    
    // Eliminar de productsData
    productsData = productsData.filter(p => p.id !== productId);
    
    // Remover botón "Agregar Producto" si existe
    const addBtnContainer = document.getElementById('addProductBtnContainer');
    if (addBtnContainer) {
        addBtnContainer.remove();
    }
    
    if (productsData.length === 0) {
        document.getElementById('productsContainer').innerHTML = `
            <div class="text-center py-4">
                <button type="button" class="btn btn-primary" onclick="addProduct()">
                    <i class="fas fa-plus me-2"></i>
                    Agregar Primer Producto
                </button>
            </div>
        `;
        // Remover botón "Agregar Producto" si existe
        const addBtnContainer = document.getElementById('addProductBtnContainer');
        if (addBtnContainer) {
            addBtnContainer.remove();
        }
        updateMixPercentageIndicator();
        updateProductsSummary(); // Actualizar resumen
    } else {
        // Si no existe el botón "Agregar Producto", agregarlo
        if (!document.getElementById('addProductBtnContainer')) {
            const container = document.getElementById('productsContainer');
            const addProductBtnHtml = `
                <div class="text-center my-3" id="addProductBtnContainer">
                    <button type="button" class="btn btn-outline-primary" onclick="addProduct()" id="addProductBtn" disabled>
                        <i class="fas fa-plus me-2"></i>
                        Agregar Producto
                    </button>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', addProductBtnHtml);
        }
        
        // Recalcular porcentajes y auto-completar si es necesario
        updateMixPercentageIndicator();
        updateProductsSummary(); // Actualizar resumen
        if (autoCompleteEnabled) {
            setTimeout(() => {
                autoCompleteLastProductMix();
            }, 100);
        }
    }
}

function addIngredientToProduct(productIndex) {
    if (ingredientsList.length === 0) {
        alert('Primero debes registrar insumos en el paso anterior');
        return;
    }
    
    const ingredientId = 'ing_' + productIndex + '_' + Date.now();
    const ingredientsContainer = document.querySelector(`.ingredients-list-${productIndex}`);
    
    // Obtener insumos ya seleccionados en este producto
    const productCard = document.querySelector(`#product_${productIndex}`);
    const existingIngredients = [];
    if (productCard) {
        const selectedIngredients = productCard.querySelectorAll('.ingredient-select');
        selectedIngredients.forEach(select => {
            if (select.value) {
                existingIngredients.push(select.value);
            }
        });
    }
    
    // Filtrar insumos disponibles (excluir los ya seleccionados)
    const availableIngredients = ingredientsList.filter(ing => !existingIngredients.includes(ing.id.toString()));
    
    if (availableIngredients.length === 0) {
        alert('Todos los insumos han sido agregados a este producto');
        return;
    }
    
    const ingredientHtml = `
        <div class="card mb-2 ingredient-item" id="${ingredientId}">
            <div class="card-body p-2">
                <div class="row g-2">
                    <div class="col-md-4">
                        <select class="form-select form-select-sm ingredient-select" 
                                id="select-${ingredientId}"
                                onchange="updateIngredientUnit('${ingredientId}', this.value); validateIngredientFields('${ingredientId}', '${productIndex}')">
                            <option value="">Seleccionar Insumo...</option>
                            ${availableIngredients.map(ing => `
                                <option value="${ing.id}" 
                                        data-unit-id="${ing.measure_unit_id}"
                                        data-unit-symbol="${ing.unit_symbol}"
                                        data-unit-price="${ing.unit_price}">
                                    ${ing.name}
                                </option>
                            `).join('')}
                        </select>
                    </div>
                    <div class="col-md-3">
                    <input type="number" class="form-control form-control-sm ingredient-quantity" 
                           id="quantity-${ingredientId}"
                           step="0.001" min="0.001" placeholder="Cantidad" 
                           onchange="calculateProductCost('${productIndex}'); validateIngredientFields('${ingredientId}', '${productIndex}')"
                           oninput="calculateProductCost('${productIndex}'); validateIngredientFields('${ingredientId}', '${productIndex}')">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select form-select-sm ingredient-unit" 
                                id="unit-${ingredientId}"
                                onchange="calculateProductCost('${productIndex}'); validateIngredientFields('${ingredientId}', '${productIndex}')">
                            <option value="">Unidad...</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-success accept-ingredient-btn" 
                                    id="accept-ingredient-${ingredientId}" 
                                    onclick="acceptIngredient('${ingredientId}', '${productIndex}')" 
                                    disabled
                                    title="Aceptar insumo">
                                <i class="fas fa-check"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeIngredientFromProduct('${ingredientId}', '${productIndex}')" title="Eliminar insumo">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <small class="text-muted ingredient-cost">Costo Variable Unitario: $0.00</small>
                <div class="ingredient-accept-message mt-1" id="accept-message-${ingredientId}" style="display: none;">
                    <small class="text-warning">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        Debes aceptar este insumo para continuar
                    </small>
                </div>
            </div>
        </div>
    `;
    
    ingredientsContainer.insertAdjacentHTML('beforeend', ingredientHtml);
    
    // Configurar listeners para detectar cambios (autoguardado)
    const newIngredientElement = document.getElementById(ingredientId);
    setupIngredientChangeListeners(newIngredientElement);
    
    // Deshabilitar el botón "Agregar Insumo" cuando se agrega un insumo
    const addIngredientBtn = document.getElementById(`addIngredientBtn-${productIndex}`);
    if (addIngredientBtn) {
        addIngredientBtn.disabled = true;
    }
    
    // Cargar unidades disponibles
    loadUnitsForIngredient(ingredientId);
    
    // Validar campos del insumo después de cargar
    setTimeout(() => {
        validateIngredientFields(ingredientId, productIndex);
        validateLastProductComplete();
        updatePendingIngredientsCount(productIndex);
        validateProductsForContinue();
    }, 100);
}

function loadUnitsForIngredient(ingredientId) {
    const ingredientCard = document.getElementById(ingredientId);
    if (!ingredientCard) return;
    
    const select = ingredientCard.querySelector('.ingredient-select');
    const unitSelect = ingredientCard.querySelector('.ingredient-unit');
    const option = select.options[select.selectedIndex];
    const unitId = option?.dataset?.unitId || '';
    const unitSymbol = option?.dataset?.unitSymbol || '';
    
    unitSelect.innerHTML = '';
    
    if (unitId && unitSymbol) {
        const newOption = document.createElement('option');
        newOption.value = unitId;
        newOption.textContent = unitSymbol;
        newOption.selected = true;
        unitSelect.appendChild(newOption);
        unitSelect.value = unitId;
    }
    
    // Sin conversiones: bloquear selector para mantener unidad base
    unitSelect.disabled = true;
}

function updateIngredientUnit(ingredientId, ingredientSelectValue) {
    const ingredientCard = document.getElementById(ingredientId);
    if (!ingredientCard) return;
    
    const select = ingredientCard.querySelector('.ingredient-select');
    const option = select.options[select.selectedIndex];
    const unitId = option.dataset.unitId;
    const unitSymbol = option.dataset.unitSymbol;
    const previousIngredientId = ingredientCard.dataset.selectedIngredientId || '';
    let savedUnitId = ingredientCard.dataset.savedUnitId || '';
    
    // Si cambió el insumo, limpiar unidad guardada para evitar arrastre
    if (previousIngredientId && previousIngredientId !== ingredientSelectValue) {
        savedUnitId = '';
        delete ingredientCard.dataset.savedUnitId;
    }
    ingredientCard.dataset.selectedIngredientId = ingredientSelectValue;
    
    if (unitId) {
        const unitSelect = ingredientCard.querySelector('.ingredient-unit');
        unitSelect.innerHTML = '';
        
        const newOption = document.createElement('option');
        newOption.value = unitId;
        newOption.textContent = unitSymbol;
        newOption.selected = true;
        unitSelect.appendChild(newOption);
        
        // Respetar unidad guardada si existe; si no, usar la base del insumo
        const hasSavedOption = savedUnitId && unitSelect.querySelector(`option[value="${savedUnitId}"]`);
        const preferredUnitId = hasSavedOption ? savedUnitId : unitId;
        unitSelect.value = preferredUnitId;
        ingredientCard.dataset.savedUnitId = unitSelect.value;
        
        // Sin conversiones: bloquear selector para mantener unidad base
        unitSelect.disabled = true;
    }
    
    const productIndex = ingredientId.split('_')[1];
    calculateProductCost(productIndex);
    // Validar campos después de actualizar la unidad
    validateIngredientFields(ingredientId, productIndex);
}

// Función para validar campos del insumo y habilitar/deshabilitar la palomita
function validateIngredientFields(ingredientId, productIndex) {
    const ingredientCard = document.getElementById(ingredientId);
    if (!ingredientCard) return;
    
    const select = ingredientCard.querySelector('.ingredient-select');
    const quantity = ingredientCard.querySelector('.ingredient-quantity');
    const unit = ingredientCard.querySelector('.ingredient-unit');
    const acceptBtn = document.getElementById(`accept-ingredient-${ingredientId}`);
    const acceptMessage = document.getElementById(`accept-message-${ingredientId}`);
    
    if (select && quantity && unit && acceptBtn) {
        const hasSelect = select.value && select.value !== '';
        const hasQuantity = parseFloat(quantity.value) > 0;
        const hasUnit = unit.value && unit.value !== '';
        
        // Habilitar la palomita solo si todos los campos están llenos
        acceptBtn.disabled = !(hasSelect && hasQuantity && hasUnit);
        
        // Mostrar/ocultar mensaje de aceptación
        if (acceptMessage) {
            const isAccepted = ingredientCard.getAttribute('data-accepted') === 'true';
            if (!isAccepted && (hasSelect || hasQuantity || hasUnit)) {
                acceptMessage.style.display = 'block';
            } else if (isAccepted) {
                acceptMessage.style.display = 'none';
            }
        }
    }
}

// Función para actualizar el contador de insumos pendientes
function updatePendingIngredientsCount(productIndex) {
    const productCard = document.querySelector(`#product_${productIndex}`);
    if (!productCard) return;
    
    const ingredientsContainer = productCard.querySelector(`.ingredients-list-${productIndex}`);
    if (!ingredientsContainer) return;
    
    const allIngredients = ingredientsContainer.querySelectorAll('.ingredient-item');
    const pendingIngredients = Array.from(allIngredients).filter(item => {
        return item.getAttribute('data-accepted') !== 'true';
    });
    
    const pendingCount = pendingIngredients.length;
    const pendingBadge = document.getElementById(`ingredients-pending-${productIndex}`);
    const pendingCountSpan = document.getElementById(`pending-count-${productIndex}`);
    const warningDiv = document.getElementById(`ingredients-warning-${productIndex}`);
    
    if (pendingBadge && pendingCountSpan) {
        if (pendingCount > 0) {
            pendingBadge.style.display = 'block';
            pendingCountSpan.textContent = pendingCount;
            if (warningDiv) {
                warningDiv.style.display = 'block';
            }
        } else {
            pendingBadge.style.display = 'none';
            if (warningDiv) {
                warningDiv.style.display = 'none';
            }
        }
    }
}

// Función para aceptar el insumo
function acceptIngredient(ingredientId, productIndex) {
    const ingredientCard = document.getElementById(ingredientId);
    if (!ingredientCard) return;
    
    // Marcar el insumo como aceptado
    ingredientCard.setAttribute('data-accepted', 'true');
    ingredientCard.classList.add('border-success');
    ingredientCard.classList.remove('border-warning');
    
    // Ocultar mensaje de aceptación
    const acceptMessage = document.getElementById(`accept-message-${ingredientId}`);
    if (acceptMessage) {
        acceptMessage.style.display = 'none';
    }
    
    // Reemplazar la palomita con botón de editar
    const acceptBtn = document.getElementById(`accept-ingredient-${ingredientId}`);
    if (acceptBtn) {
        acceptBtn.outerHTML = `
            <button type="button" class="btn btn-sm btn-outline-primary edit-ingredient-btn" 
                    id="edit-ingredient-${ingredientId}" 
                    onclick="editIngredient('${ingredientId}', '${productIndex}')" 
                    title="Editar insumo">
                <i class="fas fa-edit"></i>
            </button>
        `;
    }
    
    // Deshabilitar los campos del insumo
    const select = ingredientCard.querySelector('.ingredient-select');
    const quantity = ingredientCard.querySelector('.ingredient-quantity');
    const unit = ingredientCard.querySelector('.ingredient-unit');
    
    if (select) select.disabled = true;
    if (quantity) quantity.disabled = true;
    if (unit) unit.disabled = true;
    
    // Habilitar el botón "Agregar Insumo"
    const addIngredientBtn = document.getElementById(`addIngredientBtn-${productIndex}`);
    if (addIngredientBtn) {
        addIngredientBtn.disabled = false;
    }
    
    // Actualizar contador de insumos pendientes
    updatePendingIngredientsCount(productIndex);
    
    // Actualizar resumen de productos
    calculateProductCost(productIndex);
    updateProductsSummary();
    
    // Validar si el producto está completo y si se puede continuar
    validateLastProductComplete();
    validateProductsForContinue();
}

// Función para editar un insumo aceptado
function editIngredient(ingredientId, productIndex) {
    const ingredientCard = document.getElementById(ingredientId);
    if (!ingredientCard) return;
    
    // Quitar el estado de aceptado
    ingredientCard.setAttribute('data-accepted', 'false');
    ingredientCard.classList.remove('border-success');
    ingredientCard.classList.add('border-warning');
    
    // Mostrar mensaje de aceptación
    const acceptMessage = document.getElementById(`accept-message-${ingredientId}`);
    if (acceptMessage) {
        acceptMessage.style.display = 'block';
    }
    
    // Reemplazar botón de editar con palomita
    const editBtn = document.getElementById(`edit-ingredient-${ingredientId}`);
    if (editBtn) {
        editBtn.outerHTML = `
            <button type="button" class="btn btn-sm btn-success accept-ingredient-btn" 
                    id="accept-ingredient-${ingredientId}" 
                    onclick="acceptIngredient('${ingredientId}', '${productIndex}')" 
                    title="Aceptar insumo">
                <i class="fas fa-check"></i>
            </button>
        `;
    }
    
    // Habilitar los campos del insumo
    const select = ingredientCard.querySelector('.ingredient-select');
    const quantity = ingredientCard.querySelector('.ingredient-quantity');
    const unit = ingredientCard.querySelector('.ingredient-unit');
    
    if (select) select.disabled = false;
    if (quantity) quantity.disabled = false;
    if (unit) unit.disabled = true;
    
    // Validar campos para habilitar la palomita
    validateIngredientFields(ingredientId, productIndex);
    
    // Actualizar contador de insumos pendientes
    updatePendingIngredientsCount(productIndex);
    
    // Actualizar resumen de productos
    updateTotalProductCost(productIndex);
    updateProductsSummary();
    
    // Validar si se puede continuar
    validateProductsForContinue();
}

function removeIngredientFromProduct(ingredientId, productIndex) {
    const ingredientCard = document.getElementById(ingredientId);
    const wasAccepted = ingredientCard && ingredientCard.getAttribute('data-accepted') === 'true';
    
    document.getElementById(ingredientId).remove();
    calculateProductCost(productIndex);
    
    // Si el insumo eliminado estaba aceptado, habilitar el botón "Agregar Insumo"
    // Si no había insumos aceptados, también habilitarlo
    const ingredientsContainer = document.querySelector(`.ingredients-list-${productIndex}`);
    const acceptedIngredients = ingredientsContainer ? 
        ingredientsContainer.querySelectorAll('[data-accepted="true"]') : [];
    
    const addIngredientBtn = document.getElementById(`addIngredientBtn-${productIndex}`);
    if (addIngredientBtn) {
        // Si no hay insumos aceptados, habilitar el botón
        if (acceptedIngredients.length === 0) {
            addIngredientBtn.disabled = false;
        }
    }
    
    // Actualizar contador de insumos pendientes
    updatePendingIngredientsCount(productIndex);
    
    // Actualizar resumen de productos
    updateProductsSummary();
    
    // Validar si el producto está completo después de eliminar insumo
    validateLastProductComplete();
    validateProductsForContinue();
}

function formatCurrency(value) {
    const numericValue = isNaN(value) ? 0 : Number(value);
    return numericValue.toFixed(2);
}

async function calculateProductCost(productIndex) {
    const productCard = document.querySelector(`#product_${productIndex}`);
    if (!productCard) return;
    
    setProductLoading(productIndex, true);
    const ingredients = productCard.querySelectorAll('.ingredient-item');
    
    // Cargar equivalencias una sola vez (cacheado)
    const unitsData = await getUnitsData();
    
    for (const ingredient of ingredients) {
        const select = ingredient.querySelector('.ingredient-select');
        const quantity = parseFloat(ingredient.querySelector('.ingredient-quantity').value) || 0;
        const unitSelect = ingredient.querySelector('.ingredient-unit');
        const unitId = unitSelect.value;
        
        if (select.value && quantity > 0 && unitId) {
            const option = select.options[select.selectedIndex];
            const baseUnitId = option.dataset.unitId;
            const unitPriceRaw = parseFloat(option.dataset.unitPrice) || 0;
            
            // Calcular conversión si es necesario
            let conversionFactor = 1;
            if (unitId != baseUnitId) {
                const equivalence = unitsData.equivalences.find(eq => 
                    (eq.from_unit_id == unitId && eq.to_unit_id == baseUnitId) ||
                    (eq.from_unit_id == baseUnitId && eq.to_unit_id == unitId)
                );
                if (equivalence) {
                    if (equivalence.from_unit_id == unitId) {
                        conversionFactor = parseFloat(equivalence.conversion_factor);
                    } else {
                        conversionFactor = 1 / parseFloat(equivalence.conversion_factor);
                    }
                }
            }
            
            const calculatedQuantity = quantity * conversionFactor;
            const unitCostRaw = calculatedQuantity * unitPriceRaw;
            
            ingredient.dataset.unitCostRaw = unitCostRaw.toString();
            ingredient.querySelector('.ingredient-cost').textContent = 
                `Costo Variable Unitario: $${formatCurrency(unitCostRaw)}`;
        } else {
            ingredient.dataset.unitCostRaw = '0';
            ingredient.querySelector('.ingredient-cost').textContent = `Costo Variable Unitario: $0.00`;
        }
    }
    
    setProductLoading(productIndex, false);
    updateTotalProductCost(productIndex);
    updatePendingIngredientsCount(productIndex);
    validateProductsForContinue();
    updateProductsSummary(); // Actualizar resumen
}

function updateTotalProductCost(productIndex) {
    const productCard = document.querySelector(`#product_${productIndex}`);
    if (!productCard) return;
    
    const ingredients = productCard.querySelectorAll('.ingredient-item');
    let totalCostRaw = 0;
    
    // Solo contar insumos aceptados
    ingredients.forEach(ingredient => {
        const isAccepted = ingredient.getAttribute('data-accepted') === 'true';
        if (isAccepted) {
            const unitCostRaw = parseFloat(ingredient.dataset.unitCostRaw || '0') || 0;
            totalCostRaw += unitCostRaw;
        }
    });
    
    // Obtener nombre del producto y precio de venta
    const productName = productCard.querySelector('.product-name').value.trim() || 'Producto';
    const priceInput = productCard.querySelector('.product-price');
    const salePrice = parseFloat(priceInput ? priceInput.value : 0) || 0;
    
    // Actualizar el texto completo incluyendo el nombre
    const costLabel = productCard.querySelector('.product-cost-label');
    const costSpan = productCard.querySelector(`.product-total-cost-${productIndex}`);
    const salePriceInfo = productCard.querySelector(`.product-sale-price-info-${productIndex}`);
    const warningDiv = document.getElementById(`cost-warning-${productIndex}`);
    const costAlert = document.getElementById(`product-cost-alert-${productIndex}`);
    
    if (costLabel && costSpan) {
        const costHeader = costLabel.parentElement;
        if (costHeader) {
            costHeader.style.display = 'none';
        }
    }
    
    // Mostrar precio de venta siempre
    if (salePriceInfo) {
        salePriceInfo.style.display = 'none';
        salePriceInfo.innerHTML = '';
    }
    
    const marginAmountRaw = salePrice - totalCostRaw;
    const marginPercentOnCost = totalCostRaw > 0 ? (marginAmountRaw / totalCostRaw) * 100 : 0;
    const costShareOnSale = salePrice > 0 ? (totalCostRaw / salePrice) * 100 : 0;
    const uacfOnSale = salePrice > 0 ? (marginAmountRaw / salePrice) * 100 : 0;
    
    const financialLinesHtml = `
        <div class="fw-bold text-primary mb-2">Resumen financiero del producto: ${productName}</div>
        <div class="mb-2">
            <div class="fw-semibold">Precio de Venta (PV): $${formatCurrency(salePrice)}</div>
            <div class="small fst-italic text-muted">Importe que paga el cliente por 1 unidad.</div>
        </div>
        <div class="mb-2">
            <div class="fw-semibold">Costo Variable Unitario (CVu): $${formatCurrency(totalCostRaw)}</div>
            <div class="small fst-italic text-muted">Costo de insumos por 1 unidad (ingredientes/consumibles). No incluye costos fijos.</div>
        </div>
        <div class="mb-2">
            <div class="fw-semibold">Participación del Costo Variable en el Precio (CVu / PV): ${costShareOnSale.toFixed(2)}%</div>
            <div class="small fst-italic text-muted">Indica qué parte del precio de venta (PV) se destina a cubrir el costo de insumos (CVu).</div>
        </div>
        <div class="mb-2">
            <div class="fw-semibold">Utilidad antes de Costos Fijos (UACF): $${formatCurrency(marginAmountRaw)}</div>
            <div class="small fst-italic text-muted">Es lo que queda por unidad después de pagar insumos (CVu); sirve para cubrir costos fijos y, si sobra, se convierte en utilidad neta.</div>
        </div>
        <div class="mb-2">
            <div class="fw-semibold">Utilidad antes de Costos Fijos sobre Venta (UACF / PV): ${uacfOnSale.toFixed(2)}%</div>
            <div class="small fst-italic text-muted">Indica el porcentaje del precio de venta (PV) que queda disponible tras cubrir los insumos (CVu).</div>
        </div>
        <div>
            <div class="fw-semibold">Markup o Margen sobre Costo (MK): ${marginPercentOnCost.toFixed(2)}%</div>
            <div class="small fst-italic text-muted">Indica cuánto se incrementa el costo de insumos (CVu) para formar el precio de venta (PV). (Se calcula sobre costo: (PV - CVu) / CVu).</div>
        </div>
    `;
    
    // Calcular porcentaje de costo vs precio de venta y mostrar advertencia
    if (warningDiv && costAlert) {
        const costPercentage = salePrice > 0 ? (totalCostRaw / salePrice) * 100 : 0;
        const profitMargin = salePrice > 0 ? ((salePrice - totalCostRaw) / salePrice) * 100 : 0;
        
        // Remover clases de alerta anteriores
        costAlert.classList.remove('alert-warning', 'alert-danger');
        costAlert.classList.add('alert-info');
        
        if (salePrice > 0 && totalCost > 0) {
            if (costPercentage >= 85) {
                // Advertencia roja desde 85%
                costAlert.classList.remove('alert-info');
                costAlert.classList.add('alert-danger');
            } else if (costPercentage >= 65) {
                // Advertencia amarilla desde 65%
                costAlert.classList.remove('alert-info');
                costAlert.classList.add('alert-warning');
            }
        }
        
        warningDiv.innerHTML = financialLinesHtml;
        warningDiv.style.display = 'block';
    }
    
    // Actualizar resumen de productos
    updateProductsSummary();
}

// Función para actualizar el resumen de productos en tiempo real
function updateProductsSummary() {
    const summaryContainer = document.getElementById('productsSummary');
    if (!summaryContainer) return;
    
    const products = document.querySelectorAll('[id^="product_"]');
    
    if (products.length === 0) {
        summaryContainer.innerHTML = `
            <div class="text-center py-4 text-muted">
                <i class="fas fa-box-open fa-2x mb-2"></i>
                <p class="mb-0 small">No hay productos registrados</p>
            </div>
        `;
        return;
    }
    
    let summaryHtml = '<div class="list-group list-group-flush">';
    
    products.forEach((productCard, index) => {
        const productIndex = productCard.id.replace('product_', '');
        const name = productCard.querySelector('.product-name')?.value.trim() || 'Sin nombre';
        const price = parseFloat(productCard.querySelector('.product-price')?.value) || 0;
        const mix = parseFloat(productCard.querySelector('.product-mix')?.value) || 0;
        
        // Calcular costo variable total (usar valor numérico ya calculado)
        let totalCostRaw = 0;
        const ingredients = productCard.querySelectorAll('.ingredient-item');
        ingredients.forEach(ingredient => {
            const isAccepted = ingredient.getAttribute('data-accepted') === 'true';
            if (isAccepted) {
                const unitCostRaw = parseFloat(ingredient.dataset.unitCostRaw || '0') || 0;
                totalCostRaw += unitCostRaw;
            }
        });
        
        summaryHtml += `
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="mb-0 fw-bold">${name}</h6>
                    <span class="badge bg-primary">${mix.toFixed(2)}%</span>
                </div>
                <div class="small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Costo Variable:</span>
                        <strong>$${formatCurrency(totalCostRaw)}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Precio Venta:</span>
                        <strong>$${formatCurrency(price)}</strong>
                    </div>
                </div>
            </div>
        `;
    });
    
    summaryHtml += '</div>';
    summaryContainer.innerHTML = summaryHtml;
}

// Variable global para controlar auto-completado
let autoCompleteEnabled = true;

// Función para calcular la suma total de porcentajes
function calculateTotalMixPercentage() {
    const mixInputs = document.querySelectorAll('.product-mix');
    let total = 0;
    mixInputs.forEach(input => {
        const value = parseFloat(input.value) || 0;
        total += value;
    });
    return total;
}

// Función para actualizar el indicador visual
function updateMixPercentageIndicator() {
    const total = calculateTotalMixPercentage();
    const badge = document.getElementById('mixPercentageBadge');
    const text = document.getElementById('mixPercentageText');
    const btnNext = document.getElementById('btn-next-3');
    const percentageError = document.getElementById('percentageError');
    const validationErrors = document.getElementById('validationErrors');
    
    if (!badge || !text || !btnNext) return;
    
    text.textContent = `Total: ${total.toFixed(2)}% / 100%`;
    
    // Cambiar color según el porcentaje
    badge.classList.remove('bg-danger', 'bg-warning', 'bg-info', 'bg-success');
    if (total < 33) {
        badge.classList.add('bg-danger');
    } else if (total < 66) {
        badge.classList.add('bg-warning');
    } else if (total < 100) {
        badge.classList.add('bg-info');
    } else if (total === 100) {
        badge.classList.add('bg-success');
    }
    
    // Mostrar/ocultar mensaje de error de porcentaje
    if (percentageError) {
        if (total !== 100) {
            percentageError.style.display = 'block';
            if (validationErrors) {
                validationErrors.style.display = 'flex';
            }
        } else {
            percentageError.style.display = 'none';
        }
    }
    
    // Habilitar/deshabilitar botón Continuar (solo si porcentajes = 100% Y todos los insumos aceptados)
    if (total === 100) {
        // Validar también que todos los insumos estén aceptados
        validateProductsForContinue();
    } else {
        btnNext.disabled = true;
    }
}

// Función para mover el botón "Agregar Producto" al final de la lista
function moveAddProductButtonToEnd() {
    const container = document.getElementById('productsContainer');
    const addBtnContainer = document.getElementById('addProductBtnContainer');
    
    if (container && addBtnContainer) {
        // Remover el botón de su posición actual
        addBtnContainer.remove();
        // Agregarlo al final del contenedor
        container.appendChild(addBtnContainer);
    }
}

// Función para validar si el último producto está completo y habilitar/deshabilitar botón "Agregar Producto"
function validateLastProductComplete() {
    const products = document.querySelectorAll('[id^="product_"]');
    if (products.length === 0) return;
    
    // Obtener el último producto
    const lastProduct = products[products.length - 1];
    const nameInput = lastProduct.querySelector('.product-name');
    const priceInput = lastProduct.querySelector('.product-price');
    const descriptionInput = lastProduct.querySelector('.product-description');
    const mixInput = lastProduct.querySelector('.product-mix');
    const addBtn = document.getElementById('addProductBtn');
    
    if (nameInput && priceInput && descriptionInput && mixInput && addBtn) {
        const name = nameInput.value.trim();
        const price = parseFloat(priceInput.value) || 0;
        const description = descriptionInput.value.trim();
        const mix = parseFloat(mixInput.value) || 0;
        
        // Verificar si hay al menos un insumo
        const ingredientItems = lastProduct.querySelectorAll('.ingredient-item');
        const hasIngredient = ingredientItems.length > 0 && Array.from(ingredientItems).some(item => {
            const select = item.querySelector('.ingredient-select');
            const quantity = parseFloat(item.querySelector('.ingredient-quantity').value) || 0;
            return select && select.value && quantity > 0;
        });
        
        // El botón se habilita cuando el último producto tiene:
        // - Nombre completo
        // - Precio > 0
        // - Descripción completa
        // - Porcentaje > 0
        // - Al menos un insumo
        addBtn.disabled = !(name && price > 0 && description && mix > 0 && hasIngredient);
    }
}

// Función para actualizar la sugerencia de porcentaje en todos los productos
// Función para actualizar la sugerencia de porcentaje y el porcentaje restante en tiempo real
function updateSuggestedPercentage() {
    const mixInputs = document.querySelectorAll('.product-mix');
    
    mixInputs.forEach(input => {
        const currentValue = parseFloat(input.value) || 0;
        const productIndex = input.getAttribute('data-product-index');
        
        // Calcular el resto disponible excluyendo el valor actual de este campo
        let otherTotal = 0;
        mixInputs.forEach(otherInput => {
            if (otherInput !== input) {
                otherTotal += parseFloat(otherInput.value) || 0;
            }
        });
        
        const remaining = 100 - otherTotal;
        const suggestedPercentage = remaining > 0 ? remaining.toFixed(2) : 0;
        
        // Actualizar placeholder solo si el campo está vacío o tiene 0
        if (currentValue === 0) {
            input.setAttribute('data-suggested-value', suggestedPercentage);
            input.placeholder = suggestedPercentage > 0 ? `Sugerencia: ${suggestedPercentage}%` : '0';
        }
        
        // Actualizar texto del porcentaje restante en tiempo real
        const remainingText = document.getElementById(`remaining-percentage-${productIndex}`);
        if (remainingText) {
            if (currentValue > 0) {
                const remainingForOthers = 100 - currentValue - otherTotal;
                if (remainingForOthers >= 0) {
                    remainingText.textContent = `Porcentaje restante para otros productos es de ${remainingForOthers.toFixed(2)}%`;
                    remainingText.className = 'text-primary fw-bold';
                } else {
                    remainingText.textContent = `⚠️ La suma de porcentajes excede 100%`;
                    remainingText.className = 'text-danger fw-bold';
                }
            } else {
                // Si el campo está vacío, mostrar sugerencia
                if (suggestedPercentage > 0) {
                    remainingText.textContent = `Sugerencia: ${suggestedPercentage}% (resto disponible)`;
                    remainingText.className = 'text-primary fw-bold';
                } else {
                    remainingText.textContent = '';
                }
            }
        }
    });
}

// Función para auto-completar el último producto con el resto del porcentaje
function autoCompleteLastProductMix() {
    if (!autoCompleteEnabled) return;
    
    const mixInputs = Array.from(document.querySelectorAll('.product-mix'));
    if (mixInputs.length === 0) return;
    
    // Encontrar el último producto con 0% o vacío que no haya sido editado manualmente
    let lastEmptyIndex = -1;
    for (let i = mixInputs.length - 1; i >= 0; i--) {
        const input = mixInputs[i];
        const value = parseFloat(input.value) || 0;
        const wasAutoCompleted = input.getAttribute('data-auto-completed') === 'true';
        
        if (value === 0 && wasAutoCompleted) {
            lastEmptyIndex = i;
            break;
        }
    }
    
    // Si no hay uno auto-completado, buscar el último con 0%
    if (lastEmptyIndex === -1) {
        for (let i = mixInputs.length - 1; i >= 0; i--) {
            const input = mixInputs[i];
            const value = parseFloat(input.value) || 0;
            if (value === 0) {
                lastEmptyIndex = i;
                break;
            }
        }
    }
    
    if (lastEmptyIndex === -1) return;
    
    const total = calculateTotalMixPercentage();
    const remaining = 100 - total;
    
    if (remaining > 0) {
        const lastInput = mixInputs[lastEmptyIndex];
        lastInput.value = remaining.toFixed(2);
        lastInput.setAttribute('data-auto-completed', 'true');
        lastInput.setAttribute('data-last-auto-value', remaining.toFixed(2));
        updateMixPercentageIndicator();
    }
}

// Función para validar el porcentaje de un producto específico
function validateMixPercentage(productIndex, inputElement) {
    const value = parseFloat(inputElement.value) || 0;
    
    // Validar que sea mayor a 0 y menor o igual a 100
    if (value <= 0 && inputElement.value !== '') {
        inputElement.setCustomValidity('El porcentaje debe ser mayor a 0% y menor o igual a 100%');
        inputElement.classList.add('is-invalid');
    } else if (value > 100) {
        inputElement.setCustomValidity('El porcentaje debe ser mayor a 0% y menor o igual a 100%');
        inputElement.classList.add('is-invalid');
    } else {
        inputElement.setCustomValidity('');
        inputElement.classList.remove('is-invalid');
    }
    
    // Si el usuario edita un campo auto-completado, desactivar auto-completado
    const lastAutoValue = inputElement.getAttribute('data-last-auto-value');
    if (inputElement.getAttribute('data-auto-completed') === 'true' && 
        inputElement.value !== lastAutoValue && 
        lastAutoValue !== null) {
        autoCompleteEnabled = false;
        inputElement.setAttribute('data-auto-completed', 'false');
    }
    
    // Actualizar indicador
    updateMixPercentageIndicator();
    
    // Actualizar sugerencias de porcentaje
    updateSuggestedPercentage();
    
    // Actualizar resumen de productos
    updateProductsSummary();
    
    // Validar si el producto está completo para habilitar botón "Agregar Producto"
    validateLastProductComplete();
    
    // Intentar auto-completar si está habilitado
    if (autoCompleteEnabled) {
        setTimeout(() => {
            autoCompleteLastProductMix();
        }, 100);
    }
    
    // Guardar el último valor auto-completado
    if (inputElement.getAttribute('data-auto-completed') === 'true') {
        inputElement.setAttribute('data-last-auto-value', inputElement.value);
    }
}

// Función para validar que todos los insumos estén aceptados en todos los productos
function validateProductsForContinue() {
    const products = document.querySelectorAll('[id^="product_"]');
    let allIngredientsAccepted = true;
    let productsWithPendingIngredients = [];
    
    products.forEach(productCard => {
        const productIndex = productCard.id.replace('product_', '');
        const ingredientsContainer = productCard.querySelector(`.ingredients-list-${productIndex}`);
        
        if (ingredientsContainer) {
            const allIngredients = ingredientsContainer.querySelectorAll('.ingredient-item');
            const pendingIngredients = Array.from(allIngredients).filter(item => {
                return item.getAttribute('data-accepted') !== 'true';
            });
            
            if (pendingIngredients.length > 0) {
                allIngredientsAccepted = false;
                const productName = productCard.querySelector('.product-name').value.trim() || `Producto ${productIndex}`;
                productsWithPendingIngredients.push(productName);
            }
        }
    });
    
    // Obtener elementos de mensajes de error
    const percentageError = document.getElementById('percentageError');
    const ingredientsError = document.getElementById('ingredientsError');
    const validationErrors = document.getElementById('validationErrors');
    const btnNext = document.getElementById('btn-next-3');
    const total = calculateTotalMixPercentage();
    
    // Mostrar/ocultar mensajes de error según corresponda
    if (percentageError && ingredientsError && validationErrors) {
        const hasPercentageError = total !== 100;
        const hasIngredientsError = !allIngredientsAccepted;
        
        // Mostrar mensaje de porcentaje si aplica
        if (hasPercentageError) {
            percentageError.style.display = 'block';
        } else {
            percentageError.style.display = 'none';
        }
        
        // Mostrar mensaje de insumos si aplica
        if (hasIngredientsError) {
            ingredientsError.style.display = 'block';
        } else {
            ingredientsError.style.display = 'none';
        }
        
        // Mostrar contenedor de errores si hay algún error
        if (hasPercentageError || hasIngredientsError) {
            validationErrors.style.display = 'flex';
        } else {
            validationErrors.style.display = 'none';
        }
    }
    
    // Deshabilitar botón continuar si hay errores
    if (btnNext) {
        if (!allIngredientsAccepted || total !== 100) {
            btnNext.disabled = true;
            // Construir mensaje del tooltip combinado si hay ambos errores
            let tooltipMessage = '';
            if (!allIngredientsAccepted && total !== 100) {
                tooltipMessage = 'Debes completar: La suma de porcentajes debe ser 100% y debes aceptar todos los insumos antes de continuar';
            } else if (!allIngredientsAccepted) {
                tooltipMessage = 'Debes aceptar todos los insumos antes de continuar';
            } else if (total !== 100) {
                tooltipMessage = 'La suma de porcentajes debe ser 100%';
            }
            btnNext.title = tooltipMessage;
        } else {
            btnNext.disabled = false;
            btnNext.title = '';
        }
    }
    
    return allIngredientsAccepted;
}

// Función para guardar productos silenciosamente (sin alertas)
function saveProductsSilently() {
    return new Promise((resolve, reject) => {
    // Validar que la suma sea 100%
    const total = calculateTotalMixPercentage();
    
    if (total !== 100) {
            reject(new Error('La suma de porcentajes debe ser 100%'));
            return;
        }
        
        // Validar que todos los insumos estén aceptados
        if (!validateProductsForContinue()) {
            reject(new Error('Debes aceptar todos los insumos antes de continuar'));
            return;
        }
        
        if (productsData.length === 0) {
            reject(new Error('Debes agregar al menos un producto'));
        return;
    }
    
        // Recopilar datos de productos
        const productsToSave = [];
        let hasErrors = false;
        
        productsData.forEach(productData => {
            const productCard = document.querySelector(`#${productData.id}`);
            if (!productCard) return;
            
            const name = productCard.querySelector('.product-name').value.trim();
            const price = parseFloat(productCard.querySelector('.product-price').value) || 0;
            const description = productCard.querySelector('.product-description').value.trim();
            const mix = parseFloat(productCard.querySelector('.product-mix').value) || 0;
            
            if (!name || price <= 0 || mix <= 0) {
                hasErrors = true;
                return;
            }
            
            // Recopilar ingredientes (solo los aceptados)
            const ingredients = [];
            const ingredientItems = productCard.querySelectorAll('.ingredient-item');
            
            ingredientItems.forEach(item => {
                // Solo incluir insumos aceptados
                const isAccepted = item.getAttribute('data-accepted') === 'true';
                if (!isAccepted) return;
                
                const select = item.querySelector('.ingredient-select');
                const quantity = parseFloat(item.querySelector('.ingredient-quantity').value) || 0;
                const unitSelect = item.querySelector('.ingredient-unit');
                
                if (select.value && quantity > 0 && unitSelect.value) {
                    ingredients.push({
                        ingredient_id: parseInt(select.value),
                        quantity: quantity,
                        unit_id: parseInt(unitSelect.value)
                    });
                }
            });
            
            // Verificar si el producto ya existe en la base de datos
            const dbProductId = productData.db_id || null;
            
            productsToSave.push({
                client_id: productData.id, // Mantener referencia al elemento en el DOM/productsData
                id: dbProductId, // ID de la base de datos si existe
                name: name,
                description: description,
                sale_price: price,
                expected_sales_mix_percentage: mix,
                ingredients: ingredients
            });
        });
        
        if (hasErrors) {
            reject(new Error('Por favor completa todos los campos obligatorios de los productos'));
            return;
        }
        
        // Guardar productos uno por uno
        let savedCount = 0;
        let hasSaveError = false;
        
        if (productsToSave.length === 0) {
            resolve();
            return;
        }
        
        productsToSave.forEach((product) => {
            // Si el producto tiene ID, actualizar (PUT), si no, crear (POST)
            const method = product.id ? 'PUT' : 'POST';
            const { client_id, ...productPayload } = product;
            
            fetch('api/products.php', {
                method: method,
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    project_id: currentProjectId,
                    ...productPayload
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data && data.id) {
                    const productEntry = productsData.find(p => p.id === client_id);
                    if (productEntry) {
                        productEntry.db_id = data.id;
                    }
                }
                savedCount++;
                if (savedCount === productsToSave.length && !hasSaveError) {
                    resolve();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                hasSaveError = true;
                reject(new Error('Error al guardar los productos'));
            });
        });
    });
}

function saveProducts() {
    // Validar que la suma sea 100%
    const total = calculateTotalMixPercentage();
    const percentageError = document.getElementById('percentageError');
    const ingredientsError = document.getElementById('ingredientsError');
    const validationErrors = document.getElementById('validationErrors');
    
    // Validar porcentajes
    const hasPercentageError = total !== 100;
    
    // Validar insumos
    const allIngredientsAccepted = validateProductsForContinue();
    const hasIngredientsError = !allIngredientsAccepted;
    
    // Mostrar mensajes de error según corresponda
    if (percentageError && ingredientsError && validationErrors) {
        if (hasPercentageError) {
            percentageError.style.display = 'block';
        } else {
            percentageError.style.display = 'none';
        }
        
        if (hasIngredientsError) {
            ingredientsError.style.display = 'block';
        } else {
            ingredientsError.style.display = 'none';
        }
        
        if (hasPercentageError || hasIngredientsError) {
            validationErrors.style.display = 'flex';
            // Scroll al mensaje de error
            validationErrors.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            validationErrors.style.display = 'none';
        }
    }
    
    // Si hay errores, no continuar
    if (hasPercentageError || hasIngredientsError) {
        return;
    }
    
    if (productsData.length === 0) {
        alert('Debes agregar al menos un producto');
        return;
    }
    
    // Recopilar datos de productos
    const productsToSave = [];
    let hasErrors = false;
    
    productsData.forEach(productData => {
        const productCard = document.querySelector(`#${productData.id}`);
        if (!productCard) return;
        
        const name = productCard.querySelector('.product-name').value.trim();
        const price = parseFloat(productCard.querySelector('.product-price').value) || 0;
        const description = productCard.querySelector('.product-description').value.trim();
        const mix = parseFloat(productCard.querySelector('.product-mix').value) || 0;
        
        if (!name || price <= 0 || mix <= 0) {
            hasErrors = true;
            return;
        }
        
        // Recopilar ingredientes (solo los aceptados)
        const ingredients = [];
        const ingredientItems = productCard.querySelectorAll('.ingredient-item');
        
        ingredientItems.forEach(item => {
            // Solo incluir insumos aceptados
            const isAccepted = item.getAttribute('data-accepted') === 'true';
            if (!isAccepted) return;
            
            const select = item.querySelector('.ingredient-select');
            const quantity = parseFloat(item.querySelector('.ingredient-quantity').value) || 0;
            const unitSelect = item.querySelector('.ingredient-unit');
            
            if (select.value && quantity > 0 && unitSelect.value) {
                ingredients.push({
                    ingredient_id: parseInt(select.value),
                    quantity: quantity,
                    unit_id: parseInt(unitSelect.value)
                });
            }
        });
        
        // Verificar si el producto ya existe en la base de datos
        const dbProductId = productData.db_id || null;
        
        productsToSave.push({
            client_id: productData.id, // Mantener referencia local
            id: dbProductId, // ID de la base de datos si existe
            name: name,
            description: description,
            sale_price: price,
            expected_sales_mix_percentage: mix,
            ingredients: ingredients
        });
    });
    
    if (hasErrors) {
        alert('Por favor completa todos los campos obligatorios de los productos');
        return;
    }
    
    // Guardar productos uno por uno
    let savedCount = 0;
    productsToSave.forEach((product) => {
        // Si el producto tiene ID, actualizar (PUT), si no, crear (POST)
        const method = product.id ? 'PUT' : 'POST';
        const { client_id, ...productPayload } = product;
        
        fetch('api/products.php', {
            method: method,
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                project_id: currentProjectId,
                ...productPayload
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data && data.id) {
                const productEntry = productsData.find(p => p.id === client_id);
                if (productEntry) {
                    productEntry.db_id = data.id;
                }
            }
            savedCount++;
            if (savedCount === productsToSave.length) {
                nextStep(4);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al guardar los productos');
        });
    });
}

async function loadProducts() {
    console.log('loadProducts: Llamado. currentProjectId:', currentProjectId, 'isLoadingProducts:', isLoadingProducts);
    
    if (!currentProjectId) {
        console.log('loadProducts: No hay currentProjectId, cancelando');
        return;
    }
    
    // Evitar cargas duplicadas
    if (isLoadingProducts) {
        console.log('loadProducts: Ya se están cargando productos, cancelando carga duplicada');
        return;
    }
    
    // Verificar si ya hay productos en el DOM antes de cargar
    const containerCheck = document.getElementById('productsContainer');
    if (containerCheck) {
        const existingProductsCheck = containerCheck.querySelectorAll('[id^="product_"]');
        if (existingProductsCheck.length > 0) {
            console.log('loadProducts: Ya hay productos en el DOM (' + existingProductsCheck.length + '), cancelando carga para evitar duplicados');
            return;
        }
    } else {
        console.log('loadProducts: Contenedor no existe aún en la verificación inicial');
    }
    
    console.log('loadProducts: Iniciando carga de productos para proyecto', currentProjectId);
    setGlobalLoading(true);
    
    // Verificar que el contenedor existe antes de continuar
    let container = document.getElementById('productsContainer');
    if (!container) {
        console.log('loadProducts: Contenedor no existe aún, esperando...');
        isLoadingProducts = true; // Marcar como cargando para evitar llamadas duplicadas
        // Esperar un poco más y reintentar
        setTimeout(() => {
            container = document.getElementById('productsContainer');
            if (!container) {
                console.error('loadProducts: Contenedor aún no existe después de esperar');
                isLoadingProducts = false;
                return;
            }
            // Continuar con la carga
            continueLoadProducts();
        }, 500);
        return;
    }
    
    isLoadingProducts = true;
    continueLoadProducts();
}

async function continueLoadProducts() {
    try {
        const response = await fetch(`api/products.php?project_id=${currentProjectId}`);
        if (!response.ok) {
            throw new Error('Error al cargar productos: ' + response.status);
        }
        const products = await response.json();
        
        console.log('continueLoadProducts: Productos recibidos de la API:', products.length);
        
        // Verificar una vez más si ya hay productos en el DOM antes de limpiar
        const container = document.getElementById('productsContainer');
        if (!container) {
            console.error('continueLoadProducts: Contenedor no existe');
            isLoadingProducts = false;
            return;
        }
        
        const existingProductsCheck = container.querySelectorAll('[id^="product_"]');
        if (existingProductsCheck.length > 0) {
            console.log('continueLoadProducts: Ya hay productos en el DOM (' + existingProductsCheck.length + '), cancelando carga para evitar duplicados');
            isLoadingProducts = false;
            return;
        }
        
        // Limpiar completamente antes de cargar (solo si no hay productos)
            productsData = [];
        productCounter = 0; // Reiniciar contador
        
        // Remover todos los productos existentes del DOM (por si acaso)
        existingProductsCheck.forEach(product => product.remove());
        
        // Remover botón "Agregar Producto" si existe
        const addBtnContainer = document.getElementById('addProductBtnContainer');
        if (addBtnContainer) {
            addBtnContainer.remove();
        }
        
        // Restablecer HTML inicial solo si está vacío o solo tiene el botón inicial
        const containerContent = container.innerHTML.trim();
        const hasOnlyInitialButton = containerContent.includes('Agregar Primer Producto') && !containerContent.includes('product_');
        if (!hasOnlyInitialButton) {
            container.innerHTML = '<div class="text-center py-4"><button type="button" class="btn btn-primary" onclick="addProduct()"><i class="fas fa-plus me-2"></i>Agregar Primer Producto</button></div>';
        }
        
        if (products.length > 0) {
            // Verificar una vez más que el contenedor esté limpio antes de agregar productos
            const containerCheck = document.getElementById('productsContainer');
            if (containerCheck) {
                const existingProductsCheck = containerCheck.querySelectorAll('[id^="product_"]');
                if (existingProductsCheck.length > 0) {
                    console.log('Advertencia: Se encontraron productos existentes antes de cargar, limpiando...');
                    existingProductsCheck.forEach(product => product.remove());
                    const addBtnCheck = document.getElementById('addProductBtnContainer');
                    if (addBtnCheck) {
                        addBtnCheck.remove();
                    }
                    containerCheck.innerHTML = '<div class="text-center py-4"><button type="button" class="btn btn-primary" onclick="addProduct()"><i class="fas fa-plus me-2"></i>Agregar Primer Producto</button></div>';
                }
            }
            
            // Cargar cada producto
            for (const product of products) {
                // NO incrementar productCounter aquí, addProduct() lo hace internamente
                
                // Cargar ingredientes del producto
                const ingResponse = await fetch(`api/products.php?id=${product.id}`);
                const productWithIngredients = await ingResponse.json();
                
                // Guardar el contador antes de agregar el producto
                const currentCounter = productCounter;
                
                // Agregar producto al DOM (addProduct() incrementa productCounter internamente)
                addProduct(true);
                
                // Pequeño delay para que se agregue al DOM y se actualice productsData
                await new Promise(resolve => setTimeout(resolve, 100));
                
                // Actualizar productsData con el ID real de la base de datos
                // Buscar por el ID que se acaba de crear (productCounter ya se incrementó)
                const productDataIndex = productsData.findIndex(p => p.id === `product_${productCounter}`);
                if (productDataIndex !== -1) {
                    productsData[productDataIndex].db_id = productWithIngredients.id; // Guardar ID de la base de datos
                    console.log('continueLoadProducts: db_id asignado al producto', productCounter, ':', productWithIngredients.id);
                } else {
                    console.warn('continueLoadProducts: No se encontró el producto en productsData para asignar db_id. productCounter:', productCounter);
                    // Intentar buscar por el contador anterior
                    const previousIndex = productsData.findIndex(p => p.id === `product_${currentCounter + 1}`);
                    if (previousIndex !== -1) {
                        productsData[previousIndex].db_id = productWithIngredients.id;
                        console.log('continueLoadProducts: db_id asignado usando contador anterior');
                    }
                }
                
                // Llenar datos del producto
                const productCard = document.querySelector(`#product_${productCounter}`);
                if (productCard) {
                    productCard.querySelector('.product-name').value = productWithIngredients.name;
                    productCard.querySelector('.product-description').value = productWithIngredients.description || '';
                    productCard.querySelector('.product-price').value = productWithIngredients.sale_price;
                    productCard.querySelector('.product-mix').value = productWithIngredients.expected_sales_mix_percentage || 0;
                    
                    // Llenar ingredientes
                    if (productWithIngredients.ingredients && productWithIngredients.ingredients.length > 0) {
                        for (const ing of productWithIngredients.ingredients) {
                            addIngredientToProduct(productCounter);
                            await new Promise(resolve => setTimeout(resolve, 50));
                            
                            // Llenar datos del ingrediente
                            const lastIngredient = productCard.querySelector('.ingredient-item:last-child');
                            if (lastIngredient) {
                                const ingredientId = lastIngredient.id;
                                const selectElement = lastIngredient.querySelector('.ingredient-select');
                                
                                // Guardar unidad capturada para no sobrescribirla
                                lastIngredient.dataset.savedUnitId = ing.unit_id;
                                
                                // Primero seleccionar el insumo para que se carguen las unidades
                                selectElement.value = ing.ingredient_id;
                                // Disparar evento para cargar unidades
                                const event = new Event('change', { bubbles: true });
                                selectElement.dispatchEvent(event);
                                
                                // Esperar a que se carguen las unidades
                                await new Promise(resolve => setTimeout(resolve, 100));
                                
                                // Llenar cantidad y unidad
                                lastIngredient.querySelector('.ingredient-quantity').value = ing.quantity;
                                const unitSelect = lastIngredient.querySelector('.ingredient-unit');
                                if (unitSelect) {
                                    unitSelect.value = ing.unit_id;
                                }
                                
                                // Trigger cálculo
                                calculateProductCost(productCounter);
                                
                                // Marcar como aceptado automáticamente (insumos guardados ya están aceptados)
                                await new Promise(resolve => setTimeout(resolve, 100));
                                acceptIngredient(ingredientId, productCounter);
                            }
                        }
                    }
                }
            }
        }
        
        // Actualizar indicador después de cargar
        setTimeout(() => {
            updateMixPercentageIndicator();
            updateProductsSummary(); // Actualizar resumen
            // Si el auto-completado está habilitado y la suma no es 100%, intentar auto-completar
            if (autoCompleteEnabled) {
                const total = calculateTotalMixPercentage();
                if (total < 100) {
                    autoCompleteLastProductMix();
                }
            }
            console.log('loadProducts: Carga completada. Productos cargados:', productCounter);
            setGlobalLoading(false);
        }, 200);
    } catch (error) {
        console.error('Error al cargar productos:', error);
        setGlobalLoading(false);
    } finally {
        isLoadingProducts = false; // Liberar bandera
        console.log('loadProducts: Bandera liberada');
    }
}

// Función para cargar productos desde datos pre-cargados
async function loadProductsFromData(productsArray) {
    if (!productsArray || productsArray.length === 0) {
        console.log('loadProductsFromData: No hay productos para cargar');
        return;
    }
    
    // Evitar cargas duplicadas
    if (isLoadingProducts) {
        console.log('loadProductsFromData: Ya se están cargando productos, cancelando carga duplicada');
        return;
    }
    
    // Verificar si ya hay productos en el DOM antes de cargar
    const containerCheck = document.getElementById('productsContainer');
    if (containerCheck) {
        const existingProductsCheck = containerCheck.querySelectorAll('[id^="product_"]');
        if (existingProductsCheck.length > 0) {
            console.log('loadProductsFromData: Ya hay productos en el DOM (' + existingProductsCheck.length + '), cancelando carga para evitar duplicados');
            return;
        }
    }
    
    console.log('loadProductsFromData: Iniciando carga de', productsArray.length, 'productos desde datos pre-cargados');
    setGlobalLoading(true);
    isLoadingProducts = true;
    
    try {
        // Limpiar completamente antes de cargar
        productsData = [];
        productCounter = 0; // Reiniciar contador
        
        const container = document.getElementById('productsContainer');
        if (container) {
            // Remover todos los productos existentes del DOM
            const existingProducts = container.querySelectorAll('[id^="product_"]');
            existingProducts.forEach(product => product.remove());
            
            // Remover botón "Agregar Producto" si existe
            const addBtnContainer = document.getElementById('addProductBtnContainer');
            if (addBtnContainer) {
                addBtnContainer.remove();
            }
            
            // Restablecer HTML inicial
            container.innerHTML = '<div class="text-center py-4"><button type="button" class="btn btn-primary" onclick="addProduct()"><i class="fas fa-plus me-2"></i>Agregar Primer Producto</button></div>';
        }
        
        // Verificar una vez más que el contenedor esté limpio antes de agregar productos
        const containerCheck = document.getElementById('productsContainer');
        if (containerCheck) {
            const existingProductsCheck = containerCheck.querySelectorAll('[id^="product_"]');
            if (existingProductsCheck.length > 0) {
                console.log('Advertencia: Se encontraron productos existentes antes de cargar desde datos, limpiando...');
                existingProductsCheck.forEach(product => product.remove());
                const addBtnCheck = document.getElementById('addProductBtnContainer');
                if (addBtnCheck) {
                    addBtnCheck.remove();
                }
                containerCheck.innerHTML = '<div class="text-center py-4"><button type="button" class="btn btn-primary" onclick="addProduct()"><i class="fas fa-plus me-2"></i>Agregar Primer Producto</button></div>';
            }
        }
        
        // Cargar cada producto
        for (const product of productsArray) {
            // NO incrementar productCounter aquí, addProduct() lo hace internamente
            
            // Guardar el contador antes de agregar el producto
            const currentCounter = productCounter;
            
            // Agregar producto al DOM (addProduct() incrementa productCounter internamente)
            addProduct(true);
            
            // Pequeño delay para que se agregue al DOM y se actualice productsData
            await new Promise(resolve => setTimeout(resolve, 100));
            
            // Actualizar productsData con el ID real de la base de datos
            // Buscar por el ID que se acaba de crear (productCounter ya se incrementó)
            const productDataIndex = productsData.findIndex(p => p.id === `product_${productCounter}`);
            if (productDataIndex !== -1 && product.id) {
                productsData[productDataIndex].db_id = product.id; // Guardar ID de la base de datos
                console.log('loadProductsFromData: db_id asignado al producto', productCounter, ':', product.id);
            } else if (product.id) {
                console.warn('loadProductsFromData: No se encontró el producto en productsData para asignar db_id. productCounter:', productCounter);
                // Intentar buscar por el contador anterior
                const previousIndex = productsData.findIndex(p => p.id === `product_${currentCounter + 1}`);
                if (previousIndex !== -1) {
                    productsData[previousIndex].db_id = product.id;
                    console.log('loadProductsFromData: db_id asignado usando contador anterior');
                }
            }
            
            // Llenar datos del producto
            const productCard = document.querySelector(`#product_${productCounter}`);
            if (productCard) {
                productCard.querySelector('.product-name').value = product.name || '';
                productCard.querySelector('.product-description').value = product.description || '';
                productCard.querySelector('.product-price').value = product.sale_price || '';
                const mixInput = productCard.querySelector('.product-mix');
                if (mixInput) {
                    mixInput.value = product.expected_sales_mix_percentage || 0;
                    mixInput.setAttribute('data-auto-completed', 'false');
                }
                
                // Llenar ingredientes
                if (product.ingredients && product.ingredients.length > 0) {
                    for (const ing of product.ingredients) {
                        addIngredientToProduct(productCounter);
                        await new Promise(resolve => setTimeout(resolve, 50));
                        
                        // Llenar datos del ingrediente
                        const lastIngredient = productCard.querySelector('.ingredient-item:last-child');
                        if (lastIngredient) {
                            const ingredientId = lastIngredient.id;
                            const selectElement = lastIngredient.querySelector('.ingredient-select');
                            
                            // Guardar unidad capturada para no sobrescribirla
                            lastIngredient.dataset.savedUnitId = ing.unit_id;
                            
                            // Primero seleccionar el insumo para que se carguen las unidades
                            selectElement.value = ing.ingredient_id;
                            // Disparar evento para cargar unidades
                            const event = new Event('change', { bubbles: true });
                            selectElement.dispatchEvent(event);
                            
                            // Esperar a que se carguen las unidades
                            await new Promise(resolve => setTimeout(resolve, 100));
                            
                            // Llenar cantidad y unidad
                            lastIngredient.querySelector('.ingredient-quantity').value = ing.quantity;
                            const unitSelect = lastIngredient.querySelector('.ingredient-unit');
                            if (unitSelect) {
                                unitSelect.value = ing.unit_id;
                            }
                            
                            // Trigger cálculo
                            calculateProductCost(productCounter);
                            
                            // Marcar como aceptado automáticamente (insumos guardados ya están aceptados)
                            await new Promise(resolve => setTimeout(resolve, 100));
                            acceptIngredient(ingredientId, productCounter);
                        }
                    }
                }
            }
        }
        
        // Actualizar indicador después de cargar
        setTimeout(() => {
            updateMixPercentageIndicator();
            updateProductsSummary(); // Actualizar resumen
            // Si el auto-completado está habilitado y la suma no es 100%, intentar auto-completar
            if (autoCompleteEnabled) {
                const total = calculateTotalMixPercentage();
                if (total < 100) {
                    autoCompleteLastProductMix();
                }
            }
            console.log('loadProductsFromData: Carga completada. Productos cargados:', productCounter);
            setGlobalLoading(false);
        }, 200);
    } catch (error) {
        console.error('Error al cargar productos desde datos:', error);
        setGlobalLoading(false);
    } finally {
        isLoadingProducts = false; // Liberar bandera
        console.log('loadProductsFromData: Bandera liberada');
    }
}

// Funciones para costos fijos
const currencyFormatter = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
    minimumFractionDigits: 2
});

function formatCurrency(value) {
    const numericValue = isNaN(value) ? 0 : value;
    return currencyFormatter.format(numericValue);
}

function formatNumber(value, decimals = 2) {
    const numericValue = isNaN(value) ? 0 : Number(value);
    return numericValue.toLocaleString('es-MX', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function getMonthlyEquivalent(amount, periodicity) {
    const value = parseFloat(amount) || 0;
    const period = (periodicity || '').toLowerCase();
    
    switch (period) {
        case 'mensual':
            return value;
        case 'bimensual':
            return value / 2;
        case 'trimestral':
            return value / 3;
        case 'cuatrimestral':
            return value / 4;
        case 'semestral':
            return value / 6;
        case 'anual':
            return value / 12;
        default:
            return value;
    }
}

function updateFixedCostsMonthlySummary() {
    const summaryContainer = document.getElementById('fixedCostsMonthlySummary');
    const amountElement = document.getElementById('monthlyTotalAmount');
    if (!summaryContainer || !amountElement) return;
    
    let totalMonthly = 0;
    fixedCostsData.forEach(costData => {
        const costCard = document.getElementById(costData.id);
        if (!costCard) return;
        
        const amount = parseFloat(costCard.querySelector('.cost-amount')?.value) || 0;
        const periodicity = costCard.querySelector('.cost-periodicity')?.value || '';
        
        if (amount > 0 && periodicity) {
            totalMonthly += getMonthlyEquivalent(amount, periodicity);
        }
    });
    
    amountElement.textContent = formatCurrency(totalMonthly);
    summaryContainer.style.display = totalMonthly > 0 ? 'flex' : 'none';
}

function reindexFixedCostTitles() {
    const costCards = document.querySelectorAll('#fixedCostsContainer .card');
    costCards.forEach((card, index) => {
        const title = card.querySelector('.cost-title');
        if (title) {
            title.textContent = `Costo Fijo ${index + 1}`;
        }
    });
}

function getVariableCostFromIngredients(product) {
    if (!product || !Array.isArray(product.ingredients)) {
        return null;
    }
    
    const total = product.ingredients.reduce((sum, ing) => {
        const directUnitCost = parseFloat(ing.unit_cost ?? ing.unitCost ?? 0) || 0;
        if (directUnitCost > 0) {
            return sum + directUnitCost;
        }
        
        const quantity = parseFloat(ing.calculated_quantity ?? ing.quantity ?? 0) || 0;
        const unitPrice = parseFloat(ing.unit_price ?? ing.unitPrice ?? 0) || 0;
        if (quantity > 0 && unitPrice > 0) {
            return sum + (quantity * unitPrice);
        }
        
        return sum;
    }, 0);
    
    return total > 0 ? total : null;
}

function collectProductsForResults() {
    const container = document.getElementById('productsContainer');
    const cards = container ? container.querySelectorAll('[id^="product_"]') : [];
    const items = [];
    
    cards.forEach(card => {
        const productId = card.getAttribute('id');
        const productIndex = productId ? productId.replace('product_', '') : '';
        const name = card.querySelector('.product-name')?.value.trim() || `Producto ${productIndex}`;
        const price = parseFloat(card.querySelector('.product-price')?.value) || 0;
        const mix = parseFloat(card.querySelector('.product-mix')?.value) || 0;
        let variableCost = 0;
        
        if (productIndex) {
            const totalCostElement = card.querySelector(`.product-total-cost-${productIndex}`);
            if (totalCostElement) {
                const sanitized = totalCostElement.textContent.replace(/[^0-9.-]/g, '');
                variableCost = parseFloat(sanitized) || 0;
            }
        }
        
        items.push({
            id: productId,
            name,
            price,
            variableCost,
            mix
        });
    });
    
    if (items.length === 0 && Array.isArray(window.projectProducts) && window.projectProducts.length > 0) {
        return window.projectProducts.map(product => ({
            id: product.id,
            name: product.name || 'Producto',
            price: parseFloat(product.sale_price) || 0,
            variableCost: (() => {
                const stored = parseFloat(product.variable_cost_total ?? product.variable_cost_unit ?? 0) || 0;
                if (stored > 0) {
                    return stored;
                }
                return getVariableCostFromIngredients(product) || 0;
            })(),
            mix: parseFloat(product.expected_sales_mix_percentage) || 0
        }));
    }
    
    return items;
}

function collectFixedCostsForResults() {
    if (Array.isArray(fixedCostsData) && fixedCostsData.length > 0) {
        return fixedCostsData.map(cost => {
            const costCard = document.getElementById(cost.id);
            const amountFromDom = parseFloat(costCard?.querySelector('.cost-amount')?.value) || null;
            const periodicityFromDom = costCard?.querySelector('.cost-periodicity')?.value || null;
            return {
                amount: amountFromDom !== null ? amountFromDom : (parseFloat(cost.amount) || 0),
                periodicity: periodicityFromDom || cost.periodicity || 'mensual'
            };
        }).filter(cost => cost.amount > 0);
    }
    
    if (Array.isArray(window.projectFixedCosts) && window.projectFixedCosts.length > 0) {
        return window.projectFixedCosts.map(cost => ({
            amount: parseFloat(cost.amount) || 0,
            periodicity: cost.periodicity || 'mensual'
        })).filter(cost => cost.amount > 0);
    }
    
    return [];
}

function goToResultsStep() {
    if (!currentProjectId) {
        alert('Debes guardar el proyecto antes de consultar los resultados.');
        return;
    }
    
    const resultsButton = document.getElementById('btn-go-results');
    const originalText = resultsButton ? resultsButton.innerHTML : '';
    
    if (resultsButton) {
        resultsButton.disabled = true;
        resultsButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Preparando...';
    }
    
    persistFixedCostsOnly({ silent: true })
        .then(() => {
            skipResultsSync = true;
            if (resultsButton) {
                resultsButton.innerHTML = originalText || '<i class="fas fa-chart-line me-2"></i> Ver Resultados';
                resultsButton.disabled = false;
            }
            goToStep(5);
        })
        .catch(error => {
            if (resultsButton) {
                resultsButton.innerHTML = originalText || '<i class="fas fa-chart-line me-2"></i> Ver Resultados';
                resultsButton.disabled = false;
            }
            if (error && error.code === 'NO_COMPLETE_COSTS') {
                alert('Debes agregar y completar al menos un costo fijo antes de continuar.');
            } else if (error && error.code === 'INCOMPLETE_COSTS') {
                alert('Por favor completa todos los campos obligatorios de los costos fijos.');
            } else if (error && error.message && error.message !== 'PROJECT_REQUIRED') {
                alert('No se pudo preparar la información. Intenta nuevamente.');
            }
        });
}

function addFixedCost() {
    fixedCostCounter++;
    const costId = 'fixed_cost_' + fixedCostCounter;
    
    fetch('api/fixed_costs.php')
        .then(response => response.json())
        .then(data => {
            const categories = data.categories || [];
            
            const costHtml = `
                <div class="card mb-3" id="${costId}" data-cost-index="${fixedCostCounter}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0 cost-title" data-cost-id="${costId}">Costo Fijo ${fixedCostCounter}</h6>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFixedCost('${costId}')">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Categoría <span class="text-danger">*</span></label>
                                <select class="form-select cost-category" required onchange="validateFixedCost('${costId}')">
                                    <option value="">Seleccionar...</option>
                                    ${categories.map(cat => `
                                        <option value="${cat.id}">${cat.name}</option>
                                    `).join('')}
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Periodicidad <span class="text-danger">*</span></label>
                                <select class="form-select cost-periodicity" required onchange="validateFixedCost('${costId}')">
                                    <option value="mensual">Mensual</option>
                                    <option value="bimensual">Bimensual</option>
                                    <option value="trimestral">Trimestral</option>
                                    <option value="cuatrimestral">Cuatrimestral</option>
                                    <option value="semestral">Semestral</option>
                                    <option value="anual">Anual</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nombre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control cost-name" placeholder="Ej: Alquiler local" required oninput="validateFixedCost('${costId}')">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control cost-description" rows="2" placeholder="Descripción del costo..." oninput="validateFixedCost('${costId}')"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Monto (MXN) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control cost-amount" step="0.01" min="0.01" required oninput="validateFixedCost('${costId}')">
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            const container = document.getElementById('fixedCostsContainer');
            const addFirstButton = container.querySelector('.text-center');
            if (addFirstButton) {
                container.innerHTML = '';
            }
            container.insertAdjacentHTML('beforeend', costHtml);
            
            // Mostrar botón "Agregar Costo Fijo" si es el primer costo
            if (fixedCostCounter === 1) {
                const addCostButtonContainer = document.getElementById('addCostButtonContainer');
                if (addCostButtonContainer) {
                    addCostButtonContainer.style.display = 'block';
                }
            }
            
            reindexFixedCostTitles();
            
            fixedCostsData.push({
                id: costId,
                category_id: null,
                name: '',
                description: '',
                amount: 0,
                periodicity: 'mensual'
            });
            
            // Validar el nuevo costo y actualizar botones
            setTimeout(() => {
                validateFixedCost(costId);
                validateFinishButton();
                updateFixedCostsMonthlySummary();
            }, 100);
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar categorías');
        });
}

function removeFixedCost(costId) {
    if (!confirm('¿Eliminar este costo fijo?')) {
        return;
    }
    
    document.getElementById(costId).remove();
    fixedCostsData = fixedCostsData.filter(c => c.id !== costId);
    
    if (fixedCostsData.length === 0) {
        document.getElementById('fixedCostsContainer').innerHTML = `
            <div class="text-center py-4">
                <button type="button" class="btn btn-primary" onclick="addFixedCost()" id="btn-add-first-cost">
                    <i class="fas fa-plus me-2"></i>
                    Agregar Primer Costo Fijo
                </button>
            </div>
        `;
        const addCostButtonContainer = document.getElementById('addCostButtonContainer');
        if (addCostButtonContainer) {
            addCostButtonContainer.style.display = 'none';
        }
    }
    
    // Reindexar los títulos para mantener la numeración correcta
    reindexFixedCostTitles();
    
    // Actualizar validaciones
    validateFinishButton();
    updateAddCostButton();
    updateFixedCostsMonthlySummary();
}

// Función para validar si un costo fijo está completo
function validateFixedCost(costId) {
    const costCard = document.getElementById(costId);
    if (!costCard) {
        console.log('validateFixedCost: No se encontró el elemento', costId);
        return false;
    }
    
    const category = costCard.querySelector('.cost-category')?.value || '';
    const name = costCard.querySelector('.cost-name')?.value.trim() || '';
    const amount = parseFloat(costCard.querySelector('.cost-amount')?.value) || 0;
    const periodicity = costCard.querySelector('.cost-periodicity')?.value || '';
    
    const isValid = category && name && amount > 0 && periodicity;
    
    console.log('validateFixedCost:', {
        costId,
        category,
        name,
        amount,
        periodicity,
        isValid
    });
    
    // Actualizar datos en el array
    const costData = fixedCostsData.find(c => c.id === costId);
    if (costData) {
        costData.category_id = category ? parseInt(category) : null;
        costData.name = name;
        costData.description = costCard.querySelector('.cost-description')?.value.trim() || '';
        costData.amount = amount;
        costData.periodicity = periodicity;
    }
    
    // Actualizar botones después de un pequeño delay para evitar llamadas recursivas
    setTimeout(() => {
        updateAddCostButton();
        validateFinishButton();
        updateFixedCostsMonthlySummary();
    }, 50);
    
    return isValid;
}

// Función para actualizar el estado del botón "Agregar Costo Fijo"
function updateAddCostButton() {
    const addCostButton = document.getElementById('btn-add-cost');
    if (!addCostButton) {
        console.log('updateAddCostButton: Botón btn-add-cost no encontrado');
        return;
    }
    
    // Verificar si hay costos fijos
    if (fixedCostsData.length === 0) {
        console.log('updateAddCostButton: No hay costos fijos, deshabilitando botón');
        addCostButton.disabled = true;
        return;
    }
    
    // Verificar si el último costo fijo está completo (sin llamar a validateFixedCost para evitar recursión)
    const lastCostId = fixedCostsData[fixedCostsData.length - 1].id;
    const lastCostCard = document.getElementById(lastCostId);
    
    if (!lastCostCard) {
        console.log('updateAddCostButton: No se encontró el último costo fijo', lastCostId);
        addCostButton.disabled = true;
        return;
    }
    
    const category = lastCostCard.querySelector('.cost-category')?.value || '';
    const name = lastCostCard.querySelector('.cost-name')?.value.trim() || '';
    const amount = parseFloat(lastCostCard.querySelector('.cost-amount')?.value) || 0;
    const periodicity = lastCostCard.querySelector('.cost-periodicity')?.value || '';
    
    const isLastCostComplete = category && name && amount > 0 && periodicity;
    
    console.log('updateAddCostButton:', {
        lastCostId,
        category,
        name,
        amount,
        periodicity,
        isLastCostComplete,
        buttonDisabled: !isLastCostComplete
    });
    
    addCostButton.disabled = !isLastCostComplete;
}

// Función para validar si se puede habilitar el botón "Finalizar Proyecto"
function validateFinishButton() {
    const resultsButton = document.getElementById('btn-go-results');
    if (!resultsButton) return;
    
    // Verificar que haya al menos un costo fijo completo
    let hasCompleteCost = false;
    
    fixedCostsData.forEach(costData => {
        const costCard = document.getElementById(costData.id);
        if (costCard) {
            const category = costCard.querySelector('.cost-category')?.value || '';
            const name = costCard.querySelector('.cost-name')?.value.trim() || '';
            const amount = parseFloat(costCard.querySelector('.cost-amount')?.value) || 0;
            const periodicity = costCard.querySelector('.cost-periodicity')?.value || '';
            
            if (category && name && amount > 0 && periodicity) {
                hasCompleteCost = true;
            }
        }
    });
    
    resultsButton.disabled = !hasCompleteCost;
}

function loadFixedCosts() {
    if (!currentProjectId) {
        console.log('loadFixedCosts: No hay currentProjectId, cancelando');
        return;
    }
    
    // Verificar si ya hay costos fijos en el DOM antes de cargar
    const containerCheck = document.getElementById('fixedCostsContainer');
    if (containerCheck) {
        const existingCostsCheck = containerCheck.querySelectorAll('[id^="fixed_cost_"]');
        if (existingCostsCheck.length > 0) {
            console.log('loadFixedCosts: Ya hay costos fijos en el DOM (' + existingCostsCheck.length + '), cancelando carga para evitar duplicados');
            return;
        }
    }
    
    console.log('loadFixedCosts: Iniciando carga de costos fijos para proyecto', currentProjectId);
    
    // Verificar que el contenedor existe antes de continuar
    let container = document.getElementById('fixedCostsContainer');
    if (!container) {
        console.log('loadFixedCosts: Contenedor no existe aún, esperando...');
        // Esperar un poco más y reintentar
        setTimeout(() => {
            container = document.getElementById('fixedCostsContainer');
            if (!container) {
                console.error('loadFixedCosts: Contenedor aún no existe después de esperar');
                return;
            }
            // Continuar con la carga
            continueLoadFixedCosts();
        }, 500);
        return;
    }
    
    continueLoadFixedCosts();
}

async function continueLoadFixedCosts() {
    try {
        const response = await fetch(`api/fixed_costs.php?project_id=${currentProjectId}`);
        if (!response.ok) {
            throw new Error('Error al cargar costos fijos: ' + response.status);
        }
        const data = await response.json();
        
        console.log('continueLoadFixedCosts: Costos fijos recibidos de la API:', data.length);
        
        // Verificar una vez más si ya hay costos fijos en el DOM
        const container = document.getElementById('fixedCostsContainer');
        if (!container) {
            console.error('continueLoadFixedCosts: Contenedor no existe');
            return;
        }
        
        const existingCosts = container.querySelectorAll('[id^="fixed_cost_"]');
        if (existingCosts.length > 0) {
            console.log('continueLoadFixedCosts: Ya hay costos fijos en el DOM después de la verificación, cancelando');
            return;
        }
        
        // Limpiar datos antes de cargar
                fixedCostsData = [];
        fixedCostCounter = 0;
        
        if (data.length > 0) {
            // Cargar cada costo fijo de forma secuencial
                data.forEach((cost, index) => {
                    addFixedCost();
                const currentCostId = `fixed_cost_${fixedCostCounter}`;
                    
                // Esperar a que se agregue al DOM (delay progresivo)
                    setTimeout(() => {
                    const costCard = document.querySelector(`#${currentCostId}`);
                        if (costCard) {
                            costCard.querySelector('.cost-category').value = cost.category_id || '';
                            costCard.querySelector('.cost-periodicity').value = cost.periodicity || 'mensual';
                            costCard.querySelector('.cost-name').value = cost.name || '';
                            costCard.querySelector('.cost-description').value = cost.description || '';
                            costCard.querySelector('.cost-amount').value = cost.amount || '';
                            
                            // Actualizar datos en el array
                        const costData = fixedCostsData.find(c => c.id === currentCostId);
                            if (costData) {
                                costData.category_id = cost.category_id;
                                costData.name = cost.name;
                                costData.description = cost.description;
                                costData.amount = cost.amount;
                                costData.periodicity = cost.periodicity;
                            costData.db_id = cost.id; // Guardar ID de la base de datos
                        }
                        
                        // Validar el costo y actualizar botones después de cargar todos
                        if (index === data.length - 1) {
                            setTimeout(() => {
                                validateFixedCost(currentCostId);
                                updateAddCostButton();
                                validateFinishButton();
                                updateFixedCostsMonthlySummary();
                                
                                // Mostrar botón "Agregar Costo Fijo" si hay costos cargados
                                if (data.length > 0) {
                                    const addCostButtonContainer = document.getElementById('addCostButtonContainer');
                                    if (addCostButtonContainer) {
                                        addCostButtonContainer.style.display = 'block';
                                    }
                                }
                            }, 200);
                        }
                    }
                }, 150 * (index + 1));
            });
            
            console.log('continueLoadFixedCosts: Carga completada. Costos fijos cargados:', data.length);
        } else {
            // Si no hay costos, asegurar que los botones estén en su estado inicial
            setTimeout(() => {
                validateFinishButton();
                updateAddCostButton();
                updateFixedCostsMonthlySummary();
            }, 200);
        }
    } catch (error) {
        console.error('Error al cargar costos fijos:', error);
    }
}

// Función para cargar costos fijos desde datos pre-cargados
function loadFixedCostsFromData(costsData) {
    if (!costsData || costsData.length === 0) {
        console.log('loadFixedCostsFromData: No hay costos fijos para cargar');
        return;
    }
    
    // Verificar si ya hay costos fijos en el DOM antes de cargar
    const containerCheck = document.getElementById('fixedCostsContainer');
    if (containerCheck) {
        const existingCostsCheck = containerCheck.querySelectorAll('[id^="fixed_cost_"]');
        if (existingCostsCheck.length > 0) {
            console.log('loadFixedCostsFromData: Ya hay costos fijos en el DOM (' + existingCostsCheck.length + '), cancelando carga para evitar duplicados');
            return;
        }
    }
    
    console.log('loadFixedCostsFromData: Iniciando carga de', costsData.length, 'costos fijos desde datos pre-cargados');
    
    // Limpiar datos antes de cargar
    fixedCostsData = [];
    fixedCostCounter = 0;
    
    costsData.forEach((cost, index) => {
        addFixedCost();
        const currentCostId = `fixed_cost_${fixedCostCounter}`;
        
        // Esperar a que se agregue al DOM (delay progresivo)
        setTimeout(() => {
            const costCard = document.querySelector(`#${currentCostId}`);
            if (costCard) {
                costCard.querySelector('.cost-category').value = cost.category_id || '';
                costCard.querySelector('.cost-periodicity').value = cost.periodicity || 'mensual';
                costCard.querySelector('.cost-name').value = cost.name || '';
                costCard.querySelector('.cost-description').value = cost.description || '';
                costCard.querySelector('.cost-amount').value = cost.amount || '';
                
                // Actualizar datos en el array
                const costData = fixedCostsData.find(c => c.id === currentCostId);
                if (costData) {
                    costData.category_id = cost.category_id;
                    costData.name = cost.name;
                    costData.description = cost.description;
                    costData.amount = cost.amount;
                    costData.periodicity = cost.periodicity;
                    costData.db_id = cost.id; // Guardar ID de la base de datos si existe
                }
                
                // Validar el costo y actualizar botones después de cargar todos
                if (index === costsData.length - 1) {
                    setTimeout(() => {
                        validateFixedCost(currentCostId);
                        updateAddCostButton();
                        validateFinishButton();
                        updateFixedCostsMonthlySummary();
                        
                        // Mostrar botón "Agregar Costo Fijo" si hay costos cargados
                        if (costsData.length > 0) {
                            const addCostButtonContainer = document.getElementById('addCostButtonContainer');
                            if (addCostButtonContainer) {
                                addCostButtonContainer.style.display = 'block';
                            }
                        }
                    }, 200);
                }
            }
        }, 150 * (index + 1));
    });
    
    console.log('loadFixedCostsFromData: Carga completada. Costos fijos cargados:', costsData.length);
    
    // Si no hay costos, asegurar que los botones estén en su estado inicial
    if (costsData.length === 0) {
        setTimeout(() => {
            validateFinishButton();
            updateAddCostButton();
            updateFixedCostsMonthlySummary();
        }, 200);
    }
}

function persistFixedCostsOnly(options = {}) {
    const { silent = false } = options;
    
    return new Promise((resolve, reject) => {
        if (!currentProjectId) {
            const error = new Error('PROJECT_REQUIRED');
            error.code = 'PROJECT_REQUIRED';
            if (!silent) {
                alert('Debes guardar el proyecto antes de continuar.');
            }
            reject(error);
            return;
        }
        
        let hasCompleteCost = false;
        const costsToSave = [];
        let hasErrors = false;
        
        fixedCostsData.forEach(costData => {
            const costCard = document.querySelector(`#${costData.id}`);
            if (!costCard) return;
            
            const category = costCard.querySelector('.cost-category')?.value || '';
            const name = costCard.querySelector('.cost-name')?.value.trim() || '';
            const amount = parseFloat(costCard.querySelector('.cost-amount')?.value) || 0;
            const description = costCard.querySelector('.cost-description')?.value.trim() || '';
            const periodicity = costCard.querySelector('.cost-periodicity')?.value || '';
            
            if (category && name && amount > 0 && periodicity) {
                hasCompleteCost = true;
                
                costsToSave.push({
                    local_id: costData.id,
                    id: costData.db_id || null,
                    category_id: parseInt(category),
                    name,
                    description,
                    amount,
                    periodicity
                });
            } else if (category || name || amount > 0) {
                hasErrors = true;
            }
        });
        
        if (!hasCompleteCost) {
            const error = new Error('NO_COMPLETE_COSTS');
            error.code = 'NO_COMPLETE_COSTS';
            if (!silent) {
                alert('Debes agregar y completar al menos un costo fijo antes de continuar.');
            }
            reject(error);
            return;
        }
        
        if (hasErrors) {
            const error = new Error('INCOMPLETE_COSTS');
            error.code = 'INCOMPLETE_COSTS';
            if (!silent) {
                alert('Por favor completa todos los campos obligatorios de los costos fijos.');
            }
            reject(error);
            return;
        }
        
        if (costsToSave.length === 0) {
            resolve();
            return;
        }
        
        const savePromises = costsToSave.map(cost => {
            const method = cost.id ? 'PUT' : 'POST';
            const url = cost.id ? `api/fixed_costs.php?id=${cost.id}` : 'api/fixed_costs.php';
            const payload = {
                category_id: cost.category_id,
                name: cost.name,
                description: cost.description,
                amount: cost.amount,
                periodicity: cost.periodicity
            };
            
            if (!cost.id) {
                payload.project_id = currentProjectId;
            } else {
                payload.id = cost.id;
            }
            
            return fetch(url, {
                method,
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    throw new Error(data.error);
                }
                if (!cost.id && data.id) {
                    const localCost = fixedCostsData.find(c => c.id === cost.local_id);
                    if (localCost) {
                        localCost.db_id = data.id;
                    }
                }
            });
        });
        
        Promise.all(savePromises)
            .then(() => resolve())
            .catch(error => {
                console.error('Error al guardar costos fijos:', error);
                if (!silent) {
                    alert('Error al guardar los costos fijos. Intenta nuevamente.');
                }
                reject(error);
            });
    });
}

function finishProject() {
    const resultsButton = document.getElementById('btn-finalize-results');
    const trackedButtons = [];
    
    if (resultsButton) {
        trackedButtons.push({ element: resultsButton, original: resultsButton.innerHTML });
        resultsButton.disabled = true;
        resultsButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Finalizando...';
    }
    
    persistFixedCostsOnly()
        .then(() => {
            updateProjectStatus();
        })
        .catch(error => {
            trackedButtons.forEach(btn => {
                btn.element.disabled = false;
                btn.element.innerHTML = btn.original;
            });
            
            if (error && error.code === 'NO_COMPLETE_COSTS') {
                alert('Debes agregar y completar al menos un costo fijo antes de finalizar el proyecto.');
            } else if (error && error.code === 'INCOMPLETE_COSTS') {
                alert('Por favor completa todos los campos obligatorios de los costos fijos antes de finalizar.');
            } else if (error && error.message && error.message !== 'PROJECT_REQUIRED') {
                alert('No se pudo finalizar el proyecto. Intenta nuevamente.');
            }
        });
}

function updateProjectStatus() {
    // Actualizar estado del proyecto a "completado"
    fetch('api/projects.php', {
        method: 'PUT',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            id: currentProjectId,
            status: 'completado'
        })
    })
    .then(response => response.json())
    .then(data => {
        // Calcular PEQ
        return fetch('api/break_even.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                project_id: currentProjectId
            })
        });
    })
    .then(response => response.json())
    .then(data => {
        // Mostrar mensaje de éxito
        alert('¡Proyecto completado exitosamente! El punto de equilibrio ha sido calculado.');
        // Redirigir al dashboard
            window.location.href = 'dashboard.php';
    })
    .catch(error => {
        console.error('Error:', error);
        // Aún así mostrar mensaje de éxito y redirigir
        alert('¡Proyecto completado exitosamente!');
        window.location.href = 'dashboard.php';
    });
}

function loadResultsStep(syncFixedCosts = false) {
    const loadingState = document.getElementById('resultsLoading');
    const resultsContent = document.getElementById('resultsContent');
    const emptyState = document.getElementById('resultsEmpty');
    const exportButtons = document.querySelectorAll('.btn-export-project');
    const finalizeButton = document.getElementById('btn-finalize-results');
    
    destroyResultsCharts();
    resultsAvailable = false;
    
    if (exportButtons && exportButtons.length > 0) {
        exportButtons.forEach(button => {
            button.disabled = true;
        });
    }
    if (finalizeButton) finalizeButton.disabled = true;
    
    if (loadingState) loadingState.style.display = 'block';
    if (resultsContent) resultsContent.style.display = 'none';
    if (emptyState) {
        emptyState.textContent = '';
        emptyState.classList.add('d-none');
        emptyState.classList.remove('alert-warning');
        emptyState.classList.add('alert-info');
    }
    
    if (!currentProjectId) {
        if (loadingState) loadingState.style.display = 'none';
        if (emptyState) {
            emptyState.textContent = 'Debes guardar el proyecto antes de consultar los resultados.';
            emptyState.classList.remove('d-none');
        }
        return;
    }
    
    if (skipResultsSync) {
        syncFixedCosts = false;
        skipResultsSync = false;
    }
    
    const syncPromise = syncFixedCosts ? persistFixedCostsOnly({ silent: true }) : Promise.resolve();
    
    syncPromise
        .then(() => {
            const localProducts = collectProductsForResults();
            const localFixedCosts = collectFixedCostsForResults();
            
            if (localProducts.length > 0 && localFixedCosts.length > 0) {
                const results = buildPeqResults(localProducts, localFixedCosts);
                renderPeqResults(results);
                lastResultsData = results;
                resultsAvailable = true;
                if (exportButtons && exportButtons.length > 0) {
                    exportButtons.forEach(button => {
                        button.disabled = false;
                    });
                }
                if (finalizeButton) finalizeButton.disabled = false;
                return null;
            }
            
            return Promise.all([
                fetch(`api/products.php?project_id=${currentProjectId}`).then(response => {
                    if (!response.ok) {
                        throw new Error('NO_PRODUCTS');
                    }
                    return response.json();
                }),
                fetch(`api/fixed_costs.php?project_id=${currentProjectId}`).then(response => {
                    if (!response.ok) {
                        throw new Error('NO_FIXED_COSTS');
                    }
                    return response.json();
                })
            ]);
        })
        .then(payload => {
            if (!payload) return;
            
            const [productsResponse, fixedCostsResponse] = payload;
            if (!Array.isArray(productsResponse) || productsResponse.length === 0) {
                const error = new Error('NO_PRODUCTS');
                error.code = 'NO_PRODUCTS';
                throw error;
            }
            const normalizedFixedCosts = Array.isArray(fixedCostsResponse) ? fixedCostsResponse : [];
            if (normalizedFixedCosts.length === 0) {
                const error = new Error('NO_FIXED_COSTS');
                error.code = 'NO_FIXED_COSTS';
                throw error;
            }
            const results = buildPeqResults(products, normalizedFixedCosts);
            renderPeqResults(results);
            lastResultsData = results;
            resultsAvailable = true;
            if (exportButtons && exportButtons.length > 0) {
                exportButtons.forEach(button => {
                    button.disabled = false;
                });
            }
            if (finalizeButton) finalizeButton.disabled = false;
        })
        .catch(error => {
            console.error('loadResultsStep error:', error);
            if (!emptyState) return;
            let message = 'No se pudo calcular el PEQ. Intenta nuevamente.';
            emptyState.classList.remove('alert-info', 'alert-warning');
            
            if (error && error.code === 'NO_COMPLETE_COSTS') {
                message = 'Agrega y completa al menos un costo fijo en el paso 4 para generar los resultados.';
                emptyState.classList.add('alert-warning');
            } else if (error && error.code === 'INCOMPLETE_COSTS') {
                message = 'Completa todos los campos obligatorios de los costos fijos antes de calcular los resultados.';
                emptyState.classList.add('alert-warning');
            } else if (error && error.code === 'NO_PRODUCTS') {
                message = 'Registra al menos un producto en el paso 3 para visualizar los resultados.';
                emptyState.classList.add('alert-warning');
            } else if (error && error.code === 'NO_FIXED_COSTS') {
                message = 'Registra y guarda al menos un costo fijo en el paso 4 para visualizar los resultados.';
                emptyState.classList.add('alert-warning');
            } else {
                emptyState.classList.add('alert-info');
            }
            
            emptyState.textContent = message;
            emptyState.classList.remove('d-none');
            resultsAvailable = false;
        })
        .finally(() => {
            if (loadingState) loadingState.style.display = 'none';
        });
}

function buildPeqResults(products, fixedCosts) {
    const formattedProducts = products.map(product => {
        const price = parseFloat(
            typeof product.sale_price !== 'undefined' ? product.sale_price : product.price
        ) || 0;
        const storedVariableCost = parseFloat(
            typeof product.variable_cost_total !== 'undefined'
                ? product.variable_cost_total
                : (typeof product.variable_cost_unit !== 'undefined'
                    ? product.variable_cost_unit
                    : product.variableCost)
        ) || 0;
        const computedVariableCost = getVariableCostFromIngredients(product) || 0;
        const variableCost = storedVariableCost > 0 ? storedVariableCost : computedVariableCost;
        const mix = parseFloat(
            typeof product.expected_sales_mix_percentage !== 'undefined'
                ? product.expected_sales_mix_percentage
                : product.mix
        ) || 0;
        const cmgUnit = price - variableCost;
        const mixDecimal = mix / 100;
        const cmgWeighted = cmgUnit * mixDecimal;
        
        return {
            id: product.id,
            name: product.name || product.product_name || 'Producto sin nombre',
            price,
            variableCost,
            mix,
            cmgUnit,
            cmgWeighted
        };
    });
    
    const totalWeightedCMG = formattedProducts.reduce((acc, product) => acc + product.cmgWeighted, 0);
    const totalFixedCostsMonthly = fixedCosts.reduce((acc, cost) => {
        const amount = parseFloat(cost.amount) || 0;
        return acc + getMonthlyEquivalent(amount, cost.periodicity || 'mensual');
    }, 0);
    const totalMix = formattedProducts.reduce((acc, product) => acc + (product.mix || 0), 0);
    
    const peqUnits = totalWeightedCMG > 0 ? totalFixedCostsMonthly / totalWeightedCMG : 0;
    
    const productsWithPeq = formattedProducts.map(product => {
        const mixDecimal = (product.mix || 0) / 100;
        const peqUnitsProduct = peqUnits * mixDecimal;
        const peqRevenue = peqUnitsProduct * product.price;
        return {
            ...product,
            peqUnits: peqUnitsProduct,
            peqRevenue
        };
    });
    
    const totalRevenue = productsWithPeq.reduce((acc, product) => acc + product.peqRevenue, 0);
    const dominantProduct = productsWithPeq.length > 0
        ? productsWithPeq.reduce((prev, current) => current.cmgWeighted > prev.cmgWeighted ? current : prev)
        : null;
    
    return {
        summary: {
            totalFixedCostsMonthly,
            totalWeightedCMG,
            totalMix,
            peqUnits,
            totalRevenue
        },
        products: productsWithPeq,
        fixedCosts
    };
}

function renderPeqResults(results) {
    const loadingState = document.getElementById('resultsLoading');
    const resultsContent = document.getElementById('resultsContent');
    const emptyState = document.getElementById('resultsEmpty');
    
    if (loadingState) loadingState.style.display = 'none';
    if (emptyState) emptyState.classList.add('d-none');
    if (resultsContent) resultsContent.style.display = 'block';
    
    const { summary, products } = results;
    const averageCmg = products.length > 0 ? summary.totalWeightedCMG / products.length : 0;
    const totalMix = summary.totalMix || products.reduce((acc, product) => acc + (product.mix || 0), 0);
    
    document.getElementById('cardFixedCosts').textContent = formatCurrency(summary.totalFixedCostsMonthly);
    document.getElementById('cardWeightedCMG').textContent = formatCurrency(summary.totalWeightedCMG);
    document.getElementById('cardPeqUnits').textContent = formatNumber(summary.peqUnits, 2);
    document.getElementById('cardPeqRevenue').textContent = formatCurrency(summary.totalRevenue);
    document.getElementById('cmgAverageBadge').textContent = `Promedio: ${formatCurrency(averageCmg)}`;
    document.getElementById('resultsLastUpdated').textContent = `Actualizado ${new Date().toLocaleString('es-MX')}`;
    
    const tbody = document.getElementById('resultsProductsTable');
    if (tbody) {
        let rowsHtml = products.map(product => `
            <tr>
                <td class="fw-semibold">${product.name}</td>
                <td class="text-end">${formatCurrency(product.price)}</td>
                <td class="text-end">${formatCurrency(product.variableCost)}</td>
                <td class="text-end">${formatNumber(product.mix, 2)}%</td>
                <td class="text-end ${product.cmgUnit >= 0 ? 'text-success' : 'text-danger'}">${formatCurrency(product.cmgUnit)}</td>
                <td class="text-end">${formatCurrency(product.cmgWeighted)}</td>
            </tr>
        `).join('');
        
        rowsHtml += `
            <tr class="table-light fw-semibold">
                <td>Total</td>
                <td></td>
                <td></td>
                <td class="text-end">${formatNumber(summary.totalMix, 2)}%</td>
                <td></td>
                <td class="text-end">${formatCurrency(summary.totalWeightedCMG)}</td>
            </tr>
        `;
        
        tbody.innerHTML = rowsHtml;
    }
    
    const totalPeqUnitsValue = document.getElementById('totalPeqUnitsValue');
    if (totalPeqUnitsValue) {
        totalPeqUnitsValue.textContent = formatNumber(summary.peqUnits, 2);
    }
    const totalPeqRevenueValue = document.getElementById('totalPeqRevenueValue');
    if (totalPeqRevenueValue) {
        totalPeqRevenueValue.textContent = formatCurrency(summary.totalRevenue);
    }
    
    const verificationBody = document.getElementById('resultsVerificationTable');
    const verificationSaleTotal = document.getElementById('verificationSaleTotal');
    const verificationCmgTotal = document.getElementById('verificationCmgTotal');
    if (verificationBody) {
        let verificationRows = '';
        let verificationSaleSum = 0;
        let verificationCmgSum = 0;
        
        if (products.length === 0) {
            verificationRows = `
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">
                        Completa los pasos anteriores para generar la comprobación.
                    </td>
                </tr>
            `;
        } else {
            verificationRows = products.map(product => {
                const quantitySold = summary.peqUnits * ((product.mix || 0) / 100);
                const saleTotal = quantitySold * product.price;
                const cmgTotal = quantitySold * product.cmgUnit;
                verificationSaleSum += saleTotal;
                verificationCmgSum += cmgTotal;
                
                return `
                    <tr>
                        <td>${product.name}</td>
                        <td class="text-end">${formatNumber(quantitySold, 2)}</td>
                        <td class="text-end">${formatCurrency(product.price)}</td>
                        <td class="text-end">${formatCurrency(saleTotal)}</td>
                        <td class="text-end">${formatCurrency(cmgTotal)}</td>
                    </tr>
                `;
            }).join('');
        }
        
        verificationBody.innerHTML = verificationRows;
        if (verificationSaleTotal) {
            verificationSaleTotal.textContent = formatCurrency(verificationSaleSum);
        }
        if (verificationCmgTotal) {
            verificationCmgTotal.textContent = formatCurrency(verificationCmgSum);
        }
    }
    
    const insights = document.getElementById('resultsInsights');
    const insightsSecondary = document.getElementById('resultsInsightsSecondary');
    if (insights) {
        const topProduct = products.length > 0
            ? products.reduce((prev, current) => current.cmgWeighted > prev.cmgWeighted ? current : prev)
            : null;
        
        if (topProduct) {
            insights.innerHTML = `
                <h6 class="text-uppercase text-muted mb-2">Insights rápidos</h6>
                <p class="mb-2">
                    <strong>${topProduct.name}</strong> aporta 
                    <span class="text-success">${formatCurrency(topProduct.cmgWeighted)}</span> al CMG ponderado.
                </p>
                <p class="mb-0">
                    Se requieren <strong>${formatNumber(topProduct.peqUnits, 2)}</strong> unidades de este producto 
                    (${formatNumber(topProduct.mix, 2)}% del mix) para alcanzar el PEQ.
                </p>
            `;
        } else {
            insights.innerHTML = `
                <h6 class="text-uppercase text-muted mb-2">Insights rápidos</h6>
                <p class="mb-0">Completa los pasos anteriores para generar recomendaciones automáticas.</p>
            `;
        }
    }
    if (insightsSecondary) {
        const lowestProduct = products.length > 0
            ? products.reduce((prev, current) => current.cmgWeighted < prev.cmgWeighted ? current : prev)
            : null;
        if (lowestProduct) {
            insightsSecondary.innerHTML = `
                <h6 class="text-uppercase text-muted mb-2">Insights adicionales</h6>
                <p class="mb-2">
                    <strong>${lowestProduct.name}</strong> es el producto con menor aporte al CMG ponderado.
                </p>
                <p class="mb-0 text-muted">
                    Considera revisar su precio o su estructura de costos para incrementar la contribución.
                </p>
            `;
        } else {
            insightsSecondary.innerHTML = `
                <h6 class="text-uppercase text-muted mb-2">Insights adicionales</h6>
                <p class="mb-0">No hay datos suficientes para generar más recomendaciones.</p>
            `;
        }
    }
    
    renderPeqCharts(results);
}

function renderPeqCharts(results) {
    destroyResultsCharts();
    
    const labels = results.products.map(product => product.name);
    const cmgData = results.products.map(product => product.cmgWeighted);
    const quantityData = results.products.map(product => product.peqUnits);
    const revenueData = results.products.map(product => product.peqRevenue);
    const palette = ['#4c6ef5', '#0ca678', '#845ef7', '#f06595', '#fab005', '#2f9e44', '#22b8cf', '#ff922b', '#099268'];
    const colors = labels.map((_, index) => palette[index % palette.length]);
    
    const cmgCanvas = document.getElementById('cmgBarChart');
    if (cmgCanvas) {
        peqCharts.cmg = new Chart(cmgCanvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'CMG ponderado',
                    data: cmgData,
                    backgroundColor: colors,
                    borderRadius: 10
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => formatCurrency(value)
                        }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
    
    const revenueCanvas = document.getElementById('revenuePieChart');
    if (revenueCanvas) {
        peqCharts.revenue = new Chart(revenueCanvas, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: revenueData,
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: context => `${context.label}: ${formatCurrency(context.parsed)}`
                        }
                    }
                },
                cutout: '65%'
            }
        });
    }
    
    const quantityCanvas = document.getElementById('quantityBarChart');
    if (quantityCanvas) {
        peqCharts.quantity = new Chart(quantityCanvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Cantidad vendida (unidades)',
                    data: quantityData,
                    backgroundColor: colors,
                    borderRadius: 10
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => formatNumber(value, 0)
                        }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
    
}

function destroyResultsCharts() {
    if (peqCharts.cmg) {
        peqCharts.cmg.destroy();
        peqCharts.cmg = null;
    }
    if (peqCharts.revenue) {
        peqCharts.revenue.destroy();
        peqCharts.revenue = null;
    }
    if (peqCharts.quantity) {
        peqCharts.quantity.destroy();
        peqCharts.quantity = null;
    }
}

function exportProjectReport(view = 'summary') {
    if (!currentProjectId) {
        alert('Debes guardar el proyecto antes de exportarlo.');
        return;
    }
    const safeView = view === 'detail' ? 'detail' : 'summary';
    window.open(`export_project.php?project_id=${currentProjectId}&view=${safeView}`, '_blank');
}
</script>

<?php include '../../includes/footer.php'; ?>

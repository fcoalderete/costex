<?php
/**
 * COSTEXPEQ - Proyectos de una Empresa
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

require_once '../../config/database.php';

$company_id = $_GET['id'] ?? null;

if (!$company_id) {
    header('Location: dashboard.php');
    exit();
}

$page_title = "Proyectos de la Empresa - COSTEXPEQ";
include '../../includes/header.php';

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Obtener información de la empresa
$stmt_company = $db->prepare("
    SELECT * FROM costexpeq_companies 
    WHERE id = :id AND user_id = :user_id
");
$stmt_company->bindParam(':id', $company_id);
$stmt_company->bindParam(':user_id', $user_id);
$stmt_company->execute();
$company = $stmt_company->fetch();

if (!$company) {
    header('Location: dashboard.php');
    exit();
}

// Obtener proyectos de la empresa
$stmt_projects = $db->prepare("
    SELECT 
        cp.*,
        (SELECT COUNT(*) FROM costexpeq_products WHERE project_id = cp.id) as total_products,
        (SELECT COUNT(*) FROM costexpeq_fixed_costs WHERE project_id = cp.id) as total_fixed_costs
    FROM costexpeq_projects cp
    WHERE cp.company_id = :company_id
    ORDER BY cp.created_at DESC
");
$stmt_projects->bindParam(':company_id', $company_id);
$stmt_projects->execute();
$projects = $stmt_projects->fetchAll();
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="dashboard.php" class="btn btn-sm btn-outline-secondary me-3">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <h1 class="h3 mb-1 d-inline">
                        Proyectos de: <?php echo htmlspecialchars($company['name']); ?>
                    </h1>
                    <p class="text-muted mb-0"><?php echo htmlspecialchars($company['description'] ?? ''); ?></p>
                </div>
                <div>
                    <a href="create_project.php?company_id=<?php echo $company_id; ?>" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>
                        Nuevo Proyecto
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <?php if (count($projects) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nombre del Proyecto</th>
                                        <th>Descripción</th>
                                        <th>Periodo</th>
                                        <th>Productos</th>
                                        <th>Costos Fijos</th>
                                        <th>Estado</th>
                                        <th>Fecha Creación</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($projects as $project): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($project['name']); ?></strong>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars(substr($project['description'] ?? 'Sin descripción', 0, 50)); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo ucfirst($project['period_type']); ?> - 
                                                    <?php echo $project['period_value']; ?> periodos
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo $project['total_products']; ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $project['total_fixed_costs']; ?></span>
                                            </td>
                                            <td>
                                                <?php
                                                $status_badges = [
                                                    'borrador' => 'secondary',
                                                    'en_proceso' => 'success',
                                                    'completado' => 'info',
                                                    'archivado' => 'dark'
                                                ];
                                                $badge_class = $status_badges[$project['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $badge_class; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($project['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <a href="project_detail.php?id=<?php echo $project['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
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
                            <p class="text-muted">No hay proyectos registrados para esta empresa</p>
                            <a href="create_project.php?company_id=<?php echo $company_id; ?>" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>
                                Crear Primer Proyecto
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>







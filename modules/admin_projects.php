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

// Base path para enlaces dentro del módulo
$base_path = '';

$database = new Database();
$db = $database->getConnection();

// Obtener proyectos con información completa
$stmt = $db->query("
    SELECT p.*, c.name as company_name, u.name as user_name,
           (SELECT COUNT(*) FROM costexpeq_products WHERE project_id = p.id) as total_products,
           (SELECT COUNT(*) FROM costexpeq_fixed_costs WHERE project_id = p.id) as total_fixed_costs
    FROM costexpeq_projects p
    INNER JOIN costexpeq_companies c ON p.company_id = c.id
    INNER JOIN users u ON c.user_id = u.id
    ORDER BY p.created_at DESC
");
$projects = $stmt->fetchAll();

$page_title = "Consultar Proyectos";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-sm mb-2">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                    <h2 class="mb-0">
                        <i class="fas fa-project-diagram me-2"></i>
                        Consultar Proyectos
                    </h2>
                </div>
            </div>
            
            <!-- Projects Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Descripción</th>
                                    <th>Empresa</th>
                                    <th>Usuario</th>
                                    <th>Periodo</th>
                                    <th>Productos</th>
                                    <th>Costos Fijos</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($projects)): ?>
                                    <tr>
                                        <td colspan="11" class="text-center text-muted">
                                            <i class="fas fa-info-circle me-2"></i>
                                            No hay proyectos registrados
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($projects as $project): ?>
                                        <tr>
                                            <td><?php echo $project['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($project['name']); ?></strong></td>
                                            <td><small><?php echo htmlspecialchars(substr($project['description'] ?? '-', 0, 40)); ?></small></td>
                                            <td><?php echo htmlspecialchars($project['company_name']); ?></td>
                                            <td>
                                                <small><?php echo htmlspecialchars($project['user_name']); ?></small>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php echo ucfirst($project['period_type']); ?>
                                                    <br>
                                                    <?php echo $project['period_value']; ?> <?php echo $project['period_type'] === 'mensual' ? 'meses' : 'años'; ?>
                                                </small>
                                            </td>
                                            <td><span class="badge bg-primary"><?php echo $project['total_products']; ?></span></td>
                                            <td><span class="badge bg-info"><?php echo $project['total_fixed_costs']; ?></span></td>
                                            <td>
                                                <?php
                                                $status_badges = [
                                                    'borrador' => 'secondary',
                                                    'en_proceso' => 'warning',
                                                    'completado' => 'success',
                                                    'archivado' => 'dark'
                                                ];
                                                $badge = $status_badges[$project['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $badge; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                                </span>
                                            </td>
                                            <td><small><?php echo date('d/m/Y', strtotime($project['created_at'])); ?></small></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewProjectDetails(<?php echo htmlspecialchars(json_encode($project)); ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Project Details Modal -->
<div class="modal fade" id="projectDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalles del Proyecto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="projectDetailsContent">
                <!-- Se llena dinámicamente -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewProjectDetails(project) {
    const content = `
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-primary">Información del Proyecto</h6>
                <p><strong>ID:</strong> ${project.id}</p>
                <p><strong>Nombre:</strong> ${project.name}</p>
                <p><strong>Descripción:</strong> ${project.description || '-'}</p>
                <p><strong>Periodo:</strong> ${project.period_value} ${project.period_type === 'mensual' ? 'meses' : 'años'} (${project.period_type})</p>
                <p><strong>Fecha Inicio:</strong> ${new Date(project.start_date).toLocaleDateString('es-MX')}</p>
            </div>
            <div class="col-md-6">
                <h6 class="text-success">Organización</h6>
                <p><strong>Empresa:</strong> ${project.company_name}</p>
                <p><strong>Usuario:</strong> ${project.user_name}</p>
                <p><strong>Estado:</strong> <span class="badge bg-success">${project.status}</span></p>
                <p><strong>Fecha registro:</strong> ${new Date(project.created_at).toLocaleDateString('es-MX')}</p>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-info">Estadísticas</h6>
                <p><strong>Productos:</strong> <span class="badge bg-primary">${project.total_products}</span></p>
                <p><strong>Costos Fijos:</strong> <span class="badge bg-info">${project.total_fixed_costs}</span></p>
            </div>
        </div>
    `;
    
    document.getElementById('projectDetailsContent').innerHTML = content;
    
    const modal = new bootstrap.Modal(document.getElementById('projectDetailsModal'));
    modal.show();
}
</script>

<?php include '../includes/footer.php'; ?>



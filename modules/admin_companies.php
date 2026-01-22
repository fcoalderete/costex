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

// Obtener empresas con información de usuarios
$stmt = $db->query("
    SELECT c.*, u.name as user_name, u.email as user_email,
           (SELECT COUNT(*) FROM costexpeq_projects WHERE company_id = c.id) as total_projects
    FROM costexpeq_companies c
    INNER JOIN users u ON c.user_id = u.id
    ORDER BY c.created_at DESC
");
$companies = $stmt->fetchAll();

$page_title = "Consultar Empresas";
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
                        <i class="fas fa-building me-2"></i>
                        Consultar Empresas
                    </h2>
                </div>
            </div>
            
            <!-- Companies Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>RFC</th>
                                    <th>Giro</th>
                                    <th>Ciudad</th>
                                    <th>Estado</th>
                                    <th>Usuario</th>
                                    <th>Proyectos</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($companies)): ?>
                                    <tr>
                                        <td colspan="11" class="text-center text-muted">
                                            <i class="fas fa-info-circle me-2"></i>
                                            No hay empresas registradas
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($companies as $company): ?>
                                        <tr>
                                            <td><?php echo $company['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($company['name']); ?></strong></td>
                                            <td><small><?php echo htmlspecialchars($company['rfc'] ?? '-'); ?></small></td>
                                            <td><small><?php echo htmlspecialchars(substr($company['giro'] ?? '-', 0, 30)); ?></small></td>
                                            <td><?php echo htmlspecialchars($company['city'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($company['state'] ?? '-'); ?></td>
                                            <td>
                                                <small>
                                                    <?php echo htmlspecialchars($company['user_name']); ?>
                                                    <br>
                                                    <code><?php echo htmlspecialchars($company['user_email']); ?></code>
                                                </small>
                                            </td>
                                            <td><span class="badge bg-primary"><?php echo $company['total_projects']; ?></span></td>
                                            <td>
                                                <?php
                                                $status_badges = [
                                                    'active' => 'success',
                                                    'inactive' => 'secondary',
                                                    'archived' => 'dark'
                                                ];
                                                $badge = $status_badges[$company['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $badge; ?>">
                                                    <?php echo ucfirst($company['status']); ?>
                                                </span>
                                            </td>
                                            <td><small><?php echo date('d/m/Y', strtotime($company['created_at'])); ?></small></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewCompanyDetails(<?php echo htmlspecialchars(json_encode($company)); ?>)">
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

<!-- Company Details Modal -->
<div class="modal fade" id="companyDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalles de la Empresa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="companyDetailsContent">
                <!-- Se llena dinámicamente -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewCompanyDetails(company) {
    const content = `
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-primary">Información General</h6>
                <p><strong>ID:</strong> ${company.id}</p>
                <p><strong>Nombre:</strong> ${company.name}</p>
                <p><strong>Descripción:</strong> ${company.description || '-'}</p>
                <p><strong>RFC:</strong> ${company.rfc || '-'}</p>
                <p><strong>Giro:</strong> ${company.giro || '-'}</p>
            </div>
            <div class="col-md-6">
                <h6 class="text-success">Ubicación</h6>
                <p><strong>Domicilio:</strong> ${company.address || '-'}</p>
                <p><strong>Ciudad:</strong> ${company.city || '-'}</p>
                <p><strong>Estado:</strong> ${company.state || '-'}</p>
                <p><strong>Código Postal:</strong> ${company.postal_code || '-'}</p>
                <p><strong>País:</strong> ${company.country || '-'}</p>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-info">Contacto</h6>
                <p><strong>Teléfono:</strong> ${company.phone || '-'}</p>
                <p><strong>Sitio Web:</strong> ${company.website || '-'}</p>
                <p><strong>Email:</strong> ${company.contact_email || '-'}</p>
                <p><strong>Persona de Contacto:</strong> ${company.contact_person || '-'}</p>
                <p><strong>Régimen Fiscal:</strong> ${company.tax_regime || '-'}</p>
            </div>
            <div class="col-md-6">
                <h6 class="text-warning">Sistema</h6>
                <p><strong>Usuario:</strong> ${company.user_name}</p>
                <p><strong>Email Usuario:</strong> ${company.user_email}</p>
                <p><strong>Proyectos:</strong> <span class="badge bg-primary">${company.total_projects}</span></p>
                <p><strong>Estado:</strong> <span class="badge bg-success">${company.status}</span></p>
                <p><strong>Fecha registro:</strong> ${new Date(company.created_at).toLocaleDateString('es-MX')}</p>
            </div>
        </div>
    `;
    
    document.getElementById('companyDetailsContent').innerHTML = content;
    
    const modal = new bootstrap.Modal(document.getElementById('companyDetailsModal'));
    modal.show();
}
</script>

<?php include '../includes/footer.php'; ?>



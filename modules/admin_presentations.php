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

$message = '';
$error = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name)) {
            $error = 'El nombre es obligatorio';
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO presentation_types (name, description) VALUES (:name, :description)");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                
                if ($stmt->execute()) {
                    $message = 'Tipo de empaque creado exitosamente';
                }
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = 'Este tipo de empaque ya existe';
                } else {
                    $error = 'Error al crear el empaque: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? 0;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name)) {
            $error = 'El nombre es obligatorio';
        } else {
            try {
                $stmt = $db->prepare("UPDATE presentation_types SET name = :name, description = :description WHERE id = :id");
                $stmt->bindParam(':id', $id);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                
                if ($stmt->execute()) {
                    $message = 'Tipo de empaque actualizado exitosamente';
                }
            } catch (PDOException $e) {
                $error = 'Error al actualizar el empaque: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        
        try {
            $stmt = $db->prepare("DELETE FROM presentation_types WHERE id = :id");
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $message = 'Tipo de empaque eliminado exitosamente';
            }
        } catch (PDOException $e) {
            $error = 'Error al eliminar el empaque: ' . $e->getMessage();
        }
    }
}

// Obtener empaques
$stmt = $db->query("SELECT * FROM presentation_types ORDER BY name");
$presentations = $stmt->fetchAll();

$page_title = "Gestión de Tipos de Empaque";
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
                        <i class="fas fa-box me-2"></i>
                        Gestión de Tipos de Empaque
                    </h2>
                </div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPresentationModal">
                    <i class="fas fa-plus me-2"></i>
                    Nuevo Tipo
                </button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Presentations Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Descripción</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($presentations)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            <i class="fas fa-info-circle me-2"></i>
                                            No hay tipos de empaque registrados
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($presentations as $pres): ?>
                                        <tr>
                                            <td><?php echo $pres['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($pres['name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($pres['description'] ?? '-'); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($pres['created_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="editPresentation(<?php echo htmlspecialchars(json_encode($pres)); ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deletePresentation(<?php echo $pres['id']; ?>, '<?php echo htmlspecialchars($pres['name']); ?>')">
                                                    <i class="fas fa-trash"></i>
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

<!-- Create/Edit Modal -->
<div class="modal fade" id="createPresentationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Nuevo Tipo de Empaque</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" id="modalAction" value="create">
                    <input type="hidden" name="id" id="modalId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                        <small class="text-muted">Ej: Caja, Bolsa, Costal, Bote</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Descripción</label>
                        <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deletePresentationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Eliminación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="deletePresentationId">
                    <p>¿Estás seguro de que deseas eliminar el tipo de empaque <strong id="deletePresentationName"></strong>?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Esta acción no se puede deshacer. Verifica que el tipo no esté en uso.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>
                        Eliminar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editPresentation(presentation) {
    document.getElementById('modalTitle').textContent = 'Editar Tipo de Empaque';
    document.getElementById('modalAction').value = 'update';
    document.getElementById('modalId').value = presentation.id;
    document.getElementById('name').value = presentation.name;
    document.getElementById('description').value = presentation.description || '';
    
    const modal = new bootstrap.Modal(document.getElementById('createPresentationModal'));
    modal.show();
}

function deletePresentation(id, name) {
    document.getElementById('deletePresentationId').value = id;
    document.getElementById('deletePresentationName').textContent = name;
    
    const modal = new bootstrap.Modal(document.getElementById('deletePresentationModal'));
    modal.show();
}

// Reset modal on close
document.getElementById('createPresentationModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('modalTitle').textContent = 'Nuevo Tipo de Empaque';
    document.getElementById('modalAction').value = 'create';
    document.getElementById('modalId').value = '';
    document.getElementById('name').value = '';
    document.getElementById('description').value = '';
});
</script>

<?php include '../includes/footer.php'; ?>



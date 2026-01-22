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
        $symbol = trim($_POST['symbol'] ?? '');
        $type = $_POST['type'] ?? '';
        $is_base = isset($_POST['is_base']) ? 1 : 0;
        
        if (empty($name) || empty($symbol) || empty($type)) {
            $error = 'Todos los campos son obligatorios';
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO measurement_units (name, symbol, type, is_base) VALUES (:name, :symbol, :type, :is_base)");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':symbol', $symbol);
                $stmt->bindParam(':type', $type);
                $stmt->bindParam(':is_base', $is_base);
                
                if ($stmt->execute()) {
                    $message = 'Unidad creada exitosamente';
                }
            } catch (PDOException $e) {
                $error = 'Error al crear la unidad: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? 0;
        $name = trim($_POST['name'] ?? '');
        $symbol = trim($_POST['symbol'] ?? '');
        $type = $_POST['type'] ?? '';
        $is_base = isset($_POST['is_base']) ? 1 : 0;
        
        if (empty($name) || empty($symbol) || empty($type)) {
            $error = 'Todos los campos son obligatorios';
        } else {
            try {
                $stmt = $db->prepare("UPDATE measurement_units SET name = :name, symbol = :symbol, type = :type, is_base = :is_base WHERE id = :id");
                $stmt->bindParam(':id', $id);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':symbol', $symbol);
                $stmt->bindParam(':type', $type);
                $stmt->bindParam(':is_base', $is_base);
                
                if ($stmt->execute()) {
                    $message = 'Unidad actualizada exitosamente';
                }
            } catch (PDOException $e) {
                $error = 'Error al actualizar la unidad: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        
        try {
            $stmt = $db->prepare("DELETE FROM measurement_units WHERE id = :id");
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $message = 'Unidad eliminada exitosamente';
            }
        } catch (PDOException $e) {
            $error = 'Error al eliminar la unidad: ' . $e->getMessage();
        }
    }
}

// Obtener unidades
$stmt = $db->query("SELECT * FROM measurement_units ORDER BY type, name");
$units = $stmt->fetchAll();

$page_title = "Gestión de Unidades de Medida";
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
                        <i class="fas fa-ruler me-2"></i>
                        Gestión de Unidades de Medida
                    </h2>
                </div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUnitModal">
                    <i class="fas fa-plus me-2"></i>
                    Nueva Unidad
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
            
            <!-- Units Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Símbolo</th>
                                    <th>Tipo</th>
                                    <th>Base</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($units)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            <i class="fas fa-info-circle me-2"></i>
                                            No hay unidades registradas
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($units as $unit): ?>
                                        <tr>
                                            <td><?php echo $unit['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($unit['name']); ?></strong></td>
                                            <td><code><?php echo htmlspecialchars($unit['symbol']); ?></code></td>
                                            <td>
                                                <?php
                                                $type_badges = [
                                                    'peso' => 'primary',
                                                    'volumen' => 'success',
                                                    'longitud' => 'info',
                                                    'unidad' => 'warning',
                                                    'tiempo' => 'danger',
                                                    'otro' => 'secondary'
                                                ];
                                                $badge = $type_badges[$unit['type']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $badge; ?>">
                                                    <?php echo ucfirst($unit['type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($unit['is_base']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check"></i> Sí
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">No</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($unit['created_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="editUnit(<?php echo htmlspecialchars(json_encode($unit)); ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteUnit(<?php echo $unit['id']; ?>, '<?php echo htmlspecialchars($unit['name']); ?>')">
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
<div class="modal fade" id="createUnitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Nueva Unidad de Medida</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" id="modalAction" value="create">
                    <input type="hidden" name="id" id="modalId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="symbol" class="form-label">Símbolo <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="symbol" name="symbol" required>
                        <small class="text-muted">Ej: kg, lt, m, pza</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="type" class="form-label">Tipo <span class="text-danger">*</span></label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="">Seleccionar...</option>
                            <option value="peso">Peso</option>
                            <option value="volumen">Volumen</option>
                            <option value="longitud">Longitud</option>
                            <option value="unidad">Unidad</option>
                            <option value="tiempo">Tiempo</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_base" name="is_base">
                            <label class="form-check-label" for="is_base">
                                Unidad base del sistema
                            </label>
                        </div>
                        <small class="text-muted">Las unidades base son el estándar de referencia (ej: kg, lt, m, pza)</small>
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
<div class="modal fade" id="deleteUnitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Eliminación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="deleteUnitId">
                    <p>¿Estás seguro de que deseas eliminar la unidad <strong id="deleteUnitName"></strong>?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Esta acción no se puede deshacer. Verifica que la unidad no esté en uso.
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
function editUnit(unit) {
    document.getElementById('modalTitle').textContent = 'Editar Unidad de Medida';
    document.getElementById('modalAction').value = 'update';
    document.getElementById('modalId').value = unit.id;
    document.getElementById('name').value = unit.name;
    document.getElementById('symbol').value = unit.symbol;
    document.getElementById('type').value = unit.type;
    document.getElementById('is_base').checked = unit.is_base == 1;
    
    const modal = new bootstrap.Modal(document.getElementById('createUnitModal'));
    modal.show();
}

function deleteUnit(id, name) {
    document.getElementById('deleteUnitId').value = id;
    document.getElementById('deleteUnitName').textContent = name;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteUnitModal'));
    modal.show();
}

// Reset modal on close
document.getElementById('createUnitModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('modalTitle').textContent = 'Nueva Unidad de Medida';
    document.getElementById('modalAction').value = 'create';
    document.getElementById('modalId').value = '';
    document.getElementById('name').value = '';
    document.getElementById('symbol').value = '';
    document.getElementById('type').value = '';
    document.getElementById('is_base').checked = false;
});
</script>

<?php include '../includes/footer.php'; ?>



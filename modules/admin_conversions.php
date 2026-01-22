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
        $from_unit_id = $_POST['from_unit_id'] ?? 0;
        $to_unit_id = $_POST['to_unit_id'] ?? 0;
        $conversion_factor = $_POST['conversion_factor'] ?? 0;
        
        if (empty($from_unit_id) || empty($to_unit_id) || empty($conversion_factor) || $from_unit_id == $to_unit_id) {
            $error = 'Debes seleccionar unidades diferentes y proporcionar un factor de conversión';
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO unit_equivalences (from_unit_id, to_unit_id, conversion_factor) VALUES (:from_unit_id, :to_unit_id, :conversion_factor)");
                $stmt->bindParam(':from_unit_id', $from_unit_id);
                $stmt->bindParam(':to_unit_id', $to_unit_id);
                $stmt->bindParam(':conversion_factor', $conversion_factor);
                
                if ($stmt->execute()) {
                    $message = 'Conversión creada exitosamente';
                }
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = 'Esta conversión ya existe';
                } else {
                    $error = 'Error al crear la conversión: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        
        try {
            $stmt = $db->prepare("DELETE FROM unit_equivalences WHERE id = :id");
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $message = 'Conversión eliminada exitosamente';
            }
        } catch (PDOException $e) {
            $error = 'Error al eliminar la conversión: ' . $e->getMessage();
        }
    }
}

// Obtener conversiones con nombres de unidades
$stmt = $db->query("
    SELECT ue.*, 
           u1.name as from_name, u1.symbol as from_symbol,
           u2.name as to_name, u2.symbol as to_symbol
    FROM unit_equivalences ue
    INNER JOIN measurement_units u1 ON ue.from_unit_id = u1.id
    INNER JOIN measurement_units u2 ON ue.to_unit_id = u2.id
    ORDER BY u1.type, u1.name, u2.name
");
$conversions = $stmt->fetchAll();

// Obtener unidades para el formulario
$stmt_units = $db->query("SELECT * FROM measurement_units ORDER BY type, name");
$units = $stmt_units->fetchAll();

$page_title = "Gestión de Conversiones de Unidades";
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
                        <i class="fas fa-exchange-alt me-2"></i>
                        Gestión de Conversiones de Unidades
                    </h2>
                </div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createConversionModal">
                    <i class="fas fa-plus me-2"></i>
                    Nueva Conversión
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
            
            <!-- Conversions Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Desde</th>
                                    <th>Hacia</th>
                                    <th>Factor</th>
                                    <th>Ejemplo</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($conversions)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            <i class="fas fa-info-circle me-2"></i>
                                            No hay conversiones registradas
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($conversions as $conv): ?>
                                        <tr>
                                            <td><?php echo $conv['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($conv['from_name']); ?></strong>
                                                <br>
                                                <code><?php echo htmlspecialchars($conv['from_symbol']); ?></code>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($conv['to_name']); ?></strong>
                                                <br>
                                                <code><?php echo htmlspecialchars($conv['to_symbol']); ?></code>
                                            </td>
                                            <td><strong><?php echo number_format($conv['conversion_factor'], 6); ?></strong></td>
                                            <td>
                                                <small class="text-muted">
                                                    1 <?php echo htmlspecialchars($conv['from_symbol']); ?> = 
                                                    <?php echo number_format($conv['conversion_factor'], 2); ?> 
                                                    <?php echo htmlspecialchars($conv['to_symbol']); ?>
                                                </small>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($conv['created_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteConversion(<?php echo $conv['id']; ?>, '<?php echo htmlspecialchars($conv['from_symbol']); ?>', '<?php echo htmlspecialchars($conv['to_symbol']); ?>')">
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

<!-- Create Modal -->
<div class="modal fade" id="createConversionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nueva Conversión de Unidades</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-3">
                        <label for="from_unit_id" class="form-label">Desde <span class="text-danger">*</span></label>
                        <select class="form-select" id="from_unit_id" name="from_unit_id" required>
                            <option value="">Seleccionar unidad...</option>
                            <?php foreach ($units as $unit): ?>
                                <option value="<?php echo $unit['id']; ?>" data-symbol="<?php echo htmlspecialchars($unit['symbol']); ?>">
                                    <?php echo htmlspecialchars($unit['name']); ?> (<?php echo htmlspecialchars($unit['symbol']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="to_unit_id" class="form-label">Hacia <span class="text-danger">*</span></label>
                        <select class="form-select" id="to_unit_id" name="to_unit_id" required>
                            <option value="">Seleccionar unidad...</option>
                            <?php foreach ($units as $unit): ?>
                                <option value="<?php echo $unit['id']; ?>" data-symbol="<?php echo htmlspecialchars($unit['symbol']); ?>">
                                    <?php echo htmlspecialchars($unit['name']); ?> (<?php echo htmlspecialchars($unit['symbol']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="conversion_factor" class="form-label">Factor de Conversión <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="conversion_factor" name="conversion_factor" step="0.000001" required>
                        <small class="text-muted" id="factorHelp">
                            Ingresa cuántas unidades "hacia" equivalen a 1 unidad "desde"
                        </small>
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
<div class="modal fade" id="deleteConversionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Eliminación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="deleteConversionId">
                    <p>¿Estás seguro de que deseas eliminar la conversión <strong id="deleteConversionName"></strong>?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Esta acción no se puede deshacer.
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
document.getElementById('from_unit_id').addEventListener('change', updateFactorHelp);
document.getElementById('to_unit_id').addEventListener('change', updateFactorHelp);

function updateFactorHelp() {
    const fromSelect = document.getElementById('from_unit_id');
    const toSelect = document.getElementById('to_unit_id');
    const helpText = document.getElementById('factorHelp');
    
    const fromOption = fromSelect.options[fromSelect.selectedIndex];
    const toOption = toSelect.options[toSelect.selectedIndex];
    
    if (fromOption.value && toOption.value) {
        const fromSymbol = fromOption.dataset.symbol;
        const toSymbol = toOption.dataset.symbol;
        helpText.textContent = `Ejemplo: 1 ${fromSymbol} = X ${toSymbol}`;
    } else {
        helpText.textContent = 'Ingresa cuántas unidades "hacia" equivalen a 1 unidad "desde"';
    }
}

function deleteConversion(id, from, to) {
    document.getElementById('deleteConversionId').value = id;
    document.getElementById('deleteConversionName').textContent = from + ' → ' + to;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteConversionModal'));
    modal.show();
}
</script>

<?php include '../includes/footer.php'; ?>



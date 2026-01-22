<?php
/**
 * COSTEXPEQ - Detalle del Proyecto
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

require_once '../../config/database.php';

$project_id = $_GET['id'] ?? null;

if (!$project_id) {
    header('Location: dashboard.php');
    exit();
}

$page_title = "Detalle del Proyecto - COSTEXPEQ";
include '../../includes/header.php';

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Obtener información del proyecto
$stmt_project = $db->prepare("
    SELECT 
        cp.*,
        cc.name as company_name,
        cc.id as company_id
    FROM costexpeq_projects cp
    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
    WHERE cp.id = :id AND cc.user_id = :user_id
");
$stmt_project->bindParam(':id', $project_id);
$stmt_project->bindParam(':user_id', $user_id);
$stmt_project->execute();
$project = $stmt_project->fetch();

if (!$project) {
    header('Location: dashboard.php');
    exit();
}

// Obtener productos
$stmt_products = $db->prepare("
    SELECT * FROM costexpeq_products 
    WHERE project_id = :project_id
    ORDER BY created_at
");
$stmt_products->bindParam(':project_id', $project_id);
$stmt_products->execute();
$products = $stmt_products->fetchAll();

// Obtener costos fijos
$stmt_costs = $db->prepare("
    SELECT 
        cfc.*,
        fcc.name as category_name
    FROM costexpeq_fixed_costs cfc
    INNER JOIN fixed_cost_categories fcc ON cfc.category_id = fcc.id
    WHERE cfc.project_id = :project_id
    ORDER BY cfc.created_at
");
$stmt_costs->bindParam(':project_id', $project_id);
$stmt_costs->execute();
$fixed_costs = $stmt_costs->fetchAll();

// Calcular total de costos fijos mensuales
$total_monthly_fixed = 0;
foreach ($fixed_costs as $cost) {
    $monthly_amount = $cost['amount'];
    if ($cost['periodicity'] == 'trimestral') {
        $monthly_amount = $cost['amount'] / 3;
    } elseif ($cost['periodicity'] == 'anual') {
        $monthly_amount = $cost['amount'] / 12;
    }
    $total_monthly_fixed += $monthly_amount;
}

// Obtener análisis de PEQ
$stmt_peq = $db->prepare("
    SELECT 
        bea.*,
        cp.name as product_name
    FROM costexpeq_break_even_analysis bea
    LEFT JOIN costexpeq_products cp ON bea.product_id = cp.id
    WHERE bea.project_id = :project_id
    ORDER BY bea.calculated_at DESC
");
$stmt_peq->bindParam(':project_id', $project_id);
$stmt_peq->execute();
$peq_analysis = $stmt_peq->fetchAll();
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="company_projects.php?id=<?php echo $project['company_id']; ?>" class="btn btn-sm btn-outline-secondary me-3">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <h1 class="h3 mb-1 d-inline">
                        <?php echo htmlspecialchars($project['name']); ?>
                    </h1>
                    <p class="text-muted mb-0">
                        Empresa: <?php echo htmlspecialchars($project['company_name']); ?>
                    </p>
                </div>
                <div>
                    <button class="btn btn-success" onclick="recalculatePEQ()">
                        <i class="fas fa-calculator me-2"></i>
                        Recalcular PEQ
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Información del Proyecto -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Información del Proyecto</h5>
                </div>
                <div class="card-body">
                    <p><strong>Descripción:</strong> <?php echo htmlspecialchars($project['description'] ?? 'Sin descripción'); ?></p>
                    <p><strong>Periodo:</strong> <?php echo ucfirst($project['period_type']); ?> - <?php echo $project['period_value']; ?> periodos</p>
                    <p><strong>Fecha de Inicio:</strong> <?php echo date('d/m/Y', strtotime($project['start_date'])); ?></p>
                    <p><strong>Estado:</strong> 
                        <span class="badge bg-<?php 
                            echo $project['status'] == 'en_proceso' ? 'success' : 
                                ($project['status'] == 'completado' ? 'info' : 'secondary'); 
                        ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Resumen Financiero</h5>
                </div>
                <div class="card-body">
                    <p><strong>Total Costos Fijos Mensuales:</strong> $<?php echo number_format($total_monthly_fixed, 2); ?></p>
                    <p><strong>Total Productos:</strong> <?php echo count($products); ?></p>
                    <p><strong>Total Costos Fijos:</strong> <?php echo count($fixed_costs); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Análisis de Punto de Equilibrio -->
    <?php if (count($peq_analysis) > 0): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Análisis de Punto de Equilibrio</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Precio Venta</th>
                                        <th>Costo Variable Unit.</th>
                                        <th>Margen Contribución</th>
                                        <th>% Margen</th>
                                        <th>PEQ Unidades</th>
                                        <th>PEQ Monto (MXN)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($peq_analysis as $peq): ?>
                                        <tr>
                                            <td>
                                                <?php if ($peq['product_name']): ?>
                                                    <strong><?php echo htmlspecialchars($peq['product_name']); ?></strong>
                                                <?php else: ?>
                                                    <em>Proyecto Completo (Promedio Ponderado)</em>
                                                <?php endif; ?>
                                            </td>
                                            <td>$<?php echo number_format($peq['sale_price'], 2); ?></td>
                                            <td>$<?php echo number_format($peq['variable_cost_unit'], 2); ?></td>
                                            <td>$<?php echo number_format($peq['contribution_margin'], 2); ?></td>
                                            <td><?php echo number_format($peq['contribution_margin_percentage'], 2); ?>%</td>
                                            <td><?php echo number_format($peq['break_even_units'], 2); ?></td>
                                            <td><strong>$<?php echo number_format($peq['break_even_amount'], 2); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Productos -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Productos (<?php echo count($products); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (count($products) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nombre</th>
                                        <th>Precio Venta</th>
                                        <th>Costo Variable Unit.</th>
                                        <th>Costo Variable Total</th>
                                        <th>% Participación</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                                            <td>$<?php echo number_format($product['sale_price'], 2); ?></td>
                                            <td>$<?php echo number_format($product['variable_cost_unit'], 2); ?></td>
                                            <td>$<?php echo number_format($product['variable_cost_total'], 2); ?></td>
                                            <td><?php echo number_format($product['expected_sales_mix_percentage'], 2); ?>%</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center">No hay productos registrados</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Costos Fijos -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Costos Fijos (<?php echo count($fixed_costs); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (count($fixed_costs) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Categoría</th>
                                        <th>Nombre</th>
                                        <th>Periodicidad</th>
                                        <th>Monto</th>
                                        <th>Monto Mensual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($fixed_costs as $cost): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($cost['category_name']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($cost['name']); ?></strong></td>
                                            <td><?php echo ucfirst($cost['periodicity']); ?></td>
                                            <td>$<?php echo number_format($cost['amount'], 2); ?></td>
                                            <td>
                                                <?php
                                                $monthly = $cost['amount'];
                                                if ($cost['periodicity'] == 'trimestral') {
                                                    $monthly = $cost['amount'] / 3;
                                                } elseif ($cost['periodicity'] == 'anual') {
                                                    $monthly = $cost['amount'] / 12;
                                                }
                                                ?>
                                                <strong>$<?php echo number_format($monthly, 2); ?></strong>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-primary">
                                        <td colspan="4" class="text-end"><strong>Total Mensual:</strong></td>
                                        <td><strong>$<?php echo number_format($total_monthly_fixed, 2); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center">No hay costos fijos registrados</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function recalculatePEQ() {
    if (!confirm('¿Recalcular el punto de equilibrio con los datos actuales?')) {
        return;
    }
    
    fetch('api/break_even.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            project_id: <?php echo $project_id; ?>
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Punto de equilibrio recalculado exitosamente');
            location.reload();
        } else {
            alert('Error: ' + (data.error || 'Error desconocido'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al recalcular el PEQ');
    });
}
</script>

<?php include '../../includes/footer.php'; ?>







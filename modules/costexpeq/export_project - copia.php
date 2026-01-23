<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once '../../config/database.php';

$projectId = $_GET['project_id'] ?? null;
if (!$projectId) {
    die('ID de proyecto requerido.');
}

$database = new Database();
$db = $database->getConnection();
$userId = $_SESSION['user_id'];

$stmtProject = $db->prepare("
    SELECT 
        cp.*,
        cc.name AS company_name,
        cc.description AS company_description
    FROM costexpeq_projects cp
    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
    WHERE cp.id = :id AND cc.user_id = :user_id
");
$stmtProject->bindParam(':id', $projectId, PDO::PARAM_INT);
$stmtProject->bindParam(':user_id', $userId, PDO::PARAM_INT);
$stmtProject->execute();
$project = $stmtProject->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    die('No se encontró el proyecto solicitado.');
}

$stmtProducts = $db->prepare("
    SELECT * FROM costexpeq_products
    WHERE project_id = :project_id
    ORDER BY created_at
");
$stmtProducts->bindParam(':project_id', $projectId, PDO::PARAM_INT);
$stmtProducts->execute();
$products = $stmtProducts->fetchAll(PDO::FETCH_ASSOC);

$stmtCosts = $db->prepare("
    SELECT cfc.*, fcc.name AS category_name
    FROM costexpeq_fixed_costs cfc
    INNER JOIN fixed_cost_categories fcc ON cfc.category_id = fcc.id
    WHERE cfc.project_id = :project_id
    ORDER BY cfc.created_at
");
$stmtCosts->bindParam(':project_id', $projectId, PDO::PARAM_INT);
$stmtCosts->execute();
$fixedCosts = $stmtCosts->fetchAll(PDO::FETCH_ASSOC);

function formatCurrency($value)
{
    return '$' . number_format((float)$value, 2, '.', ',');
}

function formatNumber($value, $decimals = 2)
{
    return number_format((float)$value, $decimals, '.', ',');
}

function getMonthlyEquivalentValue($amount, $periodicity)
{
    $value = (float)$amount;
    $period = strtolower($periodicity ?? 'mensual');
    
    return match ($period) {
        'bimensual'    => $value / 2,
        'trimestral'   => $value / 3,
        'cuatrimestral'=> $value / 4,
        'semestral'    => $value / 6,
        'anual'        => $value / 12,
        default        => $value,
    };
}

$productsMetrics = [];
$totalWeightedCMG = 0;
foreach ($products as $product) {
    $price = (float)($product['sale_price'] ?? 0);
    $variableCost = (float)($product['variable_cost_total'] ?? 0);
    $mix = (float)($product['expected_sales_mix_percentage'] ?? 0);
    $cmgUnit = $price - $variableCost;
    $cmgWeighted = $cmgUnit * ($mix / 100);
    
    $productsMetrics[] = [
        'name' => $product['name'] ?? 'Producto sin nombre',
        'price' => $price,
        'variable_cost' => $variableCost,
        'mix' => $mix,
        'cmg_unit' => $cmgUnit,
        'cmg_weighted' => $cmgWeighted,
    ];
    
    $totalWeightedCMG += $cmgWeighted;
}

$totalFixedCostsMonthly = array_reduce(
    $fixedCosts,
    fn($carry, $cost) => $carry + getMonthlyEquivalentValue($cost['amount'] ?? 0, $cost['periodicity'] ?? 'mensual'),
    0
);

$peqUnits = $totalWeightedCMG > 0 ? $totalFixedCostsMonthly / $totalWeightedCMG : 0;
$totalRevenue = 0;

foreach ($productsMetrics as $index => $metric) {
    $mixDecimal = ($metric['mix'] ?? 0) / 100;
    $peqUnitsProduct = $peqUnits * $mixDecimal;
    $peqRevenue = $peqUnitsProduct * $metric['price'];
    
    $productsMetrics[$index]['peq_units'] = $peqUnitsProduct;
    $productsMetrics[$index]['peq_revenue'] = $peqRevenue;
    
    $totalRevenue += $peqRevenue;
}

$generatedAt = (new DateTime('now', new DateTimeZone('America/Mexico_City')))->format('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte del Proyecto | COSTEXPEQ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6fb;
            font-family: 'Poppins', 'Segoe UI', sans-serif;
        }
        .report-card {
            border-radius: 18px;
            border: none;
            box-shadow: 0 20px 45px -20px rgba(15, 23, 42, 0.25);
            background: #fff;
        }
        .summary-card {
            border-radius: 18px;
            padding: 22px;
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow: 0 20px 45px -20px rgba(15, 23, 42, 0.2);
        }
        .summary-card small {
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #6c757d;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #fff;
            }
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4">
            <div>
                <h1 class="h3 mb-1">Reporte del Proyecto</h1>
                <p class="text-muted mb-0">
                    <strong><?php echo htmlspecialchars($project['name']); ?></strong> · 
                    <?php echo htmlspecialchars($project['company_name']); ?>
                </p>
                <small class="text-muted">Generado el <?php echo $generatedAt; ?></small>
            </div>
            <div class="no-print mt-3 mt-lg-0">
                <button class="btn btn-outline-primary me-2" onclick="window.print()">
                    <i class="fas fa-print me-2"></i>Imprimir / Exportar PDF
                </button>
                <a href="javascript:history.back()" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Volver
                </a>
            </div>
        </div>
        
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="summary-card h-100">
                    <small>Costos Fijos Mensuales</small>
                    <h3 class="mt-2 mb-0"><?php echo formatCurrency($totalFixedCostsMonthly); ?></h3>
                    <p class="text-muted mb-0">Equivalente mensual de todos los costos fijos</p>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="summary-card h-100">
                    <small>CMG Ponderado Total</small>
                    <h3 class="mt-2 mb-0"><?php echo formatCurrency($totalWeightedCMG); ?></h3>
                    <p class="text-muted mb-0">Margen combinado de los productos</p>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="summary-card h-100">
                    <small>PEQ Unidades</small>
                    <h3 class="mt-2 mb-0"><?php echo formatNumber($peqUnits, 2); ?></h3>
                    <p class="text-muted mb-0">Unidades necesarias para cubrir los costos fijos</p>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="summary-card h-100">
                    <small>PEQ Dinero</small>
                    <h3 class="mt-2 mb-0"><?php echo formatCurrency($totalRevenue); ?></h3>
                    <p class="text-muted mb-0">Ingresos estimados al punto de equilibrio</p>
                </div>
            </div>
        </div>
        
        <div class="card report-card mb-4">
            <div class="card-header bg-white border-0">
                <h5 class="mb-0"><i class="fas fa-layer-group me-2 text-primary"></i>Detalle por producto</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Costo variable</th>
                                <th class="text-end">CMG unitario</th>
                                <th class="text-end">% Mix</th>
                                <th class="text-end">CMG ponderado</th>
                                <th class="text-end">PEQ unidades</th>
                                <th class="text-end">Venta al PEQ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($productsMetrics) === 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        No hay productos registrados para este proyecto.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($productsMetrics as $metric): ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($metric['name']); ?></td>
                                        <td class="text-end"><?php echo formatCurrency($metric['price']); ?></td>
                                        <td class="text-end"><?php echo formatCurrency($metric['variable_cost']); ?></td>
                                        <td class="text-end <?php echo $metric['cmg_unit'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo formatCurrency($metric['cmg_unit']); ?>
                                        </td>
                                        <td class="text-end"><?php echo formatNumber($metric['mix'], 2); ?>%</td>
                                        <td class="text-end"><?php echo formatCurrency($metric['cmg_weighted']); ?></td>
                                        <td class="text-end"><?php echo formatNumber($metric['peq_units'], 2); ?></td>
                                        <td class="text-end"><?php echo formatCurrency($metric['peq_revenue']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card report-card mb-4">
            <div class="card-header bg-white border-0">
                <h5 class="mb-0"><i class="fas fa-coins me-2 text-primary"></i>Costos fijos registrados</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Categoría</th>
                                <th>Nombre</th>
                                <th>Periodicidad</th>
                                <th class="text-end">Monto</th>
                                <th class="text-end">Equivalente mensual</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($fixedCosts) === 0): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        No hay costos fijos registrados para este proyecto.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($fixedCosts as $cost): ?>
                                    <?php 
                                        $monthlyEquivalent = getMonthlyEquivalentValue($cost['amount'] ?? 0, $cost['periodicity'] ?? 'mensual');
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($cost['category_name'] ?? 'Sin categoría'); ?></td>
                                        <td><?php echo htmlspecialchars($cost['name'] ?? 'Sin nombre'); ?></td>
                                        <td><?php echo ucfirst($cost['periodicity'] ?? 'mensual'); ?></td>
                                        <td class="text-end"><?php echo formatCurrency($cost['amount'] ?? 0); ?></td>
                                        <td class="text-end"><?php echo formatCurrency($monthlyEquivalent); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="table-light fw-semibold">
                                    <td colspan="4" class="text-end">Total mensual</td>
                                    <td class="text-end"><?php echo formatCurrency($totalFixedCostsMonthly); ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <?php if (!empty($project['description']) || !empty($project['company_description'])): ?>
        <div class="card report-card mb-4">
            <div class="card-header bg-white border-0">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2 text-primary"></i>Notas del proyecto</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($project['description'])): ?>
                    <p class="mb-2"><strong>Descripción del proyecto:</strong> <?php echo nl2br(htmlspecialchars($project['description'])); ?></p>
                <?php endif; ?>
                <?php if (!empty($project['company_description'])): ?>
                    <p class="mb-0 text-muted"><strong>Sobre la empresa:</strong> <?php echo nl2br(htmlspecialchars($project['company_description'])); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script src="https://kit.fontawesome.com/a2e0e9e6c1.js" crossorigin="anonymous"></script>
</body>
</html>





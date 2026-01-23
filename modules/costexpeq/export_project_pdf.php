<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once '../../config/database.php';

$fpdfPath = __DIR__ . '/vendor/fpdf/fpdf.php';
if (!file_exists($fpdfPath)) {
    die('No se encontró la librería PDF requerida.');
}
require_once $fpdfPath;

$projectId = $_GET['project_id'] ?? null;
$view = $_GET['view'] ?? 'summary';
$view = in_array($view, ['summary', 'detail'], true) ? $view : 'summary';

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

$stmtIngredients = $db->prepare("
    SELECT 
        cpi.product_id,
        ci.name AS ingredient_name,
        cpi.quantity,
        cpi.calculated_quantity,
        cpi.unit_cost,
        mu.symbol AS unit_symbol
    FROM costexpeq_product_ingredients cpi
    INNER JOIN costexpeq_products cp ON cpi.product_id = cp.id
    INNER JOIN costexpeq_ingredients ci ON cpi.ingredient_id = ci.id
    INNER JOIN measurement_units mu ON cpi.unit_id = mu.id
    WHERE cp.project_id = :project_id
    ORDER BY cp.id, cpi.id
");
$stmtIngredients->bindParam(':project_id', $projectId, PDO::PARAM_INT);
$stmtIngredients->execute();
$ingredientsRows = $stmtIngredients->fetchAll(PDO::FETCH_ASSOC);

$ingredientsByProduct = [];
foreach ($ingredientsRows as $row) {
    $productId = $row['product_id'];
    if (!isset($ingredientsByProduct[$productId])) {
        $ingredientsByProduct[$productId] = [];
    }
    $ingredientsByProduct[$productId][] = $row;
}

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

    switch ($period) {
        case 'bimensual':
            return $value / 2;
        case 'trimestral':
            return $value / 3;
        case 'cuatrimestral':
            return $value / 4;
        case 'semestral':
            return $value / 6;
        case 'anual':
            return $value / 12;
        default:
            return $value;
    }
}

function utf($text)
{
    return utf8_decode((string)$text);
}

function buildQuickChartUrl($config, $width = 700, $height = 360)
{
    $payload = [
        'width' => $width,
        'height' => $height,
        'format' => 'png',
        'backgroundColor' => 'white',
        'chart' => $config
    ];
    return 'https://quickchart.io/chart?c=' . urlencode(json_encode($payload));
}

function downloadRemoteImage($url)
{
    $tmpFile = tempnam(sys_get_temp_dir(), 'qc_');
    if ($tmpFile === false) {
        return null;
    }
    $tmpFilePng = $tmpFile . '.png';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $data = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($data !== false && $status >= 200 && $status < 300) {
            file_put_contents($tmpFilePng, $data);
            return $tmpFilePng;
        }
    }

    $data = @file_get_contents($url);
    if ($data !== false) {
        file_put_contents($tmpFilePng, $data);
        return $tmpFilePng;
    }

    return null;
}

function addChartToPdf($pdf, $title, $imagePath, $widthMm, $heightMm)
{
    $bottomMargin = 18;
    $requiredSpace = $heightMm + 12;
    $pageHeight = $pdf->GetPageHeight();
    if ($pdf->GetY() + $requiredSpace > ($pageHeight - $bottomMargin)) {
        $pdf->AddPage();
    }

    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(0, 7, utf($title), 0, 1);

    if (!$imagePath) {
        $pdf->SetFont('Arial', '', 9);
        $pdf->MultiCell(0, 5, utf('No se pudo cargar la gráfica. Verifica acceso a quickchart.io.'));
        $pdf->Ln(2);
        return;
    }

    $pdf->Image($imagePath, null, null, $widthMm, $heightMm);
    $pdf->Ln(3);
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
        'id' => $product['id'],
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

$fixedCostsByCategory = [];
foreach ($fixedCosts as $cost) {
    $categoryName = $cost['category_name'] ?? 'Sin categoría';
    $amount = $cost['amount'] ?? 0;
    $periodicity = $cost['periodicity'] ?? 'mensual';
    $monthlyEquivalent = getMonthlyEquivalentValue($amount, $periodicity);
    if (!isset($fixedCostsByCategory[$categoryName])) {
        $fixedCostsByCategory[$categoryName] = 0;
    }
    $fixedCostsByCategory[$categoryName] += $monthlyEquivalent;
}

$productNames = array_map(fn($item) => $item['name'], $productsMetrics);
$productCmgWeighted = array_map(fn($item) => round($item['cmg_weighted'], 2), $productsMetrics);
$productRevenue = array_map(fn($item) => round($item['peq_revenue'], 2), $productsMetrics);
$fixedCategoryNames = array_keys($fixedCostsByCategory);
$fixedCategoryValues = array_map(fn($value) => round($value, 2), array_values($fixedCostsByCategory));

$cmgChartUrl = buildQuickChartUrl([
    'type' => 'bar',
    'data' => [
        'labels' => $productNames,
        'datasets' => [[
            'label' => 'CMG ponderado',
            'data' => $productCmgWeighted,
            'backgroundColor' => 'rgba(59, 130, 246, 0.7)'
        ]]
    ],
    'options' => [
        'plugins' => ['legend' => ['display' => false]],
        'scales' => ['y' => ['beginAtZero' => true]]
    ]
]);

$revenueChartUrl = buildQuickChartUrl([
    'type' => 'pie',
    'data' => [
        'labels' => $productNames,
        'datasets' => [[
            'data' => $productRevenue,
            'backgroundColor' => ['#10b981', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6', '#14b8a6']
        ]]
    ],
    'options' => [
        'plugins' => ['legend' => ['position' => 'bottom']]
    ]
]);

$fixedCostsChartUrl = buildQuickChartUrl([
    'type' => 'bar',
    'data' => [
        'labels' => $fixedCategoryNames,
        'datasets' => [[
            'label' => 'Costo mensual',
            'data' => $fixedCategoryValues,
            'backgroundColor' => 'rgba(16, 185, 129, 0.7)'
        ]]
    ],
    'options' => [
        'plugins' => ['legend' => ['display' => false]],
        'scales' => ['y' => ['beginAtZero' => true]]
    ]
], 600, 260);

$cmgChartImage = downloadRemoteImage($cmgChartUrl);
$revenueChartImage = downloadRemoteImage($revenueChartUrl);
$fixedCostsChartImage = downloadRemoteImage($fixedCostsChartUrl);

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 15);
$pdf->Cell(0, 8, utf('Reporte del Proyecto (' . ($view === 'detail' ? 'Detallado' : 'Resumen') . ')'), 0, 1);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, utf($project['name'] . ' · ' . $project['company_name']), 0, 1);
$pdf->Cell(0, 6, utf('Generado el ' . (new DateTime('now', new DateTimeZone('America/Mexico_City')))->format('d/m/Y H:i')), 0, 1);
$pdf->Ln(2);

$summaryRows = [
    ['Costos Fijos Mensuales', formatCurrency($totalFixedCostsMonthly)],
    ['CMG Ponderado Total', formatCurrency($totalWeightedCMG)],
    ['PEQ Unidades', formatNumber($peqUnits, 2)],
    ['PEQ Dinero', formatCurrency($totalRevenue)],
];

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, utf('Resumen'), 0, 1);
$pdf->SetFont('Arial', '', 10);
foreach ($summaryRows as $row) {
    $pdf->Cell(70, 6, utf($row[0]), 0, 0);
    $pdf->Cell(0, 6, utf($row[1]), 0, 1);
}
$pdf->Ln(3);

addChartToPdf($pdf, 'CMG ponderado por producto', $cmgChartImage, 180, 80);
addChartToPdf($pdf, 'Distribución de ventas al PEQ', $revenueChartImage, 150, 90);
addChartToPdf($pdf, 'Costos fijos por categoría', $fixedCostsChartImage, 170, 80);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, utf('Detalle por producto'), 0, 1);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(50, 6, utf('Producto'), 1);
$pdf->Cell(22, 6, utf('Precio'), 1, 0, 'R');
$pdf->Cell(22, 6, utf('Costo'), 1, 0, 'R');
$pdf->Cell(18, 6, utf('% Mix'), 1, 0, 'R');
$pdf->Cell(24, 6, utf('CMG'), 1, 0, 'R');
$pdf->Cell(24, 6, utf('CMG Pond'), 1, 0, 'R');
$pdf->Cell(0, 6, utf('PEQ'), 1, 1, 'R');
$pdf->SetFont('Arial', '', 9);

foreach ($productsMetrics as $metric) {
    $pdf->Cell(50, 6, utf($metric['name']), 1);
    $pdf->Cell(22, 6, utf(formatCurrency($metric['price'])), 1, 0, 'R');
    $pdf->Cell(22, 6, utf(formatCurrency($metric['variable_cost'])), 1, 0, 'R');
    $pdf->Cell(18, 6, utf(formatNumber($metric['mix'], 2) . '%'), 1, 0, 'R');
    $pdf->Cell(24, 6, utf(formatCurrency($metric['cmg_unit'])), 1, 0, 'R');
    $pdf->Cell(24, 6, utf(formatCurrency($metric['cmg_weighted'])), 1, 0, 'R');
    $pdf->Cell(0, 6, utf(formatNumber($metric['peq_units'], 2)), 1, 1, 'R');
}
$pdf->Ln(3);

if ($view === 'detail') {
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(0, 7, utf('Insumos por producto'), 0, 1);
    $pdf->SetFont('Arial', '', 9);
    foreach ($productsMetrics as $metric) {
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 6, utf($metric['name']), 0, 1);
        $pdf->SetFont('Arial', '', 9);
        $productIngredients = $ingredientsByProduct[$metric['id']] ?? [];
        if (count($productIngredients) === 0) {
            $pdf->Cell(0, 6, utf('No hay insumos registrados para este producto.'), 0, 1);
            continue;
        }

        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(70, 6, utf('Insumo'), 1);
        $pdf->Cell(25, 6, utf('Cantidad'), 1, 0, 'R');
        $pdf->Cell(20, 6, utf('Unidad'), 1, 0, 'R');
        $pdf->Cell(0, 6, utf('Costo'), 1, 1, 'R');
        $pdf->SetFont('Arial', '', 8);

        foreach ($productIngredients as $ingredient) {
            $pdf->Cell(70, 6, utf($ingredient['ingredient_name'] ?? ''), 1);
            $pdf->Cell(25, 6, utf(formatNumber($ingredient['quantity'] ?? 0, 3)), 1, 0, 'R');
            $pdf->Cell(20, 6, utf($ingredient['unit_symbol'] ?? ''), 1, 0, 'R');
            $pdf->Cell(0, 6, utf(formatCurrency($ingredient['unit_cost'] ?? 0)), 1, 1, 'R');
        }
        $pdf->Ln(2);
    }
}

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, utf('Costos fijos registrados'), 0, 1);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(45, 6, utf('Categoría'), 1);
$pdf->Cell(55, 6, utf('Nombre'), 1);
$pdf->Cell(25, 6, utf('Periodo'), 1);
$pdf->Cell(30, 6, utf('Monto'), 1, 0, 'R');
$pdf->Cell(0, 6, utf('Mensual'), 1, 1, 'R');
$pdf->SetFont('Arial', '', 9);

foreach ($fixedCosts as $cost) {
    $monthlyEquivalent = getMonthlyEquivalentValue($cost['amount'] ?? 0, $cost['periodicity'] ?? 'mensual');
    $pdf->Cell(45, 6, utf($cost['category_name'] ?? 'Sin categoría'), 1);
    $pdf->Cell(55, 6, utf($cost['name'] ?? 'Sin nombre'), 1);
    $pdf->Cell(25, 6, utf(ucfirst($cost['periodicity'] ?? 'mensual')), 1);
    $pdf->Cell(30, 6, utf(formatCurrency($cost['amount'] ?? 0)), 1, 0, 'R');
    $pdf->Cell(0, 6, utf(formatCurrency($monthlyEquivalent)), 1, 1, 'R');
}

$tempImages = [$cmgChartImage, $revenueChartImage, $fixedCostsChartImage];
foreach ($tempImages as $tempImage) {
    if ($tempImage && file_exists($tempImage)) {
        @unlink($tempImage);
    }
}

$pdf->Output('I', 'reporte_proyecto.pdf');

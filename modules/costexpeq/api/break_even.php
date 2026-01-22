<?php
/**
 * API para cálculo de punto de equilibrio
 */

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

require_once dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $project_id = $data['project_id'] ?? null;
    
    if (!$project_id) {
        http_response_code(400);
        echo json_encode(['error' => 'project_id requerido']);
        exit();
    }
    
    // Verificar permisos
    $stmt_check = $db->prepare("
        SELECT cp.id 
        FROM costexpeq_projects cp
        INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
        WHERE cp.id = :project_id AND cc.user_id = :user_id
    ");
    $stmt_check->bindParam(':project_id', $project_id);
    $stmt_check->bindParam(':user_id', $user_id);
    $stmt_check->execute();
    
    if (!$stmt_check->fetch()) {
        http_response_code(403);
        echo json_encode(['error' => 'Sin permisos']);
        exit();
    }
    
    try {
        $db->beginTransaction();
        
        // Obtener costos fijos totales del proyecto
        $stmt_fixed = $db->prepare("
            SELECT 
                SUM(CASE 
                    WHEN periodicity = 'mensual' THEN amount
                    WHEN periodicity = 'trimestral' THEN amount / 3
                    WHEN periodicity = 'anual' THEN amount / 12
                    ELSE amount
                END) as total_monthly_fixed_costs
            FROM costexpeq_fixed_costs
            WHERE project_id = :project_id
        ");
        $stmt_fixed->bindParam(':project_id', $project_id);
        $stmt_fixed->execute();
        $fixed_result = $stmt_fixed->fetch();
        $total_fixed_costs = $fixed_result['total_monthly_fixed_costs'] ?? 0;
        
        // Obtener productos del proyecto
        $stmt_products = $db->prepare("
            SELECT 
                id,
                name,
                sale_price,
                variable_cost_total as variable_cost_unit,
                expected_sales_mix_percentage
            FROM costexpeq_products
            WHERE project_id = :project_id AND status = 'active'
        ");
        $stmt_products->bindParam(':project_id', $project_id);
        $stmt_products->execute();
        $products = $stmt_products->fetchAll();
        
        if (empty($products)) {
            throw new Exception('No hay productos registrados en el proyecto');
        }
        
        // Calcular PEQ por producto individual
        $product_peqs = [];
        foreach ($products as $product) {
            $sale_price = floatval($product['sale_price']);
            $variable_cost_unit = floatval($product['variable_cost_unit']);
            $contribution_margin = $sale_price - $variable_cost_unit;
            
            if ($contribution_margin <= 0) {
                $product_peqs[] = [
                    'product_id' => $product['id'],
                    'product_name' => $product['name'],
                    'error' => 'El precio de venta debe ser mayor al costo variable unitario'
                ];
                continue;
            }
            
            $contribution_margin_percentage = ($contribution_margin / $sale_price) * 100;
            $break_even_units = $total_fixed_costs / $contribution_margin;
            $break_even_amount = $break_even_units * $sale_price;
            
            // Guardar análisis por producto
            $stmt_insert = $db->prepare("
                INSERT INTO costexpeq_break_even_analysis 
                (project_id, product_id, total_fixed_costs, variable_cost_unit, sale_price, calculated_at)
                VALUES (:project_id, :product_id, :total_fixed_costs, :variable_cost_unit, :sale_price, NOW())
                ON DUPLICATE KEY UPDATE
                    total_fixed_costs = :total_fixed_costs,
                    variable_cost_unit = :variable_cost_unit,
                    sale_price = :sale_price,
                    calculated_at = NOW()
            ");
            $stmt_insert->bindParam(':project_id', $project_id);
            $stmt_insert->bindParam(':product_id', $product['id']);
            $stmt_insert->bindParam(':total_fixed_costs', $total_fixed_costs);
            $stmt_insert->bindParam(':variable_cost_unit', $variable_cost_unit);
            $stmt_insert->bindParam(':sale_price', $sale_price);
            $stmt_insert->execute();
            
            $product_peqs[] = [
                'product_id' => $product['id'],
                'product_name' => $product['name'],
                'sale_price' => $sale_price,
                'variable_cost_unit' => $variable_cost_unit,
                'contribution_margin' => $contribution_margin,
                'contribution_margin_percentage' => $contribution_margin_percentage,
                'break_even_units' => $break_even_units,
                'break_even_amount' => $break_even_amount
            ];
        }
        
        // Calcular PEQ del proyecto completo (promedio ponderado)
        $total_sales_mix = array_sum(array_column($products, 'expected_sales_mix_percentage'));
        $weighted_avg_price = 0;
        $weighted_avg_cvu = 0;
        
        if ($total_sales_mix > 0) {
            foreach ($products as $product) {
                $weight = floatval($product['expected_sales_mix_percentage']) / $total_sales_mix;
                $weighted_avg_price += floatval($product['sale_price']) * $weight;
                $weighted_avg_cvu += floatval($product['variable_cost_total']) * $weight;
            }
        } else {
            // Si no hay porcentajes, usar promedio simple
            $weighted_avg_price = array_sum(array_column($products, 'sale_price')) / count($products);
            $weighted_avg_cvu = array_sum(array_column($products, 'variable_cost_total')) / count($products);
        }
        
        $weighted_contribution_margin = $weighted_avg_price - $weighted_avg_cvu;
        
        if ($weighted_contribution_margin <= 0) {
            throw new Exception('El precio promedio ponderado debe ser mayor al costo variable promedio');
        }
        
        $weighted_contribution_margin_percentage = ($weighted_contribution_margin / $weighted_avg_price) * 100;
        $project_break_even_units = $total_fixed_costs / $weighted_contribution_margin;
        $project_break_even_amount = $project_break_even_units * $weighted_avg_price;
        
        // Guardar análisis del proyecto completo
        $stmt_project = $db->prepare("
            INSERT INTO costexpeq_break_even_analysis 
            (project_id, product_id, total_fixed_costs, variable_cost_unit, sale_price, calculated_at)
            VALUES (:project_id, NULL, :total_fixed_costs, :variable_cost_unit, :sale_price, NOW())
            ON DUPLICATE KEY UPDATE
                total_fixed_costs = :total_fixed_costs,
                variable_cost_unit = :variable_cost_unit,
                sale_price = :sale_price,
                calculated_at = NOW()
        ");
        $stmt_project->bindParam(':project_id', $project_id);
        $stmt_project->bindParam(':total_fixed_costs', $total_fixed_costs);
        $stmt_project->bindParam(':variable_cost_unit', $weighted_avg_cvu);
        $stmt_project->bindParam(':sale_price', $weighted_avg_price);
        $stmt_project->execute();
        
        // Calcular también sumando PEQs individuales
        $sum_individual_peqs = array_sum(array_column($product_peqs, 'break_even_amount'));
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'total_fixed_costs' => $total_fixed_costs,
            'products' => $product_peqs,
            'project_analysis' => [
                'weighted_avg_price' => $weighted_avg_price,
                'weighted_avg_cvu' => $weighted_avg_cvu,
                'weighted_contribution_margin' => $weighted_contribution_margin,
                'weighted_contribution_margin_percentage' => $weighted_contribution_margin_percentage,
                'break_even_units' => $project_break_even_units,
                'break_even_amount' => $project_break_even_amount,
                'sum_individual_peqs' => $sum_individual_peqs
            ]
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
} else if ($method === 'GET') {
    $project_id = $_GET['project_id'] ?? null;
    
    if (!$project_id) {
        http_response_code(400);
        echo json_encode(['error' => 'project_id requerido']);
        exit();
    }
    
    // Verificar permisos
    $stmt_check = $db->prepare("
        SELECT cp.id 
        FROM costexpeq_projects cp
        INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
        WHERE cp.id = :project_id AND cc.user_id = :user_id
    ");
    $stmt_check->bindParam(':project_id', $project_id);
    $stmt_check->bindParam(':user_id', $user_id);
    $stmt_check->execute();
    
    if (!$stmt_check->fetch()) {
        http_response_code(403);
        echo json_encode(['error' => 'Sin permisos']);
        exit();
    }
    
    // Obtener análisis guardado
    $stmt = $db->prepare("
        SELECT 
            bea.*,
            cp.name as product_name
        FROM costexpeq_break_even_analysis bea
        LEFT JOIN costexpeq_products cp ON bea.product_id = cp.id
        WHERE bea.project_id = :project_id
        ORDER BY bea.calculated_at DESC
    ");
    $stmt->bindParam(':project_id', $project_id);
    $stmt->execute();
    $analysis = $stmt->fetchAll();
    
    echo json_encode($analysis);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
}
?>




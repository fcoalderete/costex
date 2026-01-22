<?php
/**
 * API para gestión de proyectos
 */

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit();
}

require_once dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $user_id = $_SESSION['user_id'];
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error de conexión: ' . $e->getMessage()]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $company_id = $_GET['company_id'] ?? null;
        $project_id = $_GET['id'] ?? null;
        
        if ($project_id) {
            // Obtener proyecto específico con información completa
            $stmt = $db->prepare("
                SELECT 
                    cp.*, 
                    cc.name as company_name,
                    (SELECT COUNT(*) FROM costexpeq_products WHERE project_id = cp.id) as total_products,
                    (SELECT COUNT(*) FROM costexpeq_fixed_costs WHERE project_id = cp.id) as total_fixed_costs,
                    (SELECT COUNT(DISTINCT cpi.ingredient_id) 
                     FROM costexpeq_product_ingredients cpi
                     INNER JOIN costexpeq_products cp2 ON cpi.product_id = cp2.id
                     WHERE cp2.project_id = cp.id) as total_ingredients_used
                FROM costexpeq_projects cp
                INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
                WHERE cp.id = :id AND cc.user_id = :user_id
            ");
            $stmt->bindParam(':id', $project_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $project = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($project) {
                // Leer current_step de la base de datos si existe, si no calcularlo
                if (isset($project['current_step']) && $project['current_step'] !== null && $project['current_step'] > 0) {
                    // Usar el valor guardado en la base de datos
                    $current_step = (int)$project['current_step'];
                } else {
                    // Determinar el paso actual basado en la última acción completada (fallback)
                    // Paso 1: Proyecto creado (siempre completado si existe)
                    // Paso 2: Si tiene insumos usados en productos
                    // Paso 3: Si tiene productos
                    // Paso 4: Si tiene costos fijos
                    
                    $current_step = 1; // Por defecto, paso 1
                    
                    if ($project['total_ingredients_used'] > 0) {
                        $current_step = 2; // Tiene insumos usados
                    }
                    if ($project['total_products'] > 0) {
                        $current_step = 3; // Tiene productos
                    }
                    if ($project['total_fixed_costs'] > 0) {
                        $current_step = 4; // Tiene costos fijos
                    }
                    
                    // Guardar el current_step calculado en la base de datos para futuras cargas
                    try {
                        $stmt_update = $db->prepare("UPDATE costexpeq_projects SET current_step = :current_step WHERE id = :id");
                        $stmt_update->bindParam(':current_step', $current_step);
                        $stmt_update->bindParam(':id', $project_id);
                        $stmt_update->execute();
                    } catch (Exception $e) {
                        // Si falla, continuar sin guardar (puede que el campo no exista)
                        error_log('Error al guardar current_step: ' . $e->getMessage());
                    }
                }
                
                $project['current_step'] = $current_step;
                
                // Cargar datos relacionados si se solicita con ?full=1
                if (isset($_GET['full']) && $_GET['full'] == '1') {
                    // Cargar productos
                    $stmt_products = $db->prepare("
                        SELECT * FROM costexpeq_products 
                        WHERE project_id = :project_id
                        ORDER BY created_at ASC
                    ");
                    $stmt_products->bindParam(':project_id', $project_id);
                    $stmt_products->execute();
                    $project['products'] = $stmt_products->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Para cada producto, cargar sus ingredientes
                    foreach ($project['products'] as &$product) {
                        $stmt_ingredients = $db->prepare("
                            SELECT 
                                cpi.*,
                                ci.name as ingredient_name,
                                ci.presentation_type_id,
                                ci.measure_unit_id,
                                ci.quantity_per_package,
                                ci.price_per_package,
                                ci.unit_price
                            FROM costexpeq_product_ingredients cpi
                            INNER JOIN costexpeq_ingredients ci ON cpi.ingredient_id = ci.id
                            WHERE cpi.product_id = :product_id
                        ");
                        $stmt_ingredients->bindParam(':product_id', $product['id']);
                        $stmt_ingredients->execute();
                        $product['ingredients'] = $stmt_ingredients->fetchAll(PDO::FETCH_ASSOC);
                    }
                    
                    // Cargar costos fijos
                    $stmt_fixed = $db->prepare("
                        SELECT * FROM costexpeq_fixed_costs 
                        WHERE project_id = :project_id
                        ORDER BY created_at ASC
                    ");
                    $stmt_fixed->bindParam(':project_id', $project_id);
                    $stmt_fixed->execute();
                    $project['fixed_costs'] = $stmt_fixed->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode($project);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Proyecto no encontrado']);
            }
        } else if ($company_id) {
            // Obtener proyectos de una empresa
            $stmt = $db->prepare("
                SELECT cp.*
                FROM costexpeq_projects cp
                INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
                WHERE cp.company_id = :company_id AND cc.user_id = :user_id
                ORDER BY cp.created_at DESC
            ");
            $stmt->bindParam(':company_id', $company_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $projects = $stmt->fetchAll();
            echo json_encode($projects);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'company_id o id requerido']);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        $company_id = $data['company_id'] ?? null;
        $name = trim($data['name'] ?? '');
        $description = $data['description'] ?? '';
        $period_type = $data['period_type'] ?? 'mensual';
        $period_value = $data['period_value'] ?? 12;
        $start_date = $data['start_date'] ?? date('Y-m-d');
        
        if (!$company_id || empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
            exit();
        }
        
        // Verificar que la empresa pertenece al usuario
        $stmt_check = $db->prepare("SELECT id FROM costexpeq_companies WHERE id = :id AND user_id = :user_id");
        $stmt_check->bindParam(':id', $company_id);
        $stmt_check->bindParam(':user_id', $user_id);
        $stmt_check->execute();
        
        if (!$stmt_check->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Empresa no encontrada o sin permisos']);
            exit();
        }
        
        try {
            $stmt = $db->prepare("
                INSERT INTO costexpeq_projects 
                (company_id, name, description, period_type, period_value, start_date, status)
                VALUES (:company_id, :name, :description, :period_type, :period_value, :start_date, 'borrador')
            ");
            $stmt->bindParam(':company_id', $company_id);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':period_type', $period_type);
            $stmt->bindParam(':period_value', $period_value);
            $stmt->bindParam(':start_date', $start_date);
            
            if ($stmt->execute()) {
                $id = $db->lastInsertId();
                echo json_encode(['success' => true, 'id' => $id, 'message' => 'Proyecto creado correctamente']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Error al crear el proyecto']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            error_log('Error al crear proyecto: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $project_id = $data['id'] ?? null;
        
        if (!$project_id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID no proporcionado']);
            exit();
        }
        
        // Verificar permisos
        $stmt_check = $db->prepare("
            SELECT cp.id 
            FROM costexpeq_projects cp
            INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
            WHERE cp.id = :id AND cc.user_id = :user_id
        ");
        $stmt_check->bindParam(':id', $project_id);
        $stmt_check->bindParam(':user_id', $user_id);
        $stmt_check->execute();
        
        if (!$stmt_check->fetch()) {
            http_response_code(403);
            echo json_encode(['error' => 'Sin permisos']);
            exit();
        }
        
        $fields = [];
        $params = [':id' => $project_id];
        
        if (isset($data['name'])) {
            $fields[] = 'name = :name';
            $params[':name'] = trim($data['name']);
        }
        if (isset($data['description'])) {
            $fields[] = 'description = :description';
            $params[':description'] = $data['description'];
        }
        if (isset($data['period_type'])) {
            $fields[] = 'period_type = :period_type';
            $params[':period_type'] = $data['period_type'];
        }
        if (isset($data['period_value'])) {
            $fields[] = 'period_value = :period_value';
            $params[':period_value'] = $data['period_value'];
        }
        if (isset($data['start_date'])) {
            $fields[] = 'start_date = :start_date';
            $params[':start_date'] = $data['start_date'];
        }
        if (isset($data['status'])) {
            $fields[] = 'status = :status';
            $params[':status'] = $data['status'];
        }
        if (isset($data['current_step'])) {
            $fields[] = 'current_step = :current_step';
            $params[':current_step'] = $data['current_step'];
        }
        
        if (empty($fields)) {
            http_response_code(400);
            echo json_encode(['error' => 'No hay campos para actualizar']);
            exit();
        }
        
        try {
            $query = "UPDATE costexpeq_projects SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $db->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Proyecto actualizado correctamente']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al actualizar']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
<?php
/**
 * API para gestión de costos fijos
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

switch ($method) {
    case 'GET':
        $project_id = $_GET['project_id'] ?? null;
        $cost_id = $_GET['id'] ?? null;
        
        if ($cost_id) {
            // Obtener costo fijo específico
            $stmt = $db->prepare("
                SELECT cfc.*, fcc.name as category_name
                FROM costexpeq_fixed_costs cfc
                INNER JOIN fixed_cost_categories fcc ON cfc.category_id = fcc.id
                WHERE cfc.id = :id
            ");
            $stmt->bindParam(':id', $cost_id);
            $stmt->execute();
            $cost = $stmt->fetch();
            
            if ($cost) {
                // Verificar permisos
                $stmt_check = $db->prepare("
                    SELECT cp.id 
                    FROM costexpeq_projects cp
                    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
                    WHERE cp.id = :project_id AND cc.user_id = :user_id
                ");
                $stmt_check->bindParam(':project_id', $cost['project_id']);
                $stmt_check->bindParam(':user_id', $user_id);
                $stmt_check->execute();
                
                if (!$stmt_check->fetch()) {
                    http_response_code(403);
                    echo json_encode(['error' => 'Sin permisos']);
                    exit();
                }
                
                echo json_encode($cost);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Costo fijo no encontrado']);
            }
        } else if ($project_id) {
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
            
            // Obtener costos fijos del proyecto
            $stmt = $db->prepare("
                SELECT cfc.*, fcc.name as category_name
                FROM costexpeq_fixed_costs cfc
                INNER JOIN fixed_cost_categories fcc ON cfc.category_id = fcc.id
                WHERE cfc.project_id = :project_id
                ORDER BY cfc.created_at
            ");
            $stmt->bindParam(':project_id', $project_id);
            $stmt->execute();
            $costs = $stmt->fetchAll();
            
            echo json_encode($costs);
        } else {
            // Obtener categorías
            $stmt = $db->prepare("SELECT * FROM fixed_cost_categories ORDER BY name");
            $stmt->execute();
            $categories = $stmt->fetchAll();
            echo json_encode(['categories' => $categories]);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        $project_id = $data['project_id'] ?? null;
        $category_id = $data['category_id'] ?? null;
        $name = trim($data['name'] ?? '');
        $description = $data['description'] ?? '';
        $amount = $data['amount'] ?? 0;
        $periodicity = $data['periodicity'] ?? 'mensual';
        $source_module = $data['source_module'] ?? 'costexpeq';
        
        if (!$project_id || !$category_id || empty($name) || $amount <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos incompletos']);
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
            $stmt = $db->prepare("
                INSERT INTO costexpeq_fixed_costs 
                (project_id, category_id, name, description, amount, periodicity, source_module)
                VALUES (:project_id, :category_id, :name, :description, :amount, :periodicity, :source_module)
            ");
            $stmt->bindParam(':project_id', $project_id);
            $stmt->bindParam(':category_id', $category_id);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':periodicity', $periodicity);
            $stmt->bindParam(':source_module', $source_module);
            
            if ($stmt->execute()) {
                $id = $db->lastInsertId();
                echo json_encode(['success' => true, 'id' => $id, 'message' => 'Costo fijo creado correctamente']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al crear el costo fijo']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $cost_id = $data['id'] ?? null;
        
        if (!$cost_id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID no proporcionado']);
            exit();
        }
        
        // Verificar permisos
        $stmt_check = $db->prepare("
            SELECT cfc.project_id 
            FROM costexpeq_fixed_costs cfc
            INNER JOIN costexpeq_projects cp ON cfc.project_id = cp.id
            INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
            WHERE cfc.id = :id AND cc.user_id = :user_id
        ");
        $stmt_check->bindParam(':id', $cost_id);
        $stmt_check->bindParam(':user_id', $user_id);
        $stmt_check->execute();
        
        if (!$stmt_check->fetch()) {
            http_response_code(403);
            echo json_encode(['error' => 'Sin permisos']);
            exit();
        }
        
        $fields = [];
        $params = [':id' => $cost_id];
        
        if (isset($data['category_id'])) {
            $fields[] = 'category_id = :category_id';
            $params[':category_id'] = $data['category_id'];
        }
        if (isset($data['name'])) {
            $fields[] = 'name = :name';
            $params[':name'] = trim($data['name']);
        }
        if (isset($data['description'])) {
            $fields[] = 'description = :description';
            $params[':description'] = $data['description'];
        }
        if (isset($data['amount'])) {
            $fields[] = 'amount = :amount';
            $params[':amount'] = $data['amount'];
        }
        if (isset($data['periodicity'])) {
            $fields[] = 'periodicity = :periodicity';
            $params[':periodicity'] = $data['periodicity'];
        }
        
        if (empty($fields)) {
            http_response_code(400);
            echo json_encode(['error' => 'No hay campos para actualizar']);
            exit();
        }
        
        try {
            $query = "UPDATE costexpeq_fixed_costs SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $db->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Costo fijo actualizado correctamente']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al actualizar']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
        
    case 'DELETE':
        $cost_id = $_GET['id'] ?? null;
        
        if (!$cost_id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID no proporcionado']);
            exit();
        }
        
        // Verificar permisos
        $stmt_check = $db->prepare("
            SELECT cfc.project_id 
            FROM costexpeq_fixed_costs cfc
            INNER JOIN costexpeq_projects cp ON cfc.project_id = cp.id
            INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
            WHERE cfc.id = :id AND cc.user_id = :user_id
        ");
        $stmt_check->bindParam(':id', $cost_id);
        $stmt_check->bindParam(':user_id', $user_id);
        $stmt_check->execute();
        
        if (!$stmt_check->fetch()) {
            http_response_code(403);
            echo json_encode(['error' => 'Sin permisos']);
            exit();
        }
        
        try {
            $stmt = $db->prepare("DELETE FROM costexpeq_fixed_costs WHERE id = :id");
            $stmt->bindParam(':id', $cost_id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Costo fijo eliminado correctamente']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al eliminar']);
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
?>




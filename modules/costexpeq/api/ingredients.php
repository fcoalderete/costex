<?php
/**
 * API para gestión de insumos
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
        // Listar insumos del usuario
        if (isset($_GET['id'])) {
            // Obtener un insumo específico
            $stmt = $db->prepare("
                SELECT 
                    ci.*,
                    pt.name as presentation_type_name,
                    mu.name as unit_name,
                    mu.symbol as unit_symbol
                FROM costexpeq_ingredients ci
                INNER JOIN presentation_types pt ON ci.presentation_type_id = pt.id
                INNER JOIN measurement_units mu ON ci.measure_unit_id = mu.id
                WHERE ci.id = :id AND ci.user_id = :user_id
            ");
            $stmt->bindParam(':id', $_GET['id']);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $ingredient = $stmt->fetch();
            
            if ($ingredient) {
                echo json_encode($ingredient);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Insumo no encontrado']);
            }
        } else {
            // Listar todos los insumos
            $stmt = $db->prepare("
                SELECT 
                    ci.*,
                    pt.name as presentation_type_name,
                    mu.name as unit_name,
                    mu.symbol as unit_symbol
                FROM costexpeq_ingredients ci
                INNER JOIN presentation_types pt ON ci.presentation_type_id = pt.id
                INNER JOIN measurement_units mu ON ci.measure_unit_id = mu.id
                WHERE ci.user_id = :user_id
                ORDER BY ci.name
            ");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $ingredients = $stmt->fetchAll();
            echo json_encode($ingredients);
        }
        break;
        
    case 'POST':
        // Crear nuevo insumo
        $data = json_decode(file_get_contents('php://input'), true);
        
        $name = trim($data['name'] ?? '');
        $presentation_type_id = $data['presentation_type_id'] ?? null;
        $measure_unit_id = $data['measure_unit_id'] ?? null;
        $quantity_per_package = $data['quantity_per_package'] ?? 0;
        $price_per_package = $data['price_per_package'] ?? 0;
        
        if (empty($name) || !$presentation_type_id || !$measure_unit_id || $quantity_per_package <= 0 || $price_per_package <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos incompletos o inválidos']);
            exit();
        }
        
        try {
            $stmt = $db->prepare("
                INSERT INTO costexpeq_ingredients 
                (user_id, name, presentation_type_id, measure_unit_id, quantity_per_package, price_per_package)
                VALUES (:user_id, :name, :presentation_type_id, :measure_unit_id, :quantity_per_package, :price_per_package)
            ");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':presentation_type_id', $presentation_type_id);
            $stmt->bindParam(':measure_unit_id', $measure_unit_id);
            $stmt->bindParam(':quantity_per_package', $quantity_per_package);
            $stmt->bindParam(':price_per_package', $price_per_package);
            
            if ($stmt->execute()) {
                $id = $db->lastInsertId();
                echo json_encode(['success' => true, 'id' => $id, 'message' => 'Insumo creado correctamente']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al crear el insumo']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Actualizar insumo
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? null;
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID no proporcionado']);
            exit();
        }
        
        $name = trim($data['name'] ?? '');
        $presentation_type_id = $data['presentation_type_id'] ?? null;
        $measure_unit_id = $data['measure_unit_id'] ?? null;
        $quantity_per_package = $data['quantity_per_package'] ?? 0;
        $price_per_package = $data['price_per_package'] ?? 0;
        
        try {
            $stmt = $db->prepare("
                UPDATE costexpeq_ingredients 
                SET name = :name,
                    presentation_type_id = :presentation_type_id,
                    measure_unit_id = :measure_unit_id,
                    quantity_per_package = :quantity_per_package,
                    price_per_package = :price_per_package
                WHERE id = :id AND user_id = :user_id
            ");
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':presentation_type_id', $presentation_type_id);
            $stmt->bindParam(':measure_unit_id', $measure_unit_id);
            $stmt->bindParam(':quantity_per_package', $quantity_per_package);
            $stmt->bindParam(':price_per_package', $price_per_package);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Insumo actualizado correctamente']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al actualizar el insumo']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
        
    case 'DELETE':
        // Eliminar insumo
        $id = $_GET['id'] ?? null;
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID no proporcionado']);
            exit();
        }
        
        try {
            // Verificar que no esté siendo usado en algún producto
            $stmt_check = $db->prepare("
                SELECT COUNT(*) as count 
                FROM costexpeq_product_ingredients 
                WHERE ingredient_id = :id
            ");
            $stmt_check->bindParam(':id', $id);
            $stmt_check->execute();
            $in_use = $stmt_check->fetch()['count'] > 0;
            
            if ($in_use) {
                http_response_code(400);
                echo json_encode(['error' => 'El insumo está siendo usado en uno o más productos']);
                exit();
            }
            
            $stmt = $db->prepare("DELETE FROM costexpeq_ingredients WHERE id = :id AND user_id = :user_id");
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Insumo eliminado correctamente']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al eliminar el insumo']);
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




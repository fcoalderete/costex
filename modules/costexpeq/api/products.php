<?php
/**
 * API para gestión de productos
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

// Mantener precisión completa en cálculos; el redondeo es solo visual.

switch ($method) {
    case 'GET':
        $project_id = $_GET['project_id'] ?? null;
        $product_id = $_GET['id'] ?? null;
        
        if ($product_id) {
            // Obtener producto específico con sus ingredientes
            $stmt = $db->prepare("
                SELECT * FROM costexpeq_products WHERE id = :id
            ");
            $stmt->bindParam(':id', $product_id);
            $stmt->execute();
            $product = $stmt->fetch();
            
            if ($product) {
                // Verificar permisos
                $stmt_check = $db->prepare("
                    SELECT cp.id 
                    FROM costexpeq_projects cp
                    INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
                    WHERE cp.id = :project_id AND cc.user_id = :user_id
                ");
                $stmt_check->bindParam(':project_id', $product['project_id']);
                $stmt_check->bindParam(':user_id', $user_id);
                $stmt_check->execute();
                
                if (!$stmt_check->fetch()) {
                    http_response_code(403);
                    echo json_encode(['error' => 'Sin permisos']);
                    exit();
                }
                
                // Obtener ingredientes del producto
                $stmt_ing = $db->prepare("
                    SELECT 
                        cpi.*,
                        ci.name as ingredient_name,
                        mu.symbol as unit_symbol
                    FROM costexpeq_product_ingredients cpi
                    INNER JOIN costexpeq_ingredients ci ON cpi.ingredient_id = ci.id
                    INNER JOIN measurement_units mu ON cpi.unit_id = mu.id
                    WHERE cpi.product_id = :product_id
                ");
                $stmt_ing->bindParam(':product_id', $product_id);
                $stmt_ing->execute();
                $product['ingredients'] = $stmt_ing->fetchAll();
                
                echo json_encode($product);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Producto no encontrado']);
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
            
            // Obtener productos del proyecto
            $stmt = $db->prepare("
                SELECT * FROM costexpeq_products 
                WHERE project_id = :project_id
                ORDER BY created_at
            ");
            $stmt->bindParam(':project_id', $project_id);
            $stmt->execute();
            $products = $stmt->fetchAll();
            
            // Agregar ingredientes a cada producto
            foreach ($products as &$product) {
                $stmt_ing = $db->prepare("
                    SELECT 
                        cpi.*,
                        ci.name as ingredient_name,
                        mu.symbol as unit_symbol
                    FROM costexpeq_product_ingredients cpi
                    INNER JOIN costexpeq_ingredients ci ON cpi.ingredient_id = ci.id
                    INNER JOIN measurement_units mu ON cpi.unit_id = mu.id
                    WHERE cpi.product_id = :product_id
                ");
                $stmt_ing->bindParam(':product_id', $product['id']);
                $stmt_ing->execute();
                $product['ingredients'] = $stmt_ing->fetchAll();
            }
            
            echo json_encode($products);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'project_id o id requerido']);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        $project_id = $data['project_id'] ?? null;
        $name = trim($data['name'] ?? '');
        $description = $data['description'] ?? '';
        $sale_price = $data['sale_price'] ?? 0;
        $expected_sales_mix_percentage = $data['expected_sales_mix_percentage'] ?? 0;
        $ingredients = $data['ingredients'] ?? [];
        
        if (!$project_id || empty($name) || $sale_price <= 0) {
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
            $db->beginTransaction();
            
            // Crear producto
            $stmt = $db->prepare("
                INSERT INTO costexpeq_products 
                (project_id, name, description, sale_price, expected_sales_mix_percentage)
                VALUES (:project_id, :name, :description, :sale_price, :expected_sales_mix_percentage)
            ");
            $stmt->bindParam(':project_id', $project_id);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':sale_price', $sale_price);
            $stmt->bindParam(':expected_sales_mix_percentage', $expected_sales_mix_percentage);
            
            if (!$stmt->execute()) {
                throw new Exception('Error al crear el producto');
            }
            
            $product_id = $db->lastInsertId();
            
            // Calcular costo variable total
            $total_variable_cost = 0;
            
            // Agregar ingredientes
            foreach ($ingredients as $ing) {
                $ingredient_id = $ing['ingredient_id'] ?? null;
                $quantity = $ing['quantity'] ?? 0;
                $unit_id = $ing['unit_id'] ?? null;
                
                if (!$ingredient_id || $quantity <= 0 || !$unit_id) {
                    continue;
                }
                
                // Verificar que el insumo pertenece al usuario
                $stmt_ing_check = $db->prepare("SELECT id FROM costexpeq_ingredients WHERE id = :id AND user_id = :user_id");
                $stmt_ing_check->bindParam(':id', $ingredient_id);
                $stmt_ing_check->bindParam(':user_id', $user_id);
                $stmt_ing_check->execute();
                
                if (!$stmt_ing_check->fetch()) {
                    continue;
                }
                
                // Obtener precio unitario y unidad base del insumo
                $stmt_ing_price = $db->prepare("SELECT unit_price, measure_unit_id FROM costexpeq_ingredients WHERE id = :id");
                $stmt_ing_price->bindParam(':id', $ingredient_id);
                $stmt_ing_price->execute();
                $ingredient = $stmt_ing_price->fetch();
                
                if (!$ingredient) continue;
                
                $base_unit_id = $ingredient['measure_unit_id'];
                
                // Obtener factor de conversión
                $conversion_factor = 1;
                if ($unit_id != $base_unit_id) {
                    // Buscar conversión directa
                    $stmt_conv = $db->prepare("
                        SELECT conversion_factor 
                        FROM unit_equivalences
                        WHERE from_unit_id = :from_unit AND to_unit_id = :to_unit
                        LIMIT 1
                    ");
                    $stmt_conv->bindParam(':from_unit', $unit_id);
                    $stmt_conv->bindParam(':to_unit', $base_unit_id);
                    $stmt_conv->execute();
                    $conversion = $stmt_conv->fetch();
                    
                    if ($conversion) {
                        $conversion_factor = $conversion['conversion_factor'];
                    } else {
                        // Buscar conversión inversa
                        $stmt_conv_inv = $db->prepare("
                            SELECT conversion_factor 
                            FROM unit_equivalences
                            WHERE from_unit_id = :from_unit AND to_unit_id = :to_unit
                            LIMIT 1
                        ");
                        $stmt_conv_inv->bindParam(':from_unit', $base_unit_id);
                        $stmt_conv_inv->bindParam(':to_unit', $unit_id);
                        $stmt_conv_inv->execute();
                        $conversion_inv = $stmt_conv_inv->fetch();
                        
                        if ($conversion_inv) {
                            $conversion_factor = 1 / $conversion_inv['conversion_factor'];
                        }
                    }
                }
                
                $calculated_quantity = $quantity * $conversion_factor;
                $unit_price = (float)$ingredient['unit_price'];
                $unit_cost = $calculated_quantity * $unit_price;
                $total_variable_cost += $unit_cost;
                
                // Insertar ingrediente del producto
                $stmt_ing_insert = $db->prepare("
                    INSERT INTO costexpeq_product_ingredients 
                    (product_id, ingredient_id, quantity, unit_id, calculated_quantity, unit_cost)
                    VALUES (:product_id, :ingredient_id, :quantity, :unit_id, :calculated_quantity, :unit_cost)
                ");
                $stmt_ing_insert->bindParam(':product_id', $product_id);
                $stmt_ing_insert->bindParam(':ingredient_id', $ingredient_id);
                $stmt_ing_insert->bindParam(':quantity', $quantity);
                $stmt_ing_insert->bindParam(':unit_id', $unit_id);
                $stmt_ing_insert->bindParam(':calculated_quantity', $calculated_quantity);
                $stmt_ing_insert->bindParam(':unit_cost', $unit_cost);
                $stmt_ing_insert->execute();
            }
            
            // Actualizar costo variable total del producto
            $stmt_update = $db->prepare("
                UPDATE costexpeq_products 
                SET variable_cost_total = :total
                WHERE id = :id
            ");
            $stmt_update->bindParam(':total', $total_variable_cost);
            $stmt_update->bindParam(':id', $product_id);
            $stmt_update->execute();
            
            $db->commit();
            echo json_encode(['success' => true, 'id' => $product_id, 'message' => 'Producto creado correctamente']);
            
        } catch (Exception $e) {
            $db->rollBack();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $product_id = $data['id'] ?? null;
        
        if (!$product_id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID no proporcionado']);
            exit();
        }
        
        $name = trim($data['name'] ?? '');
        $description = $data['description'] ?? '';
        $sale_price = $data['sale_price'] ?? 0;
        $expected_sales_mix_percentage = $data['expected_sales_mix_percentage'] ?? 0;
        $ingredients = $data['ingredients'] ?? [];
        
        if (empty($name) || $sale_price <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos incompletos']);
            exit();
        }
        
        // Verificar permisos
        $stmt_check = $db->prepare("
            SELECT cp.id 
            FROM costexpeq_projects cp
            INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
            INNER JOIN costexpeq_products cpr ON cpr.project_id = cp.id
            WHERE cpr.id = :id AND cc.user_id = :user_id
        ");
        $stmt_check->bindParam(':id', $product_id);
        $stmt_check->bindParam(':user_id', $user_id);
        $stmt_check->execute();
        
        if (!$stmt_check->fetch()) {
            http_response_code(403);
            echo json_encode(['error' => 'Sin permisos']);
            exit();
        }
        
        try {
            $db->beginTransaction();
            
            // Actualizar producto
            $stmt = $db->prepare("
                UPDATE costexpeq_products 
                SET name = :name, 
                    description = :description, 
                    sale_price = :sale_price, 
                    expected_sales_mix_percentage = :expected_sales_mix_percentage
                WHERE id = :id
            ");
            $stmt->bindParam(':id', $product_id);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':sale_price', $sale_price);
            $stmt->bindParam(':expected_sales_mix_percentage', $expected_sales_mix_percentage);
            
            if (!$stmt->execute()) {
                throw new Exception('Error al actualizar el producto');
            }
            
            // Eliminar ingredientes existentes del producto
            $stmt_delete = $db->prepare("DELETE FROM costexpeq_product_ingredients WHERE product_id = :product_id");
            $stmt_delete->bindParam(':product_id', $product_id);
            $stmt_delete->execute();
            
            // Calcular costo variable total
            $total_variable_cost = 0;
            
            // Agregar ingredientes
            foreach ($ingredients as $ing) {
                $ingredient_id = $ing['ingredient_id'] ?? null;
                $quantity = $ing['quantity'] ?? 0;
                $unit_id = $ing['unit_id'] ?? null;
                
                if (!$ingredient_id || $quantity <= 0 || !$unit_id) {
                    continue;
                }
                
                // Verificar que el insumo pertenece al usuario
                $stmt_ing_check = $db->prepare("SELECT id FROM costexpeq_ingredients WHERE id = :id AND user_id = :user_id");
                $stmt_ing_check->bindParam(':id', $ingredient_id);
                $stmt_ing_check->bindParam(':user_id', $user_id);
                $stmt_ing_check->execute();
                
                if (!$stmt_ing_check->fetch()) {
                    continue;
                }
                
                // Obtener precio unitario y unidad base del insumo
                $stmt_ing_price = $db->prepare("SELECT unit_price, measure_unit_id FROM costexpeq_ingredients WHERE id = :id");
                $stmt_ing_price->bindParam(':id', $ingredient_id);
                $stmt_ing_price->execute();
                $ingredient = $stmt_ing_price->fetch();
                
                if (!$ingredient) continue;
                
                $base_unit_id = $ingredient['measure_unit_id'];
                
                // Obtener factor de conversión
                $conversion_factor = 1;
                if ($unit_id != $base_unit_id) {
                    // Buscar conversión directa
                    $stmt_conv = $db->prepare("
                        SELECT conversion_factor 
                        FROM unit_equivalences
                        WHERE from_unit_id = :from_unit AND to_unit_id = :to_unit
                        LIMIT 1
                    ");
                    $stmt_conv->bindParam(':from_unit', $unit_id);
                    $stmt_conv->bindParam(':to_unit', $base_unit_id);
                    $stmt_conv->execute();
                    $conversion = $stmt_conv->fetch();
                    
                    if ($conversion) {
                        $conversion_factor = $conversion['conversion_factor'];
                    } else {
                        // Buscar conversión inversa
                        $stmt_conv_inv = $db->prepare("
                            SELECT conversion_factor 
                            FROM unit_equivalences
                            WHERE from_unit_id = :from_unit AND to_unit_id = :to_unit
                            LIMIT 1
                        ");
                        $stmt_conv_inv->bindParam(':from_unit', $base_unit_id);
                        $stmt_conv_inv->bindParam(':to_unit', $unit_id);
                        $stmt_conv_inv->execute();
                        $conversion_inv = $stmt_conv_inv->fetch();
                        
                        if ($conversion_inv) {
                            $conversion_factor = 1 / $conversion_inv['conversion_factor'];
                        }
                    }
                }
                
                $calculated_quantity = $quantity * $conversion_factor;
                $unit_price = (float)$ingredient['unit_price'];
                $unit_cost = $calculated_quantity * $unit_price;
                $total_variable_cost += $unit_cost;
                
                // Insertar ingrediente del producto
                $stmt_ing_insert = $db->prepare("
                    INSERT INTO costexpeq_product_ingredients 
                    (product_id, ingredient_id, quantity, unit_id, calculated_quantity, unit_cost)
                    VALUES (:product_id, :ingredient_id, :quantity, :unit_id, :calculated_quantity, :unit_cost)
                ");
                $stmt_ing_insert->bindParam(':product_id', $product_id);
                $stmt_ing_insert->bindParam(':ingredient_id', $ingredient_id);
                $stmt_ing_insert->bindParam(':quantity', $quantity);
                $stmt_ing_insert->bindParam(':unit_id', $unit_id);
                $stmt_ing_insert->bindParam(':calculated_quantity', $calculated_quantity);
                $stmt_ing_insert->bindParam(':unit_cost', $unit_cost);
                $stmt_ing_insert->execute();
            }
            
            // Actualizar costo variable total del producto
            $stmt_update = $db->prepare("
                UPDATE costexpeq_products 
                SET variable_cost_total = :total
                WHERE id = :id
            ");
            $stmt_update->bindParam(':total', $total_variable_cost);
            $stmt_update->bindParam(':id', $product_id);
            $stmt_update->execute();
            
            $db->commit();
            echo json_encode(['success' => true, 'id' => $product_id, 'message' => 'Producto actualizado correctamente']);
            
        } catch (Exception $e) {
            $db->rollBack();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
        
    case 'DELETE':
        $product_id = $_GET['id'] ?? null;
        
        if (!$product_id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID no proporcionado']);
            exit();
        }
        
        // Verificar permisos
        $stmt_check = $db->prepare("
            SELECT cp.id 
            FROM costexpeq_projects cp
            INNER JOIN costexpeq_companies cc ON cp.company_id = cc.id
            INNER JOIN costexpeq_products cpr ON cpr.project_id = cp.id
            WHERE cpr.id = :id AND cc.user_id = :user_id
        ");
        $stmt_check->bindParam(':id', $product_id);
        $stmt_check->bindParam(':user_id', $user_id);
        $stmt_check->execute();
        
        if (!$stmt_check->fetch()) {
            http_response_code(403);
            echo json_encode(['error' => 'Sin permisos']);
            exit();
        }
        
        try {
            $db->beginTransaction();
            
            // Eliminar ingredientes del producto primero (por la foreign key)
            $stmt_delete_ingredients = $db->prepare("DELETE FROM costexpeq_product_ingredients WHERE product_id = :product_id");
            $stmt_delete_ingredients->bindParam(':product_id', $product_id);
            $stmt_delete_ingredients->execute();
            
            // Eliminar el producto
            $stmt_delete = $db->prepare("DELETE FROM costexpeq_products WHERE id = :id");
            $stmt_delete->bindParam(':id', $product_id);
            $stmt_delete->execute();
            
            $db->commit();
            echo json_encode(['success' => true, 'message' => 'Producto eliminado correctamente']);
        } catch (Exception $e) {
            $db->rollBack();
            http_response_code(500);
            echo json_encode(['error' => 'Error al eliminar el producto: ' . $e->getMessage()]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
?>


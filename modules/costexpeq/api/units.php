<?php
/**
 * API para obtener unidades de medida y equivalencias
 */

session_start();
header('Content-Type: application/json');

require_once dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

$database = new Database();
$db = $database->getConnection();

$type = $_GET['type'] ?? null; // peso, volumen, longitud, etc.

// Obtener unidades de medida
$query = "SELECT * FROM measurement_units";
$params = [];

if ($type) {
    $query .= " WHERE type = :type";
    $params[':type'] = $type;
}

$query .= " ORDER BY type, name";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$units = $stmt->fetchAll();

// Obtener equivalencias
$stmt_eq = $db->prepare("
    SELECT 
        ue.*,
        mu_from.name as from_unit_name,
        mu_from.symbol as from_unit_symbol,
        mu_to.name as to_unit_name,
        mu_to.symbol as to_unit_symbol
    FROM unit_equivalences ue
    INNER JOIN measurement_units mu_from ON ue.from_unit_id = mu_from.id
    INNER JOIN measurement_units mu_to ON ue.to_unit_id = mu_to.id
");
$stmt_eq->execute();
$equivalences = $stmt_eq->fetchAll();

// Obtener tipos de presentación
$stmt_pt = $db->prepare("SELECT * FROM presentation_types ORDER BY name");
$stmt_pt->execute();
$presentation_types = $stmt_pt->fetchAll();

echo json_encode([
    'units' => $units,
    'equivalences' => $equivalences,
    'presentation_types' => $presentation_types
]);
?>




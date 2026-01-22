<?php
// Script de debug para el login
session_start();
require_once '../config/database.php';

$email = 'demo@costex.com';
$password = 'demo123';

echo "<h2>Debug Login</h2>";

// Conectar a BD
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "<p>❌ Error de conexión a BD</p>";
    exit();
}

// Buscar usuario
$query = "SELECT id, email, password, name, role, status FROM users WHERE email = :email";
$stmt = $db->prepare($query);
$stmt->bindParam(':email', $email);
$stmt->execute();

$user = $stmt->fetch();

echo "<h3>Usuario encontrado:</h3>";
echo "<pre>";
print_r($user);
echo "</pre>";

if ($user) {
    echo "<h3>Estado del usuario:</h3>";
    echo "<p>Status: " . htmlspecialchars($user['status']) . "</p>";
    echo "<p>Hash almacenado (primeros 30 chars): " . htmlspecialchars(substr($user['password'], 0, 30)) . "...</p>";
    
    echo "<h3>Verificación de contraseña:</h3>";
    $result = password_verify($password, $user['password']);
    echo "<p>Contraseña ingresada: " . htmlspecialchars($password) . "</p>";
    echo "<p>Resultado password_verify(): " . ($result ? "✅ VÁLIDA" : "❌ INVÁLIDA") . "</p>";
    
    if ($user['status'] !== 'active') {
        echo "<p>⚠️ Usuario no está activo. Status: " . htmlspecialchars($user['status']) . "</p>";
    }
    
    if (!$result) {
        echo "<h3>⚠️ La contraseña no coincide. Generando nuevo hash:</h3>";
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        echo "<p>Nuevo hash generado:</p>";
        echo "<pre>" . htmlspecialchars($newHash) . "</pre>";
        
        echo "<h3>SQL para actualizar:</h3>";
        echo "<pre>UPDATE users SET password = '" . htmlspecialchars($newHash) . "' WHERE email = 'demo@costex.com';</pre>";
        
        // Actualizar directamente
        $updateStmt = $db->prepare("UPDATE users SET password = :password WHERE email = :email");
        $updateStmt->bindParam(':password', $newHash);
        $updateStmt->bindParam(':email', $email);
        if ($updateStmt->execute()) {
            echo "<p>✅ Contraseña actualizada en la BD</p>";
            
            // Verificar de nuevo
            $result2 = password_verify($password, $newHash);
            echo "<p>Verificación con nuevo hash: " . ($result2 ? "✅ VÁLIDA" : "❌ INVÁLIDA") . "</p>";
        }
    } else {
        echo "<p>✅ La contraseña es válida. El login debería funcionar.</p>";
    }
} else {
    echo "<p>❌ Usuario no encontrado</p>";
}

echo "<br><br><a href='../login.php'>Volver al login</a>";
?>







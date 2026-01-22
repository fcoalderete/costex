<?php
// Verificar si el hash de la contraseña funciona
require_once 'config/database.php';

$email = 'demo@costex.com';
$password = 'demo123';
$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

echo "<h2>Verificación de Contraseña</h2>";
echo "<p>Contraseña a verificar: " . htmlspecialchars($password) . "</p>";
echo "<p>Hash en BD: " . htmlspecialchars($hash) . "</p>";

$result = password_verify($password, $hash);
echo "<p><strong>Resultado password_verify():</strong> " . ($result ? "✅ VÁLIDA" : "❌ INVÁLIDA") . "</p>";

// Conectar a BD y verificar
$database = new Database();
$db = $database->getConnection();

if ($db) {
    $stmt = $db->prepare("SELECT id, email, password, name FROM users WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<h3>Usuario en BD:</h3>";
        echo "<pre>";
        print_r($user);
        echo "</pre>";
        
        echo "<h3>Verificación con hash de BD:</h3>";
        $result2 = password_verify($password, $user['password']);
        echo "<p><strong>Resultado:</strong> " . ($result2 ? "✅ VÁLIDA" : "❌ INVÁLIDA") . "</p>";
        
        // Si no funciona, crear un nuevo hash
        if (!$result2) {
            echo "<h3>Generando nuevo hash:</h3>";
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            echo "<p>Nuevo hash: " . htmlspecialchars($newHash) . "</p>";
            
            echo "<h3>SQL para actualizar:</h3>";
            echo "<pre>UPDATE users SET password = '" . htmlspecialchars($newHash) . "' WHERE email = 'demo@costex.com';</pre>";
        }
    } else {
        echo "<p>❌ Usuario no encontrado</p>";
    }
} else {
    echo "<p>❌ Error de conexión a BD</p>";
}
?>







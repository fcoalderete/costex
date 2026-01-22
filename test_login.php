<?php
// Script de prueba simple para verificar el login
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h2>Datos recibidos:</h2>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    echo "<h2>Sesión:</h2>";
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
    
    echo "<h2>Headers:</h2>";
    echo "<pre>";
    print_r(getallheaders());
    echo "</pre>";
    
    // Probar la conexión a la BD
    require_once 'config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        echo "<h2>✅ Conexión a BD exitosa</h2>";
        
        // Verificar usuario demo
        $stmt = $db->prepare("SELECT id, email, name FROM users WHERE email = 'demo@costex.com'");
        $stmt->execute();
        $user = $stmt->fetch();
        
        if ($user) {
            echo "<h2>✅ Usuario demo encontrado:</h2>";
            echo "<pre>";
            print_r($user);
            echo "</pre>";
        } else {
            echo "<h2>❌ Usuario demo NO encontrado</h2>";
        }
    } else {
        echo "<h2>❌ Error de conexión a BD</h2>";
    }
    
    echo "<br><br><a href='login.php'>Volver al login</a>";
} else {
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Login</title>
</head>
<body>
    <h1>Test Login Simple</h1>
    <form method="POST">
        <label>Email:</label><br>
        <input type="email" name="email" value="demo@costex.com" required><br><br>
        
        <label>Password:</label><br>
        <input type="password" name="password" value="demo123" required><br><br>
        
        <button type="submit">Enviar</button>
    </form>
</body>
</html>
<?php
}
?>







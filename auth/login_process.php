<?php
session_start();

// Incluir configuración de base de datos
require_once dirname(__DIR__) . '/config/database.php';

// Verificar si es una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . dirname(dirname($_SERVER['PHP_SELF'])) . '/login.php');
    exit();
}

// Obtener datos del formulario
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

// Validar datos de entrada
$errors = [];

if (empty($email)) {
    $errors[] = 'El email es obligatorio';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'El email no es válido';
}

if (empty($password)) {
    $errors[] = 'La contraseña es obligatoria';
} elseif (strlen($password) < 6) {
    $errors[] = 'La contraseña debe tener al menos 6 caracteres';
}

// Si hay errores, redirigir de vuelta al login
if (!empty($errors)) {
    $_SESSION['login_errors'] = $errors;
    header('Location: ' . dirname(dirname($_SERVER['PHP_SELF'])) . '/login.php');
    exit();
}

try {
    // Conectar a la base de datos
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Buscar usuario en la base de datos
    $query = "SELECT id, email, password, name, role, status FROM users WHERE email = :email AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    $user = $stmt->fetch();
    
    // Debug: verificar qué está pasando
    if (!$user) {
        $_SESSION['login_errors'] = ['Usuario no encontrado o inactivo'];
        header('Location: ' . dirname(dirname($_SERVER['PHP_SELF'])) . '/login.php');
        exit();
    }
    
    if ($user && password_verify($password, $user['password'])) {
        // Login exitoso
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['login_time'] = time();
        
        // Si marcó "recordar sesión", establecer cookie
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/'); // 30 días
            
            // Guardar token en la base de datos
            $updateQuery = "UPDATE users SET remember_token = :token WHERE id = :id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':token', $token);
            $updateStmt->bindParam(':id', $user['id']);
            $updateStmt->execute();
        }
        
        // Actualizar último login
        $updateLoginQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
        $updateLoginStmt = $db->prepare($updateLoginQuery);
        $updateLoginStmt->bindParam(':id', $user['id']);
        $updateLoginStmt->execute();
        
        // Redirigir al dashboard
        header('Location: ' . dirname(dirname($_SERVER['PHP_SELF'])) . '/modules/dashboard.php');
        exit();
        
    } else {
        // Credenciales incorrectas
        $_SESSION['login_errors'] = ['Email o contraseña incorrectos'];
        header('Location: ' . dirname(dirname($_SERVER['PHP_SELF'])) . '/login.php');
        exit();
    }
    
} catch (Exception $e) {
    // Error en la base de datos
    error_log('Error en login: ' . $e->getMessage());
    $_SESSION['login_errors'] = ['Error interno del servidor. Inténtalo más tarde.'];
    header('Location: ' . dirname(dirname($_SERVER['PHP_SELF'])) . '/login.php');
    exit();
}
?>


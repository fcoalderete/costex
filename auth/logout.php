<?php
session_start();

// Verificar si el usuario viene de COSTEXPEQ ANTES de destruir la sesión
$costexpeq_login = isset($_SESSION['costexpeq_login']) ? $_SESSION['costexpeq_login'] : false;

// Destruir todas las variables de sesión
$_SESSION = array();

// Si se desea destruir la sesión completamente, también se debe eliminar la cookie de sesión
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destruir la sesión
session_destroy();

// Eliminar cookie de "recordar sesión" si existe
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Redirigir al login correspondiente
if ($costexpeq_login) {
    // Redirigir al login de COSTEXPEQ
    header('Location: ../modules/costexpeq/login.php');
} else {
    // Redirigir al login principal
    header('Location: ../login.php');
}
exit();
?>


<?php
session_start();

// Si ya está logueado, redirigir al dashboard
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header('Location: modules/admin_dashboard.php');
    } else {
        header('Location: modules/dashboard.php');
    }
    exit();
}

$errors = [];

// Procesar formulario si se envió
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Incluir configuración de base de datos
    require_once 'config/database.php';
    
    // Obtener datos
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Validar
    if (empty($email)) {
        $errors[] = 'El email es obligatorio';
    }
    
    if (empty($password)) {
        $errors[] = 'La contraseña es obligatoria';
    }
    
    // Si no hay errores, procesar login
    if (empty($errors)) {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            if (!$db) {
                throw new Exception('Error de conexión a la base de datos');
            }
            
            // Buscar usuario
            $query = "SELECT id, email, password, name, role, status FROM users WHERE email = :email AND status = 'active'";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Login exitoso
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['login_time'] = time();
                
                // Si marcó "recordar sesión"
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
                    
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
                
                // Asegurar que la sesión se guarde antes de redirigir
                session_write_close();
                
                // Redirigir según el rol del usuario
                if ($user['role'] === 'admin') {
                    header('Location: modules/admin_dashboard.php');
                } else {
                    header('Location: modules/dashboard.php');
                }
                exit();
            } else {
                $errors[] = 'Email o contraseña incorrectos';
            }
        } catch (Exception $e) {
            error_log('Error en login: ' . $e->getMessage());
            $errors[] = 'Error interno del servidor. Inténtalo más tarde.';
        }
    }
}

$page_title = "Iniciar Sesión";
include 'includes/header.php';
?>

<!-- Login Section -->
<section class="login-section min-vh-100 d-flex align-items-center" style="padding-top: 100px;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-4 col-md-6 col-sm-8">
                <div class="card login-card shadow-lg border-0 rounded-4">
                    <div class="card-body p-4">
                        <!-- Logo and Title -->
                        <div class="text-center mb-3">
                            <div class="login-logo mb-2" style="width: 60px; height: 60px;">
                                <i class="fas fa-chart-line" style="font-size: 1.5rem;"></i>
                            </div>
                            <h2 class="fw-bold mb-1" style="color: #1F2937; font-size: 1.75rem;">COSTEX</h2>
                            <p class="text-muted mb-0 small">Cost Explorer Platform</p>
                        </div>
                        
                        <!-- Error Messages -->
                        <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <strong>Error:</strong>
                            <ul class="mb-0 mt-2">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Login Form -->
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold small">
                                    <i class="fas fa-envelope me-2 text-primary"></i>
                                    Correo Electrónico
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="email" 
                                       name="email" 
                                       placeholder="Usuario o email"
                                       value="<?php echo htmlspecialchars($email ?? ''); ?>"
                                       required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold small">
                                    <i class="fas fa-lock me-2 text-primary"></i>
                                    Contraseña
                                </label>
                                <input type="password" 
                                       class="form-control" 
                                       id="password" 
                                       name="password" 
                                       placeholder="Tu contraseña"
                                       required>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="remember" 
                                           name="remember"
                                           <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-muted small" for="remember">
                                        Recordar mi sesión
                                    </label>
                                </div>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary login-btn">
                                    Iniciar Sesión
                                    <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <div class="text-center">
                                <p class="text-muted mb-0 small">
                                    ¿No tienes cuenta? 
                                    <a href="register.php" class="text-primary text-decoration-none fw-semibold">
                                        Regístrate aquí
                                    </a>
                                </p>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Demo Credentials -->
                <div class="card mt-4 demo-credentials border-0">
                    <div class="card-body p-3">
                        <h6 class="fw-bold mb-2" style="color: #3B82F6;">
                            <i class="fas fa-info-circle me-2"></i>
                            Credenciales de Demo
                        </h6>
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted d-block mb-1">Email:</small>
                                <code class="text-primary">demo@costex.com</code>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block mb-1">Contraseña:</small>
                                <code class="text-primary">demo123</code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Login Page Specific Styles */
.login-section {
    background: linear-gradient(135deg, #E0F2FE 0%, #F0F9FF 100%);
    min-height: 100vh;
}

.login-card {
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    border: none;
}

.login-logo {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.login-logo i {
    font-size: 1.5rem;
    color: white;
}

.login-btn {
    transition: all 0.3s ease;
}

.login-btn:hover {
    transform: translateX(5px);
}

.login-btn:hover i {
    transform: translateX(3px);
}

.login-btn i {
    transition: transform 0.3s ease;
}

.demo-credentials {
    background: rgba(59, 130, 246, 0.1) !important;
    border: 1px solid rgba(59, 130, 246, 0.2) !important;
    border-radius: 12px;
}

.form-control:focus {
    border-color: #3B82F6;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            const icon = this.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>

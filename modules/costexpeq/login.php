<?php
session_start();

// Si ya está logueado, redirigir al dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$errors = [];

// Procesar formulario si se envió
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Incluir configuración de base de datos
    require_once '../../config/database.php';
    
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
                $_SESSION['costexpeq_login'] = true; // Marcar que viene de costexpeq
                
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
                
                // Redirigir al dashboard de COSTEXPEQ
                header('Location: dashboard.php');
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

$page_title = "Iniciar Sesión - COSTEXPEQ";
include '../../includes/header.php';
?>

<!-- Login Section -->
<section class="login-section min-vh-100 d-flex align-items-center" style="background: linear-gradient(135deg, #E0F2FE 0%, #F0F9FF 100%); padding-top: 100px;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-4 col-md-6 col-sm-8">
                <div class="card login-card shadow-lg border-0 rounded-4">
                    <div class="card-body p-4">
                        <!-- Logo and Title -->
                        <div class="text-center mb-3">
                            <div class="login-logo mb-2" style="width: 60px; height: 60px;">
                                <i class="fas fa-balance-scale" style="font-size: 1.5rem;"></i>
                            </div>
                            <h2 class="fw-bold mb-1" style="color: #1F2937; font-size: 1.75rem;">COSTEXPEQ</h2>
                            <p class="text-muted mb-0 small">Iniciar Sesión</p>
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
                                <a href="index.php" class="text-primary text-decoration-none small">
                                    <i class="fas fa-arrow-left me-1"></i>
                                    Volver al inicio
                                </a>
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

/* Ocultar "Iniciar Sesión" del navbar en la página de login */
.navbar .nav-link:has-text("Iniciar Sesión"),
.navbar .nav-item:has(.nav-link[href*="login.php"]) {
    display: none !important;
}
</style>

<script>
// Actualizar enlaces del navbar y ocultar "Iniciar Sesión"
(function() {
    function updateNavbar() {
        // Actualizar el enlace del logo/brand "COSTEX" para que apunte a ../../index.php
        const brandLink = document.querySelector('.navbar-brand');
        if (brandLink) {
            brandLink.setAttribute('href', '../../index.php');
        }
        
        // Buscar todos los elementos li del navbar
        const navItems = document.querySelectorAll('.navbar-nav li, .navbar .nav-item');
        navItems.forEach(item => {
            const link = item.querySelector('.nav-link');
            if (!link) return;
            
            const linkText = link.textContent.trim();
            const linkHTML = link.innerHTML;
            const href = link.getAttribute('href');
            
            // Ocultar "Iniciar Sesión" - verificar múltiples formas
            if (linkText.includes('Iniciar Sesión') || 
                linkText.includes('Iniciar Se') ||
                linkHTML.includes('Iniciar Sesión') || 
                linkHTML.includes('Iniciar Se') || 
                linkHTML.includes('sign-in-alt') ||
                (href && href.includes('login.php'))) {
                item.style.display = 'none';
                item.style.visibility = 'hidden';
                item.style.height = '0';
                item.style.overflow = 'hidden';
                return;
            }
            
            // Actualizar enlaces para que apunten a index.php con las secciones correctas
            if (linkText === 'Inicio' || (linkText.includes('Inicio') && !linkText.includes('Características'))) {
                link.setAttribute('href', 'index.php');
            }
            else if (linkText.includes('Características') || linkText.includes('Caracterí')) {
                link.setAttribute('href', 'index.php#caracteristicas');
            }
            else if (linkText.includes('Acerca de') || linkText.includes('Acerca')) {
                link.setAttribute('href', 'index.php#innovacion');
            }
            // Si el enlace tiene #features, cambiarlo a #caracteristicas
            else if (href && href.includes('#features')) {
                link.setAttribute('href', 'index.php#caracteristicas');
            }
            // Si el enlace tiene #about, cambiarlo a #innovacion
            else if (href && href.includes('#about')) {
                link.setAttribute('href', 'index.php#innovacion');
            }
        });
    }
    
    // Ejecutar múltiples veces para asegurar que funcione
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            updateNavbar();
            setTimeout(updateNavbar, 50);
            setTimeout(updateNavbar, 200);
            setTimeout(updateNavbar, 500);
        });
    } else {
        updateNavbar();
        setTimeout(updateNavbar, 50);
        setTimeout(updateNavbar, 200);
        setTimeout(updateNavbar, 500);
    }
    
    // Observar cambios en el DOM para asegurar que se oculte
    const observer = new MutationObserver(function(mutations) {
        updateNavbar();
    });
    
    // Observar el navbar
    const navbar = document.querySelector('.navbar-nav');
    if (navbar) {
        observer.observe(navbar, { childList: true, subtree: true });
    }
})();
</script>

<?php include '../../includes/footer.php'; ?>


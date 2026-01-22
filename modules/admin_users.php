<?php
session_start();

// Verificar si el usuario está logueado y es admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

require_once '../config/database.php';

// Base path para enlaces dentro del módulo
// Usar ruta relativa explícita desde modules/
$admin_dashboard_url = './admin_dashboard.php';

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $role = $_POST['role'] ?? 'user';
        
        if (empty($email) || empty($password) || empty($name)) {
            $error = 'Todos los campos son obligatorios';
        } elseif (strlen($password) < 6) {
            $error = 'La contraseña debe tener al menos 6 caracteres';
        } else {
            try {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (email, password, name, role) VALUES (:email, :password, :name, :role)");
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $hashed);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':role', $role);
                
                if ($stmt->execute()) {
                    $message = 'Usuario creado exitosamente';
                }
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = 'El email ya está registrado';
                } else {
                    $error = 'Error al crear el usuario: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? 0;
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $role = $_POST['role'] ?? 'user';
        
        if (empty($email) || empty($name)) {
            $error = 'Email y nombre son obligatorios';
        } else {
            try {
                if (!empty($password)) {
                    // Actualizar con contraseña
                    if (strlen($password) < 6) {
                        $error = 'La contraseña debe tener al menos 6 caracteres';
                    } else {
                        $hashed = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET email = :email, password = :password, name = :name, role = :role WHERE id = :id");
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':password', $hashed);
                        $stmt->bindParam(':name', $name);
                        $stmt->bindParam(':role', $role);
                        $stmt->bindParam(':id', $id);
                        
                        if ($stmt->execute()) {
                            $message = 'Usuario actualizado exitosamente';
                        }
                    }
                } else {
                    // Actualizar sin contraseña
                    $stmt = $db->prepare("UPDATE users SET email = :email, name = :name, role = :role WHERE id = :id");
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':role', $role);
                    $stmt->bindParam(':id', $id);
                    
                    if ($stmt->execute()) {
                        $message = 'Usuario actualizado exitosamente';
                    }
                }
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = 'El email ya está registrado';
                } else {
                    $error = 'Error al actualizar el usuario: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'update_status') {
        $id = $_POST['id'] ?? 0;
        $status = $_POST['status'] ?? '';
        
        try {
            $stmt = $db->prepare("UPDATE users SET status = :status WHERE id = :id");
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $message = 'Estado actualizado exitosamente';
            }
        } catch (PDOException $e) {
            $error = 'Error al actualizar el estado: ' . $e->getMessage();
        }
    } elseif ($action === 'update_role') {
        $id = $_POST['id'] ?? 0;
        $role = $_POST['role'] ?? '';
        
        // No permitir cambiar el rol del admin actual
        if ($id == $_SESSION['user_id']) {
            $error = 'No puedes cambiar tu propio rol';
        } else {
            try {
                $stmt = $db->prepare("UPDATE users SET role = :role WHERE id = :id");
                $stmt->bindParam(':role', $role);
                $stmt->bindParam(':id', $id);
                
                if ($stmt->execute()) {
                    $message = 'Rol actualizado exitosamente';
                }
            } catch (PDOException $e) {
                $error = 'Error al actualizar el rol: ' . $e->getMessage();
            }
        }
    }
}

// Obtener usuarios
$stmt = $db->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM costexpeq_companies WHERE user_id = u.id AND status = 'active') as total_companies,
           (SELECT COUNT(*) FROM costexpeq_projects WHERE company_id IN (SELECT id FROM costexpeq_companies WHERE user_id = u.id)) as total_projects
    FROM users u
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll();

$page_title = "Gestión de Usuarios";
include '../includes/header.php';
?>

<div class="container-fluid py-4" style="margin-top: 80px;">
    <div class="row">
        <div class="col-12">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <a href="<?php echo htmlspecialchars($admin_dashboard_url); ?>" class="btn btn-outline-secondary btn-sm mb-2" style="border-color: #6c757d; color: #6c757d !important; text-decoration: none;">
                        <i class="fas fa-arrow-left" style="color: #6c757d !important;"></i> <span style="color: #6c757d !important;">Volver al dashboard</span>
                    </a>
                    <h2 class="mb-0">
                        <i class="fas fa-users me-2"></i>
                        Gestión de Usuarios
                    </h2>
                </div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                    <i class="fas fa-plus me-2"></i>
                    Nuevo Usuario
                </button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Users Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th>Empresas</th>
                                    <th>Proyectos</th>
                                    <th>Último Login</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">
                                            <i class="fas fa-info-circle me-2"></i>
                                            No hay usuarios registrados
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?php echo $user['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($user['name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
                                                <?php if ($user['role'] === 'admin'): ?>
                                                    <span class="badge bg-danger">
                                                        <i class="fas fa-user-shield me-1"></i>Admin
                                                    </span>
                                                <?php else: ?>
                                                    <form method="POST" action="" class="d-inline" onsubmit="return confirm('¿Cambiar rol de este usuario?');">
                                                        <input type="hidden" name="action" value="update_role">
                                                        <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                                        <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                                                            <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>Usuario</option>
                                                            <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                        </select>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $status_badges = [
                                                    'active' => 'success',
                                                    'inactive' => 'secondary',
                                                    'suspended' => 'danger'
                                                ];
                                                $badge = $status_badges[$user['status']] ?? 'secondary';
                                                ?>
                                                <form method="POST" action="" class="d-inline" onsubmit="return confirm('¿Cambiar estado de este usuario?');">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                        <option value="active" <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>>Activo</option>
                                                        <option value="inactive" <?php echo $user['status'] === 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                                                        <option value="suspended" <?php echo $user['status'] === 'suspended' ? 'selected' : ''; ?>>Suspendido</option>
                                                    </select>
                                                </form>
                                            </td>
                                            <td><span class="badge bg-primary"><?php echo $user['total_companies']; ?></span></td>
                                            <td><span class="badge bg-info"><?php echo $user['total_projects']; ?></span></td>
                                            <td>
                                                <?php if ($user['last_login']): ?>
                                                    <small><?php echo date('d/m/Y H:i', strtotime($user['last_login'])); ?></small>
                                                <?php else: ?>
                                                    <small class="text-muted">Nunca</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create/Edit User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Nuevo Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" id="modalAction" value="create">
                    <input type="hidden" name="id" id="modalId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email/Usuario <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">
                            Contraseña <span class="text-danger">*</span>
                            <small class="text-muted">(mínimo 6 caracteres)</small>
                        </label>
                        <input type="password" class="form-control" id="password" name="password">
                        <small class="text-muted" id="passwordHelp"></small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label">Rol <span class="text-danger">*</span></label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="user">Usuario</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editUser(user) {
    document.getElementById('modalTitle').textContent = 'Editar Usuario';
    document.getElementById('modalAction').value = 'update';
    document.getElementById('modalId').value = user.id;
    document.getElementById('name').value = user.name;
    document.getElementById('email').value = user.email;
    document.getElementById('role').value = user.role;
    
    // Hacer contraseña opcional en edición
    document.getElementById('password').required = false;
    document.getElementById('passwordHelp').textContent = 'Deja en blanco para no cambiar la contraseña';
    
    const modal = new bootstrap.Modal(document.getElementById('createUserModal'));
    modal.show();
}

// Reset modal on close
document.getElementById('createUserModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('modalTitle').textContent = 'Nuevo Usuario';
    document.getElementById('modalAction').value = 'create';
    document.getElementById('modalId').value = '';
    document.getElementById('name').value = '';
    document.getElementById('email').value = '';
    document.getElementById('password').value = '';
    document.getElementById('password').required = true;
    document.getElementById('passwordHelp').textContent = '';
    document.getElementById('role').value = 'user';
});
</script>

<?php include '../includes/footer.php'; ?>

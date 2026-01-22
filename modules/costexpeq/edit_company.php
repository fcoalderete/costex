<?php
/**
 * COSTEXPEQ - Editar Empresa
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

require_once '../../config/database.php';

$page_title = "Editar Empresa - COSTEXPEQ";

$error = '';
$success = '';
$company = null;

// Obtener el ID de la empresa desde la URL
$company_id = $_GET['id'] ?? null;

if (!$company_id) {
    header('Location: dashboard.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Verificar que la empresa pertenezca al usuario
$stmt_check = $db->prepare("SELECT * FROM costexpeq_companies WHERE id = :id AND user_id = :user_id AND status = 'active'");
$stmt_check->bindParam(':id', $company_id);
$stmt_check->bindParam(':user_id', $user_id);
$stmt_check->execute();
$company = $stmt_check->fetch();

if (!$company) {
    header('Location: dashboard.php');
    exit();
}

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $rfc = trim($_POST['rfc'] ?? '');
    $giro = trim($_POST['giro'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? 'México');
    $phone = trim($_POST['phone'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $tax_regime = trim($_POST['tax_regime'] ?? '');
    
    if (empty($name)) {
        $error = 'El nombre de la empresa es obligatorio';
    } else {
        try {
            $stmt = $db->prepare("
                UPDATE costexpeq_companies 
                SET name = :name, 
                    description = :description, 
                    rfc = :rfc, 
                    giro = :giro, 
                    address = :address, 
                    city = :city, 
                    state = :state, 
                    postal_code = :postal_code, 
                    country = :country, 
                    phone = :phone, 
                    website = :website, 
                    contact_email = :contact_email, 
                    contact_person = :contact_person, 
                    tax_regime = :tax_regime,
                    updated_at = NOW()
                WHERE id = :id AND user_id = :user_id
            ");
            $stmt->bindParam(':id', $company_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':rfc', $rfc);
            $stmt->bindParam(':giro', $giro);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':city', $city);
            $stmt->bindParam(':state', $state);
            $stmt->bindParam(':postal_code', $postal_code);
            $stmt->bindParam(':country', $country);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':website', $website);
            $stmt->bindParam(':contact_email', $contact_email);
            $stmt->bindParam(':contact_person', $contact_person);
            $stmt->bindParam(':tax_regime', $tax_regime);
            
            if ($stmt->execute()) {
                $_SESSION['company_updated'] = true;
                $_SESSION['company_name'] = $name;
                header('Location: dashboard.php');
                exit();
            } else {
                $error = 'Error al actualizar la empresa';
            }
        } catch (Exception $e) {
            $error = 'Error al actualizar la empresa: ' . $e->getMessage();
        }
    }
} else {
    // Si es GET, cargar los datos de la empresa
    $name = $company['name'] ?? '';
    $description = $company['description'] ?? '';
    $rfc = $company['rfc'] ?? '';
    $giro = $company['giro'] ?? '';
    $address = $company['address'] ?? '';
    $city = $company['city'] ?? '';
    $state = $company['state'] ?? '';
    $postal_code = $company['postal_code'] ?? '';
    $country = $company['country'] ?? 'México';
    $phone = $company['phone'] ?? '';
    $website = $company['website'] ?? '';
    $contact_email = $company['contact_email'] ?? '';
    $contact_person = $company['contact_person'] ?? '';
    $tax_regime = $company['tax_regime'] ?? '';
}

include '../../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pb-0">
                    <div class="d-flex align-items-center">
                        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary me-3">
                            <i class="fas fa-arrow-left"></i>
                        </a>
                        <div>
                            <h4 class="mb-0">Editar Empresa</h4>
                            <small class="text-muted">Modifica los datos de la empresa</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['company_updated']) && $_SESSION['company_updated']): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>¡Empresa actualizada exitosamente!</strong> Los datos de la empresa "<?php echo htmlspecialchars($_SESSION['company_name'] ?? ''); ?>" han sido actualizados correctamente.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php 
                        unset($_SESSION['company_updated']);
                        unset($_SESSION['company_name']);
                        ?>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label for="name" class="form-label fw-semibold">
                                <i class="fas fa-building me-2 text-primary"></i>
                                Nombre o Razón Social <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control form-control-lg" 
                                   id="name" 
                                   name="name" 
                                   required
                                   value="<?php echo htmlspecialchars($name); ?>"
                                   placeholder="Ej: Restaurante El Buen Sabor S.A. de C.V.">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="rfc" class="form-label fw-semibold">
                                    <i class="fas fa-id-card me-2 text-primary"></i>
                                    RFC
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="rfc" 
                                       name="rfc" 
                                       maxlength="13"
                                       value="<?php echo htmlspecialchars($rfc); ?>"
                                       placeholder="Ej: ABC123456789">
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <label for="giro" class="form-label fw-semibold">
                                    <i class="fas fa-industry me-2 text-primary"></i>
                                    Giro
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="giro" 
                                       name="giro" 
                                       value="<?php echo htmlspecialchars($giro); ?>"
                                       placeholder="Ej: Restaurantes y servicios de comida">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="address" class="form-label fw-semibold">
                                <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                                Domicilio
                            </label>
                            <textarea class="form-control" 
                                      id="address" 
                                      name="address" 
                                      rows="2"
                                      placeholder="Calle, número, colonia"><?php echo htmlspecialchars($address); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="city" class="form-label fw-semibold">
                                    <i class="fas fa-city me-2 text-primary"></i>
                                    Ciudad
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="city" 
                                       name="city" 
                                       value="<?php echo htmlspecialchars($city); ?>"
                                       placeholder="Ej: Chihuahua">
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <label for="state" class="form-label fw-semibold">
                                    <i class="fas fa-map me-2 text-primary"></i>
                                    Estado
                                </label>
                                <select class="form-select" id="state" name="state">
                                    <option value="">Seleccionar...</option>
                                    <option value="Aguascalientes" <?php echo $state === 'Aguascalientes' ? 'selected' : ''; ?>>Aguascalientes</option>
                                    <option value="Baja California" <?php echo $state === 'Baja California' ? 'selected' : ''; ?>>Baja California</option>
                                    <option value="Baja California Sur" <?php echo $state === 'Baja California Sur' ? 'selected' : ''; ?>>Baja California Sur</option>
                                    <option value="Campeche" <?php echo $state === 'Campeche' ? 'selected' : ''; ?>>Campeche</option>
                                    <option value="Chiapas" <?php echo $state === 'Chiapas' ? 'selected' : ''; ?>>Chiapas</option>
                                    <option value="Chihuahua" <?php echo $state === 'Chihuahua' ? 'selected' : ''; ?>>Chihuahua</option>
                                    <option value="Ciudad de México" <?php echo $state === 'Ciudad de México' ? 'selected' : ''; ?>>Ciudad de México</option>
                                    <option value="Coahuila" <?php echo $state === 'Coahuila' ? 'selected' : ''; ?>>Coahuila</option>
                                    <option value="Colima" <?php echo $state === 'Colima' ? 'selected' : ''; ?>>Colima</option>
                                    <option value="Durango" <?php echo $state === 'Durango' ? 'selected' : ''; ?>>Durango</option>
                                    <option value="Estado de México" <?php echo $state === 'Estado de México' ? 'selected' : ''; ?>>Estado de México</option>
                                    <option value="Guanajuato" <?php echo $state === 'Guanajuato' ? 'selected' : ''; ?>>Guanajuato</option>
                                    <option value="Guerrero" <?php echo $state === 'Guerrero' ? 'selected' : ''; ?>>Guerrero</option>
                                    <option value="Hidalgo" <?php echo $state === 'Hidalgo' ? 'selected' : ''; ?>>Hidalgo</option>
                                    <option value="Jalisco" <?php echo $state === 'Jalisco' ? 'selected' : ''; ?>>Jalisco</option>
                                    <option value="Michoacán" <?php echo $state === 'Michoacán' ? 'selected' : ''; ?>>Michoacán</option>
                                    <option value="Morelos" <?php echo $state === 'Morelos' ? 'selected' : ''; ?>>Morelos</option>
                                    <option value="Nayarit" <?php echo $state === 'Nayarit' ? 'selected' : ''; ?>>Nayarit</option>
                                    <option value="Nuevo León" <?php echo $state === 'Nuevo León' ? 'selected' : ''; ?>>Nuevo León</option>
                                    <option value="Oaxaca" <?php echo $state === 'Oaxaca' ? 'selected' : ''; ?>>Oaxaca</option>
                                    <option value="Puebla" <?php echo $state === 'Puebla' ? 'selected' : ''; ?>>Puebla</option>
                                    <option value="Querétaro" <?php echo $state === 'Querétaro' ? 'selected' : ''; ?>>Querétaro</option>
                                    <option value="Quintana Roo" <?php echo $state === 'Quintana Roo' ? 'selected' : ''; ?>>Quintana Roo</option>
                                    <option value="San Luis Potosí" <?php echo $state === 'San Luis Potosí' ? 'selected' : ''; ?>>San Luis Potosí</option>
                                    <option value="Sinaloa" <?php echo $state === 'Sinaloa' ? 'selected' : ''; ?>>Sinaloa</option>
                                    <option value="Sonora" <?php echo $state === 'Sonora' ? 'selected' : ''; ?>>Sonora</option>
                                    <option value="Tabasco" <?php echo $state === 'Tabasco' ? 'selected' : ''; ?>>Tabasco</option>
                                    <option value="Tamaulipas" <?php echo $state === 'Tamaulipas' ? 'selected' : ''; ?>>Tamaulipas</option>
                                    <option value="Tlaxcala" <?php echo $state === 'Tlaxcala' ? 'selected' : ''; ?>>Tlaxcala</option>
                                    <option value="Veracruz" <?php echo $state === 'Veracruz' ? 'selected' : ''; ?>>Veracruz</option>
                                    <option value="Yucatán" <?php echo $state === 'Yucatán' ? 'selected' : ''; ?>>Yucatán</option>
                                    <option value="Zacatecas" <?php echo $state === 'Zacatecas' ? 'selected' : ''; ?>>Zacatecas</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="postal_code" class="form-label fw-semibold">
                                    <i class="fas fa-mail-bulk me-2 text-primary"></i>
                                    Código Postal
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="postal_code" 
                                       name="postal_code" 
                                       maxlength="5"
                                       value="<?php echo htmlspecialchars($postal_code); ?>"
                                       placeholder="Ej: 31000">
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <label for="country" class="form-label fw-semibold">
                                    <i class="fas fa-flag me-2 text-primary"></i>
                                    País
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="country" 
                                       name="country" 
                                       value="<?php echo htmlspecialchars($country); ?>"
                                       readonly>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="phone" class="form-label fw-semibold">
                                    <i class="fas fa-phone me-2 text-primary"></i>
                                    Teléfono
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="phone" 
                                       name="phone" 
                                       value="<?php echo htmlspecialchars($phone); ?>"
                                       placeholder="Ej: (614) 123-4567">
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <label for="contact_person" class="form-label fw-semibold">
                                    <i class="fas fa-user-tie me-2 text-primary"></i>
                                    Persona de Contacto
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="contact_person" 
                                       name="contact_person" 
                                       value="<?php echo htmlspecialchars($contact_person); ?>"
                                       placeholder="Ej: Juan Pérez">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="website" class="form-label fw-semibold">
                                    <i class="fas fa-globe me-2 text-primary"></i>
                                    Sitio Web
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="website" 
                                       name="website" 
                                       value="<?php echo htmlspecialchars($website); ?>"
                                       pattern="^https?://.+\..+|^www\..+\..+|^[a-zA-Z0-9]([a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*\.[a-zA-Z]{2,}$"
                                       placeholder="www.ejemplo.com o https://www.ejemplo.com">
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <label for="contact_email" class="form-label fw-semibold">
                                    <i class="fas fa-envelope me-2 text-primary"></i>
                                    Correo Electrónico
                                </label>
                                <input type="email" 
                                       class="form-control" 
                                       id="contact_email" 
                                       name="contact_email" 
                                       value="<?php echo htmlspecialchars($contact_email); ?>"
                                       placeholder="contacto@empresa.com">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="tax_regime" class="form-label fw-semibold">
                                <i class="fas fa-file-invoice-dollar me-2 text-primary"></i>
                                Régimen Fiscal
                            </label>
                            <select class="form-select" id="tax_regime" name="tax_regime">
                                <option value="">Seleccionar...</option>
                                <option value="Régimen Simplificado de Confianza" <?php echo $tax_regime === 'Régimen Simplificado de Confianza' ? 'selected' : ''; ?>>Régimen Simplificado de Confianza</option>
                                <option value="General de Ley Personas Morales" <?php echo $tax_regime === 'General de Ley Personas Morales' ? 'selected' : ''; ?>>General de Ley Personas Morales</option>
                                <option value="Personas Físicas con Actividades Empresariales" <?php echo $tax_regime === 'Personas Físicas con Actividades Empresariales' ? 'selected' : ''; ?>>Personas Físicas con Actividades Empresariales</option>
                                <option value="Salarios y Asimilados a Salarios" <?php echo $tax_regime === 'Salarios y Asimilados a Salarios' ? 'selected' : ''; ?>>Salarios y Asimilados a Salarios</option>
                                <option value="Servicios Profesionales (Honorarios)" <?php echo $tax_regime === 'Servicios Profesionales (Honorarios)' ? 'selected' : ''; ?>>Servicios Profesionales (Honorarios)</option>
                                <option value="Actividades Comerciales" <?php echo $tax_regime === 'Actividades Comerciales' ? 'selected' : ''; ?>>Actividades Comerciales</option>
                                <option value="Régimen de Actividades Empresariales" <?php echo $tax_regime === 'Régimen de Actividades Empresariales' ? 'selected' : ''; ?>>Régimen de Actividades Empresariales</option>
                                <option value="Sin obligaciones fiscales" <?php echo $tax_regime === 'Sin obligaciones fiscales' ? 'selected' : ''; ?>>Sin obligaciones fiscales</option>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="description" class="form-label fw-semibold">
                                <i class="fas fa-info-circle me-2 text-primary"></i>
                                Descripción
                            </label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="3"
                                      placeholder="Breve descripción de la empresa y su actividad principal..."><?php echo htmlspecialchars($description); ?></textarea>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>
                                Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>


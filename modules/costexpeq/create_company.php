<?php
/**
 * COSTEXPEQ - Crear Nueva Empresa
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

require_once '../../config/database.php';

$page_title = "Nueva Empresa - COSTEXPEQ";

$error = '';
$success = '';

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
            $database = new Database();
            $db = $database->getConnection();
            
            $stmt = $db->prepare("
                INSERT INTO costexpeq_companies 
                (user_id, name, description, rfc, giro, address, city, state, postal_code, country, phone, website, contact_email, contact_person, tax_regime) 
                VALUES (:user_id, :name, :description, :rfc, :giro, :address, :city, :state, :postal_code, :country, :phone, :website, :contact_email, :contact_person, :tax_regime)
            ");
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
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
                $company_id = $db->lastInsertId();
                // Guardar en sesión para mostrar mensaje de éxito
                $_SESSION['company_created'] = true;
                $_SESSION['company_id'] = $company_id;
                $_SESSION['company_name'] = $name;
                header('Location: create_project.php?company_id=' . $company_id);
                exit();
            }
        } catch (Exception $e) {
            $error = 'Error al crear la empresa: ' . $e->getMessage();
        }
    }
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
                            <h4 class="mb-0">Nueva Empresa</h4>
                            <small class="text-muted">Registra una nueva empresa para gestionar proyectos</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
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
                                      placeholder="Calle, número, colonia"></textarea>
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
                                       placeholder="Ej: Chihuahua">
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <label for="state" class="form-label fw-semibold">
                                    <i class="fas fa-map me-2 text-primary"></i>
                                    Estado
                                </label>
                                <select class="form-select" id="state" name="state">
                                    <option value="">Seleccionar...</option>
                                    <option value="Aguascalientes">Aguascalientes</option>
                                    <option value="Baja California">Baja California</option>
                                    <option value="Baja California Sur">Baja California Sur</option>
                                    <option value="Campeche">Campeche</option>
                                    <option value="Chiapas">Chiapas</option>
                                    <option value="Chihuahua">Chihuahua</option>
                                    <option value="Ciudad de México">Ciudad de México</option>
                                    <option value="Coahuila">Coahuila</option>
                                    <option value="Colima">Colima</option>
                                    <option value="Durango">Durango</option>
                                    <option value="Estado de México">Estado de México</option>
                                    <option value="Guanajuato">Guanajuato</option>
                                    <option value="Guerrero">Guerrero</option>
                                    <option value="Hidalgo">Hidalgo</option>
                                    <option value="Jalisco">Jalisco</option>
                                    <option value="Michoacán">Michoacán</option>
                                    <option value="Morelos">Morelos</option>
                                    <option value="Nayarit">Nayarit</option>
                                    <option value="Nuevo León">Nuevo León</option>
                                    <option value="Oaxaca">Oaxaca</option>
                                    <option value="Puebla">Puebla</option>
                                    <option value="Querétaro">Querétaro</option>
                                    <option value="Quintana Roo">Quintana Roo</option>
                                    <option value="San Luis Potosí">San Luis Potosí</option>
                                    <option value="Sinaloa">Sinaloa</option>
                                    <option value="Sonora">Sonora</option>
                                    <option value="Tabasco">Tabasco</option>
                                    <option value="Tamaulipas">Tamaulipas</option>
                                    <option value="Tlaxcala">Tlaxcala</option>
                                    <option value="Veracruz">Veracruz</option>
                                    <option value="Yucatán">Yucatán</option>
                                    <option value="Zacatecas">Zacatecas</option>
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
                                       value="México"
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
                                <option value="Régimen Simplificado de Confianza">Régimen Simplificado de Confianza</option>
                                <option value="General de Ley Personas Morales">General de Ley Personas Morales</option>
                                <option value="Personas Físicas con Actividades Empresariales">Personas Físicas con Actividades Empresariales</option>
                                <option value="Salarios y Asimilados a Salarios">Salarios y Asimilados a Salarios</option>
                                <option value="Servicios Profesionales (Honorarios)">Servicios Profesionales (Honorarios)</option>
                                <option value="Actividades Comerciales">Actividades Comerciales</option>
                                <option value="Régimen de Actividades Empresariales">Régimen de Actividades Empresariales</option>
                                <option value="Sin obligaciones fiscales">Sin obligaciones fiscales</option>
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
                                      placeholder="Breve descripción de la empresa y su actividad principal..."></textarea>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>
                                Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Crear Empresa
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>




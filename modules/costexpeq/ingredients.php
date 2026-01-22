<?php
/**
 * COSTEXPEQ - Gestión de Insumos
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$page_title = "Gestión de Insumos - COSTEXPEQ";
include '../../includes/header.php';

// Obtener parámetros de retorno
$return_to = $_GET['return_to'] ?? 'dashboard';
$project_id = $_GET['project_id'] ?? null;
$company_id = $_GET['company_id'] ?? null;

// Construir URL de retorno
$return_url = 'dashboard.php';
if ($return_to === 'create_project') {
    $return_url = 'create_project.php';
    if ($project_id) {
        $return_url .= '?project_id=' . urlencode($project_id);
    } elseif ($company_id) {
        $return_url .= '?company_id=' . urlencode($company_id);
    }
}
?>

<div class="container-fluid" style="padding-top: 100px; padding-bottom: 20px;">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <h1 class="h3 mb-2 fw-bold">
                        <i class="fas fa-boxes text-primary me-2"></i>
                        Gestión de Insumos
                    </h1>
                    <p class="text-muted mb-0">Administra tus insumos e ingredientes</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" onclick="showIngredientModal()">
                        <i class="fas fa-plus me-2"></i>
                        Agregar Insumo
                    </button>
                    <a href="<?php echo htmlspecialchars($return_url); ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de insumos -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="ingredientsTable">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Presentación</th>
                                    <th>Unidad</th>
                                    <th>Cantidad/Empaque</th>
                                    <th>Precio/Empaque</th>
                                    <th>Precio Unitario</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="ingredientsTableBody">
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Cargando...</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para crear/editar insumo -->
<div class="modal fade" id="ingredientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ingredientModalTitle">Nuevo Insumo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="ingredientForm">
                    <input type="hidden" id="ingredient_id" name="id">
                    
                    <div class="mb-3">
                        <label for="ingredient_name" class="form-label">Nombre del Insumo <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ingredient_name" name="name" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="presentation_type" class="form-label">Tipo de Empaque <span class="text-danger">*</span></label>
                            <select class="form-select" id="presentation_type" name="presentation_type_id" required>
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="measure_unit" class="form-label">Unidad de Medida <span class="text-danger">*</span></label>
                            <select class="form-select" id="measure_unit" name="measure_unit_id" required>
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="quantity_per_package" class="form-label">Cantidad por Empaque <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="quantity_per_package" 
                                   name="quantity_per_package" step="0.001" min="0.001" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="price_per_package" class="form-label">Precio por Empaque (MXN) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" id="price_per_package" 
                                   name="price_per_package" step="0.01" min="0.01" required>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <strong>Precio Unitario Calculado:</strong> 
                        <span id="calculated_unit_price">$0.00</span>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="saveIngredient()">
                    <i class="fas fa-save me-2"></i>
                    Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let unitsData = null;
let editingIngredientId = null;

// Cargar datos iniciales
document.addEventListener('DOMContentLoaded', function() {
    loadUnits();
    loadIngredients();
    
    // Calcular precio unitario automáticamente
    document.getElementById('quantity_per_package').addEventListener('input', calculateUnitPrice);
    document.getElementById('price_per_package').addEventListener('input', calculateUnitPrice);
});

function loadUnits() {
    fetch('api/units.php')
        .then(response => response.json())
        .then(data => {
            unitsData = data;
            
            // Llenar tipos de presentación
            const ptSelect = document.getElementById('presentation_type');
            data.presentation_types.forEach(pt => {
                const option = document.createElement('option');
                option.value = pt.id;
                option.textContent = pt.name;
                ptSelect.appendChild(option);
            });
            
            // Llenar unidades de medida
            const muSelect = document.getElementById('measure_unit');
            data.units.forEach(unit => {
                const option = document.createElement('option');
                option.value = unit.id;
                option.textContent = `${unit.name} (${unit.symbol})`;
                muSelect.appendChild(option);
            });
        })
        .catch(error => console.error('Error:', error));
}

function loadIngredients() {
    fetch('api/ingredients.php')
        .then(response => response.json())
        .then(data => {
            const tbody = document.getElementById('ingredientsTableBody');
            tbody.innerHTML = '';
            
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No hay insumos registrados</td></tr>';
                return;
            }
            
            data.forEach(ingredient => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td><strong>${ingredient.name}</strong></td>
                    <td>${ingredient.presentation_type_name}</td>
                    <td>${ingredient.unit_symbol}</td>
                    <td>${parseFloat(ingredient.quantity_per_package).toFixed(3)}</td>
                    <td>$${parseFloat(ingredient.price_per_package).toFixed(2)}</td>
                    <td><strong>$${parseFloat(ingredient.unit_price).toFixed(2)}</strong></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" onclick="editIngredient(${ingredient.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteIngredient(${ingredient.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('ingredientsTableBody').innerHTML = 
                '<tr><td colspan="7" class="text-center text-danger">Error al cargar los datos</td></tr>';
        });
}

function calculateUnitPrice() {
    const quantity = parseFloat(document.getElementById('quantity_per_package').value) || 0;
    const price = parseFloat(document.getElementById('price_per_package').value) || 0;
    
    if (quantity > 0 && price > 0) {
        const unitPrice = price / quantity;
        document.getElementById('calculated_unit_price').textContent = '$' + unitPrice.toFixed(2);
    } else {
        document.getElementById('calculated_unit_price').textContent = '$0.00';
    }
}

function showIngredientModal() {
    editingIngredientId = null;
    document.getElementById('ingredientModalTitle').textContent = 'Nuevo Insumo';
    document.getElementById('ingredientForm').reset();
    document.getElementById('ingredient_id').value = '';
    document.getElementById('calculated_unit_price').textContent = '$0.00';
    
    const modal = new bootstrap.Modal(document.getElementById('ingredientModal'));
    modal.show();
}

function editIngredient(id) {
    fetch(`api/ingredients.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            editingIngredientId = id;
            document.getElementById('ingredientModalTitle').textContent = 'Editar Insumo';
            document.getElementById('ingredient_id').value = data.id;
            document.getElementById('ingredient_name').value = data.name;
            document.getElementById('presentation_type').value = data.presentation_type_id;
            document.getElementById('measure_unit').value = data.measure_unit_id;
            document.getElementById('quantity_per_package').value = data.quantity_per_package;
            document.getElementById('price_per_package').value = data.price_per_package;
            calculateUnitPrice();
            
            const modal = new bootstrap.Modal(document.getElementById('ingredientModal'));
            modal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar el insumo');
        });
}

function saveIngredient() {
    const form = document.getElementById('ingredientForm');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    const formData = {
        id: document.getElementById('ingredient_id').value || null,
        name: document.getElementById('ingredient_name').value,
        presentation_type_id: document.getElementById('presentation_type').value,
        measure_unit_id: document.getElementById('measure_unit').value,
        quantity_per_package: document.getElementById('quantity_per_package').value,
        price_per_package: document.getElementById('price_per_package').value
    };
    
    const url = 'api/ingredients.php';
    const method = formData.id ? 'PUT' : 'POST';
    
    fetch(url, {
        method: method,
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('ingredientModal')).hide();
            loadIngredients();
            alert('Insumo guardado correctamente');
        } else {
            alert('Error: ' + (data.error || 'Error desconocido'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al guardar el insumo');
    });
}

function deleteIngredient(id) {
    if (!confirm('¿Estás seguro de eliminar este insumo?')) {
        return;
    }
    
    fetch(`api/ingredients.php?id=${id}`, {
        method: 'DELETE'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadIngredients();
            alert('Insumo eliminado correctamente');
        } else {
            alert('Error: ' + (data.error || 'El insumo está siendo usado en algún producto'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al eliminar el insumo');
    });
}
</script>

<style>
/* Asegurar que el contenido no se superponga con el navbar fijo */
body {
    padding-top: 0 !important;
    overflow-x: hidden;
}

/* Navbar debe tener fondo sólido y z-index alto para ocultar contenido debajo */
#mainNav.navbar {
    background: rgba(255, 255, 255, 0.98) !important;
    backdrop-filter: blur(10px);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    z-index: 1030 !important;
    position: fixed !important;
    top: 0;
    left: 0;
    right: 0;
    width: 100%;
}

/* Ocultar cualquier contenido que pase por debajo del navbar */
.container-fluid {
    position: relative;
    z-index: 1;
    overflow: hidden;
}

/* Asegurar que el contenido principal esté debajo del navbar */
.container-fluid::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 100px; /* Altura para cubrir el navbar */
    background: rgba(255, 255, 255, 0.98);
    z-index: -1; /* Detrás del contenido pero delante del fondo */
    pointer-events: none; /* Permite interactuar con elementos debajo */
}

/* Responsive para la capa de ocultación */
@media (max-width: 768px) {
    .container-fluid {
        padding-top: 120px !important; /* Ajustar padding para navbar más alto en móviles */
    }
    
    .container-fluid::before {
        height: 120px; /* Ajustar altura de la capa de ocultación para móviles */
    }
    
    #mainNav.navbar {
        min-height: 70px; /* Ajustar altura mínima del navbar en móviles */
    }
}
</style>

<?php include '../../includes/footer.php'; ?>







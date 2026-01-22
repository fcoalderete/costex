-- =====================================================
-- COSTEXPEQ - Esquema de Base de Datos
-- Módulo 1: Proyección de Costos y Punto de Equilibrio
-- =====================================================

-- Asegurar que estamos usando la base de datos correcta
USE fcoalder_costexdb;

-- Verificar que la tabla users existe (debe estar creada por setup.sql)
-- Si no existe, este script fallará

-- =====================================================
-- TABLAS MAESTRAS GLOBALES (Compartidas por todos los módulos)
-- =====================================================

-- Tabla de tipos de presentación de empaques
CREATE TABLE IF NOT EXISTS presentation_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de unidades de medida (Maestra Global)
CREATE TABLE IF NOT EXISTS measurement_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    symbol VARCHAR(10) NOT NULL UNIQUE,
    type ENUM('peso', 'volumen', 'longitud', 'unidad', 'tiempo', 'otro') NOT NULL,
    is_base BOOLEAN DEFAULT FALSE COMMENT 'Unidad base del sistema (kg, lt, m, pieza)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de equivalencias de unidades (Maestra Global)
CREATE TABLE IF NOT EXISTS unit_equivalences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_unit_id INT NOT NULL,
    to_unit_id INT NOT NULL,
    conversion_factor DECIMAL(15,6) NOT NULL COMMENT 'Factor para convertir from_unit a to_unit',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_unit_id) REFERENCES measurement_units(id) ON DELETE CASCADE,
    FOREIGN KEY (to_unit_id) REFERENCES measurement_units(id) ON DELETE CASCADE,
    UNIQUE KEY unique_conversion (from_unit_id, to_unit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de categorías de costos fijos (Maestra Global)
CREATE TABLE IF NOT EXISTS fixed_cost_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLAS ESPECÍFICAS DEL MÓDULO COSTEXPEQ
-- =====================================================

-- Tabla de empresas
CREATE TABLE IF NOT EXISTS costexpeq_companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive', 'archived') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de proyectos
CREATE TABLE IF NOT EXISTS costexpeq_projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    period_type ENUM('mensual', 'anual') NOT NULL DEFAULT 'mensual',
    period_value INT NOT NULL COMMENT 'Cantidad de meses o años a proyectar',
    start_date DATE NOT NULL COMMENT 'Fecha de inicio de la proyección',
    status ENUM('borrador', 'en_proceso', 'completado', 'archivado') DEFAULT 'borrador',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES costexpeq_companies(id) ON DELETE CASCADE,
    INDEX idx_company_id (company_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de insumos (globales por usuario)
CREATE TABLE IF NOT EXISTS costexpeq_ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    presentation_type_id INT NOT NULL COMMENT 'Tipo de empaque (caja, bolsa, etc.)',
    measure_unit_id INT NOT NULL COMMENT 'Unidad de medida del empaque (kg, lt, piezas)',
    quantity_per_package DECIMAL(10,3) NOT NULL COMMENT 'Cantidad de unidades por empaque',
    price_per_package DECIMAL(15,2) NOT NULL COMMENT 'Precio por presentación/empaque',
    unit_price DECIMAL(15,6) GENERATED ALWAYS AS (
        price_per_package / quantity_per_package
    ) STORED COMMENT 'Precio unitario calculado',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (presentation_type_id) REFERENCES presentation_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (measure_unit_id) REFERENCES measurement_units(id) ON DELETE RESTRICT,
    INDEX idx_user_id (user_id),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de productos por proyecto
CREATE TABLE IF NOT EXISTS costexpeq_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    sale_price DECIMAL(15,2) NOT NULL COMMENT 'Precio de venta del producto',
    expected_sales_mix_percentage DECIMAL(5,2) DEFAULT 0 COMMENT 'Porcentaje de participación en ventas totales',
    variable_cost_unit DECIMAL(15,6) DEFAULT 0 COMMENT 'Costo variable unitario calculado',
    variable_cost_total DECIMAL(15,2) DEFAULT 0 COMMENT 'Costo variable total del producto',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de recetas de productos (producto-insumo)
CREATE TABLE IF NOT EXISTS costexpeq_product_ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    ingredient_id INT NOT NULL,
    quantity DECIMAL(10,4) NOT NULL COMMENT 'Cantidad requerida',
    unit_id INT NOT NULL COMMENT 'Unidad de medida de la cantidad',
    calculated_quantity DECIMAL(15,6) DEFAULT 0,
    unit_cost DECIMAL(15,6) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES costexpeq_products(id) ON DELETE CASCADE,
    FOREIGN KEY (ingredient_id) REFERENCES costexpeq_ingredients(id) ON DELETE RESTRICT,
    FOREIGN KEY (unit_id) REFERENCES measurement_units(id) ON DELETE RESTRICT,
    INDEX idx_product_id (product_id),
    INDEX idx_ingredient_id (ingredient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de costos fijos por proyecto
CREATE TABLE IF NOT EXISTS costexpeq_fixed_costs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    amount DECIMAL(15,2) NOT NULL COMMENT 'Monto del costo fijo',
    periodicity ENUM('mensual', 'trimestral', 'anual') NOT NULL DEFAULT 'mensual',
    source_module VARCHAR(50) DEFAULT 'costexpeq' COMMENT 'Módulo origen (costexpeq, futuro módulo, etc.)',
    external_reference_id INT NULL COMMENT 'ID del costo en el módulo origen si viene de otro módulo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES fixed_cost_categories(id) ON DELETE RESTRICT,
    INDEX idx_project_id (project_id),
    INDEX idx_source_module (source_module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de proyecciones mensuales
CREATE TABLE IF NOT EXISTS costexpeq_monthly_projections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    year INT NOT NULL,
    month INT NOT NULL CHECK (month BETWEEN 1 AND 12),
    fixed_costs DECIMAL(15,2) DEFAULT 0,
    variable_costs DECIMAL(15,2) DEFAULT 0,
    projected_sales DECIMAL(15,2) DEFAULT 0,
    projected_profit DECIMAL(15,2) GENERATED ALWAYS AS (projected_sales - fixed_costs - variable_costs) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_projection (project_id, year, month),
    INDEX idx_project_date (project_id, year, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de proyecciones anuales
CREATE TABLE IF NOT EXISTS costexpeq_annual_projections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    year INT NOT NULL,
    fixed_costs DECIMAL(15,2) DEFAULT 0,
    variable_costs DECIMAL(15,2) DEFAULT 0,
    projected_sales DECIMAL(15,2) DEFAULT 0,
    projected_profit DECIMAL(15,2) GENERATED ALWAYS AS (projected_sales - fixed_costs - variable_costs) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_projection (project_id, year),
    INDEX idx_project_year (project_id, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de análisis de punto de equilibrio
CREATE TABLE IF NOT EXISTS costexpeq_break_even_analysis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    product_id INT NULL COMMENT 'NULL si es análisis del proyecto completo',
    total_fixed_costs DECIMAL(15,2) NOT NULL,
    variable_cost_unit DECIMAL(15,6) NOT NULL COMMENT 'CVU del producto o promedio ponderado',
    sale_price DECIMAL(15,2) NOT NULL COMMENT 'Precio de venta unitario',
    contribution_margin DECIMAL(15,2) GENERATED ALWAYS AS (sale_price - variable_cost_unit) STORED,
    contribution_margin_percentage DECIMAL(5,2) GENERATED ALWAYS AS (
        CASE 
            WHEN sale_price > 0 THEN ((sale_price - variable_cost_unit) / sale_price * 100)
            ELSE 0
        END
    ) STORED,
    break_even_units DECIMAL(10,2) GENERATED ALWAYS AS (
        CASE 
            WHEN (sale_price - variable_cost_unit) > 0 THEN (total_fixed_costs / (sale_price - variable_cost_unit))
            ELSE 0
        END
    ) STORED COMMENT 'Unidades necesarias para alcanzar PEQ',
    break_even_amount DECIMAL(15,2) GENERATED ALWAYS AS (
        CASE 
            WHEN (sale_price - variable_cost_unit) > 0 THEN (total_fixed_costs / (sale_price - variable_cost_unit) * sale_price)
            ELSE 0
        END
    ) STORED COMMENT 'Monto en pesos necesario para alcanzar PEQ',
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES costexpeq_products(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id),
    INDEX idx_product_id (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de historial de versiones de proyectos
CREATE TABLE IF NOT EXISTS costexpeq_project_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    version_number INT NOT NULL,
    snapshot_data JSON NOT NULL COMMENT 'JSON con toda la estructura del proyecto en ese momento',
    created_by INT NOT NULL COMMENT 'Usuario que creó la versión',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_project_version (project_id, version_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de historial de cambios importantes
CREATE TABLE IF NOT EXISTS costexpeq_change_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    table_name VARCHAR(100) NOT NULL COMMENT 'Tabla donde ocurrió el cambio',
    record_id INT NOT NULL COMMENT 'ID del registro modificado',
    change_type ENUM('create', 'update', 'delete') NOT NULL,
    old_values JSON NULL COMMENT 'Valores anteriores (si aplica)',
    new_values JSON NULL COMMENT 'Valores nuevos',
    changed_by INT NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_project_id (project_id),
    INDEX idx_changed_at (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DATOS INICIALES - TABLAS MAESTRAS
-- =====================================================

-- Tipos de presentación
INSERT INTO presentation_types (name, description) VALUES
('Caja', 'Empaque tipo caja'),
('Bolsa', 'Empaque tipo bolsa'),
('Contenedor', 'Contenedor grande'),
('Costal', 'Saco o costal'),
('Pieza', 'Producto individual'),
('Bote', 'Envase tipo bote'),
('Lata', 'Envase tipo lata'),
('Botella', 'Envase tipo botella'),
('Barra', 'Producto en barra'),
('Otro', 'Otro tipo de empaque')
ON DUPLICATE KEY UPDATE name=name;

-- Unidades de medida base
INSERT INTO measurement_units (name, symbol, type, is_base) VALUES
-- Peso
('Kilogramo', 'kg', 'peso', TRUE),
('Gramo', 'g', 'peso', FALSE),
('Miligramo', 'mg', 'peso', FALSE),
('Tonelada', 'ton', 'peso', FALSE),
-- Volumen
('Litro', 'lt', 'volumen', TRUE),
('Mililitro', 'ml', 'volumen', FALSE),
('Metro cúbico', 'm³', 'volumen', FALSE),
-- Longitud
('Metro', 'm', 'longitud', TRUE),
('Centímetro', 'cm', 'longitud', FALSE),
('Milímetro', 'mm', 'longitud', FALSE),
-- Unidad
('Pieza', 'pza', 'unidad', TRUE),
('Docena', 'doc', 'unidad', FALSE),
('Ciento', 'ciento', 'unidad', FALSE),
-- Tiempo
('Hora', 'hr', 'tiempo', TRUE),
('Minuto', 'min', 'tiempo', FALSE)
ON DUPLICATE KEY UPDATE name=name;

-- Equivalencias de unidades (Bidireccionales)
INSERT INTO unit_equivalences (from_unit_id, to_unit_id, conversion_factor) VALUES
-- Peso: kg como base
((SELECT id FROM measurement_units WHERE symbol = 'kg'), (SELECT id FROM measurement_units WHERE symbol = 'g'), 1000),
((SELECT id FROM measurement_units WHERE symbol = 'g'), (SELECT id FROM measurement_units WHERE symbol = 'kg'), 0.001),
((SELECT id FROM measurement_units WHERE symbol = 'kg'), (SELECT id FROM measurement_units WHERE symbol = 'mg'), 1000000),
((SELECT id FROM measurement_units WHERE symbol = 'mg'), (SELECT id FROM measurement_units WHERE symbol = 'kg'), 0.000001),
((SELECT id FROM measurement_units WHERE symbol = 'kg'), (SELECT id FROM measurement_units WHERE symbol = 'ton'), 0.001),
((SELECT id FROM measurement_units WHERE symbol = 'ton'), (SELECT id FROM measurement_units WHERE symbol = 'kg'), 1000),
((SELECT id FROM measurement_units WHERE symbol = 'g'), (SELECT id FROM measurement_units WHERE symbol = 'mg'), 1000),
((SELECT id FROM measurement_units WHERE symbol = 'mg'), (SELECT id FROM measurement_units WHERE symbol = 'g'), 0.001),
-- Volumen: lt como base
((SELECT id FROM measurement_units WHERE symbol = 'lt'), (SELECT id FROM measurement_units WHERE symbol = 'ml'), 1000),
((SELECT id FROM measurement_units WHERE symbol = 'ml'), (SELECT id FROM measurement_units WHERE symbol = 'lt'), 0.001),
-- Longitud: m como base
((SELECT id FROM measurement_units WHERE symbol = 'm'), (SELECT id FROM measurement_units WHERE symbol = 'cm'), 100),
((SELECT id FROM measurement_units WHERE symbol = 'cm'), (SELECT id FROM measurement_units WHERE symbol = 'm'), 0.01),
((SELECT id FROM measurement_units WHERE symbol = 'm'), (SELECT id FROM measurement_units WHERE symbol = 'mm'), 1000),
((SELECT id FROM measurement_units WHERE symbol = 'mm'), (SELECT id FROM measurement_units WHERE symbol = 'm'), 0.001),
((SELECT id FROM measurement_units WHERE symbol = 'cm'), (SELECT id FROM measurement_units WHERE symbol = 'mm'), 10),
((SELECT id FROM measurement_units WHERE symbol = 'mm'), (SELECT id FROM measurement_units WHERE symbol = 'cm'), 0.1)
ON DUPLICATE KEY UPDATE conversion_factor=VALUES(conversion_factor);

-- Categorías de costos fijos
INSERT INTO fixed_cost_categories (name, description) VALUES
('Alquiler', 'Costos de alquiler de local o espacio'),
('Salarios', 'Costos de personal y nómina'),
('Servicios Públicos', 'Electricidad, agua, gas, internet'),
('Seguros', 'Seguros de la empresa'),
('Mantenimiento', 'Mantenimiento de equipo e instalaciones'),
('Depreciación', 'Depreciación de activos'),
('Impuestos', 'Impuestos y contribuciones'),
('Marketing', 'Publicidad y promoción (fijos)'),
('Administración', 'Gastos administrativos'),
('Otros', 'Otros costos fijos')
ON DUPLICATE KEY UPDATE name=name;

-- =====================================================
-- ÍNDICES ADICIONALES PARA OPTIMIZACIÓN
-- =====================================================

CREATE INDEX idx_companies_user_status ON costexpeq_companies(user_id, status);
CREATE INDEX idx_projects_company_status ON costexpeq_projects(company_id, status);
CREATE INDEX idx_ingredients_user_name ON costexpeq_ingredients(user_id, name);
CREATE INDEX idx_products_project_status ON costexpeq_products(project_id, status);
CREATE INDEX idx_fixed_costs_project ON costexpeq_fixed_costs(project_id, source_module);


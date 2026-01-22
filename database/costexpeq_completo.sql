-- =====================================================
-- COSTEXPEQ - Script SQL Completo
-- Este script verifica y crea todo lo necesario
-- =====================================================

USE fcoalder_costexdb;

-- Verificar y crear tabla users si no existe
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    remember_token VARCHAR(255) NULL,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Desactivar verificaciones de claves foráneas temporalmente
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- TABLAS MAESTRAS GLOBALES
-- =====================================================

CREATE TABLE IF NOT EXISTS presentation_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS measurement_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    symbol VARCHAR(10) NOT NULL UNIQUE,
    type ENUM('peso', 'volumen', 'longitud', 'unidad', 'tiempo', 'otro') NOT NULL,
    is_base BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS unit_equivalences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_unit_id INT NOT NULL,
    to_unit_id INT NOT NULL,
    conversion_factor DECIMAL(15,6) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_unit_id) REFERENCES measurement_units(id) ON DELETE CASCADE,
    FOREIGN KEY (to_unit_id) REFERENCES measurement_units(id) ON DELETE CASCADE,
    UNIQUE KEY unique_conversion (from_unit_id, to_unit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fixed_cost_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLAS DEL MÓDULO COSTEXPEQ
-- =====================================================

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

CREATE TABLE IF NOT EXISTS costexpeq_projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    period_type ENUM('mensual', 'anual') NOT NULL DEFAULT 'mensual',
    period_value INT NOT NULL,
    start_date DATE NOT NULL,
    status ENUM('borrador', 'en_proceso', 'completado', 'archivado') DEFAULT 'borrador',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES costexpeq_companies(id) ON DELETE CASCADE,
    INDEX idx_company_id (company_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS costexpeq_ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    presentation_type_id INT NOT NULL,
    measure_unit_id INT NOT NULL,
    quantity_per_package DECIMAL(10,3) NOT NULL,
    price_per_package DECIMAL(15,2) NOT NULL,
    unit_price DECIMAL(15,6) GENERATED ALWAYS AS (price_per_package / quantity_per_package) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (presentation_type_id) REFERENCES presentation_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (measure_unit_id) REFERENCES measurement_units(id) ON DELETE RESTRICT,
    INDEX idx_user_id (user_id),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS costexpeq_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    sale_price DECIMAL(15,2) NOT NULL,
    expected_sales_mix_percentage DECIMAL(5,2) DEFAULT 0,
    variable_cost_unit DECIMAL(15,6) DEFAULT 0,
    variable_cost_total DECIMAL(15,2) DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS costexpeq_product_ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    ingredient_id INT NOT NULL,
    quantity DECIMAL(10,4) NOT NULL,
    unit_id INT NOT NULL,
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

CREATE TABLE IF NOT EXISTS costexpeq_fixed_costs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    amount DECIMAL(15,2) NOT NULL,
    periodicity ENUM('mensual', 'trimestral', 'anual') NOT NULL DEFAULT 'mensual',
    source_module VARCHAR(50) DEFAULT 'costexpeq',
    external_reference_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES fixed_cost_categories(id) ON DELETE RESTRICT,
    INDEX idx_project_id (project_id),
    INDEX idx_source_module (source_module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS costexpeq_monthly_projections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    year INT NOT NULL,
    month INT NOT NULL,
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

CREATE TABLE IF NOT EXISTS costexpeq_break_even_analysis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    product_id INT NULL,
    total_fixed_costs DECIMAL(15,2) NOT NULL,
    variable_cost_unit DECIMAL(15,6) NOT NULL,
    sale_price DECIMAL(15,2) NOT NULL,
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
    ) STORED,
    break_even_amount DECIMAL(15,2) GENERATED ALWAYS AS (
        CASE 
            WHEN (sale_price - variable_cost_unit) > 0 THEN (total_fixed_costs / (sale_price - variable_cost_unit) * sale_price)
            ELSE 0
        END
    ) STORED,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES costexpeq_products(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id),
    INDEX idx_product_id (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS costexpeq_project_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    version_number INT NOT NULL,
    snapshot_data JSON NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_project_version (project_id, version_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS costexpeq_change_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    table_name VARCHAR(100) NOT NULL,
    record_id INT NOT NULL,
    change_type ENUM('create', 'update', 'delete') NOT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    changed_by INT NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES costexpeq_projects(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_project_id (project_id),
    INDEX idx_changed_at (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reactivar verificaciones de claves foráneas
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- DATOS INICIALES
-- =====================================================

INSERT IGNORE INTO presentation_types (name, description) VALUES
('Caja', 'Empaque tipo caja'),
('Bolsa', 'Empaque tipo bolsa'),
('Contenedor', 'Contenedor grande'),
('Costal', 'Saco o costal'),
('Pieza', 'Producto individual'),
('Bote', 'Envase tipo bote'),
('Lata', 'Envase tipo lata'),
('Botella', 'Envase tipo botella'),
('Barra', 'Producto en barra'),
('Otro', 'Otro tipo de empaque');

INSERT IGNORE INTO measurement_units (name, symbol, type, is_base) VALUES
('Kilogramo', 'kg', 'peso', TRUE),
('Gramo', 'g', 'peso', FALSE),
('Miligramo', 'mg', 'peso', FALSE),
('Tonelada', 'ton', 'peso', FALSE),
('Litro', 'lt', 'volumen', TRUE),
('Mililitro', 'ml', 'volumen', FALSE),
('Metro cúbico', 'm³', 'volumen', FALSE),
('Metro', 'm', 'longitud', TRUE),
('Centímetro', 'cm', 'longitud', FALSE),
('Milímetro', 'mm', 'longitud', FALSE),
('Pieza', 'pza', 'unidad', TRUE),
('Docena', 'doc', 'unidad', FALSE),
('Ciento', 'ciento', 'unidad', FALSE),
('Hora', 'hr', 'tiempo', TRUE),
('Minuto', 'min', 'tiempo', FALSE);

-- Insertar equivalencias de unidades
INSERT IGNORE INTO unit_equivalences (from_unit_id, to_unit_id, conversion_factor) 
SELECT 
    (SELECT id FROM measurement_units WHERE symbol = 'kg'),
    (SELECT id FROM measurement_units WHERE symbol = 'g'),
    1000
WHERE NOT EXISTS (
    SELECT 1 FROM unit_equivalences 
    WHERE from_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'kg')
    AND to_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'g')
);

INSERT IGNORE INTO unit_equivalences (from_unit_id, to_unit_id, conversion_factor) 
SELECT 
    (SELECT id FROM measurement_units WHERE symbol = 'g'),
    (SELECT id FROM measurement_units WHERE symbol = 'kg'),
    0.001
WHERE NOT EXISTS (
    SELECT 1 FROM unit_equivalences 
    WHERE from_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'g')
    AND to_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'kg')
);

INSERT IGNORE INTO unit_equivalences (from_unit_id, to_unit_id, conversion_factor) 
SELECT 
    (SELECT id FROM measurement_units WHERE symbol = 'lt'),
    (SELECT id FROM measurement_units WHERE symbol = 'ml'),
    1000
WHERE NOT EXISTS (
    SELECT 1 FROM unit_equivalences 
    WHERE from_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'lt')
    AND to_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'ml')
);

INSERT IGNORE INTO unit_equivalences (from_unit_id, to_unit_id, conversion_factor) 
SELECT 
    (SELECT id FROM measurement_units WHERE symbol = 'ml'),
    (SELECT id FROM measurement_units WHERE symbol = 'lt'),
    0.001
WHERE NOT EXISTS (
    SELECT 1 FROM unit_equivalences 
    WHERE from_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'ml')
    AND to_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'lt')
);

INSERT IGNORE INTO unit_equivalences (from_unit_id, to_unit_id, conversion_factor) 
SELECT 
    (SELECT id FROM measurement_units WHERE symbol = 'm'),
    (SELECT id FROM measurement_units WHERE symbol = 'cm'),
    100
WHERE NOT EXISTS (
    SELECT 1 FROM unit_equivalences 
    WHERE from_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'm')
    AND to_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'cm')
);

INSERT IGNORE INTO unit_equivalences (from_unit_id, to_unit_id, conversion_factor) 
SELECT 
    (SELECT id FROM measurement_units WHERE symbol = 'cm'),
    (SELECT id FROM measurement_units WHERE symbol = 'm'),
    0.01
WHERE NOT EXISTS (
    SELECT 1 FROM unit_equivalences 
    WHERE from_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'cm')
    AND to_unit_id = (SELECT id FROM measurement_units WHERE symbol = 'm')
);

INSERT IGNORE INTO fixed_cost_categories (name, description) VALUES
('Alquiler', 'Costos de alquiler de local o espacio'),
('Salarios', 'Costos de personal y nómina'),
('Servicios Públicos', 'Electricidad, agua, gas, internet'),
('Seguros', 'Seguros de la empresa'),
('Mantenimiento', 'Mantenimiento de equipo e instalaciones'),
('Depreciación', 'Depreciación de activos'),
('Impuestos', 'Impuestos y contribuciones'),
('Marketing', 'Publicidad y promoción (fijos)'),
('Administración', 'Gastos administrativos'),
('Otro', 'Otros costos fijos');







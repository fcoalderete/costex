-- COSTEX Database Setup
-- Crear base de datos y tablas para la plataforma COSTEX

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS fcoalder_costexdb 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE fcoalder_costexdb;

-- Tabla de usuarios
CREATE TABLE users (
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
);

-- Tabla de proyectos
CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('active', 'completed', 'archived') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Tabla de categorías de costos
CREATE TABLE cost_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    type ENUM('fixed', 'variable') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de costos
CREATE TABLE costs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    amount DECIMAL(15,2) NOT NULL,
    unit VARCHAR(50),
    quantity DECIMAL(10,2) DEFAULT 1,
    total_amount DECIMAL(15,2) GENERATED ALWAYS AS (amount * quantity) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES cost_categories(id) ON DELETE RESTRICT
);

-- Tabla de productos/servicios
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    unit_price DECIMAL(15,2) NOT NULL,
    expected_units INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

-- Tabla de ingredientes/insumos (basado en la imagen proporcionada)
CREATE TABLE ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    presentation VARCHAR(255),
    unit_price DECIMAL(15,2) NOT NULL,
    unit VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de recetas de productos
CREATE TABLE product_recipes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    ingredient_id INT NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit VARCHAR(50) NOT NULL,
    cost_per_unit DECIMAL(15,2) GENERATED ALWAYS AS (
        (SELECT unit_price FROM ingredients WHERE id = ingredient_id) * quantity
    ) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
);

-- Tabla de análisis financiero
CREATE TABLE financial_analysis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    total_fixed_costs DECIMAL(15,2) NOT NULL,
    total_variable_costs DECIMAL(15,2) NOT NULL,
    total_costs DECIMAL(15,2) GENERATED ALWAYS AS (total_fixed_costs + total_variable_costs) STORED,
    break_even_units DECIMAL(10,2),
    break_even_amount DECIMAL(15,2),
    margin_percentage DECIMAL(5,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

-- Tabla de reportes
CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    report_type ENUM('cost_analysis', 'break_even', 'profit_loss', 'monthly_summary') NOT NULL,
    title VARCHAR(255) NOT NULL,
    data JSON,
    file_path VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insertar datos iniciales

-- Usuario demo
INSERT INTO users (email, password, name, role) VALUES 
('demo@costex.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Usuario Demo', 'user');

-- Categorías de costos
INSERT INTO cost_categories (name, description, type) VALUES 
('Alquiler', 'Costos de alquiler de local o espacio', 'fixed'),
('Salarios', 'Costos de personal y nómina', 'fixed'),
('Servicios Públicos', 'Electricidad, agua, gas, internet', 'fixed'),
('Seguros', 'Seguros de la empresa', 'fixed'),
('Materia Prima', 'Materiales e ingredientes para producción', 'variable'),
('Comisiones', 'Comisiones por ventas', 'variable'),
('Transporte', 'Costos de transporte y logística', 'variable'),
('Marketing', 'Publicidad y promoción', 'variable');

-- Ingredientes de ejemplo (basado en la imagen)
INSERT INTO ingredients (name, presentation, unit_price, unit) VALUES 
('Pan', 'Caja con 30 piezas', 150.00, 'pieza'),
('Lechuga', 'Caja con 20 Kg', 110.00, 'kg'),
('Tomate', 'Caja con 15 Kg', 38.00, 'kg'),
('Pepino', 'Caja con 15 Kg', 34.00, 'kg'),
('Cebolla', 'Caja con 8 Kg', 30.00, 'kg'),
('Aceitunas', 'Lata con 15 Kg', 60.00, 'kg'),
('Jamón', 'Caja con 25 Kg', 1200.00, 'kg'),
('Pavo', 'Caja con 22 Kg', 2800.00, 'kg'),
('Pimienta', 'Caja con 15 Kg', 140.00, 'kg'),
('Salami', 'Caja con 15 Kg', 1900.00, 'kg'),
('Chile jalapeño', 'Lata con 15 Kg', 88.00, 'kg'),
('Queso', 'Barra de 5 Kg', 440.00, 'kg'),
('Carne de res', 'Caja con 10 Kg', 550.00, 'kg'),
('Tocino', 'Bolsa con 3 Kg', 150.00, 'kg'),
('Pollo', 'Caja con 25 Kg', 2200.00, 'kg'),
('Pollo empanizado', 'Caja con 24 Kg', 2100.00, 'kg'),
('Salsa de tomate', 'Bolsa con 1 Kg', 60.00, 'kg'),
('Mayonesa', 'Bote con 1 Kg', 40.00, 'kg'),
('Mostaza', 'Bolsa con 1 Kg', 38.00, 'kg'),
('Servilletas', 'Bolsa con 1,000', 100.00, 'pieza');

-- Proyecto demo
INSERT INTO projects (user_id, name, description) VALUES 
(1, 'Proyecto Demo - Restaurante', 'Análisis de costos para un restaurante de comida rápida');

-- Productos demo
INSERT INTO products (project_id, name, description, unit_price, expected_units) VALUES 
(1, 'Producto A - Sandwich Básico', 'Sandwich con jamón y queso', 25.00, 1000),
(1, 'Producto B - Sandwich Premium', 'Sandwich con múltiples ingredientes', 35.00, 800),
(1, 'Producto C - Sandwich Especial', 'Sandwich con carne y ingredientes especiales', 45.00, 600);

-- Recetas de productos (basado en la imagen)
-- Producto A
INSERT INTO product_recipes (product_id, ingredient_id, quantity, unit) VALUES 
(1, 1, 1, 'pieza'),    -- Pan
(1, 2, 0.05, 'kg'),    -- Lechuga
(1, 3, 0.025, 'kg'),   -- Tomate
(1, 4, 0.02, 'kg'),    -- Pepino
(1, 5, 0.01, 'kg'),    -- Cebolla
(1, 6, 0.015, 'kg'),   -- Aceitunas
(1, 7, 0.06, 'kg'),    -- Jamón
(1, 8, 0.06, 'kg'),    -- Pavo
(1, 18, 0.005, 'kg'),  -- Mayonesa
(1, 19, 0.005, 'kg'),  -- Mostaza
(1, 20, 3, 'pieza');   -- Servilletas

-- Producto B
INSERT INTO product_recipes (product_id, ingredient_id, quantity, unit) VALUES 
(2, 1, 1, 'pieza'),    -- Pan
(2, 2, 0.05, 'kg'),    -- Lechuga
(2, 3, 0.025, 'kg'),   -- Tomate
(2, 4, 0.02, 'kg'),    -- Pepino
(2, 5, 0.01, 'kg'),    -- Cebolla
(2, 6, 0.005, 'kg'),   -- Aceitunas
(2, 9, 0.07, 'kg'),    -- Peperoni
(2, 10, 0.06, 'kg'),   -- Salami
(2, 7, 0.06, 'kg'),    -- Jamón
(2, 18, 0.005, 'kg'),  -- Mayonesa
(2, 19, 0.005, 'kg'),  -- Mostaza
(2, 20, 3, 'pieza');   -- Servilletas

-- Producto C
INSERT INTO product_recipes (product_id, ingredient_id, quantity, unit) VALUES 
(3, 1, 1, 'pieza'),    -- Pan
(3, 2, 0.05, 'kg'),    -- Lechuga
(3, 3, 0.025, 'kg'),   -- Tomate
(3, 4, 0.02, 'kg'),    -- Pepino
(3, 11, 0.005, 'kg'),  -- Chile jalapeño
(3, 12, 0.02, 'kg'),   -- Queso
(3, 13, 0.13, 'kg'),   -- Carne de res
(3, 18, 0.005, 'kg'),  -- Mayonesa
(3, 19, 0.005, 'kg'),  -- Mostaza
(3, 20, 3, 'pieza');   -- Servilletas

-- Análisis financiero demo
INSERT INTO financial_analysis (project_id, total_fixed_costs, total_variable_costs, break_even_units, break_even_amount, margin_percentage) VALUES 
(1, 15000.00, 25000.00, 500, 20000.00, 25.5);

-- Índices para optimizar consultas
CREATE INDEX idx_costs_project ON costs(project_id);
CREATE INDEX idx_costs_category ON costs(category_id);
CREATE INDEX idx_products_project ON products(project_id);
CREATE INDEX idx_recipes_product ON product_recipes(product_id);
CREATE INDEX idx_recipes_ingredient ON product_recipes(ingredient_id);
CREATE INDEX idx_analysis_project ON financial_analysis(project_id);
CREATE INDEX idx_reports_project ON reports(project_id);
CREATE INDEX idx_reports_user ON reports(user_id);


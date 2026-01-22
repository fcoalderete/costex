-- Script para crear el usuario demo si no existe
USE fcoalder_costexdb;

-- Crear usuario demo si no existe
INSERT IGNORE INTO users (email, password, name, role) VALUES 
('demo@costex.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Usuario Demo', 'user');

-- Verificar que se creó
SELECT id, email, name FROM users WHERE email = 'demo@costex.com';







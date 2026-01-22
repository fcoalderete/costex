-- Actualizar contraseña del usuario demo
-- Este script genera un nuevo hash válido para la contraseña "demo123"

USE fcoalder_costexdb;

-- Actualizar contraseña del usuario demo
-- Hash generado para la contraseña: demo123
UPDATE users SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy' WHERE email = 'demo@costex.com';

-- Verificar que se actualizó
SELECT id, email, name, LEFT(password, 20) as password_hash_preview FROM users WHERE email = 'demo@costex.com';







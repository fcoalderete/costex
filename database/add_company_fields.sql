-- Agregar campos adicionales a la tabla costexpeq_companies
USE fcoalder_costexdb;

-- Agregar campos solo si no existen
ALTER TABLE costexpeq_companies
ADD COLUMN rfc VARCHAR(20) NULL COMMENT 'RFC de la empresa',
ADD COLUMN giro VARCHAR(255) NULL COMMENT 'Giro o actividad económica',
ADD COLUMN address TEXT NULL COMMENT 'Domicilio completo',
ADD COLUMN city VARCHAR(100) NULL COMMENT 'Ciudad',
ADD COLUMN state VARCHAR(100) NULL COMMENT 'Estado',
ADD COLUMN postal_code VARCHAR(10) NULL COMMENT 'Código Postal',
ADD COLUMN country VARCHAR(100) DEFAULT 'México' COMMENT 'País',
ADD COLUMN phone VARCHAR(20) NULL COMMENT 'Teléfono de contacto',
ADD COLUMN website VARCHAR(255) NULL COMMENT 'Sitio web',
ADD COLUMN contact_email VARCHAR(255) NULL COMMENT 'Correo electrónico de contacto',
ADD COLUMN contact_person VARCHAR(255) NULL COMMENT 'Persona de contacto',
ADD COLUMN tax_regime VARCHAR(100) NULL COMMENT 'Régimen fiscal';

-- Agregar índices
ALTER TABLE costexpeq_companies
ADD INDEX idx_rfc (rfc),
ADD INDEX idx_city (city),
ADD INDEX idx_state (state),
ADD INDEX idx_postal_code (postal_code);


-- Agregar nuevos tipos de empaque a la tabla presentation_types
USE fcoalder_costexdb;

INSERT INTO presentation_types (name, description) VALUES
('Cartera', 'Empaque tipo cartera'),
('Reja', 'Empaque tipo reja'),
('Arpilla', 'Empaque tipo arpilla'),
('Tira', 'Empaque tipo tira')
ON DUPLICATE KEY UPDATE name=name;





-- Agregar campo current_step a la tabla costexpeq_projects
-- Este campo guarda el último paso completado del wizard

ALTER TABLE costexpeq_projects 
ADD COLUMN current_step TINYINT DEFAULT 1 
COMMENT 'Último paso completado del wizard (1=Empresa, 2=Insumos, 3=Productos, 4=Costos Fijos)'
AFTER status;







# Historial de cambios

## 2026-01-22 13:35
- Objetivo: corregir el salto de línea en el KPI "PEQ Dinero" y asegurar cálculo de "Costo Variable" en el primer ingreso al paso 5.
- Archivos: `modules/costexpeq/create_project.php`.
- Resumen: se ajustó el estilo del KPI y se agregó un cálculo de costo variable basado en ingredientes cuando el valor guardado es 0.
- Rollback: restaurar el respaldo en `backups/2026-01-22_1335/modules/costexpeq/create_project.php` y recargar la página.

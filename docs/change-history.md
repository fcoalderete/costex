# Historial de cambios

## 2026-01-22 13:35
- Objetivo: corregir el salto de línea en el KPI "PEQ Dinero" y asegurar cálculo de "Costo Variable" en el primer ingreso al paso 5.
- Archivos: `modules/costexpeq/create_project.php`.
- Resumen: se ajustó el estilo del KPI y se agregó un cálculo de costo variable basado en ingredientes cuando el valor guardado es 0.
- Rollback: restaurar el respaldo en `backups/2026-01-22_1335/modules/costexpeq/create_project.php` y recargar la página.

## 2026-01-22 16:05
- Objetivo: evitar error 500 en exportación con PHP 7 reemplazando `match` por `switch`.
- Archivos: `modules/costexpeq/export_project.php`.
- Resumen: se cambió el selector de periodicidad a `switch` para compatibilidad.
- Rollback: restaurar el respaldo en `backups/2026-01-22_1605/modules/costexpeq/export_project.php` y recargar la página.

## 2026-01-22 16:40
- Objetivo: agregar reportes resumen/detallado con PDF real y gráficos.
- Archivos: `modules/costexpeq/create_project.php`, `modules/costexpeq/export_project.php`, `modules/costexpeq/export_project_pdf.php`, `modules/costexpeq/vendor/fpdf/fpdf.php`.
- Resumen: se añadieron dos botones de reporte, detalles de insumos en el reporte detallado, gráficas en HTML y generación de PDF con FPDF y gráficos como imágenes.
- Rollback: restaurar los respaldos y eliminar `modules/costexpeq/export_project_pdf.php` si se requiere regresar al estado previo.

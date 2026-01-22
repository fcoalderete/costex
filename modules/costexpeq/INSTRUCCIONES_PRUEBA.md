# Instrucciones para Probar COSTEXPEQ

## Requisitos Previos

1. XAMPP instalado y funcionando
2. Apache y MySQL iniciados
3. Base de datos `fcoalder_costexdb` creada (debe existir del setup inicial)

## Paso 1: Ejecutar el Script SQL

### Opción A: Desde phpMyAdmin (Recomendado)

1. Abre tu navegador y ve a: `http://localhost/phpmyadmin`
2. Selecciona la base de datos `fcoalder_costexdb` en el menú lateral izquierdo
3. Haz clic en la pestaña "SQL" en la parte superior
4. Abre el archivo `database/costexpeq_tables.sql` con un editor de texto
5. Copia TODO el contenido del archivo
6. Pégalo en el área de texto de phpMyAdmin
7. Haz clic en "Continuar" o presiona F5
8. Deberías ver mensajes de éxito para cada tabla creada

### Opción B: Desde línea de comandos MySQL

```bash
# Abre la terminal/CMD en la carpeta del proyecto
cd C:\xampp\htdocs\costex

# Ejecuta MySQL
C:\xampp\mysql\bin\mysql.exe -u root -p

# En MySQL, ejecuta:
USE fcoalder_costexdb;
SOURCE database/costexpeq_tables.sql;
```

## Paso 2: Verificar la Instalación

Después de ejecutar el SQL, verifica que se crearon las tablas:

1. En phpMyAdmin, selecciona `fcoalder_costexdb`
2. Deberías ver las siguientes tablas nuevas:
   - `costexpeq_companies`
   - `costexpeq_projects`
   - `costexpeq_ingredients`
   - `costexpeq_products`
   - `costexpeq_product_ingredients`
   - `costexpeq_fixed_costs`
   - `costexpeq_monthly_projections`
   - `costexpeq_annual_projections`
   - `costexpeq_break_even_analysis`
   - `costexpeq_project_versions`
   - `costexpeq_change_history`
   - `presentation_types`
   - `measurement_units`
   - `unit_equivalences`
   - `fixed_cost_categories`

## Paso 3: Acceder al Módulo

1. Abre tu navegador y ve a: `http://localhost/costex`
2. Inicia sesión con las credenciales demo:
   - Email: `demo@costex.com`
   - Contraseña: `demo123`
3. En el dashboard principal, haz clic en **"COSTEXPEQ"** o ve directamente a:
   `http://localhost/costex/modules/costexpeq/index.php`

## Paso 4: Probar el Flujo Completo

### 4.1 Crear una Empresa

1. En el dashboard de COSTEXPEQ, haz clic en **"Nueva Empresa"**
2. Completa el formulario:
   - Nombre: `Restaurante El Buen Sabor`
   - Descripción: `Restaurante de comida rápida`
3. Haz clic en **"Crear Empresa"**
4. Serás redirigido automáticamente al wizard de proyecto

### 4.2 Crear un Proyecto (Paso 1)

En el wizard que se abre automáticamente:

1. **Empresa**: Debe estar seleccionada (la que acabas de crear)
2. **Nombre del Proyecto**: `Análisis de Costos - Enero 2024`
3. **Descripción**: `Análisis de punto de equilibrio para productos de sandwich`
4. **Tipo de Periodo**: `Mensual`
5. **Cantidad de Periodos**: `12`
6. **Fecha de Inicio**: Selecciona la fecha actual
7. Haz clic en **"Continuar"**

### 4.3 Registrar Insumos (Paso 2)

En este paso puedes:
- Ver los insumos existentes (si hay)
- Agregar nuevos insumos haciendo clic en **"Agregar Insumo"**

**Ejemplo de insumos a crear:**

**Insumo 1: Pan**
- Nombre: `Pan`
- Tipo de Empaque: `Caja`
- Unidad de Medida: `Pieza`
- Cantidad por Empaque: `30`
- Precio por Empaque: `150.00`
- Precio Unitario calculado: `$5.00`

**Insumo 2: Jamón**
- Nombre: `Jamón`
- Tipo de Empaque: `Caja`
- Unidad de Medida: `Kilogramo`
- Cantidad por Empaque: `25`
- Precio por Empaque: `1200.00`
- Precio Unitario calculado: `$48.00`

**Insumo 3: Queso**
- Nombre: `Queso`
- Tipo de Empaque: `Barra`
- Unidad de Medida: `Kilogramo`
- Cantidad por Empaque: `5`
- Precio por Empaque: `440.00`
- Precio Unitario calculado: `$88.00`

**Insumo 4: Lechuga**
- Nombre: `Lechuga`
- Tipo de Empaque: `Caja`
- Unidad de Medida: `Kilogramo`
- Cantidad por Empaque: `20`
- Precio por Empaque: `110.00`
- Precio Unitario calculado: `$5.50`

**Nota**: Si abres "Agregar Insumo" en nueva ventana, después de guardar, refresca la página del wizard para ver los nuevos insumos.

Después de agregar insumos, haz clic en **"Continuar"**.

### 4.4 Registrar Productos (Paso 3)

1. Haz clic en **"Agregar Primer Producto"**

**Producto 1: Sandwich Clásico**
- Nombre: `Sandwich Clásico`
- Precio de Venta: `25.00`
- Descripción: `Sandwich con jamón y queso`
- Porcentaje de Participación: `40`

**Agregar Insumos al Producto:**
- Haz clic en **"Agregar Insumo"** dentro del producto
- Selecciona `Pan` → Cantidad: `1` → Unidad: `Pieza`
- Agrega otro insumo: `Jamón` → Cantidad: `0.06` → Unidad: `Kilogramo`
- Agrega otro insumo: `Queso` → Cantidad: `0.02` → Unidad: `Kilogramo`
- Agrega otro insumo: `Lechuga` → Cantidad: `0.05` → Unidad: `Kilogramo`

Observa cómo se calcula automáticamente el **Costo Variable Total**.

2. Agrega un segundo producto:

**Producto 2: Sandwich Premium**
- Nombre: `Sandwich Premium`
- Precio de Venta: `35.00`
- Descripción: `Sandwich con ingredientes premium`
- Porcentaje de Participación: `60`

**Insumos:**
- Pan: `1` pieza
- Jamón: `0.08` kg
- Queso: `0.03` kg
- Lechuga: `0.05` kg

3. Haz clic en **"Continuar"** para guardar los productos y avanzar.

### 4.5 Registrar Costos Fijos (Paso 4)

Agrega costos fijos del proyecto:

**Costo Fijo 1:**
- Categoría: `Alquiler`
- Periodicidad: `Mensual`
- Nombre: `Alquiler del local`
- Descripción: `Alquiler mensual del local comercial`
- Monto: `5000.00`

**Costo Fijo 2:**
- Categoría: `Salarios`
- Periodicidad: `Mensual`
- Nombre: `Salarios del personal`
- Descripción: `Nómina mensual`
- Monto: `8000.00`

**Costo Fijo 3:**
- Categoría: `Servicios Públicos`
- Periodicidad: `Mensual`
- Nombre: `Luz, agua e internet`
- Descripción: `Servicios básicos`
- Monto: `1500.00`

Haz clic en **"Finalizar Proyecto"**.

### 4.6 Ver Resultados

Después de finalizar, serás redirigido al dashboard donde puedes:
- Ver el proyecto creado
- Ver las estadísticas actualizadas
- Acceder al detalle del proyecto (cuando se implemente)

## Paso 5: Verificar Cálculos

Para verificar que el PEQ se calculó correctamente:

1. Ve a phpMyAdmin
2. Selecciona la base de datos `fcoalder_costexdb`
3. Ejecuta esta consulta SQL:

```sql
SELECT 
    bea.*,
    cp.name as product_name
FROM costexpeq_break_even_analysis bea
LEFT JOIN costexpeq_products cp ON bea.product_id = cp.id
ORDER BY bea.calculated_at DESC;
```

Deberías ver:
- Un registro por cada producto con su PEQ individual
- Un registro con `product_id = NULL` que es el PEQ del proyecto completo

## Solución de Problemas

### Error: "No autorizado" al acceder a APIs
- Verifica que la sesión esté activa
- Asegúrate de estar logueado

### Error: "Tabla no existe"
- Verifica que ejecutaste el script SQL correctamente
- Revisa que estás usando la base de datos correcta (`fcoalder_costexdb`)

### Error: "Cannot add or update a child row"
- Verifica que los datos de referencia existan (ej: categorías, unidades)
- El script SQL incluye datos iniciales, asegúrate de que se ejecutaron

### Los insumos no aparecen en el paso 2
- Refresca la página después de agregar insumos
- Verifica que los insumos se guardaron en la base de datos

### El cálculo de PEQ no funciona
- Verifica que agregaste al menos un producto
- Verifica que agregaste al menos un costo fijo
- Verifica que el precio de venta > costo variable unitario

## Próximos Pasos

Una vez probado el flujo básico, puedes:
1. Probar con más productos e insumos
2. Probar diferentes unidades de medida y conversiones
3. Probar diferentes periodicidades de costos fijos
4. Crear múltiples proyectos para la misma empresa







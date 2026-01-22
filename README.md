# COSTEX - Cost Explorer Platform

## Descripción del Proyecto

COSTEX es una plataforma web integral diseñada para el análisis financiero de proyectos, con un enfoque práctico en la identificación, cálculo y representación gráfica de costos fijos, costos variables y el punto de equilibrio.

## Características Principales

- **Análisis de Costos**: Identificación y cálculo automático de costos fijos y variables
- **Punto de Equilibrio**: Determinación automática del punto de equilibrio en unidades y valor monetario
- **Visualizaciones Dinámicas**: Gráficos interactivos para análisis financiero
- **Gestión de Proyectos**: Múltiples proyectos con análisis independientes
- **Reportes Inteligentes**: Generación automática de reportes financieros
- **Interfaz Moderna**: Diseño elegante con efectos especiales y animaciones

## Tecnologías Utilizadas

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 8+
- **Base de Datos**: MySQL 8+
- **Librerías**: AOS (Animate On Scroll), Font Awesome, Google Fonts
- **Servidor**: XAMPP (Apache + MySQL + PHP)

## Estructura del Proyecto

```
costex/
├── assets/
│   ├── css/
│   │   └── style.css          # Estilos personalizados
│   ├── js/
│   │   └── main.js           # JavaScript principal
│   └── images/               # Imágenes y recursos
├── auth/
│   ├── login_process.php     # Procesamiento de login
│   └── logout.php           # Cerrar sesión
├── config/
│   └── database.php         # Configuración de BD
├── database/
│   └── setup.sql           # Script de creación de BD
├── includes/
│   ├── header.php          # Encabezado reutilizable
│   └── footer.php          # Pie de página reutilizable
├── modules/
│   ├── dashboard.php       # Panel principal
│   ├── costos/            # Módulo de costos
│   ├── reportes/          # Módulo de reportes
│   └── configuracion/     # Módulo de configuración
├── index.php              # Página principal
├── login.php             # Página de login
└── README.md            # Este archivo
```

## Instalación y Configuración

### Requisitos Previos

- XAMPP instalado y funcionando
- PHP 8.0 o superior
- MySQL 8.0 o superior
- Navegador web moderno

### Pasos de Instalación

1. **Clonar/Descargar el proyecto**
   ```bash
   # Colocar los archivos en la carpeta htdocs de XAMPP
   C:\xampp\htdocs\costex\
   ```

2. **Configurar la Base de Datos**
   - Abrir phpMyAdmin (http://localhost/phpmyadmin)
   - Ejecutar el script `database/setup.sql`
   - Verificar que se creó la base de datos `fcoalder_costexdb`

3. **Configurar la Conexión**
   - Editar `config/database.php` si es necesario
   - Verificar credenciales de MySQL

4. **Iniciar el Servidor**
   - Iniciar Apache y MySQL en XAMPP
   - Acceder a http://localhost/costex

### Credenciales de Demo

- **Email**: demo@costex.com
- **Contraseña**: demo123

## Funcionalidades Implementadas

### ✅ Fase 1 - Sistema Base
- [x] Página de presentación elegante
- [x] Sistema de autenticación
- [x] Dashboard principal
- [x] Estructura de base de datos
- [x] Diseño responsive y moderno

### 🔄 Fase 2 - Módulo de Costos (Próxima)
- [ ] Captura de costos fijos y variables
- [ ] Gestión de ingredientes/insumos
- [ ] Cálculo automático de costos por producto
- [ ] Análisis de punto de equilibrio

### 🔄 Fase 3 - Reportes y Análisis (Futura)
- [ ] Generación de reportes
- [ ] Gráficos dinámicos
- [ ] Exportación de datos
- [ ] Análisis comparativo

## Características del Diseño

### Paleta de Colores
- **Primario**: Púrpura moderno (#8B5CF6)
- **Secundario**: Cian (#06B6D4)
- **Acento**: Ámbar (#F59E0B)
- **Éxito**: Verde (#10B981)

### Efectos Especiales
- Animaciones AOS (Animate On Scroll)
- Efectos de hover y transiciones
- Elementos flotantes animados
- Gradientes y sombras modernas
- Diseño responsive completo

## Base de Datos

### Tablas Principales
- `users`: Usuarios del sistema
- `projects`: Proyectos de análisis
- `costs`: Costos registrados
- `products`: Productos/servicios
- `ingredients`: Ingredientes/insumos
- `product_recipes`: Recetas de productos
- `financial_analysis`: Análisis financiero
- `reports`: Reportes generados

## Contribución

Este proyecto está en desarrollo activo. Para contribuir:

1. Fork del repositorio
2. Crear rama de feature
3. Realizar cambios
4. Crear Pull Request

## Licencia

Este proyecto es de uso educativo y comercial.

## Contacto

Para soporte o consultas:
- Email: info@costex.com
- Teléfono: +1 (555) 123-4567

---

**COSTEX** - Cost Explorer Platform  
*Análisis financiero inteligente para todos*


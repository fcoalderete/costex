<?php
/**
 * COSTEXPEQ - Página de Presentación
 * Módulo de Proyección de Costos y Punto de Equilibrio
 */

$page_title = "COSTEXPEQ - Proyección de Costos y Punto de Equilibrio";
include '../../includes/header.php';
?>

<!-- Hero Section -->
<div class="costexpeq-hero-section" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding-top: 120px; padding-bottom: 50px; position: relative; overflow: visible; margin-top: 70px;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7 mb-4 mb-lg-0">
                <div style="color: white;">
                    <div class="badge bg-warning text-dark mb-3 px-3 py-2">
                        <i class="fas fa-star me-2"></i>Tecnoadministración Revolucionaria
                    </div>
                    <h1 class="display-4 fw-bold mb-3" style="color: white !important;">
                        COSTEXPEQ
                    </h1>
                    <h3 class="fw-normal mb-3" style="color: rgba(255,255,255,0.9) !important;">
                        Proyección de Costos y Punto de Equilibrio
                    </h3>
                    <p class="mb-3" style="color: rgba(255,255,255,0.95) !important; font-size: 1.05rem;">
                        La herramienta más innovadora para el análisis financiero empresarial. Revoluciona la forma en que organizaciones, 
                        empresas y administradores toman decisiones estratégicas con inteligencia artificial aplicada a las finanzas.
                    </p>
                    <div class="mt-3">
                        <a href="login.php" class="btn btn-light btn-lg me-3 mb-2">
                            <i class="fas fa-rocket me-2"></i>
                            Iniciar Sesión
                        </a>
                        <a href="#caracteristicas" class="btn btn-outline-light btn-lg mb-2">
                            <i class="fas fa-info-circle me-2"></i>
                            Conocer Más
                        </a>
                    </div>
                    
                    <!-- Stats rápidas -->
                    <div class="row mt-4 g-2 text-center">
                        <div class="col-4">
                            <div class="bg-white bg-opacity-25 rounded-3 p-3 border border-white border-opacity-50">
                                <h4 class="mb-0 fw-bold text-white">99.9%</h4>
                                <small class="text-white" style="opacity: 0.9; font-weight: 500;">Precisión</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-white bg-opacity-25 rounded-3 p-3 border border-white border-opacity-50">
                                <h4 class="mb-0 fw-bold text-white">3 Min</h4>
                                <small class="text-white" style="opacity: 0.9; font-weight: 500;">Setup</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-white bg-opacity-25 rounded-3 p-3 border border-white border-opacity-50">
                                <h4 class="mb-0 fw-bold text-white">∞</h4>
                                <small class="text-white" style="opacity: 0.9; font-weight: 500;">Proyectos</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="text-center">
                    <div class="bg-white rounded-4 shadow-lg p-4">
                        <!-- Mini gráfico decorativo con Chart.js -->
                        <canvas id="heroChart" width="300" height="200"></canvas>
                        <h5 class="mt-3 text-dark fw-bold">Análisis en Tiempo Real</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Por qué es Revolucionario -->
<section id="innovacion" class="py-4" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); scroll-margin-top: 80px;">
    <div class="container">
        <div class="row align-items-center text-white">
            <div class="col-lg-8">
                <h2 class="h3 fw-bold mb-3">🚀 Tecnoadministración: El Futuro es Ahora</h2>
                <p class="mb-2">
                    COSTEXPEQ no es solo una calculadora, es una <strong>revolución en la gestión financiera moderna</strong>. 
                    Combina algoritmos avanzados, análisis predictivo y automatización inteligente para transformar 
                    cómo las organizaciones, empresas y profesionales de la administración toman decisiones estratégicas.
                </p>
                <div class="row mt-3">
                    <div class="col-md-6">
                        <p class="mb-1"><i class="fas fa-check-circle me-2"></i><strong>Innovación Total:</strong> Cálculos que antes tomaban horas, ahora en segundos</p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><i class="fas fa-check-circle me-2"></i><strong>Precisión Extrema:</strong> Análisis multi-producto con ponderación automática</p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><i class="fas fa-check-circle me-2"></i><strong>Gestión Moderna:</strong> Tecnología aplicada a la administración del siglo XXI</p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-0"><i class="fas fa-check-circle me-2"></i><strong>Escalable:</strong> Desde emprendimientos hasta grandes corporaciones</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 text-center">
                <div class="bg-white rounded-4 p-4 shadow-lg">
                    <div class="mb-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto position-relative" style="width: 120px; height: 120px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important; box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);">
                            <span style="font-size: 4rem; line-height: 1;">🧠</span>
                            <i class="fas fa-brain position-absolute" style="font-size: 3.5rem !important; color: #ffffff !important; opacity: 0.9;"></i>
                        </div>
                    </div>
                    <h5 class="mb-2 fw-bold text-dark">
                        <i class="fas fa-lightbulb text-warning me-2"></i>Inteligencia Aplicada
                    </h5>
                    <p class="text-muted small mb-0">IA y algoritmos avanzados para decisiones precisas y estratégicas</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ¿Qué es el Punto de Equilibrio? -->
<section id="peq-info" class="py-4 bg-light" style="scroll-margin-top: 80px;">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="text-center mb-3">
                    <h2 class="h3 fw-bold mb-2">¿Qué es el Punto de Equilibrio (PEQ)?</h2>
                    <p class="text-muted mb-0">
                        El punto de equilibrio es el nivel de ventas en el cual los ingresos totales igualan a los costos totales, 
                        es decir, no hay ganancias ni pérdidas.
                    </p>
                </div>
                
                <!-- Definición en 2 columnas -->
                <div class="row g-3 mb-3">
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                                <h5 class="fw-bold mb-2"><i class="fas fa-book-open text-primary me-2"></i>Definición</h5>
                                <p class="small mb-2">
                                    El punto de equilibrio (break-even point) representa el momento en que una empresa cubre exactamente 
                                    todos sus costos con los ingresos por ventas.
                                </p>
                                <p class="small mb-2"><strong>En este punto crítico:</strong></p>
                                <ul class="small mb-0">
                                    <li><strong>Ingresos Totales = Costos Totales</strong></li>
                                    <li>Utilidad operativa = $0</li>
                                    <li>No hay pérdidas ni ganancias</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                                <h5 class="fw-bold mb-2"><i class="fas fa-lightbulb text-warning me-2"></i>Importancia Estratégica</h5>
                                <p class="small mb-2">
                                    Conocer el PEQ permite:
                                </p>
                                <ul class="small mb-0">
                                    <li>Determinar el volumen mínimo de ventas necesario</li>
                                    <li>Planificar estrategias de precios y costos</li>
                                    <li>Evaluar la viabilidad de nuevos proyectos</li>
                                    <li>Tomar decisiones informadas basadas en datos reales</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 3 beneficios clave -->
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100 text-center p-3">
                            <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width: 60px; height: 60px;">
                                <i class="fas fa-calculator text-primary fs-4"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Cálculo Automático</h6>
                            <p class="text-muted small mb-0">
                                Algoritmos avanzados calculan el PEQ en milisegundos
                            </p>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100 text-center p-3">
                            <div class="bg-success bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width: 60px; height: 60px;">
                                <i class="fas fa-chart-line text-success fs-4"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Análisis Multi-Producto</h6>
                            <p class="text-muted small mb-0">
                                PEQ individual y consolidado con promedio ponderado
                            </p>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100 text-center p-3">
                            <div class="bg-info bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width: 60px; height: 60px;">
                                <i class="fas fa-brain text-info fs-4"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Inteligencia de Negocio</h6>
                            <p class="text-muted small mb-0">
                                Proyecciones y escenarios para decisiones estratégicas
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Componentes en 2 columnas -->
<section class="py-4 bg-white" style="scroll-margin-top: 80px;">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 mb-3">
                <h2 class="h4 fw-bold mb-3"><i class="fas fa-puzzle-piece text-primary me-2"></i>Componentes del Análisis</h2>
                
                <div class="card border-danger mb-3">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-danger bg-opacity-10 rounded-circle p-2 me-2" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-anchor text-danger"></i>
                            </div>
                            <h5 class="fw-bold mb-0">Costos Fijos</h5>
                        </div>
                        <p class="small mb-2">Costos que permanecen constantes independientemente del nivel de producción.</p>
                        <div class="row">
                            <div class="col-6">
                                <ul class="small mb-0" style="font-size: 0.85rem;">
                                    <li>Alquiler</li>
                                    <li>Salarios administrativos</li>
                                    <li>Seguros</li>
                                </ul>
                            </div>
                            <div class="col-6">
                                <ul class="small mb-0" style="font-size: 0.85rem;">
                                    <li>Depreciación</li>
                                    <li>Servicios básicos</li>
                                    <li>Licencias</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card border-success mb-3">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-success bg-opacity-10 rounded-circle p-2 me-2" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-chart-line text-success"></i>
                            </div>
                            <h5 class="fw-bold mb-0">Costos Variables</h5>
                        </div>
                        <p class="small mb-2">Costos que varían en proporción directa al nivel de producción o ventas.</p>
                        <div class="row">
                            <div class="col-6">
                                <ul class="small mb-0" style="font-size: 0.85rem;">
                                    <li>Materia prima</li>
                                    <li>Mano de obra directa</li>
                                    <li>Empaques</li>
                                </ul>
                            </div>
                            <div class="col-6">
                                <ul class="small mb-0" style="font-size: 0.85rem;">
                                    <li>Comisiones</li>
                                    <li>Transporte</li>
                                    <li>Energía producción</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 bg-primary bg-opacity-10">
                    <div class="card-body p-3">
                        <h6 class="fw-bold mb-2"><i class="fas fa-calculator text-primary me-2"></i>Margen de Contribución</h6>
                        <p class="small mb-2">Diferencia entre precio de venta y costo variable unitario.</p>
                        <div class="bg-white rounded p-2">
                            <code class="text-dark small">MC = Precio Venta - Costo Variable Unit.</code>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <h2 class="h4 fw-bold mb-3"><i class="fas fa-calculator text-success me-2"></i>Fórmulas y Ejemplo</h2>
                
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-3">
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <div class="bg-light rounded-3 p-3">
                                    <h6 class="fw-bold mb-2">PEQ en Unidades</h6>
                                    <div class="bg-white rounded p-2 text-center">
                                        <code class="small">CF / MC</code>
                                    </div>
                                    <p class="text-muted small mb-0 mt-1">Unidades a vender</p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="bg-light rounded-3 p-3">
                                    <h6 class="fw-bold mb-2">PEQ en $</h6>
                                    <div class="bg-white rounded p-2 text-center">
                                        <code class="small">PEQ × Precio</code>
                                    </div>
                                    <p class="text-muted small mb-0 mt-1">Ventas necesarias</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Ejemplo compacto -->
                        <div class="bg-success bg-opacity-10 rounded-3 p-3">
                            <h6 class="fw-bold mb-2"><i class="fas fa-lightbulb text-success me-2"></i>Ejemplo Rápido</h6>
                            <div class="row small">
                                <div class="col-6">
                                    <p class="mb-1"><strong>Datos:</strong></p>
                                    <ul class="mb-0" style="font-size: 0.85rem;">
                                        <li>CF: $14,500</li>
                                        <li>Precio: $30</li>
                                        <li>CVU: $18</li>
                                    </ul>
                                </div>
                                <div class="col-6">
                                    <p class="mb-1"><strong>Resultado:</strong></p>
                                    <p class="mb-0" style="font-size: 0.85rem;">MC = $30 - $18 = $12<br>
                                    PEQ = $14,500 / $12<br>
                                    <strong class="text-success">= 1,209 unidades</strong></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Mini gráfico de ejemplo -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-3">
                        <h6 class="fw-bold mb-2">Visualización del PEQ</h6>
                        <canvas id="peqChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Características en 2 columnas con gráficos -->
<section id="caracteristicas" class="py-4 bg-light" style="scroll-margin-top: 80px;">
    <div class="container">
        <div class="text-center mb-3">
            <h2 class="h3 fw-bold mb-2">Características Revolucionarias</h2>
            <p class="text-muted small">Tecnología de punta para la gestión financiera moderna</p>
        </div>
        
        <div class="row g-3">
            <!-- Columna izquierda - 6 características en grid 2x3 -->
            <div class="col-lg-6">
                <div class="row g-2">
        <div class="col-12">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="fas fa-building text-primary"></i>
                                    </div>
                <div>
                                        <h6 class="fw-bold mb-1 small">Gestión Multi-Empresa</h6>
                                        <p class="text-muted mb-0" style="font-size: 0.8rem;">Administra múltiples organizaciones desde un solo panel</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-success bg-opacity-10 rounded-circle p-2 me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="fas fa-boxes text-success"></i>
                </div>
                <div>
                                        <h6 class="fw-bold mb-1 small">Sistema de Insumos Inteligente</h6>
                                        <p class="text-muted mb-0" style="font-size: 0.8rem;">Conversión automática de unidades y cálculo por empaque</p>
                                    </div>
                </div>
            </div>
        </div>
    </div>

                    <div class="col-12">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                                    <div class="bg-warning bg-opacity-10 rounded-circle p-2 me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="fas fa-shopping-cart text-warning"></i>
                        </div>
                        <div>
                                        <h6 class="fw-bold mb-1 small">Recetas de Productos</h6>
                                        <p class="text-muted mb-0" style="font-size: 0.8rem;">Define productos con múltiples insumos y cálculo automático</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

                    <div class="col-12">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                                    <div class="bg-info bg-opacity-10 rounded-circle p-2 me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="fas fa-project-diagram text-info"></i>
                        </div>
                        <div>
                                        <h6 class="fw-bold mb-1 small">Proyectos Dinámicos</h6>
                                        <p class="text-muted mb-0" style="font-size: 0.8rem;">Wizard de 4 pasos para crear proyectos completos en minutos</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

                    <div class="col-12">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                                    <div class="bg-danger bg-opacity-10 rounded-circle p-2 me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="fas fa-dollar-sign text-danger"></i>
                        </div>
                        <div>
                                        <h6 class="fw-bold mb-1 small">Costos Fijos Inteligentes</h6>
                                        <p class="text-muted mb-0" style="font-size: 0.8rem;">Periodicidad flexible con conversión automática</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

                    <div class="col-12">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                                    <div class="rounded-circle p-2 me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: rgba(139, 92, 246, 0.1);">
                                        <i class="fas fa-balance-scale" style="color: #8B5CF6;"></i>
                        </div>
                        <div>
                                        <h6 class="fw-bold mb-1 small">PEQ Automático</h6>
                                        <p class="text-muted mb-0" style="font-size: 0.8rem;">Cálculo instantáneo al finalizar el proyecto</p>
                                    </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

            <!-- Columna derecha con gráfico y características adicionales -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-3">
                        <h6 class="fw-bold mb-2"><i class="fas fa-chart-area text-primary me-2"></i>Análisis Visual en Tiempo Real</h6>
                        <canvas id="featuresChart" width="400" height="250"></canvas>
                </div>
                        </div>
                
                <div class="row g-2">
                    <div class="col-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3 text-center">
                                <div class="bg-secondary bg-opacity-10 rounded-circle p-2 d-inline-flex mb-2" style="width: 50px; height: 50px;">
                                    <i class="fas fa-chart-bar text-secondary fs-5"></i>
                        </div>
                                <h6 class="fw-bold mb-1 small">Proyecciones</h6>
                                <p class="text-muted mb-0" style="font-size: 0.75rem;">Mensuales y anuales con escenarios</p>
                </div>
            </div>
        </div>

                    <div class="col-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3 text-center">
                                <div class="bg-success bg-opacity-10 rounded-circle p-2 d-inline-flex mb-2" style="width: 50px; height: 50px;">
                                    <i class="fas fa-history text-success fs-5"></i>
                </div>
                                <h6 class="fw-bold mb-1 small">Historial Completo</h6>
                                <p class="text-muted mb-0" style="font-size: 0.75rem;">Versionamiento y control de cambios</p>
                                    </div>
                                    </div>
                                </div>
                    
                    <div class="col-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3 text-center">
                                <div class="bg-primary bg-opacity-10 rounded-circle p-2 d-inline-flex mb-2" style="width: 50px; height: 50px;">
                                    <i class="fas fa-cloud text-primary fs-5"></i>
                        </div>
                                <h6 class="fw-bold mb-1 small">Almacenamiento Seguro</h6>
                                <p class="text-muted mb-0" style="font-size: 0.75rem;">Datos protegidos y respaldados</p>
                        </div>
                </div>
            </div>

                    <div class="col-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-3 text-center">
                                <div class="bg-warning bg-opacity-10 rounded-circle p-2 d-inline-flex mb-2" style="width: 50px; height: 50px;">
                                    <i class="fas fa-mobile-alt text-warning fs-5"></i>
                                </div>
                                <h6 class="fw-bold mb-1 small">Responsive</h6>
                                <p class="text-muted mb-0" style="font-size: 0.75rem;">Acceso desde cualquier dispositivo</p>
                </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</section>

<!-- Aplicaciones del PEQ en 2 columnas -->
<section class="py-4 bg-white" style="scroll-margin-top: 80px;">
    <div class="container">
        <h2 class="h4 fw-bold text-center mb-3">¿Para qué sirve el Punto de Equilibrio?</h2>
        
        <div class="row g-3">
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-3">
                        <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                            <i class="fas fa-bullseye text-primary fs-4"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Planificación Estratégica</h6>
                        <p class="text-muted small mb-0">Establece metas de ventas realistas y objetivos basados en datos</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-3">
                        <div class="bg-success bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                            <i class="fas fa-dollar-sign text-success fs-4"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Fijación de Precios</h6>
                        <p class="text-muted small mb-0">Determina precios óptimos que cubran costos y generen utilidades</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-3">
                        <div class="bg-warning bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                            <i class="fas fa-cut text-warning fs-4"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Control de Costos</h6>
                        <p class="text-muted small mb-0">Identifica oportunidades de reducción y optimización de gastos</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-3">
                        <div class="bg-info bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                            <i class="fas fa-chart-area text-info fs-4"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Análisis de Viabilidad</h6>
                        <p class="text-muted small mb-0">Evalúa proyectos antes de invertir recursos significativos</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-3">
                        <div class="bg-danger bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                            <i class="fas fa-exclamation-triangle text-danger fs-4"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Gestión de Riesgos</h6>
                        <p class="text-muted small mb-0">Conoce el margen de seguridad ante escenarios adversos</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-3">
                        <div class="bg-secondary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                            <i class="fas fa-handshake text-secondary fs-4"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Negociación Efectiva</h6>
                        <p class="text-muted small mb-0">Fundamenta decisiones con información financiera sólida</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Flujo de Trabajo -->
<section id="como-funciona" class="py-4 bg-white" style="scroll-margin-top: 80px;">
    <div class="container">
        <div class="text-center mb-3">
            <h2 class="h4 fw-bold mb-2">¿Cómo Funciona?</h2>
            <p class="text-muted small">Proceso simple en 4 pasos</p>
        </div>
        
        <div class="row g-3">
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100 text-center p-3">
                    <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width: 50px; height: 50px; font-size: 1.25rem; font-weight: bold;">1</div>
                    <h6 class="fw-bold mb-1">Crear Empresa</h6>
                    <p class="text-muted small mb-0">Registra tu organización</p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100 text-center p-3">
                    <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width: 50px; height: 50px; font-size: 1.25rem; font-weight: bold;">2</div>
                    <h6 class="fw-bold mb-1">Registrar Insumos</h6>
                    <p class="text-muted small mb-0">Agrega materiales y precios</p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100 text-center p-3">
                    <div class="bg-warning text-white rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width: 50px; height: 50px; font-size: 1.25rem; font-weight: bold;">3</div>
                    <h6 class="fw-bold mb-1">Crear Productos</h6>
                    <p class="text-muted small mb-0">Define recetas y precios</p>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100 text-center p-3">
                    <div class="bg-info text-white rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width: 50px; height: 50px; font-size: 1.25rem; font-weight: bold;">4</div>
                    <h6 class="fw-bold mb-1">Obtén Resultados</h6>
                    <p class="text-muted small mb-0">PEQ calculado automáticamente</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-4 bg-primary text-white">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 mx-auto text-center">
                <h2 class="h4 fw-bold mb-2">
                    ¿Listo para revolucionar tu gestión financiera?
                </h2>
                <p class="mb-3 small opacity-90">
                    Únete a la nueva era de la tecnoadministración. Calcula el punto de equilibrio de tus proyectos en minutos.
                </p>
                <a href="login.php" class="btn btn-light btn-lg">
                    <i class="fas fa-rocket me-2"></i>
                    Comenzar Ahora
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
// Actualizar enlaces del navbar para que funcionen en esta página
document.addEventListener('DOMContentLoaded', function() {
    // Actualizar enlaces del navbar
    const navLinks = document.querySelectorAll('.navbar .nav-link');
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        const linkText = link.textContent.trim();
        const linkHTML = link.innerHTML;
        
        // Actualizar enlace de "Iniciar Sesión" para que apunte al login de COSTEXPEQ
        if (linkText.includes('Iniciar Sesión') || linkHTML.includes('Iniciar Sesión') || linkHTML.includes('Iniciar Se') || (href && href.includes('login.php'))) {
            link.setAttribute('href', 'login.php');
            // Asegurar que el enlace funcione incluso si se modifica después
            link.addEventListener('click', function(e) {
                const currentHref = this.getAttribute('href');
                if (!currentHref || !currentHref.includes('login.php')) {
                    e.preventDefault();
                    window.location.href = 'login.php';
                }
            }, true);
        } else if (href && href.includes('#features')) {
            link.setAttribute('href', '#caracteristicas');
        } else if (href && href.includes('#about')) {
            link.setAttribute('href', '#innovacion');
        } else if (href && href.endsWith('index.php')) {
            link.setAttribute('href', '#');
            link.addEventListener('click', (e) => {
                e.preventDefault();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }
    });
});


// Gráfico del Hero - Break Even Point
const heroCtx = document.getElementById('heroChart');
if (heroCtx) {
    new Chart(heroCtx, {
        type: 'line',
        data: {
            labels: ['0', '500', '1000', '1500', '2000', '2500'],
            datasets: [{
                label: 'Ingresos',
                data: [0, 15000, 30000, 45000, 60000, 75000],
                borderColor: '#10B981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Costos Totales',
                data: [14500, 23500, 32500, 41500, 50500, 59500],
                borderColor: '#EF4444',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: { boxWidth: 12, font: { size: 10 } }
                },
                title: {
                    display: true,
                    text: 'Punto de Equilibrio',
                    font: { size: 12, weight: 'bold' }
                }
            },
            scales: {
                x: { 
                    title: { display: true, text: 'Unidades', font: { size: 10 } },
                    ticks: { font: { size: 9 } }
                },
                y: { 
                    title: { display: true, text: 'Monto ($)', font: { size: 10 } },
                    ticks: { font: { size: 9 } }
                }
            }
        }
    });
}

// Gráfico PEQ - Ejemplo visual
const peqCtx = document.getElementById('peqChart');
if (peqCtx) {
    new Chart(peqCtx, {
        type: 'bar',
        data: {
            labels: ['Costos Fijos', 'Costos Variables', 'Ingresos PEQ'],
            datasets: [{
                label: 'Monto ($)',
                data: [14500, 21762, 36262],
                backgroundColor: [
                    'rgba(239, 68, 68, 0.8)',
                    'rgba(251, 191, 36, 0.8)',
                    'rgba(16, 185, 129, 0.8)'
                ],
                borderColor: [
                    '#EF4444',
                    '#FBBF24',
                    '#10B981'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                title: {
                    display: true,
                    text: 'Estructura de Costos en el PEQ',
                    font: { size: 11, weight: 'bold' }
                }
            },
            scales: {
                y: { 
                    beginAtZero: true,
                    ticks: { font: { size: 9 } }
                },
                x: {
                    ticks: { font: { size: 9 } }
                }
            }
        }
    });
}

// Gráfico de Características - Radar
const featuresCtx = document.getElementById('featuresChart');
if (featuresCtx) {
    new Chart(featuresCtx, {
        type: 'radar',
        data: {
            labels: ['Automatización', 'Precisión', 'Velocidad', 'Escalabilidad', 'Facilidad de Uso', 'Análisis Avanzado'],
            datasets: [{
                label: 'COSTEXPEQ',
                data: [95, 98, 99, 90, 92, 96],
                backgroundColor: 'rgba(139, 92, 246, 0.2)',
                borderColor: '#8B5CF6',
                borderWidth: 2,
                pointBackgroundColor: '#8B5CF6',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: '#8B5CF6'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                title: {
                    display: true,
                    text: 'Capacidades de la Plataforma',
                    font: { size: 12, weight: 'bold' }
                }
            },
            scales: {
                r: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        stepSize: 20,
                        font: { size: 9 }
                    },
                    pointLabels: {
                        font: { size: 10 }
                    }
                }
            }
        }
    });
}
</script>

<style>
/* Asegurar que el navbar tenga texto visible */
#mainNav {
    background: rgba(255, 255, 255, 0.98) !important;
    backdrop-filter: blur(10px);
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    z-index: 1030 !important;
}

#mainNav .navbar-brand,
#mainNav .nav-link {
    color: #4B5563 !important;
}

#mainNav .nav-link:hover {
    color: #8B5CF6 !important;
}

/* Asegurar que el contenido no pase por debajo del navbar */
.costexpeq-hero-section {
    position: relative;
    z-index: 1;
}

/* Ocultar contenido que pase por debajo del navbar */
section {
    position: relative;
    z-index: 2;
}

.costexpeq-hero-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><defs><radialGradient id="a" cx="50%" cy="50%" r="50%"><stop offset="0%" stop-color="%23ffffff" stop-opacity="0.1"/><stop offset="100%" stop-color="%23ffffff" stop-opacity="0"/></radialGradient></defs><circle cx="200" cy="200" r="100" fill="url(%23a)"/><circle cx="800" cy="300" r="150" fill="url(%23a)"/><circle cx="400" cy="700" r="120" fill="url(%23a)"/></svg>');
    opacity: 0.1;
    z-index: 0;
}

.costexpeq-hero-section .container {
    position: relative;
    z-index: 1;
}

.feature-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.formula-box {
    border: 2px solid #E5E7EB;
}

/* Ajustes de compactación */
section {
    position: relative;
}

.card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
    transform: translateY(-2px);
}
</style>

<?php include '../../includes/footer.php'; ?>

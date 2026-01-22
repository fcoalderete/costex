<?php
$page_title = "Inicio";
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center min-vh-100">
            <div class="col-lg-6">
                <div class="hero-content">
                    <h1 data-aos="fade-up" data-aos-delay="200">
                        COSTEX
                        <span class="d-block text-white-50 fs-4 fw-normal">Cost Explorer Platform</span>
                    </h1>
                    <p data-aos="fade-up" data-aos-delay="400" class="lead">
                        La plataforma integral para el análisis financiero de proyectos. 
                        Identifica, calcula y visualiza costos de manera inteligente.
                    </p>
                    <div class="hero-buttons" data-aos="fade-up" data-aos-delay="600">
                        <a href="login.php" class="btn btn-primary btn-lg me-3 mb-3">
                            <i class="fas fa-rocket me-2"></i>
                            Comenzar Ahora
                        </a>
                        <a href="#features" class="btn btn-outline-light btn-lg mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            Conocer Más
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image" data-aos="fade-left" data-aos-delay="800">
                    <div class="position-relative">
                        <!-- Dashboard Preview -->
                        <div class="dashboard-preview bg-white rounded-4 shadow-lg p-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-primary rounded-circle p-2 me-3">
                                    <i class="fas fa-chart-line text-white"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold">Análisis de Costos</h6>
                                    <small class="text-muted">Dashboard en tiempo real</small>
                                </div>
                            </div>
                            
                            <!-- Mini Charts -->
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="bg-light rounded-3 p-3 text-center">
                                        <i class="fas fa-chart-pie text-primary fs-4 mb-2"></i>
                                        <h6 class="mb-0">$12,450</h6>
                                        <small class="text-muted">Costos Fijos</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-light rounded-3 p-3 text-center">
                                        <i class="fas fa-chart-bar text-success fs-4 mb-2"></i>
                                        <h6 class="mb-0">$8,230</h6>
                                        <small class="text-muted">Costos Variables</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Progress Bar -->
                            <div class="mt-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Punto de Equilibrio</small>
                                    <small class="text-muted">78%</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-gradient-primary" style="width: 78%"></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Floating Elements -->
                        <div class="position-absolute top-0 end-0 translate-middle">
                            <div class="bg-success rounded-circle p-3 shadow">
                                <i class="fas fa-check text-white"></i>
                            </div>
                        </div>
                        <div class="position-absolute bottom-0 start-0 translate-middle">
                            <div class="bg-warning rounded-circle p-3 shadow">
                                <i class="fas fa-lightbulb text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="features">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center mb-5">
                <h2 data-aos="fade-up" class="display-4 fw-bold mb-4">
                    Características Principales
                </h2>
                <p data-aos="fade-up" data-aos-delay="200" class="lead text-muted">
                    Herramientas poderosas para el análisis financiero y la toma de decisiones estratégicas
                </p>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-card h-100">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <h4 class="fw-bold mb-3">Cálculo Automático</h4>
                    <p class="text-muted mb-0">
                        Calcula automáticamente costos totales, estructura de costos y punto de equilibrio 
                        tanto en unidades como en valor monetario.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-card h-100">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h4 class="fw-bold mb-3">Visualización Inteligente</h4>
                    <p class="text-muted mb-0">
                        Visualiza mediante gráficos dinámicos la relación entre ingresos, costos y utilidades 
                        para facilitar la toma de decisiones.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-card h-100">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-database"></i>
                    </div>
                    <h4 class="fw-bold mb-3">Gestión de Datos</h4>
                    <p class="text-muted mb-0">
                        Registra de manera sencilla los datos relacionados con costos de operación 
                        y mantén un historial completo de tus proyectos.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="400">
                <div class="feature-card h-100">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-users"></i>
                    </div>
                    <h4 class="fw-bold mb-3">Para Todos</h4>
                    <p class="text-muted mb-0">
                        Diseñado para estudiantes, emprendedores, empresas y profesionales 
                        de las finanzas.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="500">
                <div class="feature-card h-100">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h4 class="fw-bold mb-3">Seguro y Confiable</h4>
                    <p class="text-muted mb-0">
                        Plataforma segura con respaldo de datos y acceso controlado 
                        para proteger tu información financiera.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="600">
                <div class="feature-card h-100">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h4 class="fw-bold mb-3">Educación Financiera</h4>
                    <p class="text-muted mb-0">
                        Promueve la educación financiera y la gestión empresarial 
                        con recursos confiables y fáciles de usar.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="about">
    <div class="container">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="about-content position-relative">
                    <div class="row align-items-center">
                        <div class="col-lg-6" data-aos="fade-right">
                            <h2 class="display-5 fw-bold mb-4">
                                Acerca de COSTEX
                            </h2>
                            <p class="lead mb-4">
                                COSTEX es una herramienta integral diseñada para el análisis financiero de proyectos, 
                                con un enfoque práctico en la identificación, cálculo y representación gráfica de costos.
                            </p>
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle me-3 fs-4"></i>
                                        <span>Fácil de usar</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle me-3 fs-4"></i>
                                        <span>Análisis preciso</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle me-3 fs-4"></i>
                                        <span>Gráficos dinámicos</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle me-3 fs-4"></i>
                                        <span>Adaptable</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6" data-aos="fade-left">
                            <div class="text-center">
                                <div class="mb-4">
                                    <i class="fas fa-chart-pie display-1 opacity-75"></i>
                                </div>
                                <h4 class="fw-bold mb-3">Objetivo Principal</h4>
                                <p class="mb-0">
                                    Brindar un espacio intuitivo y accesible donde estudiantes, emprendedores, 
                                    empresas y profesionales puedan realizar análisis financieros completos 
                                    y tomar decisiones estratégicas informadas.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center">
                <h2 data-aos="fade-up" class="display-6 fw-bold mb-4">
                    ¿Listo para comenzar tu análisis financiero?
                </h2>
                <p data-aos="fade-up" data-aos-delay="200" class="lead text-muted mb-4">
                    Únete a COSTEX y descubre el poder del análisis financiero inteligente
                </p>
                <div data-aos="fade-up" data-aos-delay="400">
                    <a href="login.php" class="btn btn-primary btn-lg me-3">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Iniciar Sesión
                    </a>
                    <a href="#features" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-info-circle me-2"></i>
                        Más Información
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>


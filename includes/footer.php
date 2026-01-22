    <!-- Footer -->
    <footer class="footer bg-dark text-light py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 mb-4">
                    <div class="footer-brand">
                        <i class="fas fa-chart-line me-2"></i>
                        <span class="brand-text">COSTEX</span>
                    </div>
                    <p class="mt-3">
                        La plataforma integral para el análisis financiero de proyectos. 
                        Identifica, calcula y visualiza costos de manera inteligente.
                    </p>
                    <div class="social-links">
                        <a href="#" class="me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="text-uppercase fw-bold mb-3">Plataforma</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo $base_path; ?>modules/costexpeq/" class="text-decoration-none">COSTEXPEQ</a></li>
                        <li><a href="<?php echo $base_path; ?>modules/costexpeq/#features" class="text-decoration-none">Características</a></li>
                        <li><a href="<?php echo $base_path; ?>modules/costexpeq/login.php" class="text-decoration-none">Iniciar Sesión</a></li>
                        <li><a href="<?php echo isset($_SESSION['user_id']) ? $base_path . 'modules/costexpeq/dashboard.php' : $base_path . 'modules/costexpeq/login.php'; ?>" class="text-decoration-none">Dashboard</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="text-uppercase fw-bold mb-3">Recursos</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo $base_path; ?>modules/costexpeq/#peq-info" class="text-decoration-none">¿Qué es el PEQ?</a></li>
                        <li><a href="<?php echo $base_path; ?>modules/costexpeq/INSTRUCCIONES_PRUEBA.md" class="text-decoration-none">Guía de Uso</a></li>
                        <li><a href="mailto:jaldrete@uach.mx" class="text-decoration-none">Soporte</a></li>
                        <li><a href="<?php echo $base_path; ?>modules/costexpeq/#features" class="text-decoration-none">FAQ</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-5 mb-4">
                    <h6 class="text-uppercase fw-bold mb-3">Autores e Idea</h6>
                    <div class="authors-info">
                        <p class="mb-2">
                            <strong>Dr. José Francisco Aldrete Enríquez</strong><br>
                            <small><i class="fas fa-envelope me-1"></i> jaldrete@uach.mx</small>
                        </p>
                        <p class="mb-2">
                            <strong>Dr. Carlos Cristian De la Rosa Flores</strong><br>
                            <small><i class="fas fa-envelope me-1"></i> cdelarosa@uach.mx</small>
                        </p>
                        <p class="mb-2">
                            <small><i class="fas fa-graduation-cap me-1"></i> Miembros del Sistema Nacional de Investigadoras e Investigadores (SNII)</small>
                        </p>
                        <p class="mb-0">
                            <small><i class="fas fa-university me-1"></i> Facultad de Contaduría y Administración de la Universidad Autónoma de Chihuahua</small>
                        </p>
                    </div>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-muted mb-0">
                        &copy; <?php echo date('Y'); ?> COSTEX. Todos los derechos reservados.
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="<?php echo $base_path; ?>index.php" class="text-muted text-decoration-none me-3">Inicio</a>
                    <a href="mailto:jaldrete@uach.mx" class="text-muted text-decoration-none">Contacto</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="backToTop" class="btn btn-primary position-fixed" style="bottom: 20px; right: 20px; z-index: 1000; display: none;">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <?php if (!isset($disable_main_js) || !$disable_main_js): ?>
    <script src="<?php echo $base_path; ?>assets/js/main.js"></script>
    <?php endif; ?>
</body>
</html>

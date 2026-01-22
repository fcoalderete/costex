/**
 * COSTEX - Main JavaScript File
 * Efectos modernos y elegantes para la plataforma
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Inicializar AOS (Animate On Scroll)
    AOS.init({
        duration: 1000,
        easing: 'ease-in-out',
        once: true,
        offset: 100
    });
    
    // Navbar scroll effect
    const navbar = document.getElementById('mainNav');
    const backToTopBtn = document.getElementById('backToTop');
    
    window.addEventListener('scroll', function() {
        if (window.scrollY > 100) {
            navbar.classList.add('scrolled');
            backToTopBtn.style.display = 'block';
        } else {
            navbar.classList.remove('scrolled');
            backToTopBtn.style.display = 'none';
        }
    });
    
    // Back to top button
    backToTopBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
    
    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Floating elements animation
    createFloatingElements();
    
    // Parallax effect for hero section
    window.addEventListener('scroll', function() {
        const scrolled = window.pageYOffset;
        const hero = document.querySelector('.hero');
        if (hero) {
            hero.style.transform = `translateY(${scrolled * 0.5}px)`;
        }
    });
    
    // Typing animation for hero text
    typeWriter();
    
    // Interactive feature cards
    initFeatureCards();
    
    // Loading states for buttons - Disabled to prevent interference with login form
    // initButtonLoading();
    
    // Form validation and interactions - Disabled to prevent interference with login form
    // initFormInteractions();
    
    // Initialize tooltips and popovers
    initTooltips();
    initPopovers();
    initIntersectionObserver();
});

/**
 * Create floating elements for visual appeal
 */
function createFloatingElements() {
    const hero = document.querySelector('.hero');
    if (!hero) return;
    
    const elements = [
        { icon: 'fas fa-chart-line', size: '2rem', color: 'rgba(255, 255, 255, 0.1)' },
        { icon: 'fas fa-calculator', size: '1.5rem', color: 'rgba(255, 255, 255, 0.08)' },
        { icon: 'fas fa-chart-pie', size: '1.8rem', color: 'rgba(255, 255, 255, 0.12)' },
        { icon: 'fas fa-coins', size: '1.3rem', color: 'rgba(255, 255, 255, 0.09)' },
        { icon: 'fas fa-trending-up', size: '1.6rem', color: 'rgba(255, 255, 255, 0.11)' }
    ];
    
    elements.forEach((element, index) => {
        const floatingEl = document.createElement('div');
        floatingEl.className = 'floating-element';
        floatingEl.style.cssText = `
            position: absolute;
            top: ${Math.random() * 70 + 15}%;
            left: ${Math.random() * 70 + 15}%;
            font-size: ${element.size};
            color: ${element.color};
            pointer-events: none;
            z-index: 1;
            animation: float ${6 + Math.random() * 4}s ease-in-out infinite;
            animation-delay: ${index * 0.5}s;
            max-width: 50px;
            max-height: 50px;
            overflow: hidden;
        `;
        floatingEl.innerHTML = `<i class="${element.icon}"></i>`;
        hero.appendChild(floatingEl);
    });
}

/**
 * Typing animation for hero text
 */
function typeWriter() {
    const heroTitle = document.querySelector('.hero h1');
    if (!heroTitle) return;
    
    const text = heroTitle.textContent;
    heroTitle.textContent = '';
    heroTitle.style.borderRight = '3px solid white';
    
    let i = 0;
    const typeInterval = setInterval(() => {
        if (i < text.length) {
            heroTitle.textContent += text.charAt(i);
            i++;
        } else {
            clearInterval(typeInterval);
            setTimeout(() => {
                heroTitle.style.borderRight = 'none';
            }, 1000);
        }
    }, 100);
}

/**
 * Initialize interactive feature cards
 */
function initFeatureCards() {
    const featureCards = document.querySelectorAll('.feature-card');
    
    featureCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-15px) scale(1.02)';
            this.style.boxShadow = '0 25px 50px -12px rgba(0, 0, 0, 0.25)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
            this.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)';
        });
    });
}

/**
 * Initialize button loading states
 */
function initButtonLoading() {
    const buttons = document.querySelectorAll('.btn');
    
    buttons.forEach(button => {
        // Skip submit buttons that are part of forms with custom handling
        const form = button.closest('form');
        if (form && (form.id === 'loginForm' || form.getAttribute('data-custom-submit'))) {
            return;
        }
        
        button.addEventListener('click', function(e) {
            if (this.type === 'submit' || this.classList.contains('btn-primary')) {
                const originalText = this.innerHTML;
                this.innerHTML = '<span class="loading"></span> Cargando...';
                this.disabled = true;
                
                // Simulate loading (remove this in production)
                setTimeout(() => {
                    this.innerHTML = originalText;
                    this.disabled = false;
                }, 2000);
            }
        });
    });
}

/**
 * Initialize form interactions
 */
function initFormInteractions() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        // Skip forms that already have their own submit handler (like login)
        if (form.id === 'loginForm' || form.getAttribute('data-custom-submit')) {
            return;
        }
        
        const inputs = form.querySelectorAll('input, textarea, select');
        
        inputs.forEach(input => {
            // Floating label effect
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.classList.remove('focused');
                }
            });
            
            // Real-time validation
            input.addEventListener('input', function() {
                validateField(this);
            });
        });
        
        // Form submission
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            let isValid = true;
            inputs.forEach(input => {
                if (!validateField(input)) {
                    isValid = false;
                }
            });
            
            if (isValid) {
                showNotification('Formulario enviado correctamente', 'success');
                // Here you would normally submit the form
                // form.submit();
            } else {
                showNotification('Por favor, corrige los errores en el formulario', 'error');
            }
        });
    });
}

/**
 * Validate individual form field
 */
function validateField(field) {
    const value = field.value.trim();
    const type = field.type;
    const required = field.hasAttribute('required');
    
    let isValid = true;
    let message = '';
    
    // Required field validation
    if (required && !value) {
        isValid = false;
        message = 'Este campo es obligatorio';
    }
    
    // Email validation
    if (type === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            isValid = false;
            message = 'Ingresa un email válido';
        }
    }
    
    // Password validation
    if (type === 'password' && value) {
        if (value.length < 6) {
            isValid = false;
            message = 'La contraseña debe tener al menos 6 caracteres';
        }
    }
    
    // Show/hide validation message
    showFieldValidation(field, isValid, message);
    
    return isValid;
}

/**
 * Show field validation message
 */
function showFieldValidation(field, isValid, message) {
    // Remove existing validation message
    const existingMessage = field.parentElement.querySelector('.validation-message');
    if (existingMessage) {
        existingMessage.remove();
    }
    
    // Add validation classes
    field.classList.remove('is-valid', 'is-invalid');
    field.classList.add(isValid ? 'is-valid' : 'is-invalid');
    
    // Show message if invalid
    if (!isValid && message) {
        const messageEl = document.createElement('div');
        messageEl.className = 'validation-message text-danger small mt-1';
        messageEl.textContent = message;
        field.parentElement.appendChild(messageEl);
    }
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

/**
 * Initialize tooltips
 */
function initTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Initialize popovers
 */
function initPopovers() {
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

/**
 * Utility function to debounce events
 */
function debounce(func, wait, immediate) {
    let timeout;
    return function executedFunction() {
        const context = this;
        const args = arguments;
        const later = function() {
            timeout = null;
            if (!immediate) func.apply(context, args);
        };
        const callNow = immediate && !timeout;
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
        if (callNow) func.apply(context, args);
    };
}

/**
 * Initialize intersection observer for animations
 */
function initIntersectionObserver() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
            }
        });
    }, observerOptions);
    
    // Observe elements with animation classes
    document.querySelectorAll('.animate-on-scroll').forEach(el => {
        observer.observe(el);
    });
}

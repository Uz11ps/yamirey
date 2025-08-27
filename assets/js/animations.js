document.addEventListener('DOMContentLoaded', function() {
    // Анимация элементов при прокрутке
    const animateElements = document.querySelectorAll('.fade-in, .slide-in-left, .slide-in-right');
    
    // Функция проверки видимости элемента в области просмотра
    const isInViewport = function(element) {
        const rect = element.getBoundingClientRect();
        return (
            rect.top <= (window.innerHeight || document.documentElement.clientHeight) * 0.9 &&
            rect.bottom >= 0
        );
    };
    
    // Функция анимации элементов в области просмотра
    const animateOnScroll = function() {
        animateElements.forEach(element => {
            if (isInViewport(element) && !element.classList.contains('animated')) {
                element.classList.add('animated');
                
                // Добавляем небольшую задержку для эффекта каскадной анимации
                if (element.classList.contains('delay-cascade')) {
                    const delay = Array.from(element.parentNode.children).indexOf(element) * 0.1;
                    element.style.animationDelay = delay + 's';
                }
            }
        });
    };
    
    // Запускаем анимацию при прокрутке
    window.addEventListener('scroll', animateOnScroll);
    
    // Запустить анимацию при загрузке страницы
    animateOnScroll();
    
    // Анимация счетчиков
    const counterElements = document.querySelectorAll('.counter');
    
    counterElements.forEach(counter => {
        const target = parseInt(counter.getAttribute('data-target'));
        const duration = 2000; // Длительность анимации в мс
        const step = target / (duration / 10); // Шаг анимации
        
        let current = 0;
        const updateCounter = () => {
            current += step;
            if (current < target) {
                counter.textContent = Math.floor(current);
                setTimeout(updateCounter, 10);
            } else {
                counter.textContent = target;
            }
        };
        
        // Запускаем счетчик, когда элемент появляется в области просмотра
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    updateCounter();
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        observer.observe(counter);
    });
    
    // Анимация прогресс-баров
    const progressBars = document.querySelectorAll('.progress-bar');
    
    progressBars.forEach(progressBar => {
        const value = progressBar.getAttribute('aria-valuenow');
        
        // Запускаем анимацию прогресс-бара, когда элемент появляется в области просмотра
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        progressBar.style.width = value + '%';
                    }, 200);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        observer.observe(progressBar);
    });
    
    // Анимация иконок с эффектом пульсации
    const pulseIcons = document.querySelectorAll('.pulse-icon');
    
    pulseIcons.forEach(icon => {
        // Добавляем случайную задержку для асинхронного пульсирования
        const randomDelay = Math.random() * 2;
        icon.style.animationDelay = randomDelay + 's';
    });
    
    // Параллакс эффект для фонового изображения
    const parallaxBg = document.querySelector('.parallax-bg');
    
    if (parallaxBg) {
        window.addEventListener('scroll', () => {
            const scrollPosition = window.pageYOffset;
            parallaxBg.style.transform = `translateY(${scrollPosition * 0.5}px)`;
        });
    }
    
    // Анимация для карточек игр при наведении
    const gameCards = document.querySelectorAll('.game-card');
    
    gameCards.forEach(card => {
        card.addEventListener('mouseenter', () => {
            card.classList.add('card-hover');
        });
        
        card.addEventListener('mouseleave', () => {
            card.classList.remove('card-hover');
        });
    });
}); 
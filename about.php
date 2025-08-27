<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>О сервисе | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .about-section {
            padding: 60px 0;
        }
        
        .about-section:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .about-image {
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            transition: var(--transition);
        }
        
        .about-image:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .about-image img {
            width: 100%;
            height: auto;
        }
        
        .feature-box {
            text-align: center;
            padding: 30px 20px;
            border-radius: var(--border-radius);
            background-color: white;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            height: 100%;
        }
        
        .feature-box:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: var(--primary-color);
            width: 80px;
            height: 80px;
            line-height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(78, 84, 200, 0.1), rgba(143, 148, 251, 0.1));
            margin: 0 auto 20px;
            transition: var(--transition);
        }
        
        .feature-box:hover .feature-icon {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            transform: rotateY(360deg);
            transition: transform 0.8s, background 0.3s, color 0.3s;
        }
        
        .team-card {
            text-align: center;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            background-color: white;
        }
        
        .team-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .team-img {
            position: relative;
            overflow: hidden;
        }
        
        .team-img img {
            width: 100%;
            height: auto;
            transition: 0.5s;
        }
        
        .team-card:hover .team-img img {
            transform: scale(1.1);
        }
        
        .team-social {
            position: absolute;
            bottom: -60px;
            left: 0;
            width: 100%;
            padding: 10px 0;
            background: rgba(78, 84, 200, 0.8);
            transition: 0.5s;
        }
        
        .team-card:hover .team-social {
            bottom: 0;
        }
        
        .team-social a {
            display: inline-block;
            width: 36px;
            height: 36px;
            background: white;
            border-radius: 50%;
            margin: 0 5px;
            color: var(--primary-color);
            line-height: 36px;
            font-size: 16px;
            transition: 0.3s;
        }
        
        .team-social a:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .team-info {
            padding: 20px;
        }
        
        .team-info h4 {
            margin-bottom: 5px;
            font-weight: 700;
        }
        
        .team-info p {
            color: #6c757d;
            margin-bottom: 10px;
        }
        
        .counter-box {
            text-align: center;
            padding: 30px 20px;
            border-radius: var(--border-radius);
            background: white;
            box-shadow: var(--box-shadow);
        }
        
        .counter-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .counter-value {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .counter-label {
            color: #6c757d;
            font-size: 1.1rem;
        }
        
        .testimonial-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            position: relative;
        }
        
        .testimonial-content {
            position: relative;
            margin-bottom: 20px;
        }
        
        .testimonial-content:before {
            content: "\f10d";
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            position: absolute;
            top: -10px;
            left: -10px;
            font-size: 2rem;
            color: rgba(78, 84, 200, 0.1);
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
        }
        
        .testimonial-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
        }
        
        .testimonial-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .testimonial-info h5 {
            margin-bottom: 5px;
        }
        
        .testimonial-info p {
            color: #6c757d;
            margin-bottom: 0;
        }
        
        .timeline {
            position: relative;
            padding: 0;
            list-style: none;
            margin-bottom: 0;
        }
        
        .timeline:before {
            content: "";
            position: absolute;
            top: 0;
            left: 50%;
            width: 2px;
            height: 100%;
            background: var(--primary-color);
            transform: translateX(-50%);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 50px;
        }
        
        .timeline-item:last-child {
            margin-bottom: 0;
        }
        
        .timeline-content {
            position: relative;
            width: 45%;
            padding: 20px;
            background: white;
            box-shadow: var(--box-shadow);
            border-radius: var(--border-radius);
        }
        
        .timeline-content.left {
            left: 0;
        }
        
        .timeline-content.right {
            left: 55%;
        }
        
        .timeline-date {
            position: absolute;
            top: 0;
            width: 100px;
            padding: 8px 16px;
            background: var(--primary-color);
            color: white;
            text-align: center;
            border-radius: 20px;
            font-weight: 700;
        }
        
        .timeline-content.left .timeline-date {
            right: -120px;
        }
        
        .timeline-content.right .timeline-date {
            left: -120px;
        }
        
        .timeline-marker {
            position: absolute;
            top: 20px;
            left: 50%;
            width: 20px;
            height: 20px;
            background: white;
            border: 4px solid var(--primary-color);
            border-radius: 50%;
            transform: translateX(-50%);
            z-index: 1;
        }
        
        @media (max-width: 767.98px) {
            .timeline:before {
                left: 20px;
            }
            
            .timeline-content {
                width: calc(100% - 60px);
                left: 60px !important;
            }
            
            .timeline-marker {
                left: 20px;
            }
            
            .timeline-date {
                position: relative;
                top: auto;
                left: auto !important;
                right: auto !important;
                width: auto;
                margin-bottom: 15px;
                display: inline-block;
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/header.php'; ?>
        
        <main>
            <!-- Главная секция о сервисе -->
            <section class="about-section">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-lg-6 mb-4 mb-lg-0">
                            <div class="about-image">
                                <img src="assets/img/about/about-main.jpg" alt="Игровое обучение" class="img-fluid">
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <h1 class="display-4 mb-4 animated-text">О нашем сервисе</h1>
                            <p class="lead mb-4">Мы создали игровой обучающий веб-сервис, чтобы сделать корпоративное обучение увлекательным и эффективным.</p>
                            <p>Наша платформа сочетает в себе лучшие практики игрофикации и современные образовательные технологии. Мы помогаем компаниям повысить вовлеченность сотрудников в процесс обучения и улучшить усвоение материала.</p>
                            <p>Благодаря интерактивным заданиям, соревновательным элементам и системе достижений, пользователи не просто получают знания, но и активно применяют их на практике в увлекательной форме.</p>
                            <div class="mt-4">
                                <a href="contact.php" class="btn btn-primary me-3">
                                    <i class="fas fa-envelope me-2"></i>Связаться с нами
                                </a>
                                <a href="auth/register.php" class="btn btn-outline-primary">
                                    <i class="fas fa-user-plus me-2"></i>Начать бесплатно
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Наши преимущества -->
            <section class="about-section">
                <div class="container">
                    <div class="text-center mb-5">
                        <h2 class="h1 mb-3">Наши преимущества</h2>
                        <p class="lead">Почему компании выбирают нашу платформу для обучения персонала</p>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-4 fade-in">
                            <div class="feature-box">
                                <div class="feature-icon">
                                    <i class="fas fa-gamepad"></i>
                                </div>
                                <h3 class="h4 mb-3">Игровые механики</h3>
                                <p>Используем элементы игрофикации для повышения мотивации и вовлеченности в процесс обучения.</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4 fade-in delay-1">
                            <div class="feature-box">
                                <div class="feature-icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <h3 class="h4 mb-3">Аналитика прогресса</h3>
                                <p>Подробная статистика и отчеты о прогрессе каждого сотрудника и всей команды в целом.</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4 fade-in delay-2">
                            <div class="feature-box">
                                <div class="feature-icon">
                                    <i class="fas fa-cogs"></i>
                                </div>
                                <h3 class="h4 mb-3">Гибкая настройка</h3>
                                <p>Адаптируем обучающий контент под специфику вашей компании и бизнес-процессов.</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4 fade-in delay-3">
                            <div class="feature-box">
                                <div class="feature-icon">
                                    <i class="fas fa-medal"></i>
                                </div>
                                <h3 class="h4 mb-3">Система достижений</h3>
                                <p>Награды и достижения мотивируют сотрудников и создают здоровую конкуренцию в команде.</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4 fade-in delay-4">
                            <div class="feature-box">
                                <div class="feature-icon">
                                    <i class="fas fa-mobile-alt"></i>
                                </div>
                                <h3 class="h4 mb-3">Мобильность</h3>
                                <p>Обучение доступно на любом устройстве - компьютере, планшете или смартфоне.</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4 fade-in delay-5">
                            <div class="feature-box">
                                <div class="feature-icon">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <h3 class="h4 mb-3">Безопасность</h3>
                                <p>Защита данных и конфиденциальность информации компании соответствуют высоким стандартам.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Как это работает -->
            <section class="about-section">
                <div class="container">
                    <div class="text-center mb-5">
                        <h2 class="h1 mb-3">Как это работает</h2>
                        <p class="lead">Процесс обучения на нашей платформе простой и интуитивно понятный</p>
                    </div>
                    
                    <div class="row">
                        <div class="col-lg-10 mx-auto">
                            <ul class="timeline">
                                <li class="timeline-item">
                                    <div class="timeline-marker"></div>
                                    <div class="timeline-content left">
                                        <div class="timeline-date">Шаг 1</div>
                                        <h4>Регистрация</h4>
                                        <p>Создайте учетные записи для всех сотрудников компании. Администраторы получают расширенные возможности для управления процессом обучения.</p>
                                    </div>
                                </li>
                                <li class="timeline-item">
                                    <div class="timeline-marker"></div>
                                    <div class="timeline-content right">
                                        <div class="timeline-date">Шаг 2</div>
                                        <h4>Выбор программы</h4>
                                        <p>Выберите готовую программу обучения или создайте собственную, используя библиотеку обучающих игр и заданий, адаптированных под ваши потребности.</p>
                                    </div>
                                </li>
                                <li class="timeline-item">
                                    <div class="timeline-marker"></div>
                                    <div class="timeline-content left">
                                        <div class="timeline-date">Шаг 3</div>
                                        <h4>Обучение</h4>
                                        <p>Сотрудники проходят интерактивные задания, получают баллы и достижения, соревнуются в рейтинге и отслеживают свой прогресс.</p>
                                    </div>
                                </li>
                                <li class="timeline-item">
                                    <div class="timeline-marker"></div>
                                    <div class="timeline-content right">
                                        <div class="timeline-date">Шаг 4</div>
                                        <h4>Аналитика</h4>
                                        <p>Руководители получают детальную аналитику по результатам обучения каждого сотрудника и всей команды, что помогает принимать обоснованные решения.</p>
                                    </div>
                                </li>
                                <li class="timeline-item">
                                    <div class="timeline-marker"></div>
                                    <div class="timeline-content left">
                                        <div class="timeline-date">Шаг 5</div>
                                        <h4>Улучшение</h4>
                                        <p>На основе полученных данных оптимизируйте процесс обучения, добавляйте новые материалы и адаптируйте программу под изменяющиеся потребности компании.</p>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Статистика -->
            <section class="about-section bg-primary text-white">
                <div class="container">
                    <div class="text-center mb-5">
                        <h2 class="h1 mb-3">Наши достижения</h2>
                        <p class="lead">Мы гордимся результатами, которых достигли вместе с нашими клиентами</p>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3 mb-4 mb-md-0">
                            <div class="counter-box">
                                <div class="counter-icon">
                                    <i class="fas fa-building"></i>
                                </div>
                                <div class="counter-value counter" data-target="150">150</div>
                                <div class="counter-label">Клиентов</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-4 mb-md-0">
                            <div class="counter-box">
                                <div class="counter-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="counter-value counter" data-target="25000">25000</div>
                                <div class="counter-label">Обученных сотрудников</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-4 mb-md-0">
                            <div class="counter-box">
                                <div class="counter-icon">
                                    <i class="fas fa-gamepad"></i>
                                </div>
                                <div class="counter-value counter" data-target="500">500</div>
                                <div class="counter-label">Обучающих игр</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="counter-box">
                                <div class="counter-icon">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <div class="counter-value counter" data-target="95">95</div>
                                <div class="counter-label">% Успешных курсов</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Отзывы клиентов -->
            <section class="about-section">
                <div class="container">
                    <div class="text-center mb-5">
                        <h2 class="h1 mb-3">Отзывы наших клиентов</h2>
                        <p class="lead">Что говорят о нас компании, использующие нашу платформу</p>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="testimonial-card">
                                <div class="testimonial-content">
                                    <p>"Внедрение игрового обучающего сервиса значительно повысило эффективность обучения наших сотрудников. Интерактивный формат и соревновательный элемент мотивируют персонал активно участвовать в процессе, а аналитические инструменты позволяют нам отслеживать результаты и оптимизировать программы."</p>
                                </div>
                                <div class="testimonial-author">
                                    <div class="testimonial-avatar">
                                        <img src="assets/img/about/testimonial1.jpg" alt="Ольга Смирнова">
                                    </div>
                                    <div class="testimonial-info">
                                        <h5>Ольга Смирнова</h5>
                                        <p>HR-директор, ООО "ТехноПрогресс"</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="testimonial-card">
                                <div class="testimonial-content">
                                    <p>"Благодаря платформе "ИгроУчёба" мы смогли сократить время на адаптацию новых сотрудников на 40%. Игровой формат делает обучение увлекательным, а система достижений мотивирует персонал постоянно развиваться. Отличное решение для компаний, которые ценят инновационный подход к обучению."</p>
                                </div>
                                <div class="testimonial-author">
                                    <div class="testimonial-avatar">
                                        <img src="assets/img/about/testimonial2.jpg" alt="Дмитрий Ковалев">
                                    </div>
                                    <div class="testimonial-info">
                                        <h5>Дмитрий Ковалев</h5>
                                        <p>Генеральный директор, "ИнноваПлюс"</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4 mb-md-0">
                            <div class="testimonial-card">
                                <div class="testimonial-content">
                                    <p>"Мы искали решение, которое сделало бы процесс обучения более эффективным и менее формальным. "ИгроУчёба" предоставила нам именно то, что нужно. Игрофикация обучения значительно повысила вовлеченность сотрудников, а гибкость настройки позволила адаптировать контент под специфику нашего бизнеса."</p>
                                </div>
                                <div class="testimonial-author">
                                    <div class="testimonial-avatar">
                                        <img src="assets/img/about/testimonial3.jpg" alt="Анна Петрова">
                                    </div>
                                    <div class="testimonial-info">
                                        <h5>Анна Петрова</h5>
                                        <p>Руководитель отдела обучения, "МедиаСтар"</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="testimonial-card">
                                <div class="testimonial-content">
                                    <p>"После внедрения игрового обучающего сервиса уровень знаний наших сотрудников значительно вырос. Особенно ценим возможность отслеживать прогресс каждого сотрудника и команды в целом. Техническая поддержка работает оперативно, а постоянные обновления делают платформу еще лучше."</p>
                                </div>
                                <div class="testimonial-author">
                                    <div class="testimonial-avatar">
                                        <img src="assets/img/about/testimonial4.jpg" alt="Сергей Иванов">
                                    </div>
                                    <div class="testimonial-info">
                                        <h5>Сергей Иванов</h5>
                                        <p>Директор по развитию, "Финанс Групп"</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Наша команда -->
            <section class="about-section">
                <div class="container">
                    <div class="text-center mb-5">
                        <h2 class="h1 mb-3">Наша команда</h2>
                        <p class="lead">Познакомьтесь с профессионалами, которые создают "ИгроУчёбу"</p>
                    </div>
                    
                    <div class="row">
                        <div class="col-lg-3 col-md-6 mb-4">
                            <div class="team-card">
                                <div class="team-img">
                                    <img src="assets/img/about/team1.jpg" alt="Александр Николаев">
                                    <div class="team-social">
                                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                                        <a href="#"><i class="fab fa-twitter"></i></a>
                                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                    </div>
                                </div>
                                <div class="team-info">
                                    <h4>Александр Николаев</h4>
                                    <p>Генеральный директор</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-4">
                            <div class="team-card">
                                <div class="team-img">
                                    <img src="assets/img/about/team2.jpg" alt="Мария Кузнецова">
                                    <div class="team-social">
                                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                                        <a href="#"><i class="fab fa-twitter"></i></a>
                                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                    </div>
                                </div>
                                <div class="team-info">
                                    <h4>Мария Кузнецова</h4>
                                    <p>Руководитель разработки</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-4">
                            <div class="team-card">
                                <div class="team-img">
                                    <img src="assets/img/about/team3.jpg" alt="Дмитрий Петров">
                                    <div class="team-social">
                                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                                        <a href="#"><i class="fab fa-twitter"></i></a>
                                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                    </div>
                                </div>
                                <div class="team-info">
                                    <h4>Дмитрий Петров</h4>
                                    <p>Ведущий дизайнер</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-4">
                            <div class="team-card">
                                <div class="team-img">
                                    <img src="assets/img/about/team4.jpg" alt="Елена Сидорова">
                                    <div class="team-social">
                                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                                        <a href="#"><i class="fab fa-twitter"></i></a>
                                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                    </div>
                                </div>
                                <div class="team-info">
                                    <h4>Елена Сидорова</h4>
                                    <p>Методолог образования</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Призыв к действию -->
            <section class="about-section bg-primary text-white text-center">
                <div class="container">
                    <h2 class="h1 mb-4">Готовы начать обучение по-новому?</h2>
                    <p class="lead mb-5">Присоединяйтесь к тысячам компаний, которые уже оценили преимущества игрового подхода к обучению</p>
                    <div>
                        <a href="auth/register.php" class="btn btn-light btn-lg me-3">
                            <i class="fas fa-user-plus me-2"></i>Зарегистрироваться
                        </a>
                        <a href="contact.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-envelope me-2"></i>Связаться с нами
                        </a>
                    </div>
                </div>
            </section>
        </main>
        
        <?php include 'includes/footer.php'; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/animations.js"></script>
</body>
</html> 
<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$success = '';
$error = '';

// Обработка формы контактов
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверка CSRF-токена
    if (!validateToken($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности. Пожалуйста, попробуйте еще раз.';
    } else {
        $name = cleanInput($_POST['name'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $subject = cleanInput($_POST['subject'] ?? '');
        $message = cleanInput($_POST['message'] ?? '');
        
        // Простая валидация
        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            $error = 'Пожалуйста, заполните все поля.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Пожалуйста, укажите корректный email адрес.';
        } else {
            // В реальном проекте здесь был бы код для отправки сообщения
            // Например, через mail() или специальную библиотеку
            
            // Записываем сообщение в базу данных для демонстрации
            try {
                // Проверяем, существует ли таблица сообщений
                $tableExists = false;
                $stmt = $pdo->query("SHOW TABLES LIKE 'contact_messages'");
                if ($stmt->rowCount() > 0) {
                    $tableExists = true;
                }
                
                // Создаем таблицу, если она не существует
                if (!$tableExists) {
                    $pdo->exec("CREATE TABLE contact_messages (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        name VARCHAR(100) NOT NULL,
                        email VARCHAR(100) NOT NULL,
                        subject VARCHAR(255) NOT NULL,
                        message TEXT NOT NULL,
                        user_id INT DEFAULT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                }
                
                // Сохраняем сообщение
                $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, user_id) VALUES (:name, :email, :subject, :message, :user_id)");
                $stmt->execute([
                    'name' => $name,
                    'email' => $email,
                    'subject' => $subject,
                    'message' => $message,
                    'user_id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null
                ]);
                
                $success = 'Сообщение успешно отправлено! Мы свяжемся с вами в ближайшее время.';
                
                // Очищаем форму после успешной отправки
                $name = $email = $subject = $message = '';
            } catch (PDOException $e) {
                error_log("Ошибка при сохранении сообщения: " . $e->getMessage());
                $error = 'Произошла ошибка при отправке сообщения. Пожалуйста, попробуйте позже.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Контакты | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .contact-icon {
            font-size: 2rem;
            width: 80px;
            height: 80px;
            line-height: 80px;
            text-align: center;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: block;
            box-shadow: var(--box-shadow);
        }
        
        .contact-item {
            text-align: center;
            padding: 20px;
            border-radius: var(--border-radius);
            background-color: white;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            height: 100%;
        }
        
        .contact-item:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .map-container {
            position: relative;
            overflow: hidden;
            height: 400px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }
        
        .map-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }
        
        .faq-item {
            margin-bottom: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
        }
        
        .faq-header {
            background: white;
            padding: 15px 20px;
            cursor: pointer;
            font-weight: 500;
            border-radius: var(--border-radius);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .faq-body {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: #f8f9fa;
        }
        
        .faq-body.active {
            padding: 20px;
            max-height: 500px;
        }
        
        .faq-icon {
            transition: transform 0.3s ease;
        }
        
        .faq-header.active .faq-icon {
            transform: rotate(180deg);
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/header.php'; ?>
        
        <main class="container py-5">
            <h1 class="display-4 mb-4 text-center animated-text">Свяжитесь с нами</h1>
            <p class="lead text-center mb-5 fade-in">У вас есть вопросы или предложения? Мы готовы помочь!</p>
            
            <!-- Контактная информация -->
            <div class="row mb-5">
                <div class="col-md-4 mb-4 mb-md-0 fade-in">
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h3 class="h5 mb-3">Наш адрес</h3>
                        <p class="mb-0">г. Москва, ул. Примерная, д. 123<br>БЦ "Инновация", офис 45</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4 mb-md-0 fade-in delay-1">
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <h3 class="h5 mb-3">Телефон</h3>
                        <p class="mb-2"><a href="tel:+71234567890" class="text-decoration-none">+7 (123) 456-78-90</a></p>
                        <p class="text-muted small mb-0">Пн-Пт: 9:00 - 18:00</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4 mb-md-0 fade-in delay-2">
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <h3 class="h5 mb-3">Email</h3>
                        <p class="mb-2"><a href="mailto:info@igroucheba.ru" class="text-decoration-none">info@igroucheba.ru</a></p>
                        <p class="text-muted small mb-0">Техническая поддержка: <a href="mailto:support@igroucheba.ru" class="text-decoration-none">support@igroucheba.ru</a></p>
                    </div>
                </div>
            </div>
            
            <!-- Карта и форма обратной связи -->
            <div class="row mb-5">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h2 class="h4 mb-0"><i class="fas fa-map me-2"></i>Мы на карте</h2>
                        </div>
                        <div class="card-body p-0">
                            <div class="map-container">
                                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2244.397882054976!2d37.62537611591754!3d55.76024458056173!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x46b54a50b315e573%3A0xa886bf5a3d9b2e68!2z0JzQvtGB0LrQvtCy0YHQutC40Lkg0JrRgNC10LzQu9GM!5e0!3m2!1sru!2sru!4v1633512747984!5m2!1sru!2sru" allowfullscreen="" loading="lazy"></iframe>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h2 class="h4 mb-0"><i class="fas fa-paper-plane me-2"></i>Отправить сообщение</h2>
                        </div>
                        <div class="card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?= $error ?></div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success"><?= $success ?></div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-floating mb-3">
                                            <input type="text" class="form-control" id="name" name="name" placeholder="Ваше имя" value="<?= $name ?? '' ?>" required>
                                            <label for="name">Ваше имя*</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating mb-3">
                                            <input type="email" class="form-control" id="email" name="email" placeholder="Email" value="<?= $email ?? '' ?>" required>
                                            <label for="email">Email*</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="subject" name="subject" placeholder="Тема сообщения" value="<?= $subject ?? '' ?>" required>
                                    <label for="subject">Тема сообщения*</label>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <textarea class="form-control" id="message" name="message" placeholder="Сообщение" style="height: 150px" required><?= $message ?? '' ?></textarea>
                                    <label for="message">Сообщение*</label>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary py-3">
                                        <i class="fas fa-paper-plane me-2"></i>Отправить сообщение
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Часто задаваемые вопросы -->
            <div class="card shadow-sm mb-5">
                <div class="card-header bg-primary text-white">
                    <h2 class="h4 mb-0"><i class="fas fa-question-circle me-2"></i>Часто задаваемые вопросы</h2>
                </div>
                <div class="card-body">
                    <div class="faq-container">
                        <div class="faq-item">
                            <div class="faq-header">
                                <span>Как начать обучение на платформе?</span>
                                <i class="fas fa-chevron-down faq-icon"></i>
                            </div>
                            <div class="faq-body">
                                <p>Для начала обучения вам необходимо зарегистрироваться на платформе, после чего войти в личный кабинет. В разделе "Обучение" вы увидите доступные курсы и уровни. Начните с первого уровня и постепенно переходите к более сложным заданиям.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-header">
                                <span>Как работает система достижений?</span>
                                <i class="fas fa-chevron-down faq-icon"></i>
                            </div>
                            <div class="faq-body">
                                <p>Система достижений – это способ мотивации и отслеживания прогресса обучения. За выполнение определенных действий, например, завершение игры или достижение высокого результата, вы получаете награды. Все полученные достижения отображаются в вашем профиле и могут давать дополнительные бонусы.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-header">
                                <span>Могу ли я проходить игры повторно?</span>
                                <i class="fas fa-chevron-down faq-icon"></i>
                            </div>
                            <div class="faq-body">
                                <p>Да, вы можете проходить игры повторно столько раз, сколько захотите. Однако баллы за повторное прохождение начисляются только в том случае, если вы улучшили свой предыдущий результат.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-header">
                                <span>Что делать, если я забыл пароль?</span>
                                <i class="fas fa-chevron-down faq-icon"></i>
                            </div>
                            <div class="faq-body">
                                <p>Если вы забыли пароль, перейдите на страницу входа и нажмите на ссылку "Забыли пароль?". Следуйте инструкциям по восстановлению пароля, которые будут отправлены на ваш email.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-header">
                                <span>Как связаться с технической поддержкой?</span>
                                <i class="fas fa-chevron-down faq-icon"></i>
                            </div>
                            <div class="faq-body">
                                <p>Для связи с технической поддержкой вы можете воспользоваться формой обратной связи на этой странице или отправить email на адрес support@igroucheba.ru. Наши специалисты постараются ответить на ваш запрос в течение 24 часов.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Социальные сети -->
            <div class="text-center mb-5">
                <h3 class="h4 mb-4">Присоединяйтесь к нам в социальных сетях</h3>
                <div class="social-links">
                    <a href="#" class="btn btn-outline-primary mx-2 mb-2">
                        <i class="fab fa-facebook-f me-2"></i>Facebook
                    </a>
                    <a href="#" class="btn btn-outline-info mx-2 mb-2">
                        <i class="fab fa-twitter me-2"></i>Twitter
                    </a>
                    <a href="#" class="btn btn-outline-danger mx-2 mb-2">
                        <i class="fab fa-instagram me-2"></i>Instagram
                    </a>
                    <a href="#" class="btn btn-outline-primary mx-2 mb-2">
                        <i class="fab fa-linkedin-in me-2"></i>LinkedIn
                    </a>
                    <a href="#" class="btn btn-outline-danger mx-2 mb-2">
                        <i class="fab fa-youtube me-2"></i>YouTube
                    </a>
                </div>
            </div>
        </main>
        
        <?php include 'includes/footer.php'; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/animations.js"></script>
    <script>
        // Для FAQ аккордеона
        document.addEventListener('DOMContentLoaded', function() {
            const faqHeaders = document.querySelectorAll('.faq-header');
            
            faqHeaders.forEach(header => {
                header.addEventListener('click', function() {
                    const body = this.nextElementSibling;
                    const isActive = this.classList.contains('active');
                    
                    // Закрываем все активные FAQ
                    document.querySelectorAll('.faq-header.active').forEach(activeHeader => {
                        if (activeHeader !== this) {
                            activeHeader.classList.remove('active');
                            activeHeader.nextElementSibling.classList.remove('active');
                        }
                    });
                    
                    // Переключаем состояние текущего FAQ
                    if (isActive) {
                        this.classList.remove('active');
                        body.classList.remove('active');
                    } else {
                        this.classList.add('active');
                        body.classList.add('active');
                    }
                });
            });
        });
    </script>
</body>
</html> 
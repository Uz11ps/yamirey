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
    <title>Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/header.php'; ?>
        
        <main class="container py-5">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="display-4 mb-4 animated-text">Игровой обучающий веб-сервис</h1>
                    <p class="lead mb-5 fade-in">Инновационное решение для корпоративного обучения через игровые механики</p>
                    <div class="cta-buttons">
                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <a href="auth/login.php" class="btn btn-primary btn-lg me-3 slide-in-left">Войти</a>
                            <a href="auth/register.php" class="btn btn-outline-primary btn-lg slide-in-right">Регистрация</a>
                        <?php else: ?>
                            <a href="games/index.php" class="btn btn-success btn-lg me-3 pulse-animation">Начать обучение</a>
                            <a href="profile/index.php" class="btn btn-outline-primary btn-lg">Мой профиль</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="row mt-5 pt-5">
                <div class="col-md-4 feature-box fade-in">
                    <div class="icon-box mb-3">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>Эффективное обучение</h3>
                    <p>Игровые механики, которые делают обучение увлекательным и запоминающимся</p>
                </div>
                <div class="col-md-4 feature-box fade-in delay-1">
                    <div class="icon-box mb-3">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Отслеживание прогресса</h3>
                    <p>Детальная аналитика успеваемости и достижений каждого сотрудника</p>
                </div>
                <div class="col-md-4 feature-box fade-in delay-2">
                    <div class="icon-box mb-3">
                        <i class="fas fa-medal"></i>
                    </div>
                    <h3>Мотивация</h3>
                    <p>Система достижений и наград для стимулирования обучения</p>
                </div>
            </div>
        </main>

        <?php include 'includes/footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.11.4/gsap.min.js"></script>
    <script src="assets/js/animations.js"></script>
</body>
</html> 
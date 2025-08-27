<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Проверяем, авторизован ли пользователь
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Получаем данные из URL
$gameId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$score = isset($_GET['score']) ? (int)$_GET['score'] : 0;
$isReplay = isset($_GET['replay']) && $_GET['replay'] == 1;

if (!$gameId) {
    redirect('/games/index.php');
}

// Получаем данные игры
$game = null;
$userProgress = null;
$achievements = [];

try {
    $stmt = $pdo->prepare("SELECT g.*, l.title as level_title FROM games g 
                           JOIN levels l ON g.level_id = l.id 
                           WHERE g.id = :id");
    $stmt->execute(['id' => $gameId]);
    $game = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$game) {
        redirect('/games/index.php');
    }
    
    // Получаем прогресс пользователя
    $stmt = $pdo->prepare("SELECT * FROM user_progress WHERE user_id = :user_id AND game_id = :game_id");
    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'game_id' => $gameId
    ]);
    $userProgress = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Получаем достижения пользователя для этой игры
    $stmt = $pdo->prepare("
        SELECT a.* FROM achievements a
        JOIN user_achievements ua ON a.id = ua.achievement_id
        WHERE ua.user_id = :user_id
        AND ua.achieved_at >= :achievement_date
        ORDER BY ua.achieved_at DESC
    ");
    $achievementDate = $userProgress['last_attempt_at'] ?? date('Y-m-d H:i:s', strtotime('-1 hour'));
    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'achievement_date' => $achievementDate
    ]);
    $achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Получаем общую статистику пользователя
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Получаем следующую игру в уровне
    $nextGame = null;
    $stmt = $pdo->prepare("
        SELECT g.* FROM games g
        WHERE g.level_id = :level_id
        AND g.game_order > :current_order
        AND g.is_active = 1
        ORDER BY g.game_order
        LIMIT 1
    ");
    $stmt->execute([
        'level_id' => $game['level_id'],
        'current_order' => $game['game_order']
    ]);
    $nextGame = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Если нет следующей игры в текущем уровне, проверяем следующий уровень
    if (!$nextGame) {
        $stmt = $pdo->prepare("
            SELECT l.* FROM levels l
            WHERE l.level_order > (SELECT level_order FROM levels WHERE id = :current_level_id)
            AND l.is_active = 1
            AND l.required_points <= :user_points
            ORDER BY l.level_order
            LIMIT 1
        ");
        $stmt->execute([
            'current_level_id' => $game['level_id'],
            'user_points' => $user['points']
        ]);
        $nextLevel = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($nextLevel) {
            $stmt = $pdo->prepare("
                SELECT g.* FROM games g
                WHERE g.level_id = :level_id
                AND g.is_active = 1
                ORDER BY g.game_order
                LIMIT 1
            ");
            $stmt->execute(['level_id' => $nextLevel['id']]);
            $nextGame = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
    
} catch (PDOException $e) {
    error_log("Ошибка при получении данных результата: " . $e->getMessage());
    redirect('/games/index.php');
}

// Формируем ободряющее сообщение в зависимости от результата
$message = '';
$messageType = '';

if ($isReplay) {
    $message = 'Вы уже проходили эту игру ранее. Это повторное прохождение.';
    $messageType = 'info';
} elseif ($score >= $game['points']) {
    $message = 'Отличный результат! Вы заработали максимальное количество баллов.';
    $messageType = 'success';
} elseif ($score >= $game['points'] * 0.7) {
    $message = 'Хороший результат! Вы справились с большинством заданий.';
    $messageType = 'success';
} elseif ($score >= $game['points'] * 0.4) {
    $message = 'Неплохой результат, но есть куда стремиться. Попробуйте еще раз!';
    $messageType = 'warning';
} else {
    $message = 'Кажется, вам нужно потренироваться. Не отчаивайтесь и попробуйте снова!';
    $messageType = 'warning';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результаты | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        /* Стили для конфетти */
        .confetti {
            position: fixed;
            width: 10px;
            height: 10px;
            background-color: #f00;
            opacity: 0.7;
            top: -10px;
            animation: fall linear;
        }
        
        @keyframes fall {
            to {
                transform: translateY(100vh) rotate(360deg);
            }
        }
        
        .result-number {
            font-size: 3rem;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .achievement-card {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }
        
        .achievement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/header.php'; ?>
        
        <main class="container py-5">
            <!-- Хлебные крошки -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/games/index.php">Обучающие игры</a></li>
                    <li class="breadcrumb-item"><a href="/games/level.php?id=<?= $game['level_id'] ?>"><?= htmlspecialchars($game['level_title']) ?></a></li>
                    <li class="breadcrumb-item"><a href="/games/play.php?id=<?= $game['id'] ?>"><?= htmlspecialchars($game['title']) ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page">Результаты</li>
                </ol>
            </nav>
            
            <!-- Результат игры -->
            <div class="card shadow-sm mb-5">
                <div class="card-header bg-primary text-white">
                    <h1 class="h3 mb-0"><?= htmlspecialchars($game['title']) ?> - Результаты</h1>
                </div>
                <div class="card-body p-5 text-center">
                    <?php if ($messageType): ?>
                        <div class="alert alert-<?= $messageType ?> mb-4"><?= $message ?></div>
                    <?php endif; ?>
                    
                    <div class="display-1 mb-4">
                        <?php if ($score >= $game['points'] * 0.7): ?>
                            <i class="fas fa-trophy text-warning animated-icon"></i>
                        <?php elseif ($score >= $game['points'] * 0.4): ?>
                            <i class="fas fa-medal text-primary animated-icon"></i>
                        <?php else: ?>
                            <i class="fas fa-award text-secondary animated-icon"></i>
                        <?php endif; ?>
                    </div>
                    
                    <p class="lead">Вы заработали</p>
                    <div class="result-number mb-3 counter" data-target="<?= $score ?>"><?= $score ?></div>
                    <p class="mb-5">баллов из <?= $game['points'] ?> возможных</p>
                    
                    <?php if ($userProgress): ?>
                        <div class="row mb-5">
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="fas fa-stopwatch fa-3x mb-3 text-primary"></i>
                                        <h5>Время прохождения</h5>
                                        <p class="lead mb-0"><?= gmdate("i:s", $userProgress['completion_time']) ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="fas fa-star fa-3x mb-3 text-warning"></i>
                                        <h5>Успешность</h5>
                                        <p class="lead mb-0"><?= round(($score / $game['points']) * 100) ?>%</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body text-center">
                                        <i class="fas fa-redo fa-3x mb-3 text-success"></i>
                                        <h5>Попыток</h5>
                                        <p class="lead mb-0"><?= $userProgress['attempts'] ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Кнопки действий -->
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="/games/play.php?id=<?= $game['id'] ?>" class="btn btn-outline-primary btn-lg">
                            <i class="fas fa-redo me-2"></i>Пройти еще раз
                        </a>
                        
                        <?php if ($nextGame): ?>
                            <a href="/games/play.php?id=<?= $nextGame['id'] ?>" class="btn btn-success btn-lg pulse-animation">
                                <i class="fas fa-forward me-2"></i>Следующая игра
                            </a>
                        <?php else: ?>
                            <a href="/games/index.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-list me-2"></i>Все игры
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Блок достижений -->
            <?php if (!empty($achievements)): ?>
                <div class="card shadow-sm mb-5">
                    <div class="card-header bg-success text-white">
                        <h2 class="h4 mb-0"><i class="fas fa-trophy me-2"></i>Полученные достижения</h2>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <?php foreach ($achievements as $achievement): ?>
                                <div class="col-md-4 mb-4">
                                    <div class="achievement-card p-3 text-center">
                                        <div class="achievement-badge mb-3 mx-auto">
                                            <i class="fas <?= $achievement['icon'] ?>"></i>
                                        </div>
                                        <h5><?= htmlspecialchars($achievement['title']) ?></h5>
                                        <p class="text-muted mb-2"><?= htmlspecialchars($achievement['description']) ?></p>
                                        <div class="badge bg-success">+<?= $achievement['points'] ?> баллов</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Информация о текущем прогрессе -->
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h2 class="h4 mb-0"><i class="fas fa-chart-line me-2"></i>Ваш прогресс</h2>
                </div>
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h4>Общий прогресс обучения</h4>
                            <p>Вы находитесь на уровне <?= $user['level'] ?> и имеете <?= $user['points'] ?> баллов.</p>
                            
                            <?php 
                            // Получаем данные о следующем уровне
                            $stmt = $pdo->prepare("
                                SELECT * FROM levels 
                                WHERE level_order > (SELECT level_order FROM levels WHERE id = :current_level_id)
                                AND is_active = 1
                                ORDER BY level_order
                                LIMIT 1
                            ");
                            $stmt->execute(['current_level_id' => $game['level_id']]);
                            $nextLevel = $stmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($nextLevel) {
                                $pointsToNextLevel = $nextLevel['required_points'] - $user['points'];
                                $progressPercent = ($user['points'] / $nextLevel['required_points']) * 100;
                                ?>
                                <p>До следующего уровня "<?= htmlspecialchars($nextLevel['title']) ?>" осталось <?= $pointsToNextLevel ?> баллов.</p>
                                
                                <div class="progress-label mb-2">
                                    <span>Прогресс к следующему уровню</span>
                                    <span class="text-primary"><?= round($progressPercent) ?>%</span>
                                </div>
                                <div class="progress mb-4">
                                    <div class="progress-bar bg-primary" role="progressbar" 
                                         style="width: <?= $progressPercent ?>%;" 
                                         aria-valuenow="<?= $progressPercent ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100"></div>
                                </div>
                            <?php } else { ?>
                                <p>Поздравляем! Вы достигли максимального уровня в системе.</p>
                            <?php } ?>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <a href="/profile/progress.php" class="btn btn-outline-primary mb-2">
                                <i class="fas fa-chart-bar me-2"></i>Подробная статистика
                            </a>
                            <a href="/profile/achievements.php" class="btn btn-outline-success mb-2 ms-md-2">
                                <i class="fas fa-medal me-2"></i>Мои достижения
                            </a>
                            <a href="/games/index.php" class="btn btn-primary d-block d-md-inline-block mt-md-2">
                                <i class="fas fa-gamepad me-2"></i>Все обучающие игры
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        
        <?php include '../includes/footer.php'; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/animations.js"></script>
    
    <script>
        // Функция для создания конфетти
        function createConfetti() {
            const confettiCount = 100;
            const colors = ['#f94144', '#f3722c', '#f8961e', '#f9c74f', '#90be6d', '#43aa8b', '#577590'];
            
            for (let i = 0; i < confettiCount; i++) {
                let confetti = document.createElement('div');
                confetti.className = 'confetti';
                
                // Случайные свойства
                const size = Math.random() * 10 + 5;
                const color = colors[Math.floor(Math.random() * colors.length)];
                const left = Math.random() * 100;
                const animationDuration = Math.random() * 3 + 2;
                
                confetti.style.width = `${size}px`;
                confetti.style.height = `${size}px`;
                confetti.style.backgroundColor = color;
                confetti.style.left = `${left}%`;
                confetti.style.animationDuration = `${animationDuration}s`;
                
                document.body.appendChild(confetti);
                
                // Удаляем конфетти после окончания анимации
                setTimeout(() => {
                    confetti.remove();
                }, animationDuration * 1000);
            }
        }
        
        // Запускаем конфетти, если результат хороший
        document.addEventListener('DOMContentLoaded', function() {
            const score = <?= $score ?>;
            const maxScore = <?= $game['points'] ?>;
            
            if (score >= maxScore * 0.7) {
                createConfetti();
            }
        });
    </script>
</body>
</html> 
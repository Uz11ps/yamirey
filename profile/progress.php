<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Проверяем, авторизован ли пользователь
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Получаем данные пользователя
$user = getUserData($pdo);

// Получаем все уровни
$levels = getLevels($pdo);

// Получаем игры
$games = [];
try {
    $stmt = $pdo->query("SELECT * FROM games WHERE is_active = 1 ORDER BY level_id, game_order");
    $games = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Ошибка при получении игр: " . $e->getMessage());
}

// Получаем прогресс пользователя
$progress = getUserProgress($pdo, $_SESSION['user_id']);

// Подготавливаем данные для графиков
$completedGamesCount = 0;
$totalGamesCount = count($games);
$pointsEarned = 0;
$totalPointsPossible = 0;

$levelStats = [];
foreach ($levels as $level) {
    $levelStats[$level['id']] = [
        'total' => 0,
        'completed' => 0,
        'points_earned' => 0,
        'total_points' => 0,
        'title' => $level['title']
    ];
}

// Общая статистика по типам игр
$gameTypeStats = [
    'quiz' => ['total' => 0, 'completed' => 0, 'name' => 'Викторины'],
    'memory' => ['total' => 0, 'completed' => 0, 'name' => 'Игры на память'],
    'puzzle' => ['total' => 0, 'completed' => 0, 'name' => 'Головоломки'],
    'simulation' => ['total' => 0, 'completed' => 0, 'name' => 'Симуляторы'],
    'other' => ['total' => 0, 'completed' => 0, 'name' => 'Другие']
];

// Собираем данные по каждой игре
foreach ($games as $game) {
    $levelId = $game['level_id'];
    $gameType = $game['type'] ?? 'other';
    
    // Считаем общие суммы
    $totalPointsPossible += $game['points'];
    $levelStats[$levelId]['total']++;
    $levelStats[$levelId]['total_points'] += $game['points'];
    
    if (isset($gameTypeStats[$gameType])) {
        $gameTypeStats[$gameType]['total']++;
    } else {
        $gameTypeStats['other']['total']++;
    }
    
    // Проверяем, завершена ли игра
    $isCompleted = false;
    $gameScore = 0;
    
    foreach ($progress as $p) {
        if ($p['game_id'] == $game['id']) {
            if ($p['is_completed']) {
                $isCompleted = true;
                $completedGamesCount++;
                $levelStats[$levelId]['completed']++;
                $gameScore = $p['score'];
                $pointsEarned += $gameScore;
                $levelStats[$levelId]['points_earned'] += $gameScore;
                
                if (isset($gameTypeStats[$gameType])) {
                    $gameTypeStats[$gameType]['completed']++;
                } else {
                    $gameTypeStats['other']['completed']++;
                }
            }
            break;
        }
    }
}

// Статистика активности пользователя за последние 7 дней
$activityData = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            DATE(completion_date) as date, 
            COUNT(*) as games_count, 
            SUM(score) as daily_score
        FROM user_progress 
        WHERE user_id = :user_id 
        AND completion_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(completion_date)
        ORDER BY date
    ");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $activityData = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Ошибка при получении данных активности: " . $e->getMessage());
}

// Заполняем пропущенные дни
$last7days = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $last7days[$date] = [
        'date' => $date,
        'games_count' => 0,
        'daily_score' => 0
    ];
}

foreach ($activityData as $day) {
    $last7days[$day['date']] = $day;
}

// Сортируем по дате
ksort($last7days);
$activityData = array_values($last7days);

// Получаем последние 5 достижений
$achievements = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            ua.id, 
            ua.earned_at, 
            a.title, 
            a.description, 
            a.icon, 
            a.points
        FROM user_achievements ua
        JOIN achievements a ON ua.achievement_id = a.id
        WHERE ua.user_id = :user_id
        ORDER BY ua.earned_at DESC
        LIMIT 5
    ");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Ошибка при получении достижений: " . $e->getMessage());
}

// Общий прогресс в процентах
$overallProgressPercent = $totalGamesCount > 0 ? round(($completedGamesCount / $totalGamesCount) * 100) : 0;
$pointsProgressPercent = $totalPointsPossible > 0 ? round(($pointsEarned / $totalPointsPossible) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой прогресс | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            text-align: center;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            width: 80px;
            height: 80px;
            line-height: 80px;
            margin: 0 auto 15px;
            border-radius: 50%;
            color: white;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 1rem;
        }
        
        .progress-card {
            padding: 20px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 20px;
        }
        
        .progress-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .progress-value {
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .achievement-card {
            display: flex;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 15px;
            margin-bottom: 15px;
            align-items: center;
            transition: var(--transition);
        }
        
        .achievement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .achievement-icon {
            width: 60px;
            height: 60px;
            line-height: 60px;
            text-align: center;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 50%;
            margin-right: 15px;
            font-size: 1.5rem;
        }
        
        .achievement-info {
            flex-grow: 1;
        }
        
        .achievement-date {
            color: #6c757d;
            font-size: 0.85rem;
        }
        
        .achievement-points {
            background: var(--primary-color);
            color: white;
            border-radius: 20px;
            padding: 5px 15px;
            font-weight: 700;
        }
        
        .activity-day {
            text-align: center;
            padding: 10px;
        }
        
        .activity-day .day-dot {
            width: 20px;
            height: 20px;
            background: #dee2e6;
            border-radius: 50%;
            margin: 0 auto 5px;
        }
        
        .activity-day.active .day-dot {
            background: var(--primary-color);
        }
        
        .activity-day .day-date {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .activity-day .day-count {
            font-weight: 700;
        }
        
        .game-type-progress {
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .game-type-progress:last-child {
            border-bottom: none;
        }
        
        .game-type-title {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        
        .level-progress-bar {
            height: 10px;
            border-radius: 5px;
            overflow: hidden;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/header.php'; ?>
        
        <main class="container py-5">
            <h1 class="display-4 mb-4 text-center animated-text">Мой прогресс</h1>
            <p class="lead text-center mb-5 fade-in">Отслеживайте свои достижения и развивайтесь каждый день</p>
            
            <!-- Панель пользователя -->
            <div class="card shadow-sm mb-5">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center mb-3 mb-md-0">
                            <img src="<?= $user['avatar'] ? $user['avatar'] : '../assets/img/default-avatar.png' ?>" class="rounded-circle" width="80" height="80" alt="Аватар">
                        </div>
                        <div class="col-md-4 mb-3 mb-md-0">
                            <h5 class="mb-1"><?= htmlspecialchars($user['username']) ?></h5>
                            <p class="mb-0 text-muted">Уровень <?= $user['level'] ?> • <?= $user['points'] ?> баллов</p>
                        </div>
                        <div class="col-md-6">
                            <div class="progress-label">
                                <span>Прогресс до уровня <?= $user['level'] + 1 ?></span>
                                <span class="text-primary">
                                    <?php
                                    $nextLevelPoints = 0;
                                    foreach ($levels as $level) {
                                        if ($level['level_order'] == $user['level'] + 1) {
                                            $nextLevelPoints = $level['required_points'];
                                            break;
                                        }
                                    }
                                    
                                    if ($nextLevelPoints > 0) {
                                        $currentLevelPoints = 0;
                                        foreach ($levels as $level) {
                                            if ($level['level_order'] == $user['level']) {
                                                $currentLevelPoints = $level['required_points'];
                                                break;
                                            }
                                        }
                                        
                                        $pointsNeeded = $nextLevelPoints - $currentLevelPoints;
                                        $pointsProgress = $user['points'] - $currentLevelPoints;
                                        $levelProgressPercent = $pointsNeeded > 0 ? round(($pointsProgress / $pointsNeeded) * 100) : 100;
                                        echo "$pointsProgress/$pointsNeeded ($levelProgressPercent%)";
                                    } else {
                                        echo "Максимальный уровень достигнут!";
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="progress mb-2">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $levelProgressPercent ?? 100 ?>%;" 
                                     aria-valuenow="<?= $levelProgressPercent ?? 100 ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="achievements.php" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-medal me-1"></i> Мои достижения
                                </a>
                                <a href="../games/index.php" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-gamepad me-1"></i> Играть
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Общая статистика -->
            <div class="row mb-5">
                <div class="col-md-3 mb-4 mb-md-0 fade-in">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-gamepad"></i>
                        </div>
                        <div class="stat-value"><?= $completedGamesCount ?>/<?= $totalGamesCount ?></div>
                        <div class="stat-label">Игр пройдено</div>
                        <div class="progress mt-3">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $overallProgressPercent ?>%;" 
                                 aria-valuenow="<?= $overallProgressPercent ?>" aria-valuemin="0" aria-valuemax="100">
                                <?= $overallProgressPercent ?>%
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4 mb-md-0 fade-in delay-1">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <div class="stat-value"><?= $pointsEarned ?>/<?= $totalPointsPossible ?></div>
                        <div class="stat-label">Баллов набрано</div>
                        <div class="progress mt-3">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pointsProgressPercent ?>%;" 
                                 aria-valuenow="<?= $pointsProgressPercent ?>" aria-valuemin="0" aria-valuemax="100">
                                <?= $pointsProgressPercent ?>%
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4 mb-md-0 fade-in delay-2">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-medal"></i>
                        </div>
                        <div class="stat-value">
                            <?php
                            // Подсчитываем количество достижений пользователя
                            try {
                                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM user_achievements WHERE user_id = :user_id");
                                $stmt->execute(['user_id' => $_SESSION['user_id']]);
                                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                echo $result['count'];
                            } catch (PDOException $e) {
                                echo '0';
                            }
                            ?>
                        </div>
                        <div class="stat-label">Достижений получено</div>
                        <a href="achievements.php" class="btn btn-outline-primary btn-sm mt-3">
                            <i class="fas fa-list-alt me-1"></i> Все достижения
                        </a>
                    </div>
                </div>
                <div class="col-md-3 fade-in delay-3">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-value">
                            <?php
                            // Вычисляем общее время, проведенное в играх
                            try {
                                $stmt = $pdo->prepare("
                                    SELECT SUM(time_spent) as total_time 
                                    FROM user_progress 
                                    WHERE user_id = :user_id
                                ");
                                $stmt->execute(['user_id' => $_SESSION['user_id']]);
                                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                $totalMinutes = $result['total_time'] ?? 0;
                                
                                if ($totalMinutes >= 60) {
                                    $hours = floor($totalMinutes / 60);
                                    $minutes = $totalMinutes % 60;
                                    echo "$hours ч $minutes мин";
                                } else {
                                    echo "$totalMinutes мин";
                                }
                            } catch (PDOException $e) {
                                echo '0 мин';
                            }
                            ?>
                        </div>
                        <div class="stat-label">Времени в играх</div>
                        <div class="progress mt-3">
                            <?php
                            // Средняя продолжительность одной игры в минутах
                            $avgTimePerGame = $completedGamesCount > 0 ? round($totalMinutes / $completedGamesCount) : 0;
                            ?>
                            <div class="progress-bar bg-info" role="progressbar" style="width: 100%;" 
                                 aria-valuenow="100" aria-valuemin="0" aria-valuemax="100">
                                Среднее: <?= $avgTimePerGame ?> мин/игра
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-5">
                <!-- График прогресса по уровням -->
                <div class="col-lg-8 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-primary text-white">
                            <h2 class="h5 mb-0"><i class="fas fa-chart-bar me-2"></i>Прогресс по уровням</h2>
                        </div>
                        <div class="card-body">
                            <canvas id="levelProgressChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- График типов игр -->
                <div class="col-lg-4 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-primary text-white">
                            <h2 class="h5 mb-0"><i class="fas fa-chart-pie me-2"></i>Типы игр</h2>
                        </div>
                        <div class="card-body">
                            <canvas id="gameTypesChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-5">
                <!-- График активности -->
                <div class="col-lg-8 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-primary text-white">
                            <h2 class="h5 mb-0"><i class="fas fa-calendar-alt me-2"></i>Активность за последние 7 дней</h2>
                        </div>
                        <div class="card-body">
                            <canvas id="activityChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Последние достижения -->
                <div class="col-lg-4 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-primary text-white">
                            <h2 class="h5 mb-0"><i class="fas fa-medal me-2"></i>Последние достижения</h2>
                        </div>
                        <div class="card-body">
                            <?php if (empty($achievements)): ?>
                                <div class="text-center py-4">
                                    <div class="mb-3"><i class="fas fa-trophy fa-3x text-muted"></i></div>
                                    <p class="mb-0">У вас пока нет достижений.</p>
                                    <p class="text-muted">Продолжайте играть и совершенствоваться!</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($achievements as $achievement): ?>
                                    <div class="achievement-card">
                                        <div class="achievement-icon">
                                            <i class="<?= $achievement['icon'] ?>"></i>
                                        </div>
                                        <div class="achievement-info">
                                            <h6 class="mb-1"><?= htmlspecialchars($achievement['title']) ?></h6>
                                            <p class="mb-1 small"><?= htmlspecialchars($achievement['description']) ?></p>
                                            <div class="achievement-date">
                                                <?= date('d.m.Y H:i', strtotime($achievement['earned_at'])) ?>
                                            </div>
                                        </div>
                                        <div class="achievement-points">
                                            +<?= $achievement['points'] ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <?php if (count($achievements) == 5): ?>
                                    <div class="text-center mt-3">
                                        <a href="achievements.php" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-trophy me-1"></i> Все достижения
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Детальный прогресс по уровням -->
            <div class="card shadow-sm mb-5">
                <div class="card-header bg-primary text-white">
                    <h2 class="h5 mb-0"><i class="fas fa-layer-group me-2"></i>Детальный прогресс по уровням</h2>
                </div>
                <div class="card-body">
                    <?php foreach ($levelStats as $levelId => $stats): ?>
                        <?php if ($stats['total'] > 0): ?>
                            <div class="mb-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <h5><?= htmlspecialchars($stats['title']) ?></h5>
                                    <div>
                                        <span class="badge bg-primary me-1">
                                            <?= $stats['completed'] ?>/<?= $stats['total'] ?> игр
                                        </span>
                                        <span class="badge bg-success">
                                            <?= $stats['points_earned'] ?>/<?= $stats['total_points'] ?> баллов
                                        </span>
                                    </div>
                                </div>
                                
                                <?php $levelPercent = $stats['total'] > 0 ? round(($stats['completed'] / $stats['total']) * 100) : 0; ?>
                                <div class="level-progress-bar">
                                    <div class="progress">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $levelPercent ?>%;" 
                                             aria-valuenow="<?= $levelPercent ?>" aria-valuemin="0" aria-valuemax="100">
                                            <?= $levelPercent ?>%
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <?php 
                                    $levelGames = array_filter($games, function($game) use ($levelId) {
                                        return $game['level_id'] == $levelId;
                                    });
                                    
                                    foreach ($levelGames as $game): 
                                    ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="card h-100 <?= isGameCompleted($progress, $game['id']) ? 'bg-light' : '' ?>">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <h6 class="mb-0"><?= htmlspecialchars($game['title']) ?></h6>
                                                        <?php if (isGameCompleted($progress, $game['id'])): ?>
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check me-1"></i>Завершено
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">
                                                                <i class="fas fa-hourglass-half me-1"></i>Не завершено
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <p class="small text-muted mb-2"><?= htmlspecialchars(truncateText($game['description'], 100)) ?></p>
                                                    <div class="d-flex justify-content-between">
                                                        <span class="badge bg-info">
                                                            <i class="fas fa-trophy me-1"></i><?= $game['points'] ?> баллов
                                                        </span>
                                                        <a href="../games/play.php?id=<?= $game['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-play me-1"></i>Играть
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
        
        <?php include '../includes/footer.php'; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/animations.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // График прогресса по уровням
            const levelCtx = document.getElementById('levelProgressChart').getContext('2d');
            const levelProgressChart = new Chart(levelCtx, {
                type: 'bar',
                data: {
                    labels: [
                        <?php 
                        foreach ($levelStats as $levelId => $stats) {
                            if ($stats['total'] > 0) {
                                echo "'" . addslashes($stats['title']) . "', ";
                            }
                        }
                        ?>
                    ],
                    datasets: [{
                        label: 'Завершено игр',
                        data: [
                            <?php 
                            foreach ($levelStats as $levelId => $stats) {
                                if ($stats['total'] > 0) {
                                    echo $stats['completed'] . ", ";
                                }
                            }
                            ?>
                        ],
                        backgroundColor: 'rgba(78, 84, 200, 0.8)'
                    }, {
                        label: 'Всего игр',
                        data: [
                            <?php 
                            foreach ($levelStats as $levelId => $stats) {
                                if ($stats['total'] > 0) {
                                    echo $stats['total'] . ", ";
                                }
                            }
                            ?>
                        ],
                        backgroundColor: 'rgba(78, 84, 200, 0.3)'
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
            
            // График типов игр
            const typesCtx = document.getElementById('gameTypesChart').getContext('2d');
            const gameTypesChart = new Chart(typesCtx, {
                type: 'doughnut',
                data: {
                    labels: [
                        <?php 
                        foreach ($gameTypeStats as $type => $stats) {
                            if ($stats['total'] > 0) {
                                echo "'" . addslashes($stats['name']) . "', ";
                            }
                        }
                        ?>
                    ],
                    datasets: [{
                        data: [
                            <?php 
                            foreach ($gameTypeStats as $type => $stats) {
                                if ($stats['total'] > 0) {
                                    echo $stats['completed'] . ", ";
                                }
                            }
                            ?>
                        ],
                        backgroundColor: [
                            'rgba(78, 84, 200, 0.8)',
                            'rgba(54, 162, 235, 0.8)',
                            'rgba(255, 206, 86, 0.8)',
                            'rgba(75, 192, 192, 0.8)',
                            'rgba(153, 102, 255, 0.8)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const labels = [
                                        <?php 
                                        foreach ($gameTypeStats as $type => $stats) {
                                            if ($stats['total'] > 0) {
                                                echo "'" . addslashes($stats['name']) . ": " . $stats['completed'] . "/" . $stats['total'] . "', ";
                                            }
                                        }
                                        ?>
                                    ];
                                    return labels[context.dataIndex];
                                }
                            }
                        }
                    }
                }
            });
            
            // График активности
            const activityCtx = document.getElementById('activityChart').getContext('2d');
            const activityChart = new Chart(activityCtx, {
                type: 'bar',
                data: {
                    labels: [
                        <?php 
                        foreach ($activityData as $day) {
                            echo "'" . date('d.m', strtotime($day['date'])) . "', ";
                        }
                        ?>
                    ],
                    datasets: [{
                        label: 'Завершено игр',
                        data: [
                            <?php 
                            foreach ($activityData as $day) {
                                echo $day['games_count'] . ", ";
                            }
                            ?>
                        ],
                        backgroundColor: 'rgba(78, 84, 200, 0.8)',
                        borderColor: 'rgba(78, 84, 200, 1)',
                        borderWidth: 1,
                        order: 2
                    }, {
                        label: 'Набрано баллов',
                        data: [
                            <?php 
                            foreach ($activityData as $day) {
                                echo $day['daily_score'] . ", ";
                            }
                            ?>
                        ],
                        type: 'line',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        pointBackgroundColor: 'rgba(255, 99, 132, 1)',
                        pointBorderColor: '#fff',
                        pointRadius: 5,
                        fill: true,
                        order: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        });
        
        // Вспомогательная функция для обрезки текста
        function truncateText(text, maxLength) {
            if (text.length > maxLength) {
                return text.substring(0, maxLength) + '...';
            }
            return text;
        }
    </script>
</body>
</html>

<?php
// Вспомогательная функция для определения, завершена ли игра
function isGameCompleted($progress, $gameId) {
    foreach ($progress as $p) {
        if ($p['game_id'] == $gameId && $p['is_completed']) {
            return true;
        }
    }
    return false;
}

// Вспомогательная функция для обрезания текста
function truncateText($text, $maxLength) {
    if (strlen($text) > $maxLength) {
        return substr($text, 0, $maxLength) . '...';
    }
    return $text;
}
?> 
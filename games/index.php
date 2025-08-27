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

// Получаем прогресс пользователя
$progress = getUserProgress($pdo, $_SESSION['user_id']);

// Подготавливаем массив для отслеживания прогресса по уровням
$levelProgress = [];
foreach ($levels as $level) {
    $levelProgress[$level['id']] = [
        'total_games' => 0,
        'completed_games' => 0,
        'total_points' => 0,
        'earned_points' => 0,
        'is_unlocked' => $level['required_points'] <= $user['points']
    ];
}

// Получаем все игры и считаем прогресс по уровням
$allGames = [];
try {
    $stmt = $pdo->query("SELECT * FROM games WHERE is_active = 1 ORDER BY level_id, game_order");
    $allGames = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Подсчитываем количество игр на каждом уровне
    foreach ($allGames as $game) {
        $levelId = $game['level_id'];
        $levelProgress[$levelId]['total_games']++;
        $levelProgress[$levelId]['total_points'] += $game['points'];
    }
    
    // Заполняем информацию о завершенных играх
    foreach ($progress as $gameProgress) {
        foreach ($allGames as $game) {
            if ($game['id'] == $gameProgress['game_id'] && $gameProgress['is_completed']) {
                $levelId = $game['level_id'];
                $levelProgress[$levelId]['completed_games']++;
                $levelProgress[$levelId]['earned_points'] += $gameProgress['score'];
            }
        }
    }
} catch (PDOException $e) {
    error_log("Ошибка при получении игр: " . $e->getMessage());
}

// Определяем текущий активный уровень
$currentLevel = null;
foreach ($levels as $level) {
    if ($levelProgress[$level['id']]['is_unlocked']) {
        if ($currentLevel === null || $currentLevel['level_order'] < $level['level_order']) {
            $currentLevel = $level;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Обучающие игры | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/header.php'; ?>
        
        <main class="container py-5">
            <h1 class="display-4 mb-4 text-center animated-text">Обучающие игры</h1>
            <p class="lead text-center mb-5 fade-in">Развивайте свои навыки, выполняйте задания и получайте награды</p>
            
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
                                <span>Прогресс обучения</span>
                                <span class="text-primary">
                                    <?php
                                    $totalGames = array_sum(array_column($levelProgress, 'total_games'));
                                    $completedGames = array_sum(array_column($levelProgress, 'completed_games'));
                                    $progressPercent = $totalGames ? round(($completedGames / $totalGames) * 100) : 0;
                                    echo "$completedGames/$totalGames ($progressPercent%)";
                                    ?>
                                </span>
                            </div>
                            <div class="progress mb-2">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $progressPercent ?>%;" 
                                     aria-valuenow="<?= $progressPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="../profile/progress.php" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-chart-line me-1"></i> Подробная статистика
                                </a>
                                <a href="../profile/achievements.php" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-medal me-1"></i> Мои достижения
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Уровни обучения -->
            <h2 class="h3 mb-4 fade-in">Уровни обучения</h2>
            
            <div class="row">
                <?php foreach ($levels as $level): ?>
                    <?php 
                    $isUnlocked = $levelProgress[$level['id']]['is_unlocked'];
                    $progress = $levelProgress[$level['id']]['total_games'] ? 
                        round(($levelProgress[$level['id']]['completed_games'] / $levelProgress[$level['id']]['total_games']) * 100) : 0;
                    ?>
                    <div class="col-lg-4 col-md-6 mb-4 fade-in delay-cascade">
                        <div class="card h-100 shadow-sm <?= $isUnlocked ? '' : 'bg-light' ?>">
                            <div class="card-header <?= $isUnlocked ? 'bg-primary text-white' : 'bg-secondary text-white' ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><?= htmlspecialchars($level['title']) ?></h5>
                                    <?php if ($isUnlocked): ?>
                                        <span class="badge bg-light text-primary">Доступно</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            <i class="fas fa-lock me-1"></i> 
                                            Требуется <?= $level['required_points'] ?> баллов
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <p class="card-text"><?= htmlspecialchars($level['description']) ?></p>
                                
                                <div class="mb-3">
                                    <div class="progress-label">
                                        <span>Прогресс уровня</span>
                                        <span class="text-primary">
                                            <?= $levelProgress[$level['id']]['completed_games'] ?>/<?= $levelProgress[$level['id']]['total_games'] ?>
                                            (<?= $progress ?>%)
                                        </span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar <?= $isUnlocked ? 'bg-primary' : 'bg-secondary' ?>" 
                                             role="progressbar" style="width: <?= $progress ?>%;" 
                                             aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-trophy me-1"></i> 
                                        <?= $levelProgress[$level['id']]['earned_points'] ?>/<?= $levelProgress[$level['id']]['total_points'] ?> баллов
                                    </small>
                                    
                                    <?php if ($isUnlocked): ?>
                                        <a href="level.php?id=<?= $level['id'] ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-play me-1"></i> Играть
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-secondary btn-sm" disabled>
                                            <i class="fas fa-lock me-1"></i> Заблокировано
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Рекомендуемый следующий шаг -->
            <?php if ($currentLevel): ?>
                <?php
                // Получаем игры текущего уровня
                $currentLevelGames = [];
                $nextGame = null;
                
                try {
                    $stmt = $pdo->prepare("SELECT * FROM games WHERE level_id = :level_id AND is_active = 1 ORDER BY game_order");
                    $stmt->execute(['level_id' => $currentLevel['id']]);
                    $currentLevelGames = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Ищем следующую незавершенную игру
                    foreach ($currentLevelGames as $game) {
                        $isCompleted = false;
                        if (is_array($progress)) {  // Проверяем, что $progress - массив
                            foreach ($progress as $p) {
                                if ($p['game_id'] == $game['id'] && $p['is_completed']) {
                                    $isCompleted = true;
                                    break;
                                }
                            }
                        }
                        
                        if (!$isCompleted) {
                            $nextGame = $game;
                            break;
                        }
                    }
                } catch (PDOException $e) {
                    error_log("Ошибка при поиске следующей игры: " . $e->getMessage());
                }
                ?>
                
                <?php if ($nextGame): ?>
                <div class="card shadow-sm mt-5">
                    <div class="card-header bg-success text-white">
                        <h3 class="h5 mb-0"><i class="fas fa-lightbulb me-2"></i>Рекомендуемый следующий шаг</h3>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4><?= htmlspecialchars($nextGame['title']) ?></h4>
                                <p class="mb-0"><?= htmlspecialchars($nextGame['description']) ?></p>
                                <div class="mt-3">
                                    <span class="badge bg-primary me-2">
                                        <i class="fas fa-layer-group me-1"></i> 
                                        <?= htmlspecialchars($currentLevel['title']) ?>
                                    </span>
                                    <span class="badge bg-success me-2">
                                        <i class="fas fa-trophy me-1"></i> 
                                        <?= $nextGame['points'] ?> баллов
                                    </span>
                                    <span class="badge bg-info">
                                        <i class="fas fa-clock me-1"></i> 
                                        <?= $nextGame['duration'] ? ($nextGame['duration'] / 60) . ' мин' : 'Без ограничений' ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                <a href="play.php?id=<?= $nextGame['id'] ?>" class="btn btn-success btn-lg pulse-animation">
                                    <i class="fas fa-play me-2"></i> Начать сейчас
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
        
        <?php include '../includes/footer.php'; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/animations.js"></script>
</body>
</html> 
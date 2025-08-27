<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Получаем топ пользователей по очкам
$users = [];
try {
    $stmt = $pdo->query("SELECT id, username, firstname, lastname, avatar, points, level FROM users ORDER BY points DESC, level DESC LIMIT 20");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Ошибка при получении рейтинга: " . $e->getMessage());
}

// Получение данных текущего пользователя
$currentUserRank = 0;
$currentUser = null;

if (isLoggedIn()) {
    $currentUser = getUserData($pdo);
    
    // Определяем ранг текущего пользователя
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) + 1 as rank FROM users WHERE points > (SELECT points FROM users WHERE id = :user_id)");
        $stmt->execute(['user_id' => $_SESSION['user_id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $currentUserRank = $result['rank'];
    } catch (PDOException $e) {
        error_log("Ошибка при определении ранга пользователя: " . $e->getMessage());
    }
}

// Получение количества достижений для каждого пользователя
$userAchievements = [];
try {
    $stmt = $pdo->query("
        SELECT user_id, COUNT(*) as achievement_count 
        FROM user_achievements 
        GROUP BY user_id
    ");
    $achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($achievements as $achievement) {
        $userAchievements[$achievement['user_id']] = $achievement['achievement_count'];
    }
} catch (PDOException $e) {
    error_log("Ошибка при получении достижений: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Рейтинг пользователей | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .leaderboard-table th, 
        .leaderboard-table td {
            vertical-align: middle;
        }
        
        .rank-cell {
            width: 70px;
            text-align: center;
        }
        
        .rank-badge {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            color: white;
            font-weight: bold;
        }
        
        .rank-1 {
            background: linear-gradient(135deg, #FFD700, #FFA500);
            box-shadow: 0 0 10px rgba(255, 215, 0, 0.7);
        }
        
        .rank-2 {
            background: linear-gradient(135deg, #C0C0C0, #A9A9A9);
            box-shadow: 0 0 10px rgba(192, 192, 192, 0.7);
        }
        
        .rank-3 {
            background: linear-gradient(135deg, #CD7F32, #8B4513);
            box-shadow: 0 0 10px rgba(205, 127, 50, 0.7);
        }
        
        .rank-default {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .avatar-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
        }
        
        .avatar-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .achievement-badge {
            font-size: 0.8rem;
            margin-left: 5px;
        }
        
        .current-user-row {
            background-color: rgba(78, 84, 200, 0.1);
            box-shadow: 0 0 5px rgba(78, 84, 200, 0.3);
        }
        
        .stats-card {
            text-align: center;
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stats-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            display: inline-block;
            width: 70px;
            height: 70px;
            line-height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }
        
        .stats-title {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: #333;
        }
        
        .stats-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/header.php'; ?>
        
        <main class="container py-5">
            <h1 class="display-4 mb-4 text-center animated-text">Рейтинг пользователей</h1>
            <p class="lead text-center mb-5 fade-in">Соревнуйтесь с коллегами и поднимайтесь на вершину рейтинга</p>
            
            <!-- Общая статистика -->
            <div class="row mb-5">
                <div class="col-md-3 mb-4 mb-md-0 fade-in delay-1">
                    <div class="stats-card h-100">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3 class="stats-title">Всего участников</h3>
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
                            $result = $stmt->fetch(PDO::FETCH_ASSOC);
                            echo '<div class="stats-value counter" data-target="'.$result['count'].'">'.$result['count'].'</div>';
                        } catch (PDOException $e) {
                            echo '<div class="stats-value">-</div>';
                        }
                        ?>
                    </div>
                </div>
                <div class="col-md-3 mb-4 mb-md-0 fade-in delay-2">
                    <div class="stats-card h-100">
                        <div class="stats-icon">
                            <i class="fas fa-gamepad"></i>
                        </div>
                        <h3 class="stats-title">Пройдено игр</h3>
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM user_progress WHERE is_completed = 1");
                            $result = $stmt->fetch(PDO::FETCH_ASSOC);
                            echo '<div class="stats-value counter" data-target="'.$result['count'].'">'.$result['count'].'</div>';
                        } catch (PDOException $e) {
                            echo '<div class="stats-value">-</div>';
                        }
                        ?>
                    </div>
                </div>
                <div class="col-md-3 mb-4 mb-md-0 fade-in delay-3">
                    <div class="stats-card h-100">
                        <div class="stats-icon">
                            <i class="fas fa-medal"></i>
                        </div>
                        <h3 class="stats-title">Получено наград</h3>
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM user_achievements");
                            $result = $stmt->fetch(PDO::FETCH_ASSOC);
                            echo '<div class="stats-value counter" data-target="'.$result['count'].'">'.$result['count'].'</div>';
                        } catch (PDOException $e) {
                            echo '<div class="stats-value">-</div>';
                        }
                        ?>
                    </div>
                </div>
                <div class="col-md-3 mb-4 mb-md-0 fade-in delay-4">
                    <div class="stats-card h-100">
                        <div class="stats-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <h3 class="stats-title">Очков набрано</h3>
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT SUM(points) as sum FROM users");
                            $result = $stmt->fetch(PDO::FETCH_ASSOC);
                            echo '<div class="stats-value counter" data-target="'.$result['sum'].'">'.$result['sum'].'</div>';
                        } catch (PDOException $e) {
                            echo '<div class="stats-value">-</div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <?php if (isLoggedIn() && $currentUser): ?>
            <!-- Информация о текущем пользователе -->
            <div class="card mb-5 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h2 class="h4 mb-0">Ваше место в рейтинге</h2>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            <div class="rank-badge <?= $currentUserRank <= 3 ? 'rank-' . $currentUserRank : 'rank-default' ?>">
                                <?= $currentUserRank ?>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted">место</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="user-info">
                                <div class="avatar-circle">
                                    <img src="<?= $currentUser['avatar'] ? $currentUser['avatar'] : 'assets/img/default-avatar.png' ?>" alt="Аватар">
                                </div>
                                <div>
                                    <h5 class="mb-0"><?= htmlspecialchars($currentUser['username']) ?></h5>
                                    <small class="text-muted">
                                        <?= $currentUser['firstname'] ? htmlspecialchars($currentUser['firstname'] . ' ' . $currentUser['lastname']) : 'Участник' ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="row g-2">
                                <div class="col-4 text-center">
                                    <div class="p-2 border rounded">
                                        <div class="h4 mb-0"><?= $currentUser['level'] ?></div>
                                        <small class="text-muted">Уровень</small>
                                    </div>
                                </div>
                                <div class="col-4 text-center">
                                    <div class="p-2 border rounded">
                                        <div class="h4 mb-0"><?= $currentUser['points'] ?></div>
                                        <small class="text-muted">Очки</small>
                                    </div>
                                </div>
                                <div class="col-4 text-center">
                                    <div class="p-2 border rounded">
                                        <div class="h4 mb-0"><?= $userAchievements[$currentUser['id']] ?? 0 ?></div>
                                        <small class="text-muted">Награды</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2 text-end">
                            <a href="profile/index.php" class="btn btn-outline-primary">
                                <i class="fas fa-user me-1"></i> Профиль
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Таблица рейтинга -->
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="h4 mb-0">Таблица лидеров</h2>
                        <div>
                            <span class="badge bg-light text-primary">Обновлено: <?= date('d.m.Y H:i') ?></span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover leaderboard-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="rank-cell">Место</th>
                                    <th>Пользователь</th>
                                    <th>Уровень</th>
                                    <th>Очки</th>
                                    <th>Награды</th>
                                    <th>Статус</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $index => $user): ?>
                                <?php $isCurrentUser = isLoggedIn() && $user['id'] == $_SESSION['user_id']; ?>
                                <tr class="<?= $isCurrentUser ? 'current-user-row' : '' ?>">
                                    <td class="rank-cell">
                                        <?php if ($index < 3): ?>
                                            <div class="rank-badge rank-<?= $index + 1 ?>">
                                                <?= $index + 1 ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="rank-badge rank-default">
                                                <?= $index + 1 ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <div class="avatar-circle">
                                                <img src="<?= $user['avatar'] ? $user['avatar'] : 'assets/img/default-avatar.png' ?>" alt="Аватар">
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?= htmlspecialchars($user['username']) ?></div>
                                                <small class="text-muted">
                                                    <?= $user['firstname'] ? htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) : 'Участник' ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">Уровень <?= $user['level'] ?></span>
                                    </td>
                                    <td>
                                        <span class="fw-bold"><?= $user['points'] ?></span>
                                    </td>
                                    <td>
                                        <div>
                                            <?php 
                                            $achievementCount = $userAchievements[$user['id']] ?? 0;
                                            if ($achievementCount > 0): 
                                            ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-medal me-1"></i><?= $achievementCount ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">Нет наград</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        try {
                                            $stmt = $pdo->prepare("SELECT last_activity FROM statistics WHERE user_id = :user_id");
                                            $stmt->execute(['user_id' => $user['id']]);
                                            $stat = $stmt->fetch(PDO::FETCH_ASSOC);
                                            
                                            if ($stat && $stat['last_activity']) {
                                                $lastActivity = strtotime($stat['last_activity']);
                                                $now = time();
                                                $diff = $now - $lastActivity;
                                                
                                                if ($diff < 300) { // 5 минут
                                                    echo '<span class="badge bg-success"><i class="fas fa-circle me-1"></i>Онлайн</span>';
                                                } elseif ($diff < 86400) { // 24 часа
                                                    echo '<span class="badge bg-warning"><i class="far fa-clock me-1"></i>Сегодня</span>';
                                                } else {
                                                    echo '<span class="badge bg-secondary"><i class="far fa-calendar-alt me-1"></i>' . date('d.m.Y', $lastActivity) . '</span>';
                                                }
                                            } else {
                                                echo '<span class="badge bg-secondary"><i class="fas fa-question-circle me-1"></i>Не активен</span>';
                                            }
                                        } catch (PDOException $e) {
                                            echo '<span class="badge bg-secondary"><i class="fas fa-question-circle me-1"></i>Не активен</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="fas fa-info-circle me-2"></i>Нет данных для отображения
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
        
        <?php include 'includes/footer.php'; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/animations.js"></script>
</body>
</html> 
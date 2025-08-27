<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Проверяем, авторизован ли пользователь
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$success = '';
$error = '';
$user = getUserData($pdo);

// Обработка формы обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверка CSRF-токена
    if (!validateToken($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности. Пожалуйста, попробуйте еще раз.';
    } else {
        $firstname = cleanInput($_POST['firstname'] ?? '');
        $lastname = cleanInput($_POST['lastname'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Проверяем, заполнены ли обязательные поля
        if (empty($email)) {
            $error = 'Email не может быть пустым.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Пожалуйста, введите корректный email адрес.';
        } else {
            try {
                // Проверяем, существует ли пользователь с таким email (кроме текущего пользователя)
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email AND id != :user_id");
                $stmt->execute([
                    'email' => $email,
                    'user_id' => $_SESSION['user_id']
                ]);
                
                if ($stmt->fetchColumn() > 0) {
                    $error = 'Пользователь с таким email уже существует.';
                } else {
                    // Если пользователь хочет изменить пароль
                    if (!empty($currentPassword) && !empty($newPassword)) {
                        // Проверяем текущий пароль
                        if (!password_verify($currentPassword, $user['password'])) {
                            $error = 'Текущий пароль введен неверно.';
                        } elseif (strlen($newPassword) < 6) {
                            $error = 'Новый пароль должен содержать не менее 6 символов.';
                        } elseif ($newPassword !== $confirmPassword) {
                            $error = 'Пароли не совпадают.';
                        } else {
                            // Хешируем новый пароль
                            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                            
                            // Обновляем профиль пользователя с новым паролем
                            $stmt = $pdo->prepare("UPDATE users SET 
                                    firstname = :firstname, 
                                    lastname = :lastname, 
                                    email = :email, 
                                    password = :password 
                                    WHERE id = :user_id");
                            $stmt->execute([
                                'firstname' => $firstname,
                                'lastname' => $lastname,
                                'email' => $email,
                                'password' => $hashedPassword,
                                'user_id' => $_SESSION['user_id']
                            ]);
                            
                            $success = 'Профиль успешно обновлен, включая пароль.';
                        }
                    } else {
                        // Обновляем профиль пользователя без изменения пароля
                        $stmt = $pdo->prepare("UPDATE users SET 
                                firstname = :firstname, 
                                lastname = :lastname, 
                                email = :email 
                                WHERE id = :user_id");
                        $stmt->execute([
                            'firstname' => $firstname,
                            'lastname' => $lastname,
                            'email' => $email,
                            'user_id' => $_SESSION['user_id']
                        ]);
                        
                        $success = 'Профиль успешно обновлен.';
                    }
                    
                    // Обновляем данные пользователя после изменений
                    $user = getUserData($pdo);
                }
            } catch (PDOException $e) {
                $error = 'Ошибка при обновлении профиля. Пожалуйста, попробуйте позже.';
                error_log("Ошибка обновления профиля: " . $e->getMessage());
            }
        }
    }
}

// Получаем статистику пользователя
$statistics = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM statistics WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $statistics = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Ошибка получения статистики: " . $e->getMessage());
}

// Получаем прогресс пользователя
$progress = getUserProgress($pdo, $_SESSION['user_id']);
$completedGames = 0;
foreach ($progress as $game) {
    if ($game['is_completed']) {
        $completedGames++;
    }
}

// Получаем достижения пользователя
$achievements = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.* 
        FROM achievements a
        JOIN user_achievements ua ON a.id = ua.achievement_id
        WHERE ua.user_id = :user_id
        ORDER BY ua.achieved_at DESC
    ");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Ошибка получения достижений: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой профиль | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/header.php'; ?>
        
        <main class="container py-5">
            <div class="profile-header text-center">
                <img src="<?= $user['avatar'] ? $user['avatar'] : '../assets/img/default-avatar.png' ?>" alt="Аватар" class="profile-avatar">
                <h1 class="display-5 mb-0"><?= htmlspecialchars($user['username']) ?></h1>
                <p class="lead"><?= $user['firstname'] ? htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) : 'Участник обучения' ?></p>
                <div class="badges mt-3">
                    <span class="badge bg-primary">Уровень <?= $user['level'] ?></span>
                    <span class="badge bg-success"><?= $user['points'] ?> баллов</span>
                    <span class="badge bg-info"><?= count($achievements) ?> достижений</span>
                </div>
            </div>
            
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Статистика</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Завершено заданий
                                    <span class="badge bg-primary rounded-pill"><?= $completedGames ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Всего баллов
                                    <span class="badge bg-success rounded-pill"><?= $user['points'] ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Текущий уровень
                                    <span class="badge bg-info rounded-pill"><?= $user['level'] ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Дата регистрации
                                    <span class="text-muted"><?= date('d.m.Y', strtotime($user['created_at'])) ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Последняя активность
                                    <span class="text-muted"><?= $statistics ? date('d.m.Y H:i', strtotime($statistics['last_activity'])) : 'Нет данных' ?></span>
                                </li>
                            </ul>
                            
                            <div class="mt-4">
                                <a href="progress.php" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-tasks me-2"></i>Подробный прогресс
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Редактировать профиль</h5>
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
                                            <input type="text" class="form-control" id="firstname" name="firstname" placeholder="Имя" value="<?= htmlspecialchars($user['firstname'] ?? '') ?>">
                                            <label for="firstname">Имя</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating mb-3">
                                            <input type="text" class="form-control" id="lastname" name="lastname" placeholder="Фамилия" value="<?= htmlspecialchars($user['lastname'] ?? '') ?>">
                                            <label for="lastname">Фамилия</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control" id="email" name="email" placeholder="Email" value="<?= htmlspecialchars($user['email']) ?>" required>
                                    <label for="email">Email*</label>
                                </div>
                                
                                <h5 class="mb-3 mt-4">Изменить пароль</h5>
                                
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control" id="current_password" name="current_password" placeholder="Текущий пароль">
                                    <label for="current_password">Текущий пароль</label>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-floating mb-3">
                                            <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Новый пароль">
                                            <label for="new_password">Новый пароль</label>
                                            <small class="form-text text-muted">Не менее 6 символов</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating mb-3">
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Подтверждение пароля">
                                            <label for="confirm_password">Подтверждение пароля</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary mt-3">
                                    <i class="fas fa-save me-2"></i>Сохранить изменения
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <?php if (!empty($achievements)): ?>
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-medal me-2"></i>Последние достижения</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach (array_slice($achievements, 0, 3) as $achievement): ?>
                                <div class="col-md-4 text-center mb-3">
                                    <div class="achievement-badge">
                                        <i class="fas <?= $achievement['icon'] ?>"></i>
                                    </div>
                                    <h5 class="mt-2"><?= htmlspecialchars($achievement['title']) ?></h5>
                                    <p class="text-muted small"><?= htmlspecialchars($achievement['description']) ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="text-center mt-3">
                                <a href="achievements.php" class="btn btn-outline-primary">
                                    <i class="fas fa-trophy me-2"></i>Все достижения
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
        
        <?php include '../includes/footer.php'; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/animations.js"></script>
</body>
</html> 
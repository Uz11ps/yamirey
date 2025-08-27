<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Если пользователь уже авторизован, перенаправляем на главную
if (isLoggedIn()) {
    redirect('/');
}

$error = '';
$success = '';

// Обработка формы входа
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверка CSRF-токена
    if (!validateToken($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности. Пожалуйста, попробуйте еще раз.';
    } else {
        $username = cleanInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Пожалуйста, заполните все поля.';
        } else {
            try {
                // Поиск пользователя по имени пользователя или email
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username OR email = :email");
                $stmt->execute([
                    'username' => $username,
                    'email' => $username
                ]);

                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password'])) {
                    // Сохраняем данные пользователя в сессии
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    // Обновляем время последней активности
                    $stmt = $pdo->prepare("INSERT INTO statistics (user_id, last_activity) 
                            VALUES (:user_id, NOW()) 
                            ON DUPLICATE KEY UPDATE last_activity = NOW()");
                    $stmt->execute(['user_id' => $user['id']]);
                    
                    // Перенаправляем на главную страницу
                    redirect('/');
                } else {
                    $error = 'Неверное имя пользователя или пароль.';
                }
            } catch (PDOException $e) {
                $error = 'Ошибка при входе в систему. Пожалуйста, попробуйте позже.';
                error_log("Ошибка входа: " . $e->getMessage());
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
    <title>Вход | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/header.php'; ?>
        
        <main class="container py-5">
            <div class="row">
                <div class="col-md-6 mx-auto">
                    <div class="card shadow-lg border-0">
                        <div class="card-header bg-primary text-white">
                            <h3 class="mb-0 text-center">Вход в систему</h3>
                        </div>
                        <div class="card-body p-5">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?= $error ?></div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success"><?= $success ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" class="login-form">
                                <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                                
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="username" name="username" placeholder="Имя пользователя или Email" required>
                                    <label for="username">Имя пользователя или Email</label>
                                </div>
                                
                                <div class="form-floating mb-4">
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Пароль" required>
                                    <label for="password">Пароль</label>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                        <label class="form-check-label" for="remember">Запомнить меня</label>
                                    </div>
                                    <a href="reset-password.php" class="text-primary">Забыли пароль?</a>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100 mb-4 py-3">
                                    <i class="fas fa-sign-in-alt me-2"></i>Войти
                                </button>
                                
                                <div class="text-center">
                                    <p>Нет аккаунта? <a href="register.php" class="text-primary">Зарегистрироваться</a></p>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        
        <?php include '../includes/footer.php'; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/animations.js"></script>
</body>
</html> 
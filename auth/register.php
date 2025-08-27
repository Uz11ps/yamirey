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

// Обработка формы регистрации
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверка CSRF-токена
    if (!validateToken($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности. Пожалуйста, попробуйте еще раз.';
    } else {
        // Получаем и очищаем данные формы
        $username = cleanInput($_POST['username'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $firstname = cleanInput($_POST['firstname'] ?? '');
        $lastname = cleanInput($_POST['lastname'] ?? '');
        
        // Валидация данных
        if (empty($username) || empty($email) || empty($password) || empty($confirmPassword)) {
            $error = 'Пожалуйста, заполните все обязательные поля.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $error = 'Имя пользователя должно содержать от 3 до 50 символов.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Пожалуйста, введите корректный email адрес.';
        } elseif (strlen($password) < 6) {
            $error = 'Пароль должен содержать не менее 6 символов.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Пароли не совпадают.';
        } else {
            try {
                // Проверяем, существует ли пользователь с таким именем или email
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :username OR email = :email");
                $stmt->execute([
                    'username' => $username,
                    'email' => $email
                ]);
                
                if ($stmt->fetchColumn() > 0) {
                    $error = 'Пользователь с таким именем или email уже существует.';
                } else {
                    // Хешируем пароль
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Добавляем пользователя в базу данных
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, firstname, lastname) 
                            VALUES (:username, :email, :password, :firstname, :lastname)");
                    $stmt->execute([
                        'username' => $username,
                        'email' => $email,
                        'password' => $hashedPassword,
                        'firstname' => $firstname,
                        'lastname' => $lastname
                    ]);
                    
                    $userId = $pdo->lastInsertId();
                    
                    // Инициализируем статистику пользователя
                    $stmt = $pdo->prepare("INSERT INTO statistics (user_id, last_activity) VALUES (:user_id, NOW())");
                    $stmt->execute(['user_id' => $userId]);
                    
                    $success = 'Регистрация успешно завершена! Теперь вы можете войти в систему.';
                }
            } catch (PDOException $e) {
                $error = 'Ошибка при регистрации. Пожалуйста, попробуйте позже.';
                error_log("Ошибка регистрации: " . $e->getMessage());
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
    <title>Регистрация | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/header.php'; ?>
        
        <main class="container py-5">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card shadow-lg border-0">
                        <div class="card-header bg-primary text-white">
                            <h3 class="mb-0 text-center">Регистрация нового пользователя</h3>
                        </div>
                        <div class="card-body p-5">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?= $error ?></div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success"><?= $success ?></div>
                                <div class="text-center mt-4">
                                    <a href="login.php" class="btn btn-primary">Войти в систему</a>
                                </div>
                            <?php else: ?>
                                <form method="POST" class="register-form">
                                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <input type="text" class="form-control" id="username" name="username" placeholder="Имя пользователя" required>
                                                <label for="username">Имя пользователя*</label>
                                                <small class="form-text text-muted">Должно содержать от 3 до 50 символов</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
                                                <label for="email">Email*</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <input type="password" class="form-control" id="password" name="password" placeholder="Пароль" required>
                                                <label for="password">Пароль*</label>
                                                <small class="form-text text-muted">Не менее 6 символов</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Подтверждение пароля" required>
                                                <label for="confirm_password">Подтверждение пароля*</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <input type="text" class="form-control" id="firstname" name="firstname" placeholder="Имя">
                                                <label for="firstname">Имя</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <input type="text" class="form-control" id="lastname" name="lastname" placeholder="Фамилия">
                                                <label for="lastname">Фамилия</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-check mb-4">
                                        <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                        <label class="form-check-label" for="terms">
                                            Я согласен с <a href="../terms.php" target="_blank">условиями использования</a> и <a href="../privacy.php" target="_blank">политикой конфиденциальности</a>
                                        </label>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100 mb-4 py-3">
                                        <i class="fas fa-user-plus me-2"></i>Зарегистрироваться
                                    </button>
                                    
                                    <div class="text-center">
                                        <p>Уже есть аккаунт? <a href="login.php" class="text-primary">Войти</a></p>
                                    </div>
                                </form>
                            <?php endif; ?>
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
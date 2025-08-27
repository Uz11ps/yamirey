<?php
session_start();
require_once '../includes/functions.php';

// Обновляем время последней активности, если пользователь авторизован
if (isset($_SESSION['user_id'])) {
    require_once '../config/database.php';
    
    try {
        $stmt = $pdo->prepare("UPDATE statistics SET last_activity = NOW() WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $_SESSION['user_id']]);
    } catch (PDOException $e) {
        error_log("Ошибка при обновлении активности: " . $e->getMessage());
    }
}

// Очищаем все сессионные данные
$_SESSION = array();

// Уничтожаем куки сессии
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Уничтожаем сессию
session_destroy();

// Перенаправляем на страницу входа
redirect('/auth/login.php'); 
<?php
/**
 * Очистка входных данных
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Проверка авторизации пользователя
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Редирект на указанную страницу
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * Получение данных авторизованного пользователя
 */
function getUserData($pdo, $userId = null) {
    $id = $userId ?? $_SESSION['user_id'] ?? null;
    
    if (!$id) return null;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Ошибка при получении данных пользователя: " . $e->getMessage());
        return null;
    }
}

/**
 * Проверка роли пользователя
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Вывод сообщения об ошибке
 */
function errorMessage($message) {
    return '<div class="alert alert-danger">' . $message . '</div>';
}

/**
 * Вывод сообщения об успехе
 */
function successMessage($message) {
    return '<div class="alert alert-success">' . $message . '</div>';
}

/**
 * Генерация токена для формы
 */
function generateToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Проверка валидности токена
 */
function validateToken($token) {
    return isset($_SESSION['csrf_token']) && $_SESSION['csrf_token'] === $token;
}

/**
 * Получение уровней обучения
 */
function getLevels($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM levels ORDER BY level_order");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Ошибка при получении уровней: " . $e->getMessage());
        return [];
    }
}

/**
 * Получение игровых заданий по уровню
 */
function getGamesByLevel($pdo, $levelId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM games WHERE level_id = :level_id ORDER BY game_order");
        $stmt->execute(['level_id' => $levelId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Ошибка при получении игр: " . $e->getMessage());
        return [];
    }
}

/**
 * Получение прогресса пользователя
 */
function getUserProgress($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM user_progress WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Ошибка при получении прогресса: " . $e->getMessage());
        return [];
    }
} 
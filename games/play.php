<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Проверяем, авторизован ли пользователь
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Получаем ID игры
$gameId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$gameId) {
    redirect('/games/index.php');
}

// Получаем данные игры
$game = null;
try {
    $stmt = $pdo->prepare("SELECT g.*, l.title as level_title FROM games g 
                           JOIN levels l ON g.level_id = l.id 
                           WHERE g.id = :id AND g.is_active = 1");
    $stmt->execute(['id' => $gameId]);
    $game = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$game) {
        redirect('/games/index.php');
    }
    
    // Проверяем, доступен ли пользователю этот уровень
    $stmt = $pdo->prepare("SELECT required_points FROM levels WHERE id = :level_id");
    $stmt->execute(['level_id' => $game['level_id']]);
    $level = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT points FROM users WHERE id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user['points'] < $level['required_points']) {
        redirect('/games/index.php');
    }
    
    // Инициализируем или обновляем запись о прогрессе
    $stmt = $pdo->prepare("
        INSERT INTO user_progress (user_id, game_id, attempts, last_attempt_at) 
        VALUES (:user_id, :game_id, 1, NOW()) 
        ON DUPLICATE KEY UPDATE 
            attempts = attempts + 1, 
            last_attempt_at = NOW()
    ");
    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'game_id' => $gameId
    ]);
    
    // Получаем текущий прогресс пользователя
    $stmt = $pdo->prepare("SELECT * FROM user_progress WHERE user_id = :user_id AND game_id = :game_id");
    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'game_id' => $gameId
    ]);
    $progress = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Ошибка при получении игры: " . $e->getMessage());
    redirect('/games/index.php');
}

// Обработка отправки формы (завершение игры)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверка CSRF-токена
    if (!validateToken($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности. Пожалуйста, попробуйте еще раз.';
    } else {
        $score = isset($_POST['score']) ? (int)$_POST['score'] : 0;
        $completion_time = isset($_POST['completion_time']) ? (int)$_POST['completion_time'] : 0;
        
        try {
            // Обновляем прогресс пользователя
            $stmt = $pdo->prepare("
                UPDATE user_progress 
                SET score = :score, 
                    completion_time = :completion_time, 
                    is_completed = 1 
                WHERE user_id = :user_id AND game_id = :game_id
            ");
            $stmt->execute([
                'score' => $score,
                'completion_time' => $completion_time,
                'user_id' => $_SESSION['user_id'],
                'game_id' => $gameId
            ]);
            
            // Если игра не была ранее завершена, начисляем баллы
            if (!$progress['is_completed']) {
                // Обновляем баллы пользователя
                $stmt = $pdo->prepare("UPDATE users SET points = points + :points WHERE id = :user_id");
                $stmt->execute([
                    'points' => $score,
                    'user_id' => $_SESSION['user_id']
                ]);
                
                // Обновляем статистику
                $stmt = $pdo->prepare("
                    UPDATE statistics 
                    SET total_points = total_points + :points,
                        total_time = total_time + :time,
                        completed_games = completed_games + 1
                    WHERE user_id = :user_id
                ");
                $stmt->execute([
                    'points' => $score,
                    'time' => $completion_time,
                    'user_id' => $_SESSION['user_id']
                ]);
                
                // Проверяем достижения
                // Например, "Первые шаги" - первая завершенная игра
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM user_progress 
                    WHERE user_id = :user_id AND is_completed = 1
                ");
                $stmt->execute(['user_id' => $_SESSION['user_id']]);
                $completedGames = $stmt->fetchColumn();
                
                if ($completedGames == 1) {
                    // Получаем ID достижения "Первые шаги"
                    $stmt = $pdo->prepare("SELECT id FROM achievements WHERE title = 'Первые шаги'");
                    $stmt->execute();
                    $achievementId = $stmt->fetchColumn();
                    
                    if ($achievementId) {
                        // Добавляем достижение пользователю
                        $stmt = $pdo->prepare("
                            INSERT IGNORE INTO user_achievements (user_id, achievement_id) 
                            VALUES (:user_id, :achievement_id)
                        ");
                        $stmt->execute([
                            'user_id' => $_SESSION['user_id'],
                            'achievement_id' => $achievementId
                        ]);
                    }
                }
                
                // Перенаправляем на страницу с результатами
                redirect('/games/result.php?id=' . $gameId . '&score=' . $score);
            } else {
                // Игра уже была завершена ранее
                redirect('/games/result.php?id=' . $gameId . '&score=' . $score . '&replay=1');
            }
        } catch (PDOException $e) {
            error_log("Ошибка при сохранении результатов: " . $e->getMessage());
        }
    }
}

// Декодируем содержимое игры
$gameContent = json_decode($game['content'], true);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($game['title']) ?> | Игровой обучающий веб-сервис</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        /* Дополнительные стили для игры */
        .game-container {
            padding: 20px;
            border-radius: var(--border-radius);
            background-color: white;
            box-shadow: var(--box-shadow);
            min-height: 400px;
        }
        
        .timer {
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        .question-container {
            margin-bottom: 2rem;
        }
        
        .option {
            display: block;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: var(--border-radius);
            background-color: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .option:hover {
            background-color: #e9ecef;
            transform: translateY(-3px);
        }
        
        .option.selected {
            background-color: #4e73df;
            color: white;
        }
        
        .option.correct {
            background-color: #1cc88a;
            color: white;
        }
        
        .option.incorrect {
            background-color: #e74a3b;
            color: white;
        }
        
        .progress-bar {
            transition: width 0.3s ease;
        }
        
        .timer-container {
            display: flex;
            align-items: center;
        }
        
        .timer-icon {
            font-size: 1.5rem;
            margin-right: 0.5rem;
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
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
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($game['title']) ?></li>
                </ol>
            </nav>
            
            <!-- Заголовок игры -->
            <div class="mb-4">
                <h1 class="h2 mb-2"><?= htmlspecialchars($game['title']) ?></h1>
                <p class="text-muted"><?= htmlspecialchars($game['description']) ?></p>
            </div>
            
            <!-- Панель информации об игре -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="timer-container">
                                        <i class="fas fa-clock timer-icon text-primary"></i>
                                        <span class="timer" id="timer">00:00</span>
                                    </div>
                                    <div class="ms-4">
                                        <span class="badge bg-primary">
                                            <i class="fas fa-trophy me-1"></i> 
                                            <?= $game['points'] ?> баллов
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="progress">
                                    <div class="progress-bar bg-primary" role="progressbar" id="progress-bar" style="width: 0%;" 
                                         aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <button class="btn btn-outline-danger" id="exit-btn">
                                <i class="fas fa-times me-1"></i> Выйти
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Контейнер игры -->
            <div class="game-container" id="game-container">
                <!-- Здесь будет отображаться содержимое игры -->
                <div class="text-center">
                    <p class="lead">Загрузка игры...</p>
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Загрузка...</span>
                    </div>
                </div>
            </div>
            
            <!-- Форма для отправки результатов -->
            <form id="result-form" method="POST" class="d-none">
                <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                <input type="hidden" name="score" id="score-input" value="0">
                <input type="hidden" name="completion_time" id="completion-time-input" value="0">
            </form>
        </main>
        
        <?php include '../includes/footer.php'; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Глобальные переменные
        let currentQuestion = 0;
        let score = 0;
        let totalQuestions = 0;
        let startTime = new Date();
        let timer;
        let questions = [];
        
        // Инициализация игры
        document.addEventListener('DOMContentLoaded', function() {
            // Получаем данные игры из PHP
            const gameType = "<?= $game['type'] ?>";
            const gameContent = <?= json_encode($gameContent) ?>;
            
            // Обработчик для кнопки выхода
            document.getElementById('exit-btn').addEventListener('click', function() {
                if (confirm('Вы уверены, что хотите выйти? Прогресс будет потерян.')) {
                    window.location.href = '/games/index.php';
                }
            });
            
            // Запускаем соответствующую игру в зависимости от типа
            switch (gameType) {
                case 'quiz':
                    initQuiz(gameContent);
                    break;
                case 'memory':
                    // initMemoryGame(gameContent);
                    break;
                case 'puzzle':
                    // initPuzzleGame(gameContent);
                    break;
                case 'simulation':
                    // initSimulationGame(gameContent);
                    break;
                default:
                    showError('Неизвестный тип игры');
            }
            
            // Запускаем таймер
            startTimer();
        });
        
        // Функция для инициализации викторины
        function initQuiz(content) {
            questions = content.questions || [];
            totalQuestions = questions.length;
            
            if (totalQuestions === 0) {
                showError('Отсутствуют вопросы для викторины');
                return;
            }
            
            // Показываем первый вопрос
            showQuestion(currentQuestion);
        }
        
        // Функция для отображения вопроса
        function showQuestion(index) {
            if (index >= totalQuestions) {
                finishGame();
                return;
            }
            
            const question = questions[index];
            const gameContainer = document.getElementById('game-container');
            
            // Обновляем прогресс-бар
            const progressPercentage = ((index + 1) / totalQuestions) * 100;
            document.getElementById('progress-bar').style.width = progressPercentage + '%';
            document.getElementById('progress-bar').setAttribute('aria-valuenow', progressPercentage);
            
            // Создаем HTML для вопроса
            let html = `
                <div class="question-container">
                    <h3 class="mb-4">${index + 1}. ${question.text}</h3>
                    <div class="options-container">
            `;
            
            // Добавляем варианты ответов
            question.options.forEach((option, optionIndex) => {
                html += `
                    <div class="option" data-index="${optionIndex}">
                        ${option}
                    </div>
                `;
            });
            
            html += `
                    </div>
                </div>
            `;
            
            // Отображаем вопрос
            gameContainer.innerHTML = html;
            
            // Добавляем обработчики событий для вариантов ответов
            const options = document.querySelectorAll('.option');
            options.forEach(option => {
                option.addEventListener('click', function() {
                    selectOption(this, index);
                });
            });
        }
        
        // Функция для обработки выбора варианта ответа
        function selectOption(selectedOption, questionIndex) {
            const question = questions[questionIndex];
            const optionIndex = parseInt(selectedOption.getAttribute('data-index'));
            const correctIndex = question.correctIndex;
            
            // Отмечаем выбранный вариант
            selectedOption.classList.add('selected');
            
            // Проверяем правильность ответа
            if (optionIndex === correctIndex) {
                selectedOption.classList.add('correct');
                score += 10; // Начисляем баллы за правильный ответ
            } else {
                selectedOption.classList.add('incorrect');
                
                // Показываем правильный вариант
                const options = document.querySelectorAll('.option');
                options[correctIndex].classList.add('correct');
            }
            
            // Блокируем выбор других вариантов
            const allOptions = document.querySelectorAll('.option');
            allOptions.forEach(option => {
                option.style.pointerEvents = 'none';
            });
            
            // Переходим к следующему вопросу через 1.5 секунды
            setTimeout(() => {
                currentQuestion++;
                showQuestion(currentQuestion);
            }, 1500);
        }
        
        // Функция для запуска таймера
        function startTimer() {
            timer = setInterval(updateTimer, 1000);
        }
        
        // Функция обновления таймера
        function updateTimer() {
            const now = new Date();
            const elapsedSeconds = Math.floor((now - startTime) / 1000);
            const minutes = Math.floor(elapsedSeconds / 60);
            const seconds = elapsedSeconds % 60;
            
            document.getElementById('timer').textContent = 
                (minutes < 10 ? '0' + minutes : minutes) + ':' + 
                (seconds < 10 ? '0' + seconds : seconds);
        }
        
        // Функция завершения игры
        function finishGame() {
            clearInterval(timer);
            
            const elapsedSeconds = Math.floor((new Date() - startTime) / 1000);
            
            // Рассчитываем финальный балл (можно добавить дополнительные бонусы)
            const finalScore = Math.max(0, score);
            
            // Заполняем форму результатами
            document.getElementById('score-input').value = finalScore;
            document.getElementById('completion-time-input').value = elapsedSeconds;
            
            // Отображаем финальный экран
            const gameContainer = document.getElementById('game-container');
            gameContainer.innerHTML = `
                <div class="text-center py-5">
                    <h2 class="mb-4">Игра завершена!</h2>
                    <div class="display-1 mb-4">
                        <i class="fas fa-trophy text-warning"></i>
                    </div>
                    <p class="lead mb-4">Ваш результат: <strong>${finalScore}</strong> баллов</p>
                    <p class="mb-4">Время: ${formatTime(elapsedSeconds)}</p>
                    <button id="submit-btn" class="btn btn-primary btn-lg">
                        <i class="fas fa-check me-2"></i>Сохранить результат
                    </button>
                </div>
            `;
            
            // Добавляем обработчик для кнопки сохранения результата
            document.getElementById('submit-btn').addEventListener('click', function() {
                document.getElementById('result-form').submit();
            });
        }
        
        // Вспомогательная функция для форматирования времени
        function formatTime(seconds) {
            const minutes = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return (minutes < 10 ? '0' + minutes : minutes) + ':' + 
                   (secs < 10 ? '0' + secs : secs);
        }
        
        // Функция отображения ошибки
        function showError(message) {
            const gameContainer = document.getElementById('game-container');
            gameContainer.innerHTML = `
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    ${message}
                </div>
                <div class="text-center mt-4">
                    <a href="/games/index.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i>Вернуться к списку игр
                    </a>
                </div>
            `;
        }
    </script>
</body>
</html> 
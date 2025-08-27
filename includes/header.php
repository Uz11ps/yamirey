<header class="header">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="/">
                <i class="fas fa-graduation-cap me-2"></i>
                <span class="fw-bold">ИгроУчёба</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/"><i class="fas fa-home me-1"></i> Главная</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/about.php"><i class="fas fa-info-circle me-1"></i> О сервисе</a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/games/index.php"><i class="fas fa-gamepad me-1"></i> Обучение</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/leaderboard.php"><i class="fas fa-trophy me-1"></i> Рейтинг</a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/contact.php"><i class="fas fa-envelope me-1"></i> Контакты</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <?php if (isLoggedIn()): ?>
                        <?php 
                        $userData = getUserData($pdo);
                        $userAvatar = $userData['avatar'] ? $userData['avatar'] : 'assets/img/default-avatar.png';
                        ?>
                        <div class="dropdown">
                            <a class="btn btn-outline-light dropdown-toggle d-flex align-items-center" href="#" role="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="<?= $userAvatar ?>" class="rounded-circle me-2" width="32" height="32" alt="Аватар">
                                <span><?= htmlspecialchars($userData['username']) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li><a class="dropdown-item" href="/profile/index.php"><i class="fas fa-user me-2"></i> Профиль</a></li>
                                <li><a class="dropdown-item" href="/profile/progress.php"><i class="fas fa-chart-line me-2"></i> Прогресс</a></li>
                                <li><a class="dropdown-item" href="/profile/achievements.php"><i class="fas fa-medal me-2"></i> Достижения</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="/auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Выйти</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="/auth/login.php" class="btn btn-outline-light me-2"><i class="fas fa-sign-in-alt me-1"></i> Вход</a>
                        <a href="/auth/register.php" class="btn btn-light"><i class="fas fa-user-plus me-1"></i> Регистрация</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header> 
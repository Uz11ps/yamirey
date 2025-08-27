<div align="center">

# 🎮 Yamirey - Игровой обучающий веб-сервис

[![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

*Инновационная платформа для корпоративного обучения через игровые механики*

[🚀 Демо](#demo) • [📖 Документация](#installation) • [🛠️ Установка](#installation) • [🤝 Участие](#contributing)

</div>

---

## 📋 О проекте

**Yamirey** — это современный игровой обучающий веб-сервис, разработанный для повышения эффективности корпоративного обучения. Платформа использует игровые механики для создания увлекательного и запоминающегося образовательного опыта.

### 🎯 Ключевые особенности

<table>
<tr>
<td width="50%">

#### 🔐 Безопасность
- Надежная система авторизации
- Защита пользовательских данных
- Безопасные сессии

#### 🎮 Игровые механики
- Интерактивные викторины
- Система достижений
- Рейтинги и соревнования

</td>
<td width="50%">

#### 📊 Аналитика
- Детальная статистика прогресса
- Отчеты по успеваемости
- Визуализация данных

#### 👥 Управление пользователями
- Персональные профили
- Система ролей
- Групповое обучение

</td>
</tr>
</table>

## 🛠️ Технологический стек

<div align="center">

| Backend | Frontend | База данных | Инструменты |
|---------|----------|-------------|-------------|
| ![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat-square&logo=php&logoColor=white) | ![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white) | ![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white) | ![Git](https://img.shields.io/badge/Git-F05032?style=flat-square&logo=git&logoColor=white) |
| PHP 7.4+ | ![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=flat-square&logo=css3&logoColor=white) | | ![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=flat-square&logo=bootstrap&logoColor=white) |
| | ![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat-square&logo=javascript&logoColor=black) | | ![jQuery](https://img.shields.io/badge/jQuery-0769AD?style=flat-square&logo=jquery&logoColor=white) |
| | ![GSAP](https://img.shields.io/badge/GSAP-88CE02?style=flat-square&logo=greensock&logoColor=white) | | ![Font Awesome](https://img.shields.io/badge/Font_Awesome-528DD7?style=flat-square&logo=fontawesome&logoColor=white) |

</div>

## 🚀 Быстрый старт

### Системные требования

- **PHP**: 7.4 или выше
- **MySQL**: 5.7 или выше  
- **Веб-сервер**: Apache или Nginx
- **Расширения PHP**: PDO, PDO_MySQL, JSON

### 📦 Установка

1. **Клонируйте репозиторий**
   ```bash
   git clone https://github.com/Uz11ps/yamirey.git
   cd yamirey
   ```

2. **Настройте базу данных**
   ```bash
   # Создайте базу данных MySQL
   mysql -u root -p -e "CREATE DATABASE yamirey_db;"
   ```

3. **Настройте конфигурацию**
   ```php
   // config/database.php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_username');
   define('DB_PASSWORD', 'your_password');
   define('DB_NAME', 'yamirey_db');
   ```

4. **Запустите установку**
   ```
   http://your-domain.com/install/
   ```

5. **Войдите в систему**
   - Логин: `admin`
   - Пароль: `admin123`

> ⚠️ **Важно**: Измените пароль администратора после первого входа!

## 📁 Структура проекта

```
yamirey/
├── 📁 assets/              # Статические ресурсы
│   ├── 🎨 css/            # Стили
│   ├── 🖼️ img/            # Изображения
│   └── ⚡ js/             # JavaScript
├── 🔐 auth/               # Авторизация
├── ⚙️ config/             # Конфигурация
├── 🎮 games/              # Игровые модули
├── 📄 includes/           # Общие компоненты
├── 🛠️ install/           # Установка
├── 👤 profile/            # Профили пользователей
├── 📊 leaderboard.php     # Таблица лидеров
├── 📞 contact.php         # Контакты
├── ℹ️ about.php           # О проекте
└── 🏠 index.php           # Главная страница
```

## 🎮 Функциональность

### Для учащихся
- ✅ Прохождение интерактивных курсов
- 🏆 Получение достижений и наград
- 📈 Отслеживание личного прогресса
- 🥇 Участие в рейтингах

### Для администраторов
- 👥 Управление пользователями
- 📚 Создание обучающего контента
- 📊 Просмотр аналитики и отчетов
- ⚙️ Настройка системы

## 🤝 Участие в разработке

Мы приветствуем вклад в развитие проекта! 

1. Сделайте Fork репозитория
2. Создайте ветку для новой функции (`git checkout -b feature/AmazingFeature`)
3. Зафиксируйте изменения (`git commit -m 'Add some AmazingFeature'`)
4. Отправьте в ветку (`git push origin feature/AmazingFeature`)
5. Откройте Pull Request

## 📄 Лицензия

Этот проект распространяется под лицензией MIT. Подробности в файле [LICENSE](LICENSE).

## 📞 Контакты

- **GitHub**: [@Uz11ps](https://github.com/Uz11ps)
- **Проект**: [Yamirey](https://github.com/Uz11ps/yamirey)

---

<div align="center">

**Сделано с ❤️ для эффективного обучения**

⭐ Поставьте звезду, если проект был полезен!

</div> 
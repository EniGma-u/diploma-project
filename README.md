# webtest-client

This template should help get you started developing with Vue 3 in Vite.

## Recommended IDE Setup

[VSCode](https://code.visualstudio.com/) + [Volar](https://marketplace.visualstudio.com/items?itemName=Vue.volar) (and disable Vetur).

## Customize configuration

See [Vite Configuration Reference](https://vite.dev/config/).

## Project Setup

```sh
npm install
## Быстрый и понятный Quickstart (Windows + Laragon)
Ниже — минимально необходимые шаги, чтобы запустить проект локально и быстро проверить функциональность.

1) Скачайте и подготовьте репозиторий

```powershell
cd C:\laragon\www
git clone <repo-url> webtest-client
cd webtest-client
```

2) Установите зависимости фронтенда

```bash
npm install
```

3) Подключите базу данных

- В Laragon (или XAMPP) запустите MySQL и Apache/Nginx.
- Создайте базу данных `webtest` (через phpMyAdmin или MySQL CLI):

```sql
CREATE DATABASE webtest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE webtest;

CREATE TABLE users (
	id INT AUTO_INCREMENT PRIMARY KEY,
	username VARCHAR(100) NOT NULL UNIQUE,
	password VARCHAR(255) NOT NULL,
	role VARCHAR(20) DEFAULT 'user',
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE courses (
	id INT AUTO_INCREMENT PRIMARY KEY,
	title VARCHAR(255) NOT NULL,
	description TEXT,
	author_id INT,
	category VARCHAR(100),
	image_url VARCHAR(512),
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE topics (
	id INT AUTO_INCREMENT PRIMARY KEY,
	course_id INT NOT NULL,
	title VARCHAR(255) NOT NULL,
	description TEXT,
	time_limit INT DEFAULT 10
);

CREATE TABLE questions (
	id INT AUTO_INCREMENT PRIMARY KEY,
	topic_id INT NOT NULL,
	question TEXT NOT NULL,
	question_type VARCHAR(50) DEFAULT 'single_choice',
	answer_1 TEXT,
	answer_2 TEXT,
	answer_3 TEXT,
	answer_4 TEXT,
	correct_answer VARCHAR(50)
);

CREATE TABLE results (
	id INT AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	topic_id INT NOT NULL,
	score INT,
	total INT,
	completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

4) Настройте подключение к БД

- Откройте `api/db.php` и при необходимости измените параметры подключения (`$host`, `$db`, `$user`, `$pass`).

5) Настройка ключей и AI (рекомендация)

- В `api/ai_generate.php` и `api/ai_explain.php` сейчас указан API-ключ прямо в файле. Для безопасности создайте `api/config.php` и поместите туда ключи, затем подключите его в этих файлах.

Пример `api/config.php`:

```php
<?php
define('GLM_API_KEY', 'ваш_ключ_здесь');
?>
```

и в `ai_generate.php` замените строку `$apiKey = "...";` на `require 'config.php'; $apiKey = GLM_API_KEY;`.

6) Запустите фронтенд (Vite)

```bash
npm run dev
```

- Vite запустится (обычно на `http://localhost:5173`). Через браузер откройте указанный адрес.
- Если вы хотите, чтобы фронтенд отправлял запросы по относительному пути `/api`, можно настроить прокси в `vite.config.js`.

7) Запустите/проверьте PHP API

- Для простоты разместите проект в каталоге веб-сервера (например, `C:/laragon/www/webtest-client`) чтобы API был доступен по `http://localhost/webtest/api/`.
- Проверьте в браузере `http://localhost/webtest/api/get_courses.php` — должен вернуться JSON (даже если пустой массив).

8) Создайте администратора

- Зарегистрируйте аккаунт через UI, затем в базе данных выполните:

```sql
UPDATE users SET role = 'admin' WHERE username = 'ваш_логин';
```

9) Быстрая проверка работы теста

- Создайте курс и тему через админку или напрямую через SQL, затем добавьте пару вопросов.
- Зайдите в `Dashboard` → откройте курс → запустите тест.

## Простые решения проблем
- CORS: если API отвечает с ошибкой CORS — проверьте заголовки в PHP-файлах (в проекте они уже добавлены в большинстве скриптов).
- Неправильные пути API: проверьте, чтобы `http://localhost/webtest/api/` соответствовал реальному пути на вашем локальном сервере.
- PHP-ошибки: включите лог ошибок или посмотрите лог Apache/Nginx.

## Развертывание в продакшн (кратко)

- Соберите фронтенд: `npm run build`.
- Разместите `dist/` на веб-сервере (nginx/apache) и настройте сервер так, чтобы `api/` php-скрипты исполнялись PHP-интерпретатором.
- Обязательно вынесите все секреты (API-ключи, пароли) в защищённое хранилище или переменные окружения.

## Что ещё я могу сделать
- Создать SQL-дамп с тестовыми данными
- Добавить Postman-коллекцию для всех API
- Вынести конфиги (API-ключи) в `.env` и добавить примеры файлов

Если хотите — сделаю любое из перечисленного. 

### Compile and Hot-Reload for Development

```sh
npm run dev
```

### Compile and Minify for Production

```sh
npm run build
```

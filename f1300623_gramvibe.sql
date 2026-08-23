-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 10.0.204.202
-- Время создания: Авг 23 2026 г., 00:45
-- Версия сервера: 8.0.37-29
-- Версия PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `f1300623_gramvibe`
--

-- --------------------------------------------------------

--
-- Структура таблицы `achievements`
--

CREATE TABLE `achievements` (
  `id` int NOT NULL,
  `slug` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '?',
  `condition_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `condition_value` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `achievements`
--

INSERT INTO `achievements` (`id`, `slug`, `name`, `description`, `icon`, `condition_type`, `condition_value`) VALUES
(1, 'first_post', 'Первый пост', 'Опубликуй свой первый пост', '?', 'posts_count', 1),
(2, 'ten_likes', 'Любимчик', 'Получи 10 лайков на свои посты', '❤️', 'likes_received', 10),
(3, 'arena_winner', 'Воин', 'Выиграй 5 боёв на арене', '⚔️', 'battles_won', 5),
(4, 'week_streak', 'Неделя огня', 'Заходи 7 дней подряд', '?', 'streak_days', 7),
(5, 'level_5', 'Прокачанный', 'Достигни 5 уровня миньона', '?', 'car_level', 5),
(6, 'hundred_vibe', 'Вайбовый', 'Накопи 100 Vibe очков', '✨', 'coins', 100),
(7, 'ten_posts', 'Автор', 'Опубликуй 10 постов', '✍️', 'posts_count', 10),
(8, 'fifty_likes', 'Звезда', 'Получи 50 лайков на свои посты', '🌟', 'likes_received', 50),
(9, 'chatterbox', 'Болтун', 'Отправь 50 сообщений', '💬', 'messages_sent', 50),
(10, 'commenter', 'Собеседник', 'Напиши 20 комментариев', '💭', 'comments_count', 20),
(11, 'arena_legend', 'Легенда арены', 'Выиграй 25 боёв', '👑', 'battles_won', 25),
(12, 'level_10', 'Повелитель драконов', 'Достигни 10 уровня миньона', '🐲', 'car_level', 10),
(13, 'rich', 'Богач', 'Накопи 200 GV-Coin', '💰', 'coins', 200),
(14, 'month_streak', 'Ветеран', 'Заходи 30 дней подряд', '🗓️', 'streak_days', 30),
(51, '', 'Коллекционер', 'Собери 5 разных машин', '', 'cars_collected', 5);

-- --------------------------------------------------------

--
-- Структура таблицы `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int NOT NULL,
  `admin_id` int NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` varchar(50) DEFAULT NULL,
  `target_id` int DEFAULT NULL,
  `details` text,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `admin_logs`
--

INSERT INTO `admin_logs` (`id`, `admin_id`, `action`, `target_type`, `target_id`, `details`, `ip`, `created_at`) VALUES
(1, 14, 'delete_user', 'user', 24, NULL, '89.110.1.185', '2026-08-21 14:01:35'),
(2, 14, 'save_case', 'case', 1, NULL, '89.110.1.185', '2026-08-21 14:01:56'),
(3, 14, 'save_settings', NULL, NULL, NULL, '89.110.1.185', '2026-08-21 14:02:57'),
(4, 14, 'give_coins', 'user', 25, '+0', '89.110.1.185', '2026-08-21 14:03:14'),
(5, 14, 'give_coins', 'user', 14, '+1000000', '89.110.1.185', '2026-08-21 14:03:23'),
(6, 14, 'set_level', 'user', 23, 'lvl 0', '89.110.1.185', '2026-08-21 14:17:22'),
(7, 14, 'set_level', 'user', 26, 'lvl 1000', '89.110.1.185', '2026-08-21 14:17:29'),
(8, 14, 'delete_post', 'post', 15, NULL, '89.110.1.185', '2026-08-21 14:19:02'),
(9, 14, 'delete_post', 'post', 13, NULL, '89.110.1.185', '2026-08-21 14:19:05'),
(10, 14, 'broadcast', NULL, NULL, 'to 3 users', '89.110.1.185', '2026-08-21 14:23:50'),
(11, 14, 'give_coins', 'user', 14, '+150', '89.110.1.185', '2026-08-21 14:33:12'),
(12, 14, 'give_energy', 'user', 14, '+999', '89.110.1.185', '2026-08-21 14:33:32'),
(13, 14, 'set_level', 'user', 14, 'lvl 25', '89.110.1.185', '2026-08-21 15:01:37');

-- --------------------------------------------------------

--
-- Структура таблицы `ai_opponents`
--

CREATE TABLE `ai_opponents` (
  `id` int NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emoji` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `difficulty` enum('easy','medium','hard','legend','boss') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `power_mult` decimal(3,2) DEFAULT '1.00',
  `reward_mult` decimal(3,2) DEFAULT '1.00',
  `description` text COLLATE utf8mb4_unicode_ci,
  `min_player_level` int DEFAULT '1',
  `color` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '#22c55e'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `ai_opponents`
--

INSERT INTO `ai_opponents` (`id`, `name`, `emoji`, `difficulty`, `power_mult`, `reward_mult`, `description`, `min_player_level`, `color`) VALUES
(46, 'Черепаха Тони', '????', 'easy', 0.70, 0.80, 'Медленный, но упорный. Идеален для новичков.', 1, '#22c55e'),
(47, 'Таксист Боб', '????', 'easy', 0.80, 0.90, 'Знает все короткие пути.', 1, '#22c55e'),
(48, 'Гонщик Макс', '????️', 'medium', 1.00, 1.00, 'Стандартный соперник. Честная гонка.', 2, '#f59e0b'),
(49, 'Дрифтер Кей', '????', 'medium', 1.10, 1.10, 'Мастер заносов.', 3, '#f59e0b'),
(50, 'Профи Алекс', '????', 'hard', 1.30, 1.50, 'Быстрый и точный. Ошибок не прощает.', 5, '#f97316'),
(51, 'Тень Нина', '????', 'hard', 1.40, 1.60, 'Появляется из ниоткуда.', 6, '#f97316'),
(52, 'Легенда Виктор', '????', 'legend', 1.60, 2.00, 'Непобеждённый чемпион 10 сезонов.', 8, '#a855f7'),
(53, 'Фантом', '????', 'legend', 1.70, 2.20, 'Никто не видел его лицо.', 9, '#a855f7'),
(54, 'БОСС: Кибер-Зверь', '????', 'boss', 2.00, 3.00, 'Машина из будущего. Победишь — станешь легендой.', 12, '#ef4444');

-- --------------------------------------------------------

--
-- Структура таблицы `battles`
--

CREATE TABLE `battles` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `opponent_id` int NOT NULL,
  `winner_id` int NOT NULL,
  `energy_spent` int NOT NULL DEFAULT '10',
  `energy_gained` int NOT NULL DEFAULT '0',
  `coins_gained` int NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `cars`
--

CREATE TABLE `cars` (
  `user_id` int NOT NULL,
  `car_type` enum('sedan','suv','taxi','pickup','sport','police','f1','firetruck','cyber','ufo','drift','monster') DEFAULT 'sedan',
  `name` varchar(50) DEFAULT 'Мой Седан',
  `level` int DEFAULT '1',
  `fuel` int DEFAULT '100',
  `condition_pct` int DEFAULT '100',
  `exp` int DEFAULT '0',
  `power_bonus` int DEFAULT '0',
  `color` varchar(20) DEFAULT '#ffffff',
  `wins` int DEFAULT '0',
  `losses` int DEFAULT '0',
  `races_total` int DEFAULT '0',
  `win_streak` int DEFAULT '0',
  `best_streak` int DEFAULT '0',
  `last_fueled` datetime DEFAULT CURRENT_TIMESTAMP,
  `chosen` tinyint(1) NOT NULL DEFAULT '0',
  `image` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `cars`
--

INSERT INTO `cars` (`user_id`, `car_type`, `name`, `level`, `fuel`, `condition_pct`, `exp`, `power_bonus`, `color`, `wins`, `losses`, `races_total`, `win_streak`, `best_streak`, `last_fueled`, `chosen`, `image`) VALUES
(14, 'suv', 'Toyota RAV4', 3, 48, 59, 20, 855, '#ffffff', 50, 19, 69, 0, 13, '2026-08-22 00:49:56', 1, NULL),
(23, 'sedan', 'LADA Vesta Sport', 0, 100, 100, 0, 0, '#ffffff', 0, 0, 0, 0, 0, '2026-08-20 00:57:38', 1, NULL),
(25, 'sedan', 'Мой Седан', 1, 100, 100, 0, 0, '#ffffff', 0, 0, 0, 0, 0, '2026-08-20 22:18:32', 0, NULL),
(26, 'police', 'Dodge Charger Pursuit', 1, 100, 100, 104, 0, '#ffffff', 56, 30, 86, 0, 8, '2026-08-21 14:36:28', 0, NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `car_inventory`
--

CREATE TABLE `car_inventory` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `car_type` enum('sedan','suv','taxi','pickup','sport','police','f1','firetruck','cyber','ufo','drift','monster') DEFAULT NULL,
  `rarity` enum('common','rare','epic','legendary','mythic') DEFAULT NULL,
  `level` int DEFAULT '1',
  `tuning` int NOT NULL DEFAULT '0',
  `obtained_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `is_active` tinyint DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `car_inventory`
--

INSERT INTO `car_inventory` (`id`, `user_id`, `car_type`, `rarity`, `level`, `tuning`, `obtained_at`, `is_active`) VALUES
(1, 1, 'sedan', 'common', 6, 0, '2026-08-19 23:22:09', 1),
(2, 2, 'sedan', 'common', 19, 0, '2026-08-19 23:22:09', 1),
(3, 3, 'sedan', 'common', 2, 0, '2026-08-19 23:22:09', 1),
(4, 4, 'sedan', 'common', 1, 0, '2026-08-19 23:22:09', 1),
(5, 5, 'sedan', 'common', 5, 0, '2026-08-19 23:22:09', 1),
(6, 7, 'sedan', 'common', 2, 0, '2026-08-19 23:22:09', 1),
(7, 8, 'sedan', 'common', 2, 0, '2026-08-19 23:22:09', 1),
(8, 9, 'sedan', 'common', 1, 0, '2026-08-19 23:25:26', 1),
(10, 9, 'suv', 'common', 1, 0, '2026-08-19 23:32:23', 0),
(11, 14, 'sedan', 'common', 1, 0, '2026-08-19 23:43:01', 0),
(13, 14, 'pickup', 'rare', 1, 1075, '2026-08-20 00:08:37', 0),
(15, 23, 'sedan', 'common', 1, 0, '2026-08-20 00:57:38', 1),
(16, 24, 'sedan', 'common', 1, 0, '2026-08-20 00:58:04', 1),
(19, 14, 'suv', 'common', 1, 920, '2026-08-20 01:13:14', 1),
(20, 14, 'drift', 'rare', 1, 0, '2026-08-20 17:10:27', 0),
(21, 25, 'sedan', 'common', 1, 5, '2026-08-20 22:18:32', 1),
(22, 26, 'sedan', 'common', 1, 0, '2026-08-20 23:26:04', 0),
(23, 26, 'drift', 'rare', 1, 0, '2026-08-21 00:03:38', 0),
(24, 26, 'police', 'epic', 1, 95, '2026-08-21 00:08:39', 1),
(25, 26, 'sport', 'epic', 1, 0, '2026-08-21 14:33:46', 0),
(26, 26, 'suv', 'common', 1, 0, '2026-08-21 14:34:04', 0);

-- --------------------------------------------------------

--
-- Структура таблицы `cases`
--

CREATE TABLE `cases` (
  `id` int NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` int DEFAULT NULL,
  `rarity_weights` json DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `icon` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT '?'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `cases`
--

INSERT INTO `cases` (`id`, `name`, `price`, `rarity_weights`, `description`, `icon`) VALUES
(1, 'Стартовый кейс', 50, '{\"epic\": 10, \"rare\": 25, \"common\": 60, \"mythic\": 1, \"legendary\": 4}', '', '????'),
(2, 'Гоночный кейс', 150, '{\"epic\": 30, \"rare\": 60, \"mythic\": 1, \"legendary\": 9}', 'Редкие и эпические тачки', '????'),
(3, 'Элитный кейс', 400, '{\"epic\": 50, \"mythic\": 15, \"legendary\": 35}', 'Только лучшее из лучшего', '????');

-- --------------------------------------------------------

--
-- Структура таблицы `case_opens`
--

CREATE TABLE `case_opens` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `case_id` int DEFAULT NULL,
  `car_type` varchar(20) DEFAULT NULL,
  `rarity` varchar(20) DEFAULT NULL,
  `was_duplicate` tinyint DEFAULT '0',
  `coins_refund` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `case_opens`
--

INSERT INTO `case_opens` (`id`, `user_id`, `case_id`, `car_type`, `rarity`, `was_duplicate`, `coins_refund`, `created_at`) VALUES
(1, 9, 1, 'suv', 'common', 0, 0, '2026-08-19 23:32:23'),
(2, 14, 1, 'pickup', 'rare', 0, 0, '2026-08-20 00:08:37'),
(3, 14, 1, 'suv', 'common', 0, 0, '2026-08-20 01:13:14'),
(4, 14, 1, 'sedan', 'common', 1, 10, '2026-08-20 01:13:20'),
(5, 14, 1, 'drift', 'rare', 0, 0, '2026-08-20 17:10:27'),
(6, 14, 1, 'suv', 'common', 1, 10, '2026-08-20 17:10:35'),
(7, 26, 2, 'drift', 'rare', 0, 0, '2026-08-21 00:03:38'),
(8, 26, 3, 'police', 'epic', 0, 0, '2026-08-21 00:08:39'),
(9, 14, 2, 'drift', 'rare', 1, 30, '2026-08-21 13:18:37'),
(10, 26, 1, 'sport', 'epic', 0, 0, '2026-08-21 14:33:46'),
(11, 26, 1, 'sport', 'epic', 1, 80, '2026-08-21 14:33:53'),
(12, 26, 1, 'suv', 'common', 0, 0, '2026-08-21 14:34:04');

-- --------------------------------------------------------

--
-- Структура таблицы `comments`
--

CREATE TABLE `comments` (
  `id` int NOT NULL,
  `post_id` int NOT NULL,
  `user_id` int NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `daily_logins`
--

CREATE TABLE `daily_logins` (
  `user_id` int NOT NULL,
  `login_date` date NOT NULL,
  `streak` int NOT NULL DEFAULT '1',
  `rewarded` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `daily_logins`
--

INSERT INTO `daily_logins` (`user_id`, `login_date`, `streak`, `rewarded`) VALUES
(14, '2026-08-19', 1, 1),
(14, '2026-08-20', 2, 1),
(14, '2026-08-21', 3, 1),
(14, '2026-08-22', 4, 1),
(23, '2026-08-20', 1, 1),
(25, '2026-08-20', 1, 1),
(26, '2026-08-20', 1, 1),
(26, '2026-08-21', 2, 1),
(26, '2026-08-22', 3, 1);

-- --------------------------------------------------------

--
-- Структура таблицы `friends`
--

CREATE TABLE `friends` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `friend_id` int NOT NULL,
  `status` enum('pending','accepted') DEFAULT 'pending',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `friends`
--

INSERT INTO `friends` (`id`, `user_id`, `friend_id`, `status`, `created_at`) VALUES
(3, 14, 26, 'accepted', '2026-08-21 14:10:03');

-- --------------------------------------------------------

--
-- Структура таблицы `messages`
--

CREATE TABLE `messages` (
  `id` int NOT NULL,
  `sender_id` int NOT NULL,
  `receiver_id` int NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `media_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `media_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sticker_id` int DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `content`, `media_type`, `media_url`, `sticker_id`, `is_read`, `created_at`) VALUES
(41, 25, 14, '', 'video', 'video_25_1787253625_662e809e.webm', NULL, 1, '2026-08-20 19:20:25'),
(42, 25, 14, '', 'sticker', NULL, 2, 1, '2026-08-20 19:20:44'),
(43, 25, 14, 'Машинами сузил себе круг потенциальных пользователей', NULL, NULL, NULL, 1, '2026-08-20 19:24:14'),
(44, 14, 25, 'Я же делаю что-то уникальное', NULL, NULL, NULL, 0, '2026-08-20 20:18:46'),
(45, 26, 14, 'У меня сайт криво отображается', NULL, NULL, NULL, 1, '2026-08-20 21:26:24'),
(46, 26, 14, 'Перезаход решает', NULL, NULL, NULL, 1, '2026-08-20 21:26:55'),
(47, 26, 14, 'Ну почти', NULL, NULL, NULL, 1, '2026-08-20 21:27:04'),
(48, 14, 26, 'Тебе уведомление пришло?', NULL, NULL, NULL, 1, '2026-08-21 11:29:14'),
(49, 14, 26, 'бля че двоится то', NULL, NULL, NULL, 1, '2026-08-21 11:29:21'),
(50, 26, 14, 'ну приходят', NULL, NULL, NULL, 1, '2026-08-21 11:30:43'),
(51, 26, 14, 'не показывает, че там в уведомлении', NULL, NULL, NULL, 1, '2026-08-21 11:30:56'),
(52, 26, 14, 'просто есть', NULL, NULL, NULL, 1, '2026-08-21 11:30:59'),
(53, 14, 26, 'я понял', NULL, NULL, NULL, 1, '2026-08-21 11:32:03'),
(54, 14, 26, 'хост херово держит', NULL, NULL, NULL, 1, '2026-08-21 11:32:12'),
(55, 14, 26, 'ты тут чтоли', NULL, NULL, NULL, 1, '2026-08-21 11:44:30'),
(56, 14, 26, 'ебать', NULL, NULL, NULL, 1, '2026-08-21 11:44:33'),
(57, 14, 26, '4 раза аж', NULL, NULL, NULL, 1, '2026-08-21 11:44:37'),
(58, 26, 14, 'че 4 раза?', NULL, NULL, NULL, 1, '2026-08-21 11:44:54'),
(59, 14, 26, 'сообщение по 4 раза кидается', NULL, NULL, NULL, 1, '2026-08-21 11:45:07'),
(60, 14, 26, 'только что было', NULL, NULL, NULL, 1, '2026-08-21 11:45:12'),
(61, 26, 14, 'а, не видел чет', NULL, NULL, NULL, 1, '2026-08-21 11:45:22'),
(62, 14, 26, 'щас буду чат обновлять', NULL, NULL, NULL, 1, '2026-08-21 11:45:32'),
(63, 26, 14, 'эу блять', NULL, NULL, NULL, 1, '2026-08-21 11:46:05'),
(64, 26, 14, 'а во', NULL, NULL, NULL, 1, '2026-08-21 11:46:08'),
(65, 26, 14, '\"слишком много запросов\"', NULL, NULL, NULL, 1, '2026-08-21 11:46:17'),
(66, 14, 26, 'ты видимо часто кликал по тюнингу', NULL, NULL, NULL, 1, '2026-08-21 11:46:24'),
(67, 26, 14, 'какому тюнингу, я сообщение пытался тебе отправить', NULL, NULL, NULL, 1, '2026-08-21 11:47:21'),
(68, 26, 14, 'кстати уровень слетает у машины, когда меняешь на другую', NULL, NULL, NULL, 1, '2026-08-21 11:48:13'),
(69, 14, 26, 'я этим и занимаюсь', NULL, NULL, NULL, 1, '2026-08-21 11:48:27'),
(70, 14, 26, '', 'sticker', NULL, 2, 1, '2026-08-21 11:54:41'),
(71, 14, 26, 'fddf', NULL, NULL, NULL, 1, '2026-08-21 11:54:44'),
(72, 14, 26, 'fsd', NULL, NULL, NULL, 1, '2026-08-21 11:54:45'),
(73, 14, 26, 'fsd', NULL, NULL, NULL, 1, '2026-08-21 11:54:47'),
(74, 14, 26, 'weq', NULL, NULL, NULL, 1, '2026-08-21 11:54:49'),
(75, 14, 26, '213123', NULL, NULL, NULL, 1, '2026-08-21 11:54:51'),
(76, 14, 26, '', 'sticker', '', 48, 1, '2026-08-21 12:38:52'),
(77, 14, 26, '', 'sticker', 'fox_neon/fox_hello.png', 49, 1, '2026-08-21 12:39:39'),
(78, 14, 26, '', 'sticker', 'fox_neon/fox_angry.png', 53, 1, '2026-08-21 12:53:49'),
(79, 14, 26, '', 'sticker', 'fox_neon/fox_hello.png', 49, 1, '2026-08-21 14:56:18'),
(80, 14, 26, '', 'sticker', 'fox_neon/fox_cool.png', 57, 0, '2026-08-21 22:10:12');

-- --------------------------------------------------------

--
-- Структура таблицы `minions`
--

CREATE TABLE `minions` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Дракончик',
  `level` int DEFAULT '1',
  `happiness` int DEFAULT '78',
  `fullness` int DEFAULT '45',
  `exp` int DEFAULT '56',
  `last_fed` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `notifications`
--

CREATE TABLE `notifications` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `from_user_id` int DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `post_id` int DEFAULT NULL,
  `comment_id` int DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `from_user_id`, `type`, `post_id`, `comment_id`, `message`, `is_read`, `created_at`) VALUES
(29, 14, NULL, 'daily_reward', NULL, NULL, '🔥 Ежедневная награда! +20 💠 (серия: 1 дн.)', 1, '2026-08-19 20:43:01'),
(30, 14, NULL, 'daily_reward', NULL, NULL, '🔥 Ежедневная награда! +20 💠 (серия: 2 дн.)', 1, '2026-08-19 21:08:22'),
(31, 23, NULL, 'daily_reward', NULL, NULL, '🔥 Ежедневная награда! +20 💠 (серия: 1 дн.)', 0, '2026-08-19 21:57:38'),
(33, 14, NULL, 'achievement', NULL, NULL, '✨ Достижение: Вайбовый', 1, '2026-08-19 22:12:41'),
(34, 14, NULL, 'achievement', NULL, NULL, '💰 Достижение: Богач', 1, '2026-08-19 22:12:41'),
(35, 14, NULL, 'achievement', NULL, NULL, '⚔️ Достижение: Воин', 1, '2026-08-19 22:17:35'),
(36, 14, NULL, 'achievement', NULL, NULL, '👑 Достижение: Легенда арены', 1, '2026-08-20 14:07:43'),
(37, 25, NULL, 'daily_reward', NULL, NULL, '🔥 Ежедневная награда! +20 💠 (серия: 1 дн.)', 1, '2026-08-20 19:18:33'),
(38, 25, NULL, 'achievement', NULL, NULL, '? Достижение: Первый пост', 1, '2026-08-20 19:19:04'),
(39, 14, 25, 'message', NULL, NULL, 'Дарья Кошевенко прислал(а) вам 🎥 видеокружок', 1, '2026-08-20 19:20:25'),
(40, 14, 25, 'message', NULL, NULL, '🎁 Дарья Кошевенко прислал(а) вам стикер', 1, '2026-08-20 19:20:44'),
(41, 14, 25, 'message', NULL, NULL, '💬 Новое сообщение от Дарья Кошевенко', 1, '2026-08-20 19:24:14'),
(42, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:14:09'),
(43, 25, 14, 'comment', 13, 8, 'Дмитрий прокомментировал(а) ваш пост 💬', 0, '2026-08-20 20:14:23'),
(44, 14, NULL, 'achievement', NULL, NULL, '? Достижение: Первый пост', 1, '2026-08-20 20:14:58'),
(45, 25, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 0, '2026-08-20 20:18:46'),
(46, 26, NULL, 'daily_reward', NULL, NULL, '🔥 Ежедневная награда! +20 💠 (серия: 1 дн.)', 1, '2026-08-20 20:26:05'),
(47, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:25'),
(48, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:27'),
(49, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:27'),
(50, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:28'),
(51, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:29'),
(52, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:29'),
(53, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:48'),
(54, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:48'),
(55, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:48'),
(56, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:49'),
(57, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:49'),
(58, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:49'),
(59, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:49'),
(60, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:49'),
(61, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:49'),
(62, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:49'),
(63, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:49'),
(64, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:49'),
(65, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:50'),
(66, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-20 20:26:50'),
(67, 26, NULL, 'achievement', NULL, NULL, '? Достижение: Первый пост', 1, '2026-08-20 20:52:29'),
(68, 26, NULL, 'achievement', NULL, NULL, '✨ Достижение: Вайбовый', 1, '2026-08-20 21:01:21'),
(69, 26, NULL, 'achievement', NULL, NULL, '⚔️ Достижение: Воин', 1, '2026-08-20 21:02:08'),
(70, 26, NULL, 'daily_reward', NULL, NULL, '🔥 Ежедневная награда! +20 💠 (серия: 2 дн.)', 1, '2026-08-20 21:02:31'),
(71, 26, NULL, 'achievement', NULL, NULL, '💰 Достижение: Богач', 1, '2026-08-20 21:03:23'),
(72, 26, NULL, 'achievement', NULL, NULL, '👑 Достижение: Легенда арены', 1, '2026-08-20 21:08:25'),
(73, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-20 21:26:24'),
(74, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-20 21:26:55'),
(75, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-20 21:27:04'),
(76, 14, NULL, 'daily_reward', NULL, NULL, '🔥 Ежедневная награда! +30 💠 (серия: 3 дн.)', 1, '2026-08-21 10:15:09'),
(77, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:15:48'),
(78, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:15:48'),
(79, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:15:49'),
(80, 26, 14, 'friend', NULL, NULL, '👥 Дмитрий отправил(а) тебе заявку в друзья', 1, '2026-08-21 10:15:55'),
(81, 25, 14, 'friend', NULL, NULL, '👥 Дмитрий отправил(а) тебе заявку в друзья', 0, '2026-08-21 10:15:58'),
(82, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:17:46'),
(83, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:17:46'),
(84, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:17:47'),
(85, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:17:47'),
(86, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:17:51'),
(87, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:17:51'),
(88, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:48:17'),
(89, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:48:19'),
(90, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:48:20'),
(91, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:48:21'),
(92, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:48:22'),
(93, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 10:48:22'),
(94, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:24'),
(95, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:25'),
(96, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:27'),
(97, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:28'),
(98, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:28'),
(99, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:28'),
(100, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:28'),
(101, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:29'),
(102, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:30'),
(103, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:30'),
(104, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:30'),
(105, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:31'),
(106, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:31'),
(107, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:32'),
(108, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:32'),
(109, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:33'),
(110, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:33'),
(111, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:33'),
(112, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:33'),
(113, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:34'),
(114, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:34'),
(115, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:34'),
(116, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 10:48:35'),
(117, 25, 14, 'like', 13, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 0, '2026-08-21 11:06:32'),
(118, 26, 14, 'like', 15, NULL, 'Дмитрий оценил(а) ваш пост ❤️', 1, '2026-08-21 11:06:33'),
(119, 26, 14, 'friend', NULL, NULL, ' Дмитрий отправил(а) тебе заявку в друзья', 1, '2026-08-21 11:10:03'),
(120, 26, NULL, 'achievement', NULL, NULL, '? Достижение: Прокачанный', 1, '2026-08-21 11:28:09'),
(121, 26, NULL, 'achievement', NULL, NULL, '🐲 Достижение: Повелитель драконов', 1, '2026-08-21 11:28:09'),
(122, 14, 26, 'friend', NULL, NULL, '👥 kaktamwithmoney принял(а) твою заявку в друзья!', 1, '2026-08-21 11:28:33'),
(123, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:29:14'),
(124, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:29:21'),
(125, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:30:43'),
(126, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:30:56'),
(127, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:30:59'),
(128, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:32:03'),
(129, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:32:12'),
(130, 26, NULL, 'achievement', NULL, NULL, ' Достижение: Коллекционер', 1, '2026-08-21 11:34:04'),
(131, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:44:30'),
(132, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:44:33'),
(133, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:44:37'),
(134, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:44:54'),
(135, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:45:07'),
(136, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:45:12'),
(137, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:45:22'),
(138, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:45:32'),
(139, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:46:05'),
(140, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:46:08'),
(141, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:46:17'),
(142, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:46:24'),
(143, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:47:21'),
(144, 14, 26, 'message', NULL, NULL, '💬 Новое сообщение от kaktamwithmoney', 1, '2026-08-21 11:48:13'),
(145, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:48:27'),
(146, 26, 14, 'message', NULL, NULL, '🎁 Дмитрий прислал(а) вам стикер', 1, '2026-08-21 11:54:41'),
(147, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:54:44'),
(148, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:54:45'),
(149, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:54:47'),
(150, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:54:49'),
(151, 26, 14, 'message', NULL, NULL, '💬 Новое сообщение от Дмитрий', 1, '2026-08-21 11:54:51'),
(152, 14, NULL, 'achievement', NULL, NULL, '? Достижение: Прокачанный', 1, '2026-08-21 12:01:40'),
(153, 14, NULL, 'achievement', NULL, NULL, '🐲 Достижение: Повелитель драконов', 1, '2026-08-21 12:01:41'),
(154, 26, 14, 'message', NULL, NULL, 'Дмитрий прислал(а) вам стикер', 0, '2026-08-21 12:38:52'),
(155, 26, 14, 'message', NULL, NULL, 'Дмитрий прислал(а) вам стикер', 0, '2026-08-21 12:39:39'),
(156, 26, 14, 'message', NULL, NULL, 'Дмитрий прислал(а) вам стикер', 0, '2026-08-21 12:53:49'),
(157, 26, 14, 'message', NULL, NULL, 'Дмитрий прислал(а) вам стикер', 0, '2026-08-21 14:56:18'),
(158, 26, NULL, 'daily_reward', NULL, NULL, '🔥 Ежедневная награда! +30 💠 (серия: 3 дн.)', 0, '2026-08-21 21:10:40'),
(159, 14, NULL, 'daily_reward', NULL, NULL, '🔥 Ежедневная награда! +30 💠 (серия: 4 дн.)', 1, '2026-08-21 21:16:31'),
(160, 26, 14, 'message', NULL, NULL, 'Дмитрий прислал(а) вам стикер', 0, '2026-08-21 22:10:12');

-- --------------------------------------------------------

--
-- Структура таблицы `posts`
--

CREATE TABLE `posts` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `mood` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT '?',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `likes` int DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `post_likes`
--

CREATE TABLE `post_likes` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `post_id` int NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `push_subscriptions`
--

CREATE TABLE `push_subscriptions` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `endpoint` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `public_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auth_token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `push_subscriptions`
--

INSERT INTO `push_subscriptions` (`id`, `user_id`, `endpoint`, `public_key`, `auth_token`, `created_at`) VALUES
(64, 26, 'https://fcm.googleapis.com/fcm/send/dXI0ZTEoVQs:APA91bFMx4q7OKrW0tUcjhIhIA7dC-rpMKMBo5Q1kApaxvrZSEcyhEXMds3eOqjeCofbQ-28Mptf4V_qdxCirLyvovM_T6lgrRhmILTqt-KZyd8MkhUeT_RHQ5YBawwnYePZsyrnE6pz', 'BOS_h_Oq7Q0KGbjvDnoS4kBq6X1GC2LePo0bb4U3EP_FeuyFCiHfDbWnQKO3gyDox57lSXRuCM35BSw5vfFABKE', 'm2H5B2sRCa-0kCcsEAsRTA', '2026-08-21 11:41:52'),
(88, 26, 'https://fcm.googleapis.com/fcm/send/eIaxqYJsvPQ:APA91bGPLGy0Q8X2OuT7gN73eLGHra4K1a57dbZVmz09Hn05E4Iq5mb1poPcwAqIPWgSsBSrJKg7OUQAFSKqwaYb7MMmLcOjAclIEgeAIEqnFNFcKTE29Cn7lhPRJftDI1Anu8HGjXPw', 'BLjkhowPLzbmO3j1Cn7_k_1-jKnQkJKa900Y4rcNqre_CshsLI3fk5Qbe5sqIvDNXaL_7y3pgqLIjalI7pEujl8', 'fErvjXlfDI0MxCEBm5hEzA', '2026-08-21 21:10:40'),
(95, 14, 'https://fcm.googleapis.com/fcm/send/eXVoVpAtyWQ:APA91bEoIbqIhkE8EM0QZIWG120ITXZjhkoUrk7khTKZ0NkbgRHJLI0bX2SwcuF6hMLYvLvADchoV-ojKTJtHRmMTTD0wNS1BjtiOKVo6qUrTel-kJAnTZj10Qv2tPYohBGV0ZEcdXGx', 'BD_PsXJq5gjhTRvfIhoRNCxdY-rdibEtg4hBAxnGOOQoRWJYoawOd-LevjEy-O0nt7cDY8PU1TttgFfby7fs8Gw', 'eesAgzHfqRxJqeoPVzqcXA', '2026-08-21 21:45:15'),
(110, 14, 'https://web.push.apple.com/QHuOvRvYmr0lTm_7u7BsIY8qME5MUGkQmZx2_q6e25GSUjJaTc63GpAwMsJaRYUEkKsl2PBscBz0ccnXeThjB4p6UZ4NjJqzUR_rZ6X5bEvukxfgRym0zBRWlOHkkA9wWj87XAZrVNdEdjAM1rHyJs8RxVDzPrK3qHcCh7fE-qA', 'BD5uiDznkHPMRJZjfOjN2EWB1o0xQpQl7N5-u39EkPX4pP1ISMTxd06DE0wVyH3Y-rEgXo5Fj-hDwReL7mrJ7X0', 'T-zaPQ-AAPfE3eL-YOcvcw', '2026-08-22 09:27:19'),
(111, 14, 'https://fcm.googleapis.com/fcm/send/enPFPI5QgOQ:APA91bHpdoa1KWSqrwmPTp1-0KeHqrEerXBk7uLsLSyUzV4b46VSXmhbJWbx6Kwxka6bVOODKYf4-iHcNvod-m2ymvTg145VbISQwF4pdi6jF6ujKVLPAG2aUZGedcUYoLMawc7caQ5E', 'BG20PwPiJmMfifd2LovbdcROUBGhMwbp5RodWqzNHANHKfweq3p0YYUmj_kygaEhUm-yYB63qyA1BgWsyG6oGtc', '-tuvplOrsy4bpSUQHO-39A', '2026-08-22 17:27:18');

-- --------------------------------------------------------

--
-- Структура таблицы `races`
--

CREATE TABLE `races` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `opponent_id` int DEFAULT NULL,
  `winner_id` int DEFAULT NULL,
  `track` enum('city','desert','ice','volcano') DEFAULT 'city',
  `weather` enum('dry','rain') DEFAULT 'dry',
  `my_power` int DEFAULT NULL,
  `opp_power` int DEFAULT NULL,
  `used_nitro` tinyint DEFAULT '0',
  `coins_reward` int DEFAULT '0',
  `exp_reward` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `races`
--

INSERT INTO `races` (`id`, `user_id`, `opponent_id`, `winner_id`, `track`, `weather`, `my_power`, `opp_power`, `used_nitro`, `coins_reward`, `exp_reward`, `created_at`) VALUES
(1, 7, 3, 3, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 14:15:44'),
(2, 7, 2, 7, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 14:15:48'),
(3, 7, 1, 7, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 14:15:53'),
(4, 7, 3, 3, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 14:15:57'),
(5, 7, 1, 7, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 14:16:01'),
(6, 7, 2, 7, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 14:16:05'),
(7, 7, 3, 7, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 14:16:12'),
(8, 7, 2, 2, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 14:16:15'),
(9, 7, 2, 2, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 14:16:19'),
(10, 7, 2, 7, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 14:16:23'),
(11, 7, 4, 7, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 14:16:28'),
(12, 7, 1, 1, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 14:16:44'),
(13, 2, 7, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 16:34:44'),
(14, 2, 1, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 16:34:51'),
(15, 2, 7, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 16:34:56'),
(16, 2, 4, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 16:34:59'),
(17, 2, 7, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 16:35:04'),
(18, 8, 2, 2, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 21:07:36'),
(19, 8, 4, 4, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 21:07:40'),
(20, 8, 2, 2, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 21:07:44'),
(21, 2, 3, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 21:12:32'),
(22, 2, 7, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 21:12:37'),
(23, 2, 1, 1, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 21:12:40'),
(24, 2, 7, 7, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 21:12:44'),
(25, 2, 8, 8, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-17 21:12:49'),
(26, 2, 3, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 21:12:56'),
(27, 2, 8, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 21:13:00'),
(28, 2, 7, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-17 21:13:04'),
(29, 2, 3, 3, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-18 00:05:09'),
(30, 2, 4, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-18 00:05:30'),
(31, 2, 8, 8, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-18 00:05:37'),
(32, 2, 4, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-18 00:05:41'),
(33, 2, 1, 2, 'city', 'dry', 0, 0, 0, 14, 0, '2026-08-18 00:05:44'),
(34, 4, 1, 1, 'city', 'dry', 0, 0, 0, 0, 0, '2026-08-18 00:59:46'),
(35, 2, 4, 2, 'city', 'dry', 0, 0, 0, 16, 0, '2026-08-18 10:34:15'),
(36, 2, 8, 2, 'city', 'dry', 0, 0, 0, 16, 0, '2026-08-18 10:34:22'),
(37, 2, 4, 2, 'city', 'dry', 0, 0, 0, 16, 0, '2026-08-18 10:34:27'),
(38, 2, 7, 2, 'city', 'dry', 0, 0, 0, 16, 0, '2026-08-18 10:34:32'),
(39, 2, 7, 2, 'city', 'dry', 0, 0, 0, 36, 0, '2026-08-19 00:55:07'),
(40, 2, 3, 2, 'city', 'dry', 0, 0, 0, 36, 0, '2026-08-19 00:55:12'),
(41, 2, 3, 2, 'city', 'dry', 0, 0, 0, 36, 0, '2026-08-19 00:55:15'),
(42, 2, 4, 2, 'city', 'dry', 0, 0, 0, 36, 0, '2026-08-19 00:55:19'),
(43, 2, 1, 2, 'city', 'dry', 0, 0, 0, 46, 0, '2026-08-19 08:41:05'),
(64, 14, -46, 14, 'city', 'dry', 198, 144, 0, 35, 26, '2026-08-20 01:14:08'),
(65, 14, -47, 14, 'city', 'rain', 152, 136, 0, 54, 26, '2026-08-20 01:14:21'),
(66, 14, -47, 14, 'city', 'dry', 182, 128, 1, 35, 34, '2026-08-20 01:14:23'),
(67, 14, 24, 14, 'city', 'dry', 137, 116, 0, 67, 24, '2026-08-20 01:14:28'),
(68, 14, 23, 23, 'city', 'rain', 136, 137, 1, 12, 12, '2026-08-20 01:14:30'),
(69, 14, -46, 14, 'city', 'dry', 211, 152, 0, 26, 31, '2026-08-20 01:17:35'),
(70, 14, -46, 14, 'city', 'dry', 240, 144, 1, 39, 29, '2026-08-20 01:17:37'),
(71, 14, 23, 14, 'city', 'dry', 224, 137, 0, 65, 26, '2026-08-20 01:18:04'),
(72, 14, 23, 14, 'city', 'rain', 182, 118, 0, 53, 34, '2026-08-20 01:18:11'),
(73, 14, 23, 14, 'city', 'dry', 204, 107, 0, 49, 35, '2026-08-20 01:18:37'),
(74, 14, -48, 48, 'city', 'rain', 162, 195, 0, 19, 12, '2026-08-20 01:18:46'),
(75, 14, -48, 48, 'city', 'rain', 148, 162, 0, 11, 14, '2026-08-20 01:18:52'),
(76, 14, -48, 14, 'city', 'rain', 169, 165, 1, 49, 27, '2026-08-20 01:18:54'),
(77, 14, -49, 49, 'city', 'dry', 245, 263, 0, 13, 9, '2026-08-20 01:20:18'),
(78, 14, 23, 14, 'desert', 'dry', 217, 128, 0, 46, 26, '2026-08-20 01:20:24'),
(79, 14, 23, 14, 'desert', 'dry', 238, 90, 1, 55, 21, '2026-08-20 01:20:26'),
(80, 14, -46, 14, 'city', 'dry', 228, 160, 0, 42, 22, '2026-08-20 08:04:35'),
(81, 14, -46, 14, 'city', 'dry', 260, 147, 1, 44, 27, '2026-08-20 08:04:37'),
(82, 14, 23, 14, 'city', 'dry', 231, 131, 0, 48, 24, '2026-08-20 17:06:07'),
(83, 14, 23, 14, 'city', 'rain', 189, 129, 0, 54, 24, '2026-08-20 17:06:14'),
(84, 14, 23, 14, 'city', 'dry', 240, 138, 1, 69, 23, '2026-08-20 17:06:16'),
(85, 14, 23, 14, 'city', 'dry', 200, 132, 0, 70, 23, '2026-08-20 17:06:20'),
(86, 14, 24, 14, 'city', 'dry', 179, 128, 0, 69, 28, '2026-08-20 17:06:26'),
(87, 14, 23, 14, 'city', 'dry', 151, 122, 0, 60, 29, '2026-08-20 17:06:30'),
(88, 14, 23, 14, 'city', 'rain', 229, 116, 0, 72, 21, '2026-08-20 17:06:57'),
(89, 14, 23, 14, 'city', 'dry', 299, 103, 1, 61, 24, '2026-08-20 17:06:59'),
(90, 14, 23, 14, 'city', 'dry', 234, 102, 0, 49, 28, '2026-08-20 17:07:02'),
(91, 14, -48, 48, 'city', 'dry', 209, 217, 0, 12, 6, '2026-08-20 17:07:10'),
(92, 14, -48, 14, 'city', 'dry', 241, 205, 1, 39, 30, '2026-08-20 17:07:12'),
(93, 14, 24, 14, 'city', 'dry', 273, 137, 0, 58, 35, '2026-08-20 17:07:43'),
(94, 14, 23, 14, 'desert', 'rain', 222, 94, 0, 50, 33, '2026-08-20 17:07:49'),
(95, 14, 24, 14, 'desert', 'dry', 308, 129, 1, 81, 35, '2026-08-20 17:07:51'),
(96, 14, 23, 14, 'desert', 'dry', 240, 102, 0, 97, 31, '2026-08-20 17:07:56'),
(97, 14, 23, 14, 'desert', 'dry', 266, 108, 1, 75, 32, '2026-08-20 17:07:58'),
(98, 14, -49, 49, 'city', 'rain', 176, 225, 0, 15, 12, '2026-08-20 17:08:04'),
(99, 14, 24, 14, 'desert', 'dry', 321, 101, 0, 44, 33, '2026-08-20 17:08:39'),
(100, 14, -49, 49, 'city', 'rain', 260, 326, 0, 16, 14, '2026-08-20 17:08:47'),
(101, 14, -49, 14, 'city', 'dry', 345, 313, 1, 39, 21, '2026-08-20 17:08:49'),
(102, 14, -49, 49, 'city', 'dry', 270, 289, 0, 15, 14, '2026-08-20 17:08:59'),
(103, 14, -49, 14, 'city', 'dry', 292, 271, 1, 51, 30, '2026-08-20 17:09:00'),
(104, 14, 23, 14, 'city', 'rain', 269, 107, 0, 42, 31, '2026-08-20 17:09:20'),
(105, 14, 23, 14, 'city', 'rain', 327, 141, 1, 42, 32, '2026-08-20 17:09:22'),
(106, 14, -49, 49, 'city', 'rain', 265, 328, 0, 20, 7, '2026-08-20 17:09:31'),
(107, 14, -49, 49, 'city', 'rain', 285, 322, 1, 14, 12, '2026-08-20 17:09:33'),
(108, 14, 23, 14, 'desert', 'dry', 269, 122, 0, 63, 29, '2026-08-20 17:09:41'),
(109, 14, 23, 14, 'desert', 'rain', 284, 117, 0, 69, 28, '2026-08-20 17:10:15'),
(110, 14, 23, 14, 'desert', 'dry', 387, 100, 1, 53, 33, '2026-08-20 17:10:17'),
(111, 14, -46, 14, 'city', 'rain', 273, 222, 0, 42, 26, '2026-08-20 22:01:02'),
(112, 14, 23, 14, 'city', 'dry', 309, 119, 0, 46, 25, '2026-08-20 22:17:52'),
(113, 26, -46, 26, 'city', 'dry', 106, 85, 0, 30, 27, '2026-08-21 00:00:17'),
(114, 26, 14, 14, 'city', 'dry', 108, 250, 0, 18, 11, '2026-08-21 00:00:32'),
(115, 26, -47, 26, 'city', 'dry', 107, 95, 0, 42, 33, '2026-08-21 00:00:58'),
(116, 26, -46, 26, 'city', 'dry', 101, 62, 0, 39, 29, '2026-08-21 00:01:21'),
(117, 26, -47, 26, 'city', 'dry', 138, 96, 0, 54, 27, '2026-08-21 00:01:55'),
(118, 26, -47, 26, 'city', 'rain', 97, 82, 0, 39, 28, '2026-08-21 00:02:08'),
(119, 26, -47, 26, 'city', 'dry', 116, 80, 1, 49, 31, '2026-08-21 00:02:10'),
(120, 26, -48, 48, 'city', 'dry', 128, 130, 0, 10, 5, '2026-08-21 00:03:21'),
(121, 26, -48, 26, 'city', 'dry', 137, 115, 1, 51, 24, '2026-08-21 00:03:23'),
(122, 26, -47, 26, 'city', 'dry', 111, 92, 0, 38, 20, '2026-08-21 00:04:27'),
(123, 26, -46, 26, 'city', 'dry', 119, 85, 0, 41, 25, '2026-08-21 00:04:35'),
(124, 26, -46, 26, 'city', 'dry', 122, 60, 1, 39, 22, '2026-08-21 00:04:37'),
(125, 26, -48, 26, 'city', 'dry', 76, 76, 0, 52, 35, '2026-08-21 00:04:44'),
(126, 26, -48, 48, 'city', 'rain', 56, 60, 1, 17, 14, '2026-08-21 00:04:46'),
(127, 26, -47, 26, 'city', 'rain', 117, 106, 0, 49, 28, '2026-08-21 00:05:41'),
(128, 26, -47, 26, 'city', 'rain', 121, 89, 1, 54, 22, '2026-08-21 00:05:43'),
(129, 26, -48, 48, 'city', 'dry', 90, 107, 0, 13, 10, '2026-08-21 00:05:52'),
(130, 26, -48, 48, 'city', 'rain', 80, 91, 1, 15, 7, '2026-08-21 00:05:54'),
(131, 26, -48, 48, 'city', 'rain', 122, 144, 0, 18, 7, '2026-08-21 00:06:08'),
(132, 26, -48, 26, 'city', 'dry', 159, 137, 1, 49, 20, '2026-08-21 00:06:09'),
(133, 26, -47, 26, 'city', 'dry', 112, 92, 0, 46, 23, '2026-08-21 00:06:22'),
(134, 26, -47, 26, 'city', 'dry', 104, 75, 1, 50, 20, '2026-08-21 00:06:24'),
(135, 26, -46, 26, 'city', 'dry', 76, 55, 0, 35, 27, '2026-08-21 00:06:31'),
(136, 26, -49, 49, 'city', 'dry', 148, 166, 0, 12, 9, '2026-08-21 00:07:03'),
(137, 26, -49, 49, 'city', 'rain', 142, 151, 1, 22, 15, '2026-08-21 00:07:05'),
(138, 26, -47, 26, 'city', 'dry', 127, 102, 0, 42, 26, '2026-08-21 00:07:13'),
(139, 26, -47, 26, 'city', 'rain', 102, 85, 1, 50, 32, '2026-08-21 00:07:15'),
(140, 26, -46, 26, 'city', 'dry', 87, 60, 0, 31, 33, '2026-08-21 00:07:21'),
(141, 26, -46, 26, 'city', 'dry', 70, 41, 1, 50, 21, '2026-08-21 00:07:23'),
(142, 26, -48, 48, 'city', 'dry', 137, 139, 0, 17, 8, '2026-08-21 00:08:04'),
(143, 26, -48, 26, 'city', 'dry', 142, 114, 1, 45, 30, '2026-08-21 00:08:06'),
(144, 26, -47, 26, 'city', 'dry', 96, 81, 0, 37, 25, '2026-08-21 00:08:18'),
(145, 26, -47, 26, 'city', 'dry', 98, 60, 1, 55, 25, '2026-08-21 00:08:19'),
(146, 26, -46, 26, 'city', 'dry', 81, 58, 0, 40, 21, '2026-08-21 00:08:25'),
(147, 26, -46, 26, 'city', 'rain', 98, 84, 0, 42, 20, '2026-08-21 00:09:31'),
(148, 26, -46, 26, 'city', 'dry', 116, 79, 1, 39, 32, '2026-08-21 00:09:33'),
(149, 26, -47, 26, 'city', 'dry', 93, 63, 0, 40, 29, '2026-08-21 00:09:42'),
(150, 26, -47, 26, 'city', 'dry', 83, 61, 1, 51, 28, '2026-08-21 00:09:44'),
(151, 26, -48, 48, 'city', 'dry', 135, 142, 0, 11, 9, '2026-08-21 00:10:07'),
(152, 26, -48, 26, 'city', 'dry', 147, 117, 1, 52, 29, '2026-08-21 00:10:08'),
(153, 26, -47, 26, 'city', 'dry', 107, 81, 0, 51, 22, '2026-08-21 00:10:17'),
(154, 26, -46, 26, 'city', 'dry', 83, 68, 0, 32, 35, '2026-08-21 00:10:32'),
(155, 26, -46, 26, 'city', 'dry', 82, 47, 1, 42, 23, '2026-08-21 00:10:34'),
(156, 26, -48, 48, 'city', 'dry', 154, 156, 0, 19, 9, '2026-08-21 00:11:18'),
(157, 26, -48, 26, 'city', 'dry', 164, 133, 1, 34, 22, '2026-08-21 00:11:19'),
(158, 26, -47, 26, 'city', 'dry', 131, 95, 0, 45, 24, '2026-08-21 00:11:31'),
(159, 26, -47, 26, 'city', 'dry', 132, 92, 1, 39, 30, '2026-08-21 00:11:32'),
(160, 26, -49, 49, 'city', 'dry', 103, 109, 0, 12, 9, '2026-08-21 00:11:42'),
(161, 26, -49, 49, 'city', 'dry', 175, 194, 0, 19, 8, '2026-08-21 00:12:15'),
(162, 26, -49, 26, 'city', 'dry', 171, 160, 1, 41, 32, '2026-08-21 00:12:17'),
(163, 26, -48, 48, 'city', 'rain', 111, 129, 0, 13, 13, '2026-08-21 00:12:26'),
(164, 26, -48, 26, 'city', 'rain', 121, 116, 1, 52, 28, '2026-08-21 00:12:28'),
(165, 26, -49, 49, 'city', 'dry', 169, 199, 0, 18, 9, '2026-08-21 00:13:39'),
(166, 26, -49, 26, 'city', 'dry', 187, 173, 1, 58, 25, '2026-08-21 00:13:41'),
(167, 26, -48, 48, 'city', 'dry', 137, 145, 0, 15, 12, '2026-08-21 00:13:50'),
(168, 26, -48, 26, 'city', 'dry', 166, 132, 1, 55, 26, '2026-08-21 00:13:52'),
(169, 26, -47, 26, 'city', 'rain', 100, 90, 0, 44, 33, '2026-08-21 00:14:00'),
(170, 26, -49, 49, 'city', 'dry', 194, 209, 0, 18, 8, '2026-08-21 00:14:23'),
(171, 26, -49, 26, 'city', 'dry', 209, 185, 1, 39, 35, '2026-08-21 00:14:25'),
(172, 26, -48, 48, 'city', 'dry', 146, 161, 0, 17, 15, '2026-08-21 00:14:40'),
(173, 26, -48, 26, 'city', 'dry', 175, 140, 1, 52, 33, '2026-08-21 00:14:42'),
(174, 26, -47, 26, 'city', 'dry', 132, 102, 0, 42, 22, '2026-08-21 00:15:06'),
(175, 26, -49, 49, 'city', 'dry', 209, 217, 0, 13, 12, '2026-08-21 00:15:25'),
(176, 26, -49, 49, 'city', 'rain', 190, 206, 1, 22, 15, '2026-08-21 00:15:26'),
(177, 14, -46, 14, 'city', 'dry', 308, 211, 0, 49, 26, '2026-08-21 13:51:51'),
(178, 14, 26, 14, 'city', 'dry', 273, 220, 0, 54, 23, '2026-08-21 13:51:59'),
(179, 14, 26, 14, 'city', 'dry', 321, 178, 1, 66, 33, '2026-08-21 13:52:01'),
(180, 14, 25, 14, 'city', 'dry', 245, 134, 0, 72, 28, '2026-08-21 13:52:10'),
(181, 14, -48, 48, 'city', 'dry', 909, 922, 0, 11, 14, '2026-08-21 14:05:44'),
(182, 14, -48, 14, 'city', 'dry', 1068, 902, 1, 33, 24, '2026-08-21 14:05:46'),
(183, 14, -48, 14, 'city', 'dry', 882, 866, 0, 44, 20, '2026-08-21 14:05:52'),
(184, 26, -51, 51, 'city', 'dry', 10151, 14207, 0, 20, 10, '2026-08-21 14:31:51'),
(185, 26, -51, 51, 'city', 'rain', 10348, 14186, 1, 25, 10, '2026-08-21 14:31:53'),
(186, 26, -48, 48, 'city', 'rain', 8606, 10122, 0, 19, 14, '2026-08-21 14:32:06'),
(187, 26, -48, 26, 'city', 'dry', 12132, 10101, 1, 52, 22, '2026-08-21 14:32:08'),
(188, 26, -47, 26, 'city', 'rain', 144, 136, 0, 42, 30, '2026-08-21 14:33:07'),
(189, 26, -47, 26, 'city', 'rain', 168, 132, 1, 39, 20, '2026-08-21 14:33:09'),
(190, 26, -48, 48, 'city', 'rain', 138, 144, 0, 18, 10, '2026-08-21 14:33:21'),
(191, 26, -48, 26, 'city', 'dry', 155, 125, 1, 50, 22, '2026-08-21 14:33:22'),
(192, 26, -46, 26, 'city', 'dry', 100, 69, 0, 40, 30, '2026-08-21 14:33:29'),
(193, 26, -47, 26, 'city', 'rain', 158, 143, 0, 42, 23, '2026-08-21 14:34:33'),
(194, 26, -48, 26, 'city', 'dry', 184, 179, 0, 62, 23, '2026-08-21 14:34:41'),
(195, 26, -48, 26, 'city', 'dry', 205, 169, 1, 66, 22, '2026-08-21 14:34:42'),
(196, 26, -48, 48, 'city', 'rain', 116, 143, 0, 20, 14, '2026-08-21 14:34:49'),
(197, 26, -48, 26, 'city', 'dry', 147, 126, 1, 52, 25, '2026-08-21 14:34:50'),
(198, 26, -48, 48, 'city', 'rain', 168, 191, 0, 20, 11, '2026-08-21 14:35:11'),
(199, 26, -48, 26, 'city', 'dry', 213, 176, 1, 36, 25, '2026-08-21 14:35:13'),
(200, 26, -47, 47, 'city', 'rain', 127, 131, 0, 9, 13, '2026-08-21 14:35:20'),
(201, 26, -47, 26, 'city', 'dry', 193, 125, 1, 38, 34, '2026-08-21 14:35:22'),
(202, 26, -49, 49, 'city', 'rain', 120, 161, 0, 11, 10, '2026-08-21 14:35:27'),
(203, 26, -49, 26, 'city', 'dry', 148, 146, 1, 37, 28, '2026-08-21 14:35:29'),
(204, 26, -49, 49, 'city', 'dry', 233, 251, 0, 17, 10, '2026-08-21 14:36:08'),
(205, 26, -49, 49, 'city', 'rain', 210, 231, 1, 17, 11, '2026-08-21 14:36:10'),
(206, 14, 23, 23, 'city', 'rain', 92, 110, 0, 13, 13, '2026-08-22 00:26:45'),
(207, 14, 26, 26, 'city', 'dry', 84, 113, 0, 16, 9, '2026-08-22 00:27:35'),
(208, 14, -46, 14, 'city', 'dry', 59, 51, 0, 38, 35, '2026-08-22 00:27:46'),
(209, 14, -46, 14, 'city', 'dry', 56, 41, 0, 48, 33, '2026-08-22 00:27:55'),
(210, 14, -46, 14, 'city', 'rain', 34, 23, 1, 49, 22, '2026-08-22 00:27:57'),
(211, 14, 26, 14, 'city', 'dry', 114, 113, 0, 51, 33, '2026-08-22 00:28:28'),
(212, 14, 23, 23, 'city', 'rain', 91, 107, 0, 14, 12, '2026-08-22 00:39:23'),
(213, 14, 25, 25, 'city', 'dry', 93, 115, 0, 10, 6, '2026-08-22 00:45:08'),
(214, 14, 26, 26, 'city', 'dry', 69, 139, 0, 12, 12, '2026-08-22 00:45:28'),
(215, 14, 26, 26, 'city', 'dry', 57, 102, 0, 19, 13, '2026-08-22 00:48:40'),
(216, 14, 25, 25, 'city', 'rain', 106, 109, 0, 13, 13, '2026-08-22 00:49:59'),
(217, 14, 23, 14, 'city', 'dry', 115, 103, 0, 37, 34, '2026-08-22 12:24:32'),
(218, 14, 23, 23, 'city', 'dry', 92, 130, 0, 13, 9, '2026-08-22 12:25:38');

-- --------------------------------------------------------

--
-- Структура таблицы `seasons`
--

CREATE TABLE `seasons` (
  `id` int NOT NULL,
  `name` varchar(100) DEFAULT 'Сезон 1: Неон-Сити',
  `start_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `end_date` datetime DEFAULT NULL,
  `status` enum('active','finished') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `seasons`
--

INSERT INTO `seasons` (`id`, `name`, `start_date`, `end_date`, `status`) VALUES
(1, 'Сезон 1: Неон-Сити', '2026-08-19 23:22:09', '2026-09-18 23:22:09', 'active');

-- --------------------------------------------------------

--
-- Структура таблицы `season_scores`
--

CREATE TABLE `season_scores` (
  `user_id` int NOT NULL,
  `season_id` int NOT NULL,
  `points` int DEFAULT '0',
  `races_count` int DEFAULT '0',
  `wins` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `season_scores`
--

INSERT INTO `season_scores` (`user_id`, `season_id`, `points`, `races_count`, `wins`) VALUES
(14, 1, 2690, 69, 50),
(26, 1, 3100, 86, 56);

-- --------------------------------------------------------

--
-- Структура таблицы `site_settings`
--

CREATE TABLE `site_settings` (
  `key_name` varchar(50) NOT NULL,
  `key_value` text,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `site_settings`
--

INSERT INTO `site_settings` (`key_name`, `key_value`, `description`) VALUES
('admin_email', 'dmitry_bespalchenko0@bk.ru', 'Email админа'),
('daily_energy_max', '100', 'Макс. энергии'),
('energy_regen_minutes', '10', 'Минут на 1 энергию'),
('maintenance_mode', '0', 'Режим обслуживания (0/1)'),
('min_withdraw_coins', '1000', 'Мин. вывод '),
('registration_enabled', '1', 'Регистрация открыта (0/1)'),
('site_description', 'Соцсеть + гоночная игра', 'Описание'),
('site_name', 'GramVibe | ГрамВайб', 'Название сайта'),
('welcome_bonus', '50', 'Бонус новым пользователям ');

-- --------------------------------------------------------

--
-- Структура таблицы `stickers`
--

CREATE TABLE `stickers` (
  `id` int NOT NULL,
  `pack_id` int NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emoji` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `stickers`
--

INSERT INTO `stickers` (`id`, `pack_id`, `image`, `emoji`) VALUES
(1, 1, NULL, '?'),
(2, 1, NULL, ''),
(3, 1, NULL, '❤️'),
(4, 1, NULL, '?'),
(5, 1, NULL, '?'),
(6, 1, NULL, '?'),
(7, 1, NULL, '?'),
(8, 1, NULL, '?'),
(9, 1, NULL, '?'),
(10, 1, NULL, ''),
(11, 1, NULL, '✨'),
(12, 1, NULL, '?'),
(49, 5, 'fox_neon/fox_hello.png', ''),
(50, 5, 'fox_neon/fox_love.png', '❤️'),
(51, 5, 'fox_neon/fox_lol.png', '?'),
(52, 5, 'fox_neon/fox_sad.png', '?'),
(53, 5, 'fox_neon/fox_angry.png', '?'),
(54, 5, 'fox_neon/fox_surprised.png', '?'),
(55, 5, 'fox_neon/fox_sleep.png', '?'),
(56, 5, 'fox_neon/fox_food.png', ''),
(57, 5, 'fox_neon/fox_cool.png', '?'),
(58, 5, 'fox_neon/fox_hug.png', '?'),
(59, 5, 'fox_neon/fox_party.png', '?'),
(60, 5, 'fox_neon/fox_night.png', '?');

-- --------------------------------------------------------

--
-- Структура таблицы `sticker_packs`
--

CREATE TABLE `sticker_packs` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` int NOT NULL DEFAULT '0',
  `is_default` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `sticker_packs`
--

INSERT INTO `sticker_packs` (`id`, `name`, `price`, `is_default`) VALUES
(1, 'Базовые эмодзи', 0, 1),
(5, 'Неоновая Лисичка', 100, 0);

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'user',
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'default.png',
  `vibe_points` int NOT NULL DEFAULT '50',
  `energy` int NOT NULL DEFAULT '100',
  `gv_coins` int NOT NULL DEFAULT '0',
  `last_seen` timestamp NULL DEFAULT NULL,
  `last_energy_ts` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `bio`, `role`, `avatar`, `vibe_points`, `energy`, `gv_coins`, `last_seen`, `last_energy_ts`, `created_at`) VALUES
(14, 'AquaReal', '', '$2y$12$nGiks5EiKYOcAlEVJ2Wtpe7IlZpnz5kgOxHjesu6EdzqdV53Cyp1m', 'Дмитрий', NULL, 'admin', 'default.png', 1000, 100, 981056, '2026-08-22 18:12:50', '2026-08-22 18:09:50', '2026-08-19 20:43:01'),
(23, 'QWERTYQ', '', '$2y$12$TF1pmPxYnUUSa259nsXP5uZglbXhlZPCokUJi1fgCI3oA8PbN4G62', 'Кверти', NULL, 'user', 'default.png', 50, 100, 70, '2026-08-19 21:57:38', '2026-08-19 21:57:38', '2026-08-19 21:57:38'),
(25, 'darya8982', '', '$2y$12$NuXx0.OOWpvG9cAqfnXfGu.tATtEx/jFEty/95dq9O3VW8UmP7sby', 'Дарья Кошевенко', NULL, 'user', 'default.png', 50, 100, 29, '2026-08-20 19:31:00', '2026-08-20 19:28:39', '2026-08-20 19:18:32'),
(26, 'radcenkokirill36@gmail.com', '', '$2y$12$1ttuOEG8i3SuJgydlb7ahuupq/nMKIR6byayKizGGrjeAXT9pHcGe', 'kaktamwithmoney', 'Гоняю на девять девять аче🚓', 'user', 'avatar_26_1787259322.jpg', 50, 63, 44, '2026-08-21 21:10:55', '2026-08-21 21:10:40', '2026-08-20 20:26:04');

-- --------------------------------------------------------

--
-- Структура таблицы `user_achievements`
--

CREATE TABLE `user_achievements` (
  `user_id` int NOT NULL,
  `achievement_id` int NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `user_achievements`
--

INSERT INTO `user_achievements` (`user_id`, `achievement_id`, `earned_at`) VALUES
(14, 1, '2026-08-20 20:14:58'),
(14, 3, '2026-08-19 22:17:35'),
(14, 5, '2026-08-21 12:01:40'),
(14, 6, '2026-08-19 22:12:41'),
(14, 11, '2026-08-20 14:07:43'),
(14, 12, '2026-08-21 12:01:41'),
(14, 13, '2026-08-19 22:12:41'),
(25, 1, '2026-08-20 19:19:04'),
(26, 1, '2026-08-20 20:52:29'),
(26, 3, '2026-08-20 21:02:08'),
(26, 5, '2026-08-21 11:28:09'),
(26, 6, '2026-08-20 21:01:21'),
(26, 11, '2026-08-20 21:08:25'),
(26, 12, '2026-08-21 11:28:09'),
(26, 13, '2026-08-20 21:03:23'),
(26, 51, '2026-08-21 11:34:04');

-- --------------------------------------------------------

--
-- Структура таблицы `user_sticker_packs`
--

CREATE TABLE `user_sticker_packs` (
  `user_id` int NOT NULL,
  `pack_id` int NOT NULL,
  `purchased_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `user_sticker_packs`
--

INSERT INTO `user_sticker_packs` (`user_id`, `pack_id`, `purchased_at`) VALUES
(14, 1, '2026-08-19 20:43:01'),
(14, 5, '2026-08-21 12:39:30'),
(23, 1, '2026-08-19 21:57:38'),
(25, 1, '2026-08-20 19:18:32'),
(26, 1, '2026-08-20 20:26:04');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Индексы таблицы `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin` (`admin_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Индексы таблицы `ai_opponents`
--
ALTER TABLE `ai_opponents`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `battles`
--
ALTER TABLE `battles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `opponent_id` (`opponent_id`),
  ADD KEY `idx_battles_user_created` (`user_id`,`created_at`),
  ADD KEY `idx_battles_winner` (`winner_id`);

--
-- Индексы таблицы `cars`
--
ALTER TABLE `cars`
  ADD PRIMARY KEY (`user_id`);

--
-- Индексы таблицы `car_inventory`
--
ALTER TABLE `car_inventory`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_car` (`user_id`,`car_type`),
  ADD KEY `idx_inventory_user` (`user_id`);

--
-- Индексы таблицы `cases`
--
ALTER TABLE `cases`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `case_opens`
--
ALTER TABLE `case_opens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_case_opens_user` (`user_id`);

--
-- Индексы таблицы `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_comment_post` (`post_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_comments_created` (`created_at`);

--
-- Индексы таблицы `daily_logins`
--
ALTER TABLE `daily_logins`
  ADD PRIMARY KEY (`user_id`,`login_date`);

--
-- Индексы таблицы `friends`
--
ALTER TABLE `friends`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_pair` (`user_id`,`friend_id`),
  ADD KEY `idx_fr_user` (`user_id`),
  ADD KEY `idx_fr_friend` (`friend_id`);

--
-- Индексы таблицы `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `idx_msg_receiver_time` (`receiver_id`,`created_at`),
  ADD KEY `idx_msg_sender_receiver` (`sender_id`,`receiver_id`,`created_at`);

--
-- Индексы таблицы `minions`
--
ALTER TABLE `minions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Индексы таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_notif_created` (`created_at`),
  ADD KEY `from_user_id` (`from_user_id`);

--
-- Индексы таблицы `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_posts_user_created` (`user_id`,`created_at`),
  ADD KEY `idx_posts_created` (`created_at`);

--
-- Индексы таблицы `post_likes`
--
ALTER TABLE `post_likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_like` (`user_id`,`post_id`),
  ADD KEY `idx_post` (`post_id`);

--
-- Индексы таблицы `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_push_user` (`user_id`);

--
-- Индексы таблицы `races`
--
ALTER TABLE `races`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_races_user` (`user_id`),
  ADD KEY `idx_races_date` (`created_at`);

--
-- Индексы таблицы `seasons`
--
ALTER TABLE `seasons`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `season_scores`
--
ALTER TABLE `season_scores`
  ADD PRIMARY KEY (`user_id`,`season_id`),
  ADD KEY `idx_season_points` (`season_id`,`points`);

--
-- Индексы таблицы `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`key_name`);

--
-- Индексы таблицы `stickers`
--
ALTER TABLE `stickers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stickers_pack` (`pack_id`);

--
-- Индексы таблицы `sticker_packs`
--
ALTER TABLE `sticker_packs`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_users_last_seen` (`last_seen`);

--
-- Индексы таблицы `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD PRIMARY KEY (`user_id`,`achievement_id`),
  ADD KEY `achievement_id` (`achievement_id`);

--
-- Индексы таблицы `user_sticker_packs`
--
ALTER TABLE `user_sticker_packs`
  ADD PRIMARY KEY (`user_id`,`pack_id`),
  ADD KEY `pack_id` (`pack_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT для таблицы `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT для таблицы `ai_opponents`
--
ALTER TABLE `ai_opponents`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT для таблицы `battles`
--
ALTER TABLE `battles`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT для таблицы `car_inventory`
--
ALTER TABLE `car_inventory`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT для таблицы `cases`
--
ALTER TABLE `cases`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `case_opens`
--
ALTER TABLE `case_opens`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблицы `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `friends`
--
ALTER TABLE `friends`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT для таблицы `minions`
--
ALTER TABLE `minions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT для таблицы `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=161;

--
-- AUTO_INCREMENT для таблицы `posts`
--
ALTER TABLE `posts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT для таблицы `post_likes`
--
ALTER TABLE `post_likes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT для таблицы `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=112;

--
-- AUTO_INCREMENT для таблицы `races`
--
ALTER TABLE `races`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=219;

--
-- AUTO_INCREMENT для таблицы `seasons`
--
ALTER TABLE `seasons`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблицы `stickers`
--
ALTER TABLE `stickers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT для таблицы `sticker_packs`
--
ALTER TABLE `sticker_packs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `battles`
--
ALTER TABLE `battles`
  ADD CONSTRAINT `battles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `battles_ibfk_2` FOREIGN KEY (`opponent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `cars`
--
ALTER TABLE `cars`
  ADD CONSTRAINT `cars_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `daily_logins`
--
ALTER TABLE `daily_logins`
  ADD CONSTRAINT `daily_logins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `minions`
--
ALTER TABLE `minions`
  ADD CONSTRAINT `minions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `posts`
--
ALTER TABLE `posts`
  ADD CONSTRAINT `posts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  ADD CONSTRAINT `push_subscriptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `stickers`
--
ALTER TABLE `stickers`
  ADD CONSTRAINT `stickers_ibfk_1` FOREIGN KEY (`pack_id`) REFERENCES `sticker_packs` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD CONSTRAINT `user_achievements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_achievements_ibfk_2` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `user_sticker_packs`
--
ALTER TABLE `user_sticker_packs`
  ADD CONSTRAINT `user_sticker_packs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_sticker_packs_ibfk_2` FOREIGN KEY (`pack_id`) REFERENCES `sticker_packs` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- ============================================================================
-- Script khởi tạo Database cho TiDB Cloud (chạy 1 lần trong TiDB SQL Editor)
-- Lưu ý: Chọn đúng Database (VD: USE test; hoặc USE sieu_du_an;) trước khi Run
-- ============================================================================

CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` varchar(255) NULL DEFAULT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned NULL DEFAULT NULL,
  `ip_address` varchar(45) NULL DEFAULT NULL,
  `user_agent` text NULL,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fitness_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `gender` enum('male','female') NOT NULL DEFAULT 'male',
  `age` tinyint unsigned NOT NULL DEFAULT 25,
  `height_cm` decimal(5,2) NOT NULL DEFAULT 170.00,
  `start_weight_kg` decimal(5,2) NOT NULL DEFAULT 70.00,
  `target_weight_kg` decimal(5,2) NOT NULL DEFAULT 65.00,
  `start_date` date NOT NULL,
  `target_date` date NULL DEFAULT NULL,
  `weekly_goal_kg` decimal(4,2) NOT NULL DEFAULT 0.50,
  `daily_deficit_goal` int NOT NULL DEFAULT 500,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fitness_profiles_user_id_unique` (`user_id`),
  CONSTRAINT `fitness_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `foods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NULL DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `search_name` varchar(180) NOT NULL,
  `category` varchar(60) NOT NULL,
  `kcal_per_100g` decimal(7,2) NOT NULL,
  `protein_per_100g` decimal(6,2) NOT NULL DEFAULT 0.00,
  `carb_per_100g` decimal(6,2) NOT NULL DEFAULT 0.00,
  `fat_per_100g` decimal(6,2) NOT NULL DEFAULT 0.00,
  `is_custom` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `foods_search_name_index` (`search_name`),
  KEY `foods_category_index` (`category`),
  KEY `foods_is_custom_index` (`is_custom`),
  KEY `foods_user_id_category_index` (`user_id`,`category`),
  CONSTRAINT `foods_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `log_date` date NOT NULL,
  `steps` int unsigned NOT NULL DEFAULT 0,
  `bmr_snapshot` decimal(7,2) NOT NULL DEFAULT 0.00,
  `tdee_snapshot` decimal(7,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `daily_logs_user_id_log_date_unique` (`user_id`,`log_date`),
  KEY `daily_logs_log_date_index` (`log_date`),
  CONSTRAINT `daily_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_workouts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `daily_log_id` bigint unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `met_value` decimal(4,2) NULL DEFAULT NULL,
  `duration_min` smallint unsigned NOT NULL DEFAULT 30,
  `kcal_burned` decimal(7,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `daily_workouts_daily_log_id_index` (`daily_log_id`),
  CONSTRAINT `daily_workouts_daily_log_id_foreign` FOREIGN KEY (`daily_log_id`) REFERENCES `daily_logs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `meal_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `daily_log_id` bigint unsigned NOT NULL,
  `meal_type` enum('breakfast','lunch','dinner','snack') NOT NULL DEFAULT 'breakfast',
  `food_id` bigint unsigned NULL DEFAULT NULL,
  `food_name` varchar(150) NOT NULL,
  `grams` decimal(7,2) NULL DEFAULT NULL,
  `kcal` decimal(7,2) NOT NULL,
  `protein` decimal(6,2) NOT NULL DEFAULT 0.00,
  `carb` decimal(6,2) NOT NULL DEFAULT 0.00,
  `fat` decimal(6,2) NOT NULL DEFAULT 0.00,
  `is_one_time` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `meal_entries_daily_log_id_meal_type_index` (`daily_log_id`,`meal_type`),
  CONSTRAINT `meal_entries_daily_log_id_foreign` FOREIGN KEY (`daily_log_id`) REFERENCES `daily_logs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `meal_entries_food_id_foreign` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `weight_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `log_date` date NOT NULL,
  `weight_kg` decimal(5,2) NOT NULL,
  `note` varchar(255) NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `weight_logs_user_id_log_date_unique` (`user_id`,`log_date`),
  KEY `weight_logs_log_date_index` (`log_date`),
  CONSTRAINT `weight_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

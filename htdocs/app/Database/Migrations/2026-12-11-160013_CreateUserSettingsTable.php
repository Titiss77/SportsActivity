<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUserSettingsTable extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
CREATE TABLE `user_settings` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `strava_access_token` varchar(255) DEFAULT NULL,
  `strava_refresh_token` varchar(255) DEFAULT NULL,
  `strava_expires_at` int(10) UNSIGNED DEFAULT NULL,
  `strava_athlete_id` varchar(100) DEFAULT NULL,
  `goal_ride_km` int(10) UNSIGNED DEFAULT 300,
  `goal_run_km` int(10) UNSIGNED DEFAULT 60,
  `goal_swim_km` int(10) UNSIGNED DEFAULT 20,
  `goal_walk_km` int(10) UNSIGNED DEFAULT 20,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `fk_user_settings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SQL);
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS `user_settings`');
    }
}
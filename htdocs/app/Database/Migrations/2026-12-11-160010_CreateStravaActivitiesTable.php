<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStravaActivitiesTable extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
CREATE TABLE `strava_activities` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `strava_activity_id` varchar(100) NOT NULL,
  `name` varchar(190) DEFAULT NULL,
  `sport` varchar(80) DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `duration_seconds` int(10) UNSIGNED DEFAULT NULL,
  `distance_meters` decimal(10,2) DEFAULT NULL,
  `avg_heart_rate` smallint(5) UNSIGNED DEFAULT NULL,
  `max_heart_rate` smallint(5) UNSIGNED DEFAULT NULL,
  `elevation_gain_m` decimal(8,2) DEFAULT NULL,
  `avg_speed_mps` decimal(8,3) DEFAULT NULL,
  `avg_pace_seconds_per_km` int(10) UNSIGNED DEFAULT NULL,
  `raw_data` longtext DEFAULT NULL,
  `synced_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coros_activity_id` (`strava_activity_id`),
  KEY `started_at` (`started_at`),
  KEY `sport` (`sport`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SQL);
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS `strava_activities`');
    }
}
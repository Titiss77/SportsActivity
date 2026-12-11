<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWorkoutSetsTable extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
CREATE TABLE `workout_sets` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `workout_id` int(10) UNSIGNED NOT NULL,
  `exercise_id` int(10) UNSIGNED NOT NULL,
  `set_number` int(10) UNSIGNED NOT NULL,
  `reps` int(10) UNSIGNED NOT NULL,
  `weight` decimal(6,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `workout_sets_workout_id_foreign` (`workout_id`),
  KEY `workout_sets_exercise_id_foreign` (`exercise_id`),
  CONSTRAINT `workout_sets_exercise_id_foreign` FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `workout_sets_workout_id_foreign` FOREIGN KEY (`workout_id`) REFERENCES `strength_workouts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SQL);
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS `workout_sets`');
    }
}
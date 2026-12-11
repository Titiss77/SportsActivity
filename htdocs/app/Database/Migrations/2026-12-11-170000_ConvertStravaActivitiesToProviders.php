<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ConvertStravaActivitiesToProviders extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
ALTER TABLE `strava_activities`
  DROP INDEX `coros_activity_id`,
  CHANGE COLUMN `strava_activity_id` `provider_activity_id` varchar(100) NOT NULL,
  ADD COLUMN `provider` varchar(24) NOT NULL DEFAULT 'strava' AFTER `user_id`,
  ADD UNIQUE KEY `uq_activities_user_provider_id` (`user_id`, `provider`, `provider_activity_id`)
SQL);

        $this->db->query('RENAME TABLE `strava_activities` TO `activities`');

        $this->db->query(<<<'SQL'
ALTER TABLE `strength_workouts`
  DROP INDEX `strava_activity_id`,
  CHANGE COLUMN `strava_activity_id` `provider_activity_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `provider` varchar(24) DEFAULT NULL AFTER `user_id`
SQL);

        $this->db->query(<<<'SQL'
UPDATE `strength_workouts`
SET `provider` = 'strava'
WHERE `provider_activity_id` IS NOT NULL
SQL);

        $this->db->query(<<<'SQL'
ALTER TABLE `strength_workouts`
  ADD UNIQUE KEY `uq_strength_user_provider_id` (`user_id`, `provider`, `provider_activity_id`)
SQL);

        $this->db->query(<<<'SQL'
ALTER TABLE `user_settings`
  ADD COLUMN `intervals_access_token` varchar(255) DEFAULT NULL,
  ADD COLUMN `intervals_athlete_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `intervals_athlete_name` varchar(190) DEFAULT NULL,
  ADD COLUMN `intervals_scope` varchar(255) DEFAULT NULL,
  ADD COLUMN `intervals_connected_at` datetime DEFAULT NULL,
  DROP COLUMN `strava_access_token`,
  DROP COLUMN `strava_refresh_token`,
  DROP COLUMN `strava_expires_at`,
  DROP COLUMN `strava_athlete_id`
SQL);
    }

    public function down(): void
    {
        $this->db->query(<<<'SQL'
ALTER TABLE `user_settings`
  DROP COLUMN `intervals_access_token`,
  DROP COLUMN `intervals_athlete_id`,
  DROP COLUMN `intervals_athlete_name`,
  DROP COLUMN `intervals_scope`,
  DROP COLUMN `intervals_connected_at`,
  ADD COLUMN `strava_access_token` varchar(255) DEFAULT NULL,
  ADD COLUMN `strava_refresh_token` varchar(255) DEFAULT NULL,
  ADD COLUMN `strava_expires_at` int(10) UNSIGNED DEFAULT NULL,
  ADD COLUMN `strava_athlete_id` varchar(100) DEFAULT NULL
SQL);

        $this->db->query('RENAME TABLE `activities` TO `strava_activities`');

        $this->db->query(<<<'SQL'
ALTER TABLE `strava_activities`
  DROP INDEX `uq_activities_user_provider_id`,
  CHANGE COLUMN `provider_activity_id` `strava_activity_id` varchar(100) NOT NULL,
  DROP COLUMN `provider`,
  ADD KEY `ix_legacy_activity_id` (`strava_activity_id`)
SQL);

        $this->db->query(<<<'SQL'
ALTER TABLE `strength_workouts`
  DROP INDEX `uq_strength_user_provider_id`,
  CHANGE COLUMN `provider_activity_id` `strava_activity_id` varchar(100) DEFAULT NULL,
  DROP COLUMN `provider`,
  ADD KEY `ix_legacy_strength_activity_id` (`strava_activity_id`)
SQL);
    }
}

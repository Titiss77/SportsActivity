<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTraductionActivitiesTable extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
CREATE TABLE `traduction_activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom_base` varchar(20) NOT NULL,
  `nom_trad` varchar(20) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SQL);
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS `traduction_activities`');
    }
}
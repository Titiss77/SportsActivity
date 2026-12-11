<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TraductionActivitiesSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'id' => 1,
                'nom_base' => 'Run',
                'nom_trad' => 'Course à pied',
            ],
            [
                'id' => 2,
                'nom_base' => 'Swim',
                'nom_trad' => 'Natation',
            ],
            [
                'id' => 3,
                'nom_base' => 'WeightTraining',
                'nom_trad' => 'Musculation',
            ],
            [
                'id' => 4,
                'nom_base' => 'Ride',
                'nom_trad' => 'Vélo',
            ],
            [
                'id' => 5,
                'nom_base' => 'Walk',
                'nom_trad' => 'Marche',
            ],
            [
                'id' => 6,
                'nom_base' => 'Workout',
                'nom_trad' => 'Entrainement ',
            ],
            [
                'id' => 7,
                'nom_base' => 'Hike',
                'nom_trad' => 'Randonnée',
            ],
            [
                'id' => 8,
                'nom_base' => 'Soccer',
                'nom_trad' => 'Foot',
            ],
            [
                'id' => 9,
                'nom_base' => 'VirtualRide',
                'nom_trad' => 'Vélo virtuel',
            ],
        ];

        $this->db->table('traduction_activities')->upsertBatch($data);
    }
}

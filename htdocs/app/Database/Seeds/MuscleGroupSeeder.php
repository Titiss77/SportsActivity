<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MuscleGroupSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'muscle_group_id' => 3,
                'Ordre' => 1,
                'libelle' => 'Tous',
            ],
            [
                'muscle_group_id' => 4,
                'Ordre' => 7,
                'libelle' => 'Abdos',
            ],
            [
                'muscle_group_id' => 5,
                'Ordre' => 2,
                'libelle' => 'Biceps',
            ],
            [
                'muscle_group_id' => 6,
                'Ordre' => 3,
                'libelle' => 'Triceps',
            ],
            [
                'muscle_group_id' => 7,
                'Ordre' => 10,
                'libelle' => 'Quads',
            ],
            [
                'muscle_group_id' => 8,
                'Ordre' => 11,
                'libelle' => 'Ischios',
            ],
            [
                'muscle_group_id' => 9,
                'Ordre' => 9,
                'libelle' => 'Fessiers',
            ],
            [
                'muscle_group_id' => 10,
                'Ordre' => 8,
                'libelle' => 'Lombaires',
            ],
            [
                'muscle_group_id' => 11,
                'Ordre' => 12,
                'libelle' => 'Mollets',
            ],
            [
                'muscle_group_id' => 12,
                'Ordre' => 5,
                'libelle' => 'Pecs',
            ],
            [
                'muscle_group_id' => 13,
                'Ordre' => 4,
                'libelle' => 'Epaules',
            ],
            [
                'muscle_group_id' => 15,
                'Ordre' => 6,
                'libelle' => 'Dos',
            ],
        ];

        $this->db->table('muscle_group')->upsertBatch($data);
    }
}

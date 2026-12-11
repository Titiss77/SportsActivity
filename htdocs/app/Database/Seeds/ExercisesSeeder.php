<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ExercisesSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'id' => 1,
                'name' => 'Curls jambes couchées',
                'muscle_group_id' => 8,
            ],
            [
                'id' => 2,
                'name' => 'Hip Trust',
                'muscle_group_id' => 9,
            ],
            [
                'id' => 3,
                'name' => 'Levée de mollets en position assise',
                'muscle_group_id' => 11,
            ],
            [
                'id' => 4,
                'name' => 'Extensions Triceps Poulie Haute',
                'muscle_group_id' => 6,
            ],
            [
                'id' => 5,
                'name' => 'Crunches Poulie Haute',
                'muscle_group_id' => 4,
            ],
            [
                'id' => 6,
                'name' => 'Presse Inclinée',
                'muscle_group_id' => 7,
            ],
            [
                'id' => 7,
                'name' => 'Extensions de jambes',
                'muscle_group_id' => 7,
            ],
            [
                'id' => 8,
                'name' => 'Extensions Lombaires',
                'muscle_group_id' => 10,
            ],
            [
                'id' => 9,
                'name' => 'Curls Marteau',
                'muscle_group_id' => 5,
            ],
            [
                'id' => 10,
                'name' => 'Crunches',
                'muscle_group_id' => 4,
            ],
            [
                'id' => 11,
                'name' => 'Levée de terre roumain',
                'muscle_group_id' => 8,
            ],
            [
                'id' => 12,
                'name' => 'Tractions',
                'muscle_group_id' => 15,
            ],
            [
                'id' => 13,
                'name' => 'Développé incliné',
                'muscle_group_id' => 12,
            ],
            [
                'id' => 14,
                'name' => 'Lever Latéral en position penchée',
                'muscle_group_id' => 13,
            ],
            [
                'id' => 15,
                'name' => 'Développé couché',
                'muscle_group_id' => 12,
            ],
            [
                'id' => 16,
                'name' => 'Levée Latéral d\'haltères',
                'muscle_group_id' => 13,
            ],
            [
                'id' => 17,
                'name' => 'Dragon Flag',
                'muscle_group_id' => 4,
            ],
            [
                'id' => 18,
                'name' => 'Rotation du câble',
                'muscle_group_id' => 4,
            ],
            [
                'id' => 19,
                'name' => 'Barbel Row',
                'muscle_group_id' => 15,
            ],
            [
                'id' => 20,
                'name' => 'Développé Militaire',
                'muscle_group_id' => 13,
            ],
            [
                'id' => 21,
                'name' => 'Curl',
                'muscle_group_id' => 5,
            ],
            [
                'id' => 22,
                'name' => 'Extensions Triceps Poulie Basse',
                'muscle_group_id' => 6,
            ],
            [
                'id' => 23,
                'name' => 'Roulement de roue',
                'muscle_group_id' => 4,
            ],
            [
                'id' => 24,
                'name' => 'Fentes sur Banc',
                'muscle_group_id' => 7,
            ],
            [
                'id' => 25,
                'name' => 'Arrachage d\'haltères',
                'muscle_group_id' => 3,
            ],
            [
                'id' => 26,
                'name' => 'Zercher Squat',
                'muscle_group_id' => 7,
            ],
        ];

        $this->db->table('exercises')->upsertBatch($data);
    }
}

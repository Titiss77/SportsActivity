<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityModel extends Model
{
    protected $table            = 'activities';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'user_id',
        'provider',
        'provider_activity_id',
        'name',
        'sport',
        'started_at',
        'duration_seconds',
        'distance_meters',
        'avg_heart_rate',
        'max_heart_rate',
        'elevation_gain_m',
        'avg_speed_mps',
        'avg_pace_seconds_per_km',
        'raw_data',
        'synced_at',
    ];

    public function getRecent(int $userId, int $limit = 20): array
    {
        return $this->where('user_id', $userId)
                    ->orderBy('started_at', 'DESC')
                    ->findAll(max(1, min($limit, 500)));
    }

    public function getActivitiesSince(int $userId): array
    {
        $sql = "
            SELECT * 
            FROM activities WHERE user_id = ?
            ORDER BY started_at DESC;
        ";
        return $this->db->query($sql, [$userId])->getResultArray();
    }

    public function getStatsBySport(int $userId): array
    {
        $sql = "
            SELECT sport,
                   COUNT(*) AS total_activities, 
                   ROUND(SUM(distance_meters)/1000, 2) AS total_distance, 
                   CONCAT(
                       FLOOR(COALESCE(SUM(duration_seconds), 0) / 3600), 'h ',
                       FLOOR((COALESCE(SUM(duration_seconds), 0) % 3600) / 60), 'min ',
                       COALESCE(SUM(duration_seconds), 0) % 60, 's'
                   ) AS total_duration
            FROM activities
            WHERE user_id = ?
            GROUP BY sport
            ORDER BY total_activities DESC
        ";
        return $this->db->query($sql, [$userId])->getResultArray();
    }

    public function getAllStats(int $userId): array
    {
        $sql = "
            SELECT 
                  COUNT(*) AS total_activities,
                  ROUND(SUM(distance_meters)/1000, 2) AS total_distance,
                  CONCAT(
                    FLOOR(COALESCE(SUM(duration_seconds), 0) / 3600), 'h ',
                    FLOOR((COALESCE(SUM(duration_seconds), 0) % 3600) / 60), 'min ',
                    COALESCE(SUM(duration_seconds), 0) % 60, 's'
                ) AS total_duration
            FROM activities
            WHERE user_id = ?
        ";
        return $this->db->query($sql, [$userId])->getRowArray();
    }

    public function getMonthlyDistance(int $userId, int $months = 6): array
    {
        $months = max(1, min($months, 24));
        $sql = "
            SELECT DATE_FORMAT(started_at, '%Y-%m') AS month_key,
                   COALESCE(SUM(distance_meters), 0) AS distance_meters
            FROM activities
            WHERE user_id = ?
              AND sport NOT IN ('WeightTraining', 'Workout')
              AND started_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL ? MONTH), '%Y-%m-01')
            GROUP BY DATE_FORMAT(started_at, '%Y-%m')
            ORDER BY month_key ASC
        ";
        return $this->db->query($sql, [$userId, $months])->getResultArray();
    }

    public function upsertFromIntervals(int $userId, array $activity): bool
    {
        if (empty($activity['id'])) {
            return false;
        }

        $startedAt = !empty($activity['start_date_local'])
            ? $activity['start_date_local']
            : ($activity['start_date'] ?? null);
        $startTimestamp = $startedAt ? strtotime((string) $startedAt) : false;
        $startedAt = $startTimestamp !== false ? date('Y-m-d H:i:s', $startTimestamp) : null;
        $duration = $activity['moving_time'] ?? $activity['elapsed_time'] ?? null;
        $distance = $activity['icu_distance'] ?? $activity['distance'] ?? null;

        $record = [
            'user_id'              => $userId,
            'provider'             => 'intervals',
            'provider_activity_id' => (string) $activity['id'],
            'name'                 => $activity['name'] ?? 'Activité Intervals.icu',
            'sport'                => $activity['type'] ?? $activity['sport_type'] ?? 'Inconnu',
            'started_at'           => $startedAt,
            'duration_seconds'     => $duration !== null ? max(0, (int) round((float) $duration)) : null,
            'distance_meters'      => $distance !== null ? max(0, (float) $distance) : null,
            'avg_heart_rate'       => isset($activity['average_heartrate']) ? (int) round((float) $activity['average_heartrate']) : null,
            'max_heart_rate'       => isset($activity['max_heartrate']) ? (int) round((float) $activity['max_heartrate']) : null,
            'elevation_gain_m'     => isset($activity['total_elevation_gain']) ? (float) $activity['total_elevation_gain'] : null,
            'avg_speed_mps'        => isset($activity['average_speed']) ? (float) $activity['average_speed'] : null,
            'raw_data'             => json_encode($activity, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'synced_at'            => date('Y-m-d H:i:s'),
        ];

        $existing = $this->where('user_id', $userId)
            ->where('provider', 'intervals')
            ->where('provider_activity_id', $record['provider_activity_id'])
            ->first();

        if ($existing) {
            return $this->update($existing['id'], $record);
        }

        return (bool) $this->insert($record);
    }

    public function getCurrentMonthStats(int $userId): array
    {
        $sql = "
            SELECT sport, 
                   COUNT(*) as total_sessions, 
                   COALESCE(SUM(distance_meters), 0) AS total_distance,
                   COALESCE(SUM(duration_seconds), 0) AS total_time
            FROM activities
            WHERE user_id = ?
              AND MONTH(started_at) = MONTH(CURDATE())
              AND YEAR(started_at) = YEAR(CURDATE())
            GROUP BY sport
        ";
        return $this->db->query($sql, [$userId])->getResultArray();
    }

    public function getStreakStats(int $userId): array
    {
        $sql = "
            SELECT started_at
            FROM activities 
            WHERE user_id = ? 
              AND started_at IS NOT NULL
              AND duration_seconds >= 60
            ORDER BY started_at DESC
        ";
        $activities = $this->db->query($sql, [$userId])->getResultArray();
        
        if (empty($activities)) {
            return ['streak_weeks' => 0, 'total_in_streak' => 0];
        }
        
        $weeksMap = [];
        foreach ($activities as $act) {
            $dt = new \DateTime($act['started_at']);
            $yw = $dt->format('oW'); 
            
            if (!isset($weeksMap[$yw])) {
                $weeksMap[$yw] = 0;
            }
            $weeksMap[$yw]++;
        }
        
        $streakWeeks = 0;
        $totalInStreak = 0;
        
        $iterDate = new \DateTime();
        $currentYw = $iterDate->format('oW');
        
        if (!isset($weeksMap[$currentYw])) {
            $iterDate->modify('-1 week');
            $iterYw = $iterDate->format('oW');
            
            if (!isset($weeksMap[$iterYw])) {
                return ['streak_weeks' => 0, 'total_in_streak' => 0];
            }
        } else {
            $iterYw = $currentYw;
        }
        
        while (isset($weeksMap[$iterYw])) {
            $streakWeeks++;
            $totalInStreak += $weeksMap[$iterYw];
            
            $iterDate->modify('-1 week');
            $iterYw = $iterDate->format('oW');
        }
        
        return [
            'streak_weeks' => $streakWeeks,
            'total_in_streak' => $totalInStreak
        ];
    }

}

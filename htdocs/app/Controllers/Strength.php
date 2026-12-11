<?php

namespace App\Controllers;

use App\Models\StrengthWorkoutModel;
use App\Models\WorkoutSetModel;
use App\Models\ActivityModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Strength extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $exercises = $db->table('exercises')
            ->select('exercises.id, exercises.name, muscle_group.libelle as muscle_group')
            ->join('muscle_group', 'muscle_group.muscle_group_id = exercises.muscle_group_id', 'left')
            ->orderBy('exercises.name', 'ASC')
            ->get()->getResultArray();
        
        return view('strength/index', [
            'title' => 'Progression Musculation',
            'exercises' => $exercises
        ]);
    }

    public function workout($id = null)
    {
        if ($id === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $userId = auth()->id();
        $workoutModel = new StrengthWorkoutModel();
        $requestedProvider = $this->request->getGet('provider');
        $isLocalWorkout = $this->request->getGet('local') === '1';
        $provider = (string) ($requestedProvider ?? 'strava');

        if ($isLocalWorkout) {
            $workout = $workoutModel->where('id', (int) $id)->where('user_id', $userId)->first();

            if (!$workout) {
                throw PageNotFoundException::forPageNotFound();
            }
        } else {
            $workout = $workoutModel->where('provider', $provider)
                ->where('provider_activity_id', $id)
                ->where('user_id', $userId)
                ->first();

            if (!$workout) {
                $activityModel = new ActivityModel();
                $activity = $activityModel->where('provider', $provider)
                    ->where('provider_activity_id', $id)
                    ->where('user_id', $userId)
                    ->first();

                if (!$activity && $requestedProvider === null && is_numeric($id)) {
                    $workout = $workoutModel->where('id', (int) $id)
                        ->where('user_id', $userId)
                        ->first();
                }

                if (!$activity && !$workout) {
                    throw PageNotFoundException::forPageNotFound();
                }

                if ($activity) {
                    $workout = [
                        'id' => null,
                        'provider' => $activity['provider'],
                        'provider_activity_id' => $activity['provider_activity_id'],
                        'date' => $activity['started_at'],
                        'notes' => '',
                    ];
                }
            }
        }

        $setModel = new WorkoutSetModel();
        $rawSets = [];
        
        if (!empty($workout['id'])) {
            $rawSets = $setModel->getWorkoutDetails((int)$workout['id']);
        }

        $exercises = [];
        $totalVolume = 0;
        
        foreach ($rawSets as $set) {
            $exId = $set['exercise_id'];
            if (!isset($exercises[$exId])) {
                $exercises[$exId] = [
                    'id'           => $exId,
                    'name'         => $set['exercise_name'],
                    'muscle_group' => $set['muscle_group'] ?? 'Autre',
                    'sets'         => []
                ];
            }
            $exercises[$exId]['sets'][] = $set;
            $totalVolume += ($set['reps'] * $set['weight']);
        }

        return view('strength/workout', [
            'title'       => 'Détail de la séance',
            'workout'     => $workout,
            'exercises'   => $exercises,
            'totalVolume' => $totalVolume
        ]);
    }

    public function localWorkout($id = null)
    {
        if ($id === null || !is_numeric($id)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return redirect()->to(site_url('workout/' . (int) $id . '?local=1'));
    }

    public function exercise($id = null)
    {
        if ($id === null || !is_numeric($id)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $userId = auth()->id();
        $db = \Config\Database::connect();
        
        $exercise = $db->table('exercises')
            ->select('exercises.*, muscle_group.libelle as muscle_group')
            ->join('muscle_group', 'muscle_group.muscle_group_id = exercises.muscle_group_id', 'left')
            ->where('exercises.id', (int)$id)
            ->get()->getRowArray();

        if (!$exercise) {
            throw PageNotFoundException::forPageNotFound();
        }

        $setModel = new WorkoutSetModel();
        $evolution = $setModel->getExerciseEvolution($userId, (int)$id);

        return view('strength/exercise', [
            'title'         => 'Progression : ' . $exercise['name'],
            'exercise'      => $exercise,
            'evolutionData' => $evolution
        ]);
    }

    public function form()
    {
        $date = $this->request->getGet('date') ?? date('Y-m-d');
        $name = $this->request->getGet('name') ?? 'Nouvelle séance';
        $providerActivityId = $this->request->getGet('provider_activity_id') ?? '';
        $provider = $this->request->getGet('provider') ?? '';
        $workoutId = $this->request->getGet('workout_id') ?? '';

        $db = \Config\Database::connect();
        $exercises = $db->table('exercises')
            ->select('exercises.id, exercises.name, muscle_group.libelle as muscle_group')
            ->join('muscle_group', 'muscle_group.muscle_group_id = exercises.muscle_group_id', 'left')
            ->orderBy('exercises.name', 'ASC')
            ->get()->getResultArray();

        // Ajout : Récupérer tous les groupes musculaires pour le menu déroulant
        $muscleGroups = $db->table('muscle_group')->orderBy('Ordre', 'ASC')->get()->getResultArray();

        return view('strength/form', [
            'title'        => 'Renseigner : ' . $name,
            'date'         => $date,
            'providerActivityId' => $providerActivityId,
            'provider'     => $provider,
            'workoutId'    => $workoutId,
            'exercises'    => $exercises,
            'muscleGroups' => $muscleGroups
        ]);
    }

    public function save()
    {
        $userId = auth()->id();
        $date = $this->request->getPost('date');
        $notes = $this->request->getPost('notes');
        $providerActivityId = $this->request->getPost('provider_activity_id');
        $provider = $this->request->getPost('provider') ?: null;
        $workoutId = $this->request->getPost('workout_id');
        
        $workoutModel = new StrengthWorkoutModel();
        
        if (empty($workoutId)) {
            $existingWorkout = null;
            if (!empty($providerActivityId) && !empty($provider)) {
                $existingWorkout = $workoutModel->where('user_id', $userId)
                                                ->where('provider', $provider)
                                                ->where('provider_activity_id', $providerActivityId)
                                                ->first();
            }
            if (!$existingWorkout && empty($providerActivityId) && !empty($date)) {
                $existingWorkout = $workoutModel->where('user_id', $userId)
                                                ->like('date', $date, 'after')
                                                ->first();
            }

            if ($existingWorkout) {
                $workoutId = $existingWorkout['id'];
            } else {
                $workoutDateTime = ($date ?: date('Y-m-d')) . ' 12:00:00';
                if (!empty($providerActivityId) && !empty($provider)) {
                    $activityModel = new ActivityModel();
                    $linkedActivity = $activityModel->where('user_id', $userId)
                                               ->where('provider', $provider)
                                               ->where('provider_activity_id', $providerActivityId)
                                               ->first();
                    if ($linkedActivity && !empty($linkedActivity['started_at'])) {
                        $workoutDateTime = $linkedActivity['started_at'];
                    }
                }
                
                $workoutId = $workoutModel->insert([
                    'user_id'            => $userId,
                    'provider'           => $provider,
                    'provider_activity_id' => $providerActivityId ?: null,
                    'date'               => $workoutDateTime, 
                    'notes'              => $notes ?: 'Séance saisie manuellement'
                ]);
            }
        }
        
        $exerciseId = $this->request->getPost('exercise_id');
        $newExerciseName = $this->request->getPost('new_exercise_name');
        $newExerciseGroup = $this->request->getPost('new_exercise_group') ?: 'Autre';

        $db = \Config\Database::connect();

        if ($exerciseId === 'new' && !empty($newExerciseName)) {
            $groupLibelle = trim($newExerciseGroup);
            $mg = $db->table('muscle_group')->where('libelle', $groupLibelle)->get()->getRow();
            
            if ($mg) {
                $mgId = $mg->muscle_group_id;
            } else {
                $db->table('muscle_group')->insert([
                    'libelle' => $groupLibelle,
                    'Ordre' => 99
                ]);
                $mgId = $db->insertID();
            }

            $db->table('exercises')->insert([
                'name'            => trim($newExerciseName),
                'muscle_group_id' => $mgId
            ]);
            $exerciseId = $db->insertID();
        }

        $repsArray = $this->request->getPost('reps');
        $weightArray = $this->request->getPost('weight');

        if ($workoutId && $exerciseId && is_array($repsArray) && is_array($weightArray)) {
            $setModel = new WorkoutSetModel();
            
            $existingSetsCount = $setModel->where('workout_id', $workoutId)->where('exercise_id', $exerciseId)->countAllResults();
            $setNumber = $existingSetsCount + 1;
            
            foreach ($repsArray as $index => $reps) {
                $weight = $weightArray[$index] ?? 0;
                
                if ($reps !== '' && $weight !== '') {
                    $setModel->insert([
                        'workout_id'  => $workoutId,
                        'exercise_id' => $exerciseId,
                        'set_number'  => $setNumber,
                        'reps'        => $reps,
                        'weight'      => $weight
                    ]);
                    $setNumber++;
                }
            }
        }

        if (!empty($providerActivityId) && !empty($provider)) {
            $redirect = site_url('workout/' . rawurlencode((string) $providerActivityId) . '?provider=' . rawurlencode((string) $provider));
        } else {
            $redirect = site_url('workout/local/' . (int) $workoutId);
        }
        return redirect()->to($redirect)->with('success', 'Séries enregistrées avec succès !');
    }
}

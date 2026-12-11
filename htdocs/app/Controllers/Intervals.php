<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ActivityModel;
use App\Services\IntervalsService;
use DateTimeImmutable;
use RuntimeException;

class Intervals extends BaseController
{
    public function connect()
    {
        try {
            $state = bin2hex(random_bytes(32));
            session()->set('intervals_oauth_state', $state);

            return redirect()->to((new IntervalsService())->authorizationUrl($state));
        } catch (RuntimeException $exception) {
            return redirect()->to('/')->with('error', $exception->getMessage());
        }
    }

    public function callback()
    {
        $error = $this->request->getGet('error');
        $state = (string) $this->request->getGet('state');
        $expectedState = (string) session()->get('intervals_oauth_state');
        session()->remove('intervals_oauth_state');

        if ($error !== null) {
            return redirect()->to('/profile')->with('error', 'La connexion Intervals.icu a été refusée.');
        }

        if ($expectedState === '' || $state === '' || !hash_equals($expectedState, $state)) {
            return redirect()->to('/profile')->with('error', 'La vérification de sécurité OAuth a échoué. Réessaie la connexion.');
        }

        $code = (string) $this->request->getGet('code');

        if ($code === '') {
            return redirect()->to('/profile')->with('error', 'Le code d’autorisation Intervals.icu est manquant.');
        }

        try {
            $data = (new IntervalsService())->exchangeAuthorizationCode($code);
            $accessToken = (string) ($data['access_token'] ?? '');
            $athlete = is_array($data['athlete'] ?? null) ? $data['athlete'] : [];
            $athleteId = (string) ($athlete['id'] ?? '');
            $scopeValue = $data['scope'] ?? '';
            $scope = is_array($scopeValue) ? implode(' ', $scopeValue) : (string) $scopeValue;
            $grantedScopes = preg_split('/[\s,]+/', strtoupper($scope), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            if ($accessToken === '' || $athleteId === '' || !in_array('ACTIVITY:READ', $grantedScopes, true)) {
                throw new RuntimeException('Intervals.icu n’a pas accordé le droit de lecture des activités.');
            }

            $db = \Config\Database::connect();
            $userId = auth()->id();
            $settings = [
                'intervals_access_token' => $accessToken,
                'intervals_athlete_id'   => $athleteId,
                'intervals_athlete_name' => (string) ($athlete['name'] ?? ''),
                'intervals_scope'        => $scope,
                'intervals_connected_at' => date('Y-m-d H:i:s'),
            ];

            if ($db->table('user_settings')->where('user_id', $userId)->countAllResults() > 0) {
                $db->table('user_settings')->where('user_id', $userId)->update($settings);
            } else {
                $settings['user_id'] = $userId;
                $db->table('user_settings')->insert($settings);
            }

            return redirect()->to('/')->with('success', 'Compte Intervals.icu connecté avec succès.');
        } catch (RuntimeException $exception) {
            return redirect()->to('/profile')->with('error', $exception->getMessage());
        }
    }

    public function disconnect()
    {
        $userId = auth()->id();
        $db = \Config\Database::connect();
        $settings = $db->table('user_settings')->where('user_id', $userId)->get()->getRowArray();
        $revokeFailed = false;

        if (!empty($settings['intervals_access_token'])) {
            try {
                (new IntervalsService())->revokeAccess($settings['intervals_access_token']);
            } catch (RuntimeException) {
                $revokeFailed = true;
            }
        }

        $db->table('user_settings')->where('user_id', $userId)->update([
            'intervals_access_token' => null,
            'intervals_athlete_id'   => null,
            'intervals_athlete_name' => null,
            'intervals_scope'        => null,
            'intervals_connected_at' => null,
        ]);

        if ($revokeFailed) {
            return redirect()->to('/profile')->with('error', 'La liaison locale a été supprimée, mais Intervals.icu n’a pas confirmé la révocation distante.');
        }

        return redirect()->to('/profile')->with('success', 'Compte Intervals.icu déconnecté.');
    }

    public function sync()
    {
        $userId = auth()->id();
        $db = \Config\Database::connect();
        $settings = $db->table('user_settings')->where('user_id', $userId)->get()->getRowArray();

        if (empty($settings['intervals_access_token'])) {
            return redirect()->to('/')->with('error', 'Connecte d’abord ton compte Intervals.icu.');
        }

        $oldest = (string) $this->request->getPost('start_date');
        $newest = (string) $this->request->getPost('end_date');

        if (!$this->isValidDate($oldest) || !$this->isValidDate($newest) || $oldest > $newest) {
            return redirect()->to('/')->with('error', 'Sélectionne une période valide pour la synchronisation.');
        }

        try {
            $activities = (new IntervalsService())->listActivities(
                $settings['intervals_access_token'],
                $oldest,
                $newest,
            );

            $activityModel = new ActivityModel();
            $importedCount = 0;

            foreach ($activities as $activity) {
                $activityStart = !empty($activity['start_date_local'])
                    ? $activity['start_date_local']
                    : ($activity['start_date'] ?? '');
                $activityDate = substr((string) $activityStart, 0, 10);

                if ($activityDate < $oldest || $activityDate > $newest) {
                    continue;
                }

                if ($activityModel->upsertFromIntervals((int) $userId, $activity)) {
                    $importedCount++;
                }
            }

            if ($importedCount === 0) {
                return redirect()->to('/')->with('success', 'Aucune activité accessible à importer sur cette période. Les activités importées depuis Strava ne sont pas exposées par l’API Intervals.icu.');
            }

            return redirect()->to('/')->with('success', "Synchronisation terminée : {$importedCount} activité(s) ajoutée(s) ou mise(s) à jour.");
        } catch (RuntimeException $exception) {
            return redirect()->to('/')->with('error', $exception->getMessage());
        }
    }

    private function isValidDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}

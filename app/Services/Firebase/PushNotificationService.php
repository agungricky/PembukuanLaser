<?php

namespace App\Services\Firebase;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PushNotificationService
{
    // Mendapatkan access token Firebase
    public function getAccessToken(): string
    {
        $path = config('firebase.credentials');

        if (!is_readable($path)) {
            throw new RuntimeException('File kredensial Firebase tidak ditemukan atau tidak dapat dibaca.');
        }

        $credentials = new ServiceAccountCredentials(
            'https://www.googleapis.com/auth/firebase.messaging',
            $path
        );

        $token = $credentials->fetchAuthToken();

        if (empty($token['access_token'])) {
            throw new RuntimeException('Gagal mendapatkan access token Firebase.');
        }

        return $token['access_token'];
    }

    // Mengirim push notification ke satu perangkat
    public function send(
        string $token,
        string $title,
        string $body,
        array $data = [],
        bool $isFid = false
    ): array {
        $projectId = config('firebase.project_id');

        if (empty($projectId)) {
            throw new RuntimeException('Firebase Project ID belum dikonfigurasi.');
        }

        $message = [
            ($isFid ? 'fid' : 'token') => $token,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
        ];

        if (!empty($data)) {
            $message['data'] = array_map('strval', $data);
        }

        return Http::withToken($this->getAccessToken())
            ->acceptJson()
            ->timeout(30)
            ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                'message' => $message,
            ])
            ->throw()
            ->json();
    }
}
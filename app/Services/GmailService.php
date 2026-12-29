<?php

namespace App\Services;

use App\Models\GoogleToken;
use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;
use RuntimeException;

class GmailService
{
    private function getClient(): Client
    {
        $token = GoogleToken::findOrFail(1);

        $client = new Client();

        $client->setClientId(
            config('services.google.client_id')
        );

        $client->setClientSecret(
            config('services.google.client_secret')
        );

        $client->setRedirectUri(
            config('services.google.redirect')
        );


        $client->setAccessToken([
            'access_token' => $token->access_token,
            'refresh_token' => $token->refresh_token,
        ]);

        if ($token->expires_at->isPast()) {
            if (empty($token->refresh_token)) {
                throw new RuntimeException('El token de Google no tiene refresh token.');
            }

            $newToken = $client->fetchAccessTokenWithRefreshToken(
                $token->refresh_token
            );

            if (isset($newToken['error'])) {
                throw new RuntimeException(
                    'Google rechazó la renovación del token: ' . $newToken['error']
                );
            }

            if (empty($newToken['access_token']) || empty($newToken['expires_in'])) {
                throw new RuntimeException('Google no devolvió un token de acceso válido.');
            }

            $client->setAccessToken($newToken);

            $token->update([
                'access_token' => $newToken['access_token'],
                'refresh_token' => $newToken['refresh_token'] ?? $token->refresh_token,
                'expires_at' => now()->addSeconds(
                    (int) $newToken['expires_in']
                )
            ]);

            $client->setAccessToken($newToken);
        }



        return $client;
    }


    public function send(
        string $to,
        string $subject,
        string $html
    ): void {

        $gmail = new Gmail(
            $this->getClient()
        );


        $rawMessage =
            "To: {$to}\r\n" .
            "Subject: {$subject}\r\n" .
            "Content-Type: text/html; charset=UTF-8\r\n\r\n" .
            $html;


        $encodedMessage = rtrim(
            strtr(
                base64_encode($rawMessage),
                '+/',
                '-_'
            ),
            '='
        );


        $message = new Message();

        $message->setRaw($encodedMessage);


        $gmail
            ->users_messages
            ->send(
                'me',
                $message
            );
    }
}

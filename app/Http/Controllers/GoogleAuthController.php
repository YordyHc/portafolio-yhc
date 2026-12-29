<?php

namespace App\Http\Controllers;

use Google\Client;
use App\Models\GoogleToken;
use Illuminate\Http\Request;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        $client = new Client();

        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setRedirectUri(config('services.google.redirect'));

        $client->addScope(
            'https://www.googleapis.com/auth/gmail.send'
        );

        $client->setAccessType('offline');
        $client->setPrompt('consent');


        return redirect(
            $client->createAuthUrl()
        );
    }



    public function callback(Request $request)
    {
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

        $token = $client->fetchAccessTokenWithAuthCode(
            $request->code
        );

        if (isset($token['error'])) {
            abort(400, 'Google no pudo completar la autorización.');
        }

        $existingToken = GoogleToken::find(1);
        $refreshToken = $token['refresh_token'] ?? $existingToken?->refresh_token;

        if (empty($token['access_token']) || empty($token['expires_in']) || empty($refreshToken)) {
            abort(400, 'Google no devolvió los datos necesarios para guardar la autorización.');
        }

        GoogleToken::updateOrCreate(
            ['id' => 1],
            [
                'access_token' => $token['access_token'],
                'refresh_token' => $refreshToken,
                'expires_at' => now()->addSeconds((int) $token['expires_in'])
            ]
        );

        return 'Cuenta Gmail conectada correctamente';
    }
}

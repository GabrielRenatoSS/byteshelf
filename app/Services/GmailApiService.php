<?php

namespace App\Services;

use App\Models\GmailConnection;
use Google\Client as GoogleClient;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;
use RuntimeException;

class GmailApiService
{
    /**
     * Cria o cliente OAuth exclusivo da Gmail API.
     */
    public function client(): GoogleClient
    {
        $clientId = config('services.gmail.client_id');
        $clientSecret = config('services.gmail.client_secret');
        $redirectUri = config('services.gmail.redirect');

        if (!$clientId || !$clientSecret || !$redirectUri) {
            throw new RuntimeException(
                'As credenciais OAuth da Gmail API não estão configuradas.'
            );
        }

        $client = new GoogleClient();

        $client->setApplicationName(config('app.name', 'ByteShelf'));
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri($redirectUri);

        $client->setAccessType('offline');
        $client->setPrompt('consent select_account');
        $client->setIncludeGrantedScopes(true);

        $client->setScopes([
            'openid',
            'email',
            'https://www.googleapis.com/auth/gmail.send',
            'https://www.googleapis.com/auth/gmail.metadata',
        ]);

        return $client;
    }

    /**
     * Gera o endereço de autorização Google.
     */
    public function authorizationUrl(string $state): string
    {
        $client = $this->client();

        $client->setState($state);

        return $client->createAuthUrl();
    }

    /**
     * Troca o código OAuth pelos tokens e identifica a conta.
     */
    public function exchangeAuthorizationCode(string $code): array
    {
        $client = $this->client();

        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (!empty($token['error'])) {
            throw new RuntimeException(
                $token['error_description'] ?? $token['error']
            );
        }

        if (empty($token['access_token']) || empty($token['id_token'])) {
            throw new RuntimeException(
                'O Google não retornou os dados necessários.'
            );
        }

        $claims = $client->verifyIdToken($token['id_token']);

        if (
            !$claims ||
            empty($claims['email']) ||
            !filter_var(
                $claims['email_verified'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            )
        ) {
            throw new RuntimeException(
                'Não foi possível confirmar a identidade da conta Google.'
            );
        }

        return [
            'email' => strtolower($claims['email']),
            'refresh_token' => $token['refresh_token'] ?? null,
        ];
    }

    /**
     * Envia uma mensagem HTML pela conta Gmail conectada.
     */
    public function sendHtml(
        GmailConnection $connection,
        string $recipient,
        string $subject,
        string $html
    ): void {

        $senderEmail = strtolower(trim($connection->email));

        if (
            !filter_var($recipient, FILTER_VALIDATE_EMAIL) ||
            !filter_var($senderEmail, FILTER_VALIDATE_EMAIL)
        ) {
            throw new RuntimeException(
                'Endereço de e-mail inválido.'
            );
        }

        // Verifica se a conexão pertence à finalidade correta.
        if ($connection->isRecovery()) {

            $expected = strtolower(
                config(
                    'services.gmail.recovery_email',
                    'byteshelf2026@gmail.com'
                )
            );

            if (
                $connection->user_id !== null ||
                $senderEmail !== $expected
            ) {
                throw new RuntimeException(
                    'Conta de recuperação inválida.'
                );
            }

        } elseif (!$connection->isAdminConnection()) {

            throw new RuntimeException(
                'Conexão Gmail de administrador inválida.'
            );
        }

        // Recupera o Refresh Token criptografado no banco.
        $refreshToken = $connection->refresh_token;

        if (!$refreshToken) {
            throw new RuntimeException(
                'A conexão Gmail não possui autorização válida.'
            );
        }

        $client = $this->client();

        // Renova o token de acesso.
        $token = $client->fetchAccessTokenWithRefreshToken(
            $refreshToken
        );

        if (
            !empty($token['error']) ||
            empty($token['access_token'])
        ) {
            throw new RuntimeException(
                'Não foi possível renovar a autorização do Gmail. Reconecte a conta.'
            );
        }

        // Atualiza o Refresh Token se o Google fornecer outro.
        if (
            !empty($token['refresh_token']) &&
            $token['refresh_token'] !== $refreshToken
        ) {
            $connection->refresh_token = $token['refresh_token'];
            $connection->save();
        }

        $client->setAccessToken($token);

        $gmail = new Gmail($client);

        // Confere a identidade da conta autenticada.
        $profile = $gmail->users->getProfile('me');

        $authenticatedEmail = strtolower(
            trim((string) $profile->getEmailAddress())
        );

        if ($authenticatedEmail !== $senderEmail) {
            throw new RuntimeException(
                'A conta autenticada não corresponde ao remetente cadastrado.'
            );
        }

        // Protege o cabeçalho do assunto.
        $subject = trim(
            str_replace(["\r", "\n"], '', $subject)
        );

        $encodedSubject = '=?UTF-8?B?' .
            base64_encode($subject) .
            '?=';

        // Monta os cabeçalhos da mensagem.
        $headers = [
            'From: ByteShelf <' . $senderEmail . '>',
            'To: ' . $recipient,
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        $rawMessage = implode("\r\n", $headers)
            . "\r\n\r\n"
            . chunk_split(
                base64_encode($html),
                76,
                "\r\n"
            );

        // Codifica a mensagem no formato exigido pela Gmail API.
        $encodedMessage = rtrim(
            strtr(base64_encode($rawMessage), '+/', '-_'),
            '='
        );

        $message = new Message();
        $message->setRaw($encodedMessage);

        // Envia a mensagem.
        $gmail->users_messages->send('me', $message);
    }
}

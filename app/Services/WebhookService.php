<?php

namespace App\Services;

use App\DTOs\SendMessageResponseDTO;
use App\Exceptions\MessageSendingException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    public function __construct(
        private readonly string $webhookUrl,
        private readonly string $authKey,
        private readonly int $timeout,
        private readonly int $retryTimes,
        private readonly int $retrySleep,
    ) {}

    /**
     * @throws MessageSendingException
     */
    public function sendMessage(string $phoneNumber, string $content): SendMessageResponseDTO
    {
        try {
            $response = $this->sendRequest($phoneNumber, $content);
            $this->validateResponse($response);

            $data = $response->json();

            // Validate JSON response is not null
            if ($data === null) {
                throw new MessageSendingException(
                    "Webhook returned invalid JSON. Body: " . $response->body()
                );
            }

            $this->validateMessageId($data);
            $this->logSuccess($phoneNumber, $data['messageId']);

            return SendMessageResponseDTO::fromWebhookResponse($data, $response->status());

        } catch (ConnectionException $e) {
            $this->logConnectionError($phoneNumber, $e);
            throw new MessageSendingException("Connection failed: {$e->getMessage()}", 0, $e);

        } catch (RequestException $e) {
            $this->logRequestError($phoneNumber, $e);
            throw new MessageSendingException("Request failed: {$e->getMessage()}", 0, $e);
        }
    }

    private function sendRequest(string $phoneNumber, string $content): Response
    {
        return Http::withHeaders([
            'Content-Type' => 'application/json',
            'x-ins-auth-key' => $this->authKey,
        ])
            ->timeout($this->timeout)
            ->retry($this->retryTimes, $this->retrySleep)
            ->post($this->webhookUrl, [
                'to' => $phoneNumber,
                'content' => $content,
            ]);
    }

    private function validateResponse(Response $response): void
    {
        if (!$response->successful()) {
            throw new MessageSendingException(
                "Webhook returned non-successful status: {$response->status()}"
            );
        }
    }

    private function validateMessageId(array $data): void
    {
        if (!isset($data['messageId'])) {
            throw new MessageSendingException('Webhook response missing messageId');
        }
    }

    private function logSuccess(string $phoneNumber, string $messageId): void
    {
        Log::info('Message sent successfully', [
            'phone_number' => $phoneNumber,
            'message_id' => $messageId,
        ]);
    }

    private function logConnectionError(string $phoneNumber, ConnectionException $e): void
    {
        Log::error('Webhook connection failed', [
            'phone_number' => $phoneNumber,
            'error' => $e->getMessage(),
        ]);
    }

    private function logRequestError(string $phoneNumber, RequestException $e): void
    {
        Log::error('Webhook request failed', [
            'phone_number' => $phoneNumber,
            'error' => $e->getMessage(),
        ]);
    }
}

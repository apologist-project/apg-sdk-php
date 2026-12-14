<?php

namespace Apologist\Channels;

use Psr\Http\Client\ClientInterface;
use Apologist\Core\Client\RawClient;
use Apologist\Channels\Types\GetChatwootChannelStatusResponse;
use Apologist\Exceptions\ApologistAiException;
use Apologist\Exceptions\ApologistAiApiException;
use Apologist\Core\Json\JsonApiRequest;
use Apologist\Environments;
use Apologist\Core\Client\HttpMethod;
use JsonException;
use Psr\Http\Client\ClientExceptionInterface;
use Apologist\Channels\Requests\ChatwootWebhookPayload;
use Apologist\Channels\Types\GetManychatChannelStatusResponse;
use Apologist\Channels\Requests\ManychatWebhookPayload;
use Apologist\Channels\Types\GetDiscordChannelStatusResponse;
use Apologist\Channels\Requests\ReceiveDiscordInteractionRequest;
use Apologist\Channels\Types\GetLineChannelStatusResponse;
use Apologist\Channels\Requests\ReceiveLineWebhookRequest;
use Apologist\Channels\Requests\VerifyFacebookWebhookRequest;
use Apologist\Channels\Requests\ReceiveFacebookMessageRequest;
use Apologist\Channels\Requests\ReceiveTelegramUpdateRequest;
use Apologist\Channels\Requests\ReceiveTwilioMessageRequest;
use Apologist\Core\Client\UrlEncodedApiRequest;
use Apologist\Channels\Requests\VerifyWhatsAppWebhookRequest;
use Apologist\Channels\Requests\ReceiveWhatsAppMessageRequest;

class ChannelsClient
{
    /**
     * @var array{
     *   baseUrl?: string,
     *   client?: ClientInterface,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     * } $options @phpstan-ignore-next-line Property is used in endpoint methods via HttpEndpointGenerator
     */
    private array $options;

    /**
     * @var RawClient $client
     */
    private RawClient $client;

    /**
     * @param RawClient $client
     * @param ?array{
     *   baseUrl?: string,
     *   client?: ClientInterface,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     * } $options
     */
    public function __construct(
        RawClient $client,
        ?array $options = null,
    ) {
        $this->client = $client;
        $this->options = $options ?? [];
    }

    /**
     * Returns the status of the Chatwoot channel. Used as a lightweight health/verification endpoint.
     *
     * Example:
     * ```php
     * $client->channels->getChatwootChannelStatus(
     *     'id',
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return ?GetChatwootChannelStatusResponse
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function getChatwootChannelStatus(string $id, ?array $options = null): ?GetChatwootChannelStatusResponse
    {
        $options = array_merge($this->options, $options ?? []);
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/chatwoot",
                    method: HttpMethod::GET,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                $json = $response->getBody()->getContents();
                if (empty($json)) {
                    return null;
                }
                return GetChatwootChannelStatusResponse::fromJson($json);
            }
        } catch (JsonException $e) {
            throw new ApologistAiException(message: "Failed to deserialize response: {$e->getMessage()}", previous: $e);
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Receives Chatwoot Agent Bot webhook events for the channel. Chatwoot owns the messaging inbox (Facebook, website widget, and others). This Agent replies through the Chatwoot API and maps native bot handoff to conversation pause/resume. Requests are verified via the `X-Chatwoot-Signature` HMAC-SHA256 header using the configured webhook secret unless an `api_key` is present and no secret is set. The route acknowledges immediately (Chatwoot times out in about 5 seconds) and processes events asynchronously.
     *
     * Example:
     * ```php
     * $client->channels->receiveChatwootWebhook(
     *     '91',
     *     new ChatwootWebhookPayload([
     *         'chatwootSignature' => 'sha256=2cf24dba5fb0a30e26e83b2ac5b9e29e1b161e5c1fa7425e73043362938b9824',
     *         'chatwootTimestamp' => '1710000000',
     *         'event' => 'message_created',
     *         'id' => 9001,
     *         'content' => 'Hello from Messenger',
     *         'messageType' => 'incoming',
     *         'private' => false,
     *         'account' => new ChatwootWebhookPayloadAccount([
     *             'id' => 7,
     *         ]),
     *         'sender' => new ChatwootWebhookPayloadSender([
     *             'id' => 55,
     *             'name' => 'Pat',
     *             'type' => 'contact',
     *         ]),
     *         'conversation' => new ChatwootWebhookPayloadConversation([
     *             'id' => 42,
     *             'status' => 'pending',
     *             'account' => new ChatwootWebhookPayloadConversationAccount([
     *                 'id' => 7,
     *             ]),
     *             'meta' => new ChatwootConversationMeta([
     *                 'assigneeType' => 'AgentBot',
     *                 'sender' => new ChatwootConversationMetaSender([
     *                     'id' => 55,
     *                     'name' => 'Pat',
     *                 ]),
     *             ]),
     *         ]),
     *     ]),
     * );
     * ```
     *
     * @param string $channelId The channel id
     * @param ChatwootWebhookPayload $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function receiveChatwootWebhook(string $channelId, ChatwootWebhookPayload $request = new ChatwootWebhookPayload(), ?array $options = null): void
    {
        $options = array_merge($this->options, $options ?? []);
        $headers = [];
        if ($request->chatwootSignature != null) {
            $headers['X-Chatwoot-Signature'] = $request->chatwootSignature;
        }
        if ($request->chatwootTimestamp != null) {
            $headers['X-Chatwoot-Timestamp'] = $request->chatwootTimestamp;
        }
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$channelId}/chatwoot",
                    method: HttpMethod::POST,
                    headers: $headers,
                    body: $request,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return;
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Returns the status of the Manychat channel. Used as a lightweight health/verification endpoint.
     *
     * Example:
     * ```php
     * $client->channels->getManychatChannelStatus(
     *     'id',
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return ?GetManychatChannelStatusResponse
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function getManychatChannelStatus(string $id, ?array $options = null): ?GetManychatChannelStatusResponse
    {
        $options = array_merge($this->options, $options ?? []);
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/manychat",
                    method: HttpMethod::GET,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                $json = $response->getBody()->getContents();
                if (empty($json)) {
                    return null;
                }
                return GetManychatChannelStatusResponse::fromJson($json);
            }
        } catch (JsonException $e) {
            throw new ApologistAiException(message: "Failed to deserialize response: {$e->getMessage()}", previous: $e);
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Receives a Manychat External Request for the channel. Manychat owns the contact on Instagram, Messenger, WhatsApp, or Telegram. This Agent replies with Manychat sendContent. Requests are verified with `X-Manychat-Webhook-Secret` when a webhook secret is configured. Otherwise the webhook URL must include an `api_key`. The route acknowledges immediately and processes the message asynchronously. Empty text is ignored.
     *
     * Example:
     * ```php
     * $client->channels->receiveManychatWebhook(
     *     '91',
     *     new ManychatWebhookPayload([
     *         'manychatWebhookSecret' => 'manychat-webhook-secret',
     *         'subscriberId' => 123456789,
     *         'lastInputText' => 'Hello from Manychat',
     *     ]),
     * );
     * ```
     *
     * @param string $channelId The channel id
     * @param ManychatWebhookPayload $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function receiveManychatWebhook(string $channelId, ManychatWebhookPayload $request = new ManychatWebhookPayload(), ?array $options = null): void
    {
        $options = array_merge($this->options, $options ?? []);
        $headers = [];
        if ($request->manychatWebhookSecret != null) {
            $headers['X-Manychat-Webhook-Secret'] = $request->manychatWebhookSecret;
        }
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$channelId}/manychat",
                    method: HttpMethod::POST,
                    headers: $headers,
                    body: $request,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return;
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Returns the status of the Discord channel. Used as a lightweight health/verification endpoint.
     *
     * Example:
     * ```php
     * $client->channels->getDiscordChannelStatus(
     *     'id',
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return ?GetDiscordChannelStatusResponse
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function getDiscordChannelStatus(string $id, ?array $options = null): ?GetDiscordChannelStatusResponse
    {
        $options = array_merge($this->options, $options ?? []);
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/discord",
                    method: HttpMethod::GET,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                $json = $response->getBody()->getContents();
                if (empty($json)) {
                    return null;
                }
                return GetDiscordChannelStatusResponse::fromJson($json);
            }
        } catch (JsonException $e) {
            throw new ApologistAiException(message: "Failed to deserialize response: {$e->getMessage()}", previous: $e);
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Receives Discord interaction callbacks for the channel. Requests are verified via Ed25519 signature headers; unsigned or invalid requests are rejected. Payload shape is defined by Discord.
     *
     * Example:
     * ```php
     * $client->channels->receiveDiscordInteraction(
     *     'id',
     *     new ReceiveDiscordInteractionRequest([
     *         'signatureEd25519' => 'x-signature-ed25519',
     *         'signatureTimestamp' => 'x-signature-timestamp',
     *         'body' => [
     *             'key' => "value",
     *         ],
     *     ]),
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ReceiveDiscordInteractionRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function receiveDiscordInteraction(string $id, ReceiveDiscordInteractionRequest $request, ?array $options = null): void
    {
        $options = array_merge($this->options, $options ?? []);
        $headers = [];
        $headers['x-signature-ed25519'] = $request->signatureEd25519;
        $headers['x-signature-timestamp'] = $request->signatureTimestamp;
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/discord",
                    method: HttpMethod::POST,
                    headers: $headers,
                    body: $request->body,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return;
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Returns the status of the LINE channel. Used as a lightweight health/verification endpoint.
     *
     * Example:
     * ```php
     * $client->channels->getLineChannelStatus(
     *     'id',
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return ?GetLineChannelStatusResponse
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function getLineChannelStatus(string $id, ?array $options = null): ?GetLineChannelStatusResponse
    {
        $options = array_merge($this->options, $options ?? []);
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/line",
                    method: HttpMethod::GET,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                $json = $response->getBody()->getContents();
                if (empty($json)) {
                    return null;
                }
                return GetLineChannelStatusResponse::fromJson($json);
            }
        } catch (JsonException $e) {
            throw new ApologistAiException(message: "Failed to deserialize response: {$e->getMessage()}", previous: $e);
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Receives LINE Messaging API webhook events for the channel. Requests are verified via the `x-line-signature` HMAC-SHA256 (Base64) header using the channel secret unless an `api_key` is present. Payload shape is defined by LINE. The route acknowledges quickly and processes text `message` and `follow` events asynchronously.
     *
     * Example:
     * ```php
     * $client->channels->receiveLineWebhook(
     *     'id',
     *     new ReceiveLineWebhookRequest([
     *         'body' => [
     *             'key' => "value",
     *         ],
     *     ]),
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ReceiveLineWebhookRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function receiveLineWebhook(string $id, ReceiveLineWebhookRequest $request, ?array $options = null): void
    {
        $options = array_merge($this->options, $options ?? []);
        $headers = [];
        if ($request->lineSignature != null) {
            $headers['x-line-signature'] = $request->lineSignature;
        }
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/line",
                    method: HttpMethod::POST,
                    headers: $headers,
                    body: $request->body,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return;
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Handles the Meta webhook verification handshake, echoing `hub.challenge` when `hub.verify_token` matches the channel's configured token.
     *
     * Example:
     * ```php
     * $client->channels->verifyFacebookWebhook(
     *     'id',
     *     new VerifyFacebookWebhookRequest([
     *         'hubMode' => VerifyFacebookWebhookRequestHubMode::Subscribe->value,
     *         'hubVerifyToken' => 'hub.verify_token',
     *     ]),
     * );
     * ```
     *
     * @param string $id The channel id
     * @param VerifyFacebookWebhookRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return string
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function verifyFacebookWebhook(string $id, VerifyFacebookWebhookRequest $request, ?array $options = null): string
    {
        $options = array_merge($this->options, $options ?? []);
        $query = [];
        $query['hub.mode'] = $request->hubMode;
        $query['hub.verify_token'] = $request->hubVerifyToken;
        if ($request->hubChallenge != null) {
            $query['hub.challenge'] = $request->hubChallenge;
        }
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/facebook",
                    method: HttpMethod::GET,
                    query: $query,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return $response->getBody()->getContents();
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Receives Facebook/Messenger (and Instagram-style) message events for the channel. Payload shape is defined by Meta.
     *
     * Example:
     * ```php
     * $client->channels->receiveFacebookMessage(
     *     'id',
     *     new ReceiveFacebookMessageRequest([
     *         'body' => [
     *             'key' => "value",
     *         ],
     *     ]),
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ReceiveFacebookMessageRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function receiveFacebookMessage(string $id, ReceiveFacebookMessageRequest $request, ?array $options = null): void
    {
        $options = array_merge($this->options, $options ?? []);
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/facebook",
                    method: HttpMethod::POST,
                    body: $request->body,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return;
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Returns a static HTML privacy policy page for the Instagram integration.
     *
     * Example:
     * ```php
     * $client->channels->getInstagramPrivacyPolicy(
     *     'id',
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return string
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function getInstagramPrivacyPolicy(string $id, ?array $options = null): string
    {
        $options = array_merge($this->options, $options ?? []);
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/instagram/privacy",
                    method: HttpMethod::GET,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return $response->getBody()->getContents();
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Receives Telegram bot update events for the channel. Non-message updates are acknowledged and ignored. Payload shape is defined by Telegram.
     *
     * Example:
     * ```php
     * $client->channels->receiveTelegramUpdate(
     *     'id',
     *     new ReceiveTelegramUpdateRequest([
     *         'body' => [
     *             'key' => "value",
     *         ],
     *     ]),
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ReceiveTelegramUpdateRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function receiveTelegramUpdate(string $id, ReceiveTelegramUpdateRequest $request, ?array $options = null): void
    {
        $options = array_merge($this->options, $options ?? []);
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/telegram",
                    method: HttpMethod::POST,
                    body: $request->body,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return;
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Receives inbound Twilio messages for the channel as form-encoded data. Payload fields are defined by Twilio.
     *
     * Example:
     * ```php
     * $client->channels->receiveTwilioMessage(
     *     'id',
     *     new ReceiveTwilioMessageRequest([]),
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ReceiveTwilioMessageRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function receiveTwilioMessage(string $id, ReceiveTwilioMessageRequest $request = new ReceiveTwilioMessageRequest(), ?array $options = null): void
    {
        $options = array_merge($this->options, $options ?? []);
        try {
            $response = $this->client->sendRequest(
                new UrlEncodedApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/twilio",
                    method: HttpMethod::POST,
                    body: $request,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return;
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Handles the Meta WhatsApp Cloud API webhook verification handshake. Requires an `api_key` query parameter or `x-api-key` header, then echoes `hub.challenge` when `hub.verify_token` matches the channel's configured token.
     *
     * Example:
     * ```php
     * $client->channels->verifyWhatsAppWebhook(
     *     'id',
     *     new VerifyWhatsAppWebhookRequest([
     *         'hubMode' => VerifyWhatsAppWebhookRequestHubMode::Subscribe->value,
     *         'hubVerifyToken' => 'hub.verify_token',
     *     ]),
     * );
     * ```
     *
     * @param string $id The channel id
     * @param VerifyWhatsAppWebhookRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return string
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function verifyWhatsAppWebhook(string $id, VerifyWhatsAppWebhookRequest $request, ?array $options = null): string
    {
        $options = array_merge($this->options, $options ?? []);
        $query = [];
        $query['hub.mode'] = $request->hubMode;
        $query['hub.verify_token'] = $request->hubVerifyToken;
        if ($request->hubChallenge != null) {
            $query['hub.challenge'] = $request->hubChallenge;
        }
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/whatsapp",
                    method: HttpMethod::GET,
                    query: $query,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return $response->getBody()->getContents();
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Receives WhatsApp Cloud API message events for the channel. Payload shape is defined by Meta. An `api_key` query parameter or `x-api-key` header is required. Signature verification via `x-hub-signature-256` is also required when the channel has an App Secret configured.
     *
     * Example:
     * ```php
     * $client->channels->receiveWhatsAppMessage(
     *     'id',
     *     new ReceiveWhatsAppMessageRequest([
     *         'body' => [
     *             'key' => "value",
     *         ],
     *     ]),
     * );
     * ```
     *
     * @param string $id The channel id
     * @param ReceiveWhatsAppMessageRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @throws ApologistAiException
     * @throws ApologistAiApiException
     */
    public function receiveWhatsAppMessage(string $id, ReceiveWhatsAppMessageRequest $request, ?array $options = null): void
    {
        $options = array_merge($this->options, $options ?? []);
        $headers = [];
        if ($request->hubSignature256 != null) {
            $headers['x-hub-signature-256'] = $request->hubSignature256;
        }
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Default_->value,
                    path: "channels/{$id}/whatsapp",
                    method: HttpMethod::POST,
                    headers: $headers,
                    body: $request->body,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                return;
            }
        } catch (ClientExceptionInterface $e) {
            throw new ApologistAiException(message: $e->getMessage(), previous: $e);
        }
        throw new ApologistAiApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }
}

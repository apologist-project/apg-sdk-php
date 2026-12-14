<?php

namespace Apologist\Channels\Requests;

use Apologist\Core\Json\JsonSerializableType;
use Apologist\Core\Json\JsonProperty;
use Apologist\Core\Types\Union;

class ManychatWebhookPayload extends JsonSerializableType
{
    /**
     * @var ?string $manychatWebhookSecret Shared secret from the channel's Webhook Secret field. Required whenever that field is set, including when the URL already has an api_key.
     */
    public ?string $manychatWebhookSecret;

    /**
     * @var (
     *    int
     *   |string
     * )|null $subscriberId Manychat subscriber id. The Agent stores this as the contact.
     */
    #[JsonProperty('subscriber_id'), Union('integer', 'string', 'null')]
    public int|string|null $subscriberId;

    /**
     * @var ?string $lastInputText The contact's latest message. Empty text is ignored.
     */
    #[JsonProperty('last_input_text')]
    public ?string $lastInputText;

    /**
     * @param array{
     *   manychatWebhookSecret?: ?string,
     *   subscriberId?: (
     *    int
     *   |string
     * )|null,
     *   lastInputText?: ?string,
     * } $values
     */
    public function __construct(
        array $values = [],
    ) {
        $this->manychatWebhookSecret = $values['manychatWebhookSecret'] ?? null;
        $this->subscriberId = $values['subscriberId'] ?? null;
        $this->lastInputText = $values['lastInputText'] ?? null;
    }
}

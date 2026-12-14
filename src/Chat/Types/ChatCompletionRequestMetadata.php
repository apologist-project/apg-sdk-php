<?php

namespace Apologist\Chat\Types;

use Apologist\Core\Json\JsonSerializableType;
use Apologist\Core\Json\JsonProperty;
use Apologist\Core\Types\Union;
use Apologist\Core\Types\ArrayType;

class ChatCompletionRequestMetadata extends JsonSerializableType
{
    /**
     * @var ?bool $anonymous
     */
    #[JsonProperty('anonymous')]
    public ?bool $anonymous;

    /**
     * @var ?string $conversation
     */
    #[JsonProperty('conversation')]
    public ?string $conversation;

    /**
     * @var (
     *    string
     *   |int
     * )|null $language A 2-letter code, a 3-letter code, a locale, `auto`, or a language id. A numeric string is a code. The response language is the 3-letter code.
     */
    #[JsonProperty('language'), Union('string', 'integer', 'null')]
    public string|int|null $language;

    /**
     * @var ?int $maxMemories
     */
    #[JsonProperty('max_memories')]
    public ?int $maxMemories;

    /**
     * @var ?string $parentUrl
     */
    #[JsonProperty('parent_url')]
    public ?string $parentUrl;

    /**
     * @var ?string $parentHost
     */
    #[JsonProperty('parent_host')]
    public ?string $parentHost;

    /**
     * @var ?string $session
     */
    #[JsonProperty('session')]
    public ?string $session;

    /**
     * @var ?string $device
     */
    #[JsonProperty('device')]
    public ?string $device;

    /**
     * @var ?string $referralCode Acquisition / campaign referral code stored on the user first-write-wins. Empty values are ignored; an existing user referral_code is never overwritten. The Agent UI maps ?ref=, then ?referral_code=, then ?utm_campaign= into this field.
     */
    #[JsonProperty('referral_code')]
    public ?string $referralCode;

    /**
     * @var ?int $sharedPrompt
     */
    #[JsonProperty('shared_prompt')]
    public ?int $sharedPrompt;

    /**
     * @var ?int $responderId Optional visitor-selected responder. Null and omitted values leave routing unchanged. Any other value is used only when that responder has an active, user-selectable routing rule on this agent. Otherwise the request is rejected with "The supplied metadata.responder_id is invalid."
     */
    #[JsonProperty('responder_id')]
    public ?int $responderId;

    /**
     * @var ?string $translation
     */
    #[JsonProperty('translation')]
    public ?string $translation;

    /**
     * @var ?array<string, ?string> $variables String key/value pairs substituted into `{key}` placeholders in the assembled system prompt. Never persisted; omitted from response metadata. Reserved system keys (language, bible, translation, passages, date/geo tokens) cannot be overridden.
     */
    #[JsonProperty('variables'), ArrayType(['string' => new Union('string', 'null')])]
    public ?array $variables;

    /**
     * @param array{
     *   anonymous?: ?bool,
     *   conversation?: ?string,
     *   language?: (
     *    string
     *   |int
     * )|null,
     *   maxMemories?: ?int,
     *   parentUrl?: ?string,
     *   parentHost?: ?string,
     *   session?: ?string,
     *   device?: ?string,
     *   referralCode?: ?string,
     *   sharedPrompt?: ?int,
     *   responderId?: ?int,
     *   translation?: ?string,
     *   variables?: ?array<string, ?string>,
     * } $values
     */
    public function __construct(
        array $values = [],
    ) {
        $this->anonymous = $values['anonymous'] ?? null;
        $this->conversation = $values['conversation'] ?? null;
        $this->language = $values['language'] ?? null;
        $this->maxMemories = $values['maxMemories'] ?? null;
        $this->parentUrl = $values['parentUrl'] ?? null;
        $this->parentHost = $values['parentHost'] ?? null;
        $this->session = $values['session'] ?? null;
        $this->device = $values['device'] ?? null;
        $this->referralCode = $values['referralCode'] ?? null;
        $this->sharedPrompt = $values['sharedPrompt'] ?? null;
        $this->responderId = $values['responderId'] ?? null;
        $this->translation = $values['translation'] ?? null;
        $this->variables = $values['variables'] ?? null;
    }

    /**
     * @return string
     */
    public function __toString(): string
    {
        return $this->toJson();
    }
}

<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Builders;

use Chancelito\WhatsApp\Data\Outbound\Template\TemplateCard;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateComponent;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateContent;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateLanguage;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateParameter;
use Chancelito\WhatsApp\Enums\ButtonSubType;

/**
 * Fluent builder for template messages.
 *
 *     TemplateBuilder::make('order_confirmation', 'en_US')
 *         ->header(TemplateParameter::image(link: 'https://example.com/order.png'))
 *         ->body(TemplateParameter::text('Jessica'))
 *         ->quickReplyButton(0, 'CONFIRM');
 */
final class TemplateBuilder
{
    /** @var array<int, TemplateComponent> */
    private array $components = [];

    private function __construct(
        private readonly string $name,
        private readonly string $languageCode,
        private readonly ?string $languagePolicy,
    ) {
    }

    public static function make(string $name, string $languageCode = 'en_US', ?string $languagePolicy = null): self
    {
        return new self($name, $languageCode, $languagePolicy);
    }

    public function header(TemplateParameter ...$parameters): self
    {
        return $this->component(TemplateComponent::header(...$parameters));
    }

    public function body(TemplateParameter ...$parameters): self
    {
        return $this->component(TemplateComponent::body(...$parameters));
    }

    public function quickReplyButton(int $index, string $payload): self
    {
        return $this->component(
            TemplateComponent::button(ButtonSubType::QuickReply, $index, TemplateParameter::payload($payload))
        );
    }

    /** For dynamic URL buttons: `$suffix` replaces the {{1}} placeholder at the end of the URL. */
    public function urlButton(int $index, string $suffix): self
    {
        return $this->component(
            TemplateComponent::button(ButtonSubType::Url, $index, TemplateParameter::text($suffix))
        );
    }

    public function copyCodeButton(int $index, string $code): self
    {
        return $this->component(
            TemplateComponent::button(ButtonSubType::CopyCode, $index, TemplateParameter::couponCode($code))
        );
    }

    /**
     * @param  array<string, mixed>|null  $flowActionData
     */
    public function flowButton(int $index, ?string $flowToken = null, ?array $flowActionData = null): self
    {
        $action = array_filter(
            ['flow_token' => $flowToken, 'flow_action_data' => $flowActionData],
            static fn (mixed $value): bool => $value !== null,
        );

        return $this->component(
            $action === []
                ? TemplateComponent::button(ButtonSubType::Flow, $index)
                : TemplateComponent::button(ButtonSubType::Flow, $index, TemplateParameter::action($action))
        );
    }

    public function catalogButton(int $index, ?string $thumbnailProductRetailerId = null): self
    {
        return $this->component(
            $thumbnailProductRetailerId === null
                ? TemplateComponent::button(ButtonSubType::Catalog, $index)
                : TemplateComponent::button(
                    ButtonSubType::Catalog,
                    $index,
                    TemplateParameter::action(['thumbnail_product_retailer_id' => $thumbnailProductRetailerId]),
                )
        );
    }

    public function carousel(TemplateCard ...$cards): self
    {
        return $this->component(TemplateComponent::carousel(...$cards));
    }

    public function limitedTimeOffer(int $expirationTimeMs): self
    {
        return $this->component(TemplateComponent::limitedTimeOffer($expirationTimeMs));
    }

    /** Escape hatch for any component not covered by a dedicated method. */
    public function component(TemplateComponent $component): self
    {
        $this->components[] = $component;

        return $this;
    }

    public function build(): TemplateContent
    {
        return new TemplateContent(
            name: $this->name,
            language: new TemplateLanguage($this->languageCode, $this->languagePolicy),
            components: $this->components === [] ? null : $this->components,
        );
    }
}

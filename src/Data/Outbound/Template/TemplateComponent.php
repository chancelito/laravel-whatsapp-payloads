<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Template;

use Chancelito\WhatsApp\Data\PayloadData;
use Chancelito\WhatsApp\Enums\ButtonSubType;
use Chancelito\WhatsApp\Enums\TemplateComponentType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class TemplateComponent extends PayloadData
{
    public function __construct(
        public TemplateComponentType $type,
        public ?ButtonSubType $subType = null,
        public ?string $index = null,
        #[DataCollectionOf(TemplateParameter::class)]
        public ?array $parameters = null,
        #[DataCollectionOf(TemplateCard::class)]
        public ?array $cards = null,
    ) {
    }

    public static function header(TemplateParameter ...$parameters): self
    {
        return new self(TemplateComponentType::Header, parameters: self::listOrNull($parameters));
    }

    public static function body(TemplateParameter ...$parameters): self
    {
        return new self(TemplateComponentType::Body, parameters: self::listOrNull($parameters));
    }

    public static function button(ButtonSubType $subType, int $index, TemplateParameter ...$parameters): self
    {
        return new self(
            TemplateComponentType::Button,
            subType: $subType,
            index: (string) $index,
            parameters: self::listOrNull($parameters),
        );
    }

    public static function carousel(TemplateCard ...$cards): self
    {
        return new self(TemplateComponentType::Carousel, cards: array_values($cards));
    }

    public static function limitedTimeOffer(int $expirationTimeMs): self
    {
        return new self(
            TemplateComponentType::LimitedTimeOffer,
            parameters: [TemplateParameter::limitedTimeOffer($expirationTimeMs)],
        );
    }

    /**
     * @param  array<int, TemplateParameter>  $parameters
     * @return array<int, TemplateParameter>|null
     */
    private static function listOrNull(array $parameters): ?array
    {
        return $parameters === [] ? null : array_values($parameters);
    }
}

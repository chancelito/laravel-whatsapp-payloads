<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Template;

use Chancelito\WhatsApp\Data\Outbound\MediaContent;
use Chancelito\WhatsApp\Data\PayloadData;
use Chancelito\WhatsApp\Enums\TemplateParameterType;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class TemplateParameter extends PayloadData
{
    /**
     * @param  array<string, mixed>|null  $action
     * @param  array<string, mixed>|null  $limitedTimeOffer
     */
    public function __construct(
        public TemplateParameterType $type,
        public ?string $parameterName = null,
        public ?string $text = null,
        public ?TemplateCurrency $currency = null,
        public ?TemplateDateTime $dateTime = null,
        public ?MediaContent $image = null,
        public ?MediaContent $video = null,
        public ?MediaContent $document = null,
        public ?string $payload = null,
        public ?array $action = null,
        public ?string $couponCode = null,
        public ?array $limitedTimeOffer = null,
    ) {
    }

    /** Pass `$name` for templates that use named placeholders ({{customer_name}}). */
    public static function text(string $text, ?string $name = null): self
    {
        return new self(TemplateParameterType::Text, parameterName: $name, text: $text);
    }

    public static function currency(string $fallbackValue, string $code, int $amount1000, ?string $name = null): self
    {
        return new self(
            TemplateParameterType::Currency,
            parameterName: $name,
            currency: new TemplateCurrency($fallbackValue, $code, $amount1000),
        );
    }

    public static function dateTime(string $fallbackValue, ?string $name = null): self
    {
        return new self(
            TemplateParameterType::DateTime,
            parameterName: $name,
            dateTime: new TemplateDateTime($fallbackValue),
        );
    }

    public static function image(?string $id = null, ?string $link = null): self
    {
        return new self(TemplateParameterType::Image, image: MediaContent::make($id, $link));
    }

    public static function video(?string $id = null, ?string $link = null): self
    {
        return new self(TemplateParameterType::Video, video: MediaContent::make($id, $link));
    }

    public static function document(?string $id = null, ?string $link = null, ?string $filename = null): self
    {
        return new self(
            TemplateParameterType::Document,
            document: MediaContent::make($id, $link, filename: $filename),
        );
    }

    /** Payload returned in the webhook when a quick-reply button is tapped. */
    public static function payload(string $payload): self
    {
        return new self(TemplateParameterType::Payload, payload: $payload);
    }

    public static function couponCode(string $code): self
    {
        return new self(TemplateParameterType::CouponCode, couponCode: $code);
    }

    /**
     * @param  array<string, mixed>  $action
     */
    public static function action(array $action): self
    {
        return new self(TemplateParameterType::Action, action: $action);
    }

    public static function limitedTimeOffer(int $expirationTimeMs): self
    {
        return new self(
            TemplateParameterType::LimitedTimeOffer,
            limitedTimeOffer: ['expiration_time_ms' => $expirationTimeMs],
        );
    }
}

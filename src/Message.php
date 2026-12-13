<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp;

use Chancelito\WhatsApp\Builders\TemplateBuilder;
use Chancelito\WhatsApp\Data\Outbound\Interactive\InteractiveAction;
use Chancelito\WhatsApp\Data\Outbound\Interactive\InteractiveBody;
use Chancelito\WhatsApp\Data\Outbound\Interactive\InteractiveContent;
use Chancelito\WhatsApp\Data\Outbound\Interactive\InteractiveFooter;
use Chancelito\WhatsApp\Data\Outbound\Interactive\InteractiveHeader;
use Chancelito\WhatsApp\Data\Outbound\Interactive\ReplyButton;
use Chancelito\WhatsApp\Data\Outbound\Interactive\Section;
use Chancelito\WhatsApp\Data\Outbound\LocationContent;
use Chancelito\WhatsApp\Data\Outbound\MarkAsRead;
use Chancelito\WhatsApp\Data\Outbound\MediaContent;
use Chancelito\WhatsApp\Data\Outbound\OutboundMessage;
use Chancelito\WhatsApp\Data\Outbound\ReactionContent;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateContent;
use Chancelito\WhatsApp\Data\Outbound\TextContent;
use Chancelito\WhatsApp\Data\Shared\ContactData;
use Chancelito\WhatsApp\Enums\InteractiveType;
use Chancelito\WhatsApp\Enums\MessageType;
use Chancelito\WhatsApp\Support\Guard;

/**
 * Entry point for building outbound message payloads.
 *
 * Every method returns an {@see OutboundMessage} (or {@see MarkAsRead}); call `toPayload()`
 * on the result to get the array to POST to `/{phone-number-id}/messages`.
 */
final class Message
{
    // ------------------------------------------------------------------
    // Standard messages
    // ------------------------------------------------------------------

    public static function text(string $to, string $body, bool $previewUrl = false): OutboundMessage
    {
        Guard::maxLength('Text body', $body, 4096);

        return new OutboundMessage(
            to: $to,
            type: MessageType::Text,
            text: new TextContent($body, $previewUrl ? true : null),
        );
    }

    public static function image(string $to, ?string $id = null, ?string $link = null, ?string $caption = null): OutboundMessage
    {
        return new OutboundMessage(
            to: $to,
            type: MessageType::Image,
            image: MediaContent::make($id, $link, $caption),
        );
    }

    public static function audio(string $to, ?string $id = null, ?string $link = null): OutboundMessage
    {
        return new OutboundMessage(
            to: $to,
            type: MessageType::Audio,
            audio: MediaContent::make($id, $link),
        );
    }

    public static function video(string $to, ?string $id = null, ?string $link = null, ?string $caption = null): OutboundMessage
    {
        return new OutboundMessage(
            to: $to,
            type: MessageType::Video,
            video: MediaContent::make($id, $link, $caption),
        );
    }

    public static function document(
        string $to,
        ?string $id = null,
        ?string $link = null,
        ?string $caption = null,
        ?string $filename = null,
    ): OutboundMessage {
        return new OutboundMessage(
            to: $to,
            type: MessageType::Document,
            document: MediaContent::make($id, $link, $caption, $filename),
        );
    }

    public static function sticker(string $to, ?string $id = null, ?string $link = null): OutboundMessage
    {
        return new OutboundMessage(
            to: $to,
            type: MessageType::Sticker,
            sticker: MediaContent::make($id, $link),
        );
    }

    public static function location(
        string $to,
        float $latitude,
        float $longitude,
        ?string $name = null,
        ?string $address = null,
    ): OutboundMessage {
        return new OutboundMessage(
            to: $to,
            type: MessageType::Location,
            location: new LocationContent($latitude, $longitude, $name, $address),
        );
    }

    public static function contacts(string $to, ContactData ...$contacts): OutboundMessage
    {
        Guard::between('Contacts', count($contacts), 1, PHP_INT_MAX);

        return new OutboundMessage(
            to: $to,
            type: MessageType::Contacts,
            contacts: array_values($contacts),
        );
    }

    /** Pass an empty `$emoji` to remove a previously sent reaction. */
    public static function reaction(string $to, string $messageId, string $emoji): OutboundMessage
    {
        return new OutboundMessage(
            to: $to,
            type: MessageType::Reaction,
            reaction: new ReactionContent($messageId, $emoji),
        );
    }

    // ------------------------------------------------------------------
    // Interactive messages
    // ------------------------------------------------------------------

    /**
     * Up to 3 quick-reply buttons.
     *
     * @param  array<string, string>  $buttons  Button id => button title
     */
    public static function interactiveButtons(
        string $to,
        string $body,
        array $buttons,
        InteractiveHeader|string|null $header = null,
        ?string $footer = null,
    ): OutboundMessage {
        Guard::between('Reply buttons', count($buttons), 1, 3);

        $replyButtons = [];
        foreach ($buttons as $id => $title) {
            $replyButtons[] = ReplyButton::make((string) $id, (string) $title);
        }

        return self::interactive($to, InteractiveType::Button, $body, new InteractiveAction(buttons: $replyButtons), $header, $footer);
    }

    /**
     * A list of up to 10 rows, grouped in sections, opened with a button.
     *
     * @param  array<int, Section>  $sections
     */
    public static function interactiveList(
        string $to,
        string $body,
        string $buttonLabel,
        array $sections,
        InteractiveHeader|string|null $header = null,
        ?string $footer = null,
    ): OutboundMessage {
        Guard::maxLength('List button label', $buttonLabel, 20);
        Guard::between('List sections', count($sections), 1, 10);

        $rowCount = array_sum(array_map(static fn (Section $section): int => count($section->rows ?? []), $sections));
        Guard::between('List rows', $rowCount, 1, 10);

        return self::interactive(
            $to,
            InteractiveType::List,
            $body,
            new InteractiveAction(button: $buttonLabel, sections: array_values($sections)),
            $header,
            $footer,
        );
    }

    /** A message with a single call-to-action button that opens a URL. */
    public static function ctaUrl(
        string $to,
        string $body,
        string $displayText,
        string $url,
        InteractiveHeader|string|null $header = null,
        ?string $footer = null,
    ): OutboundMessage {
        Guard::maxLength('CTA display text', $displayText, 20);

        return self::interactive(
            $to,
            InteractiveType::CtaUrl,
            $body,
            new InteractiveAction(name: 'cta_url', parameters: ['display_text' => $displayText, 'url' => $url]),
            $header,
            $footer,
        );
    }

    /**
     * A WhatsApp Flow message. Provide either `$flowId` or `$flowName`.
     *
     * @param  array<string, mixed>|null  $data  Initial data for the first screen (navigate action only)
     */
    public static function flow(
        string $to,
        string $body,
        string $flowCta,
        ?string $flowId = null,
        ?string $flowName = null,
        ?string $flowToken = null,
        string $flowAction = 'navigate',
        ?string $screen = null,
        ?array $data = null,
        ?string $mode = null,
        InteractiveHeader|string|null $header = null,
        ?string $footer = null,
    ): OutboundMessage {
        Guard::exactlyOne('A flow message needs either a "flowId" or a "flowName" (not both).', $flowId, $flowName);
        Guard::maxLength('Flow CTA', $flowCta, 30);

        $parameters = array_filter([
            'flow_message_version' => '3',
            'flow_token' => $flowToken,
            'flow_id' => $flowId,
            'flow_name' => $flowName,
            'flow_cta' => $flowCta,
            'mode' => $mode,
            'flow_action' => $flowAction,
            'flow_action_payload' => $screen === null && $data === null
                ? null
                : array_filter(['screen' => $screen, 'data' => $data], static fn (mixed $v): bool => $v !== null),
        ], static fn (mixed $value): bool => $value !== null);

        return self::interactive(
            $to,
            InteractiveType::Flow,
            $body,
            new InteractiveAction(name: 'flow', parameters: $parameters),
            $header,
            $footer,
        );
    }

    /** Asks the user to share their location. */
    public static function locationRequest(string $to, string $body): OutboundMessage
    {
        return self::interactive(
            $to,
            InteractiveType::LocationRequest,
            $body,
            new InteractiveAction(name: 'send_location'),
        );
    }

    /**
     * An address form.
     *
     * @param  array<string, mixed>  $values  Pre-filled values
     * @param  array<string, mixed>  $validationErrors  Field => error message
     */
    public static function addressMessage(
        string $to,
        string $body,
        string $country,
        array $values = [],
        array $validationErrors = [],
        InteractiveHeader|string|null $header = null,
        ?string $footer = null,
    ): OutboundMessage {
        $parameters = array_filter([
            'country' => $country,
            'values' => $values === [] ? null : $values,
            'validation_errors' => $validationErrors === [] ? null : $validationErrors,
        ], static fn (mixed $value): bool => $value !== null);

        return self::interactive(
            $to,
            InteractiveType::AddressMessage,
            $body,
            new InteractiveAction(name: 'address_message', parameters: $parameters),
            $header,
            $footer,
        );
    }

    /** A single product from a catalog. */
    public static function product(
        string $to,
        string $catalogId,
        string $productRetailerId,
        ?string $body = null,
        ?string $footer = null,
    ): OutboundMessage {
        return self::interactive(
            $to,
            InteractiveType::Product,
            $body,
            new InteractiveAction(catalogId: $catalogId, productRetailerId: $productRetailerId),
            footer: $footer,
        );
    }

    /**
     * Up to 30 products from a catalog, grouped in sections.
     *
     * @param  array<int, Section>  $sections  Build with Section::ofProducts()
     */
    public static function productList(
        string $to,
        string $catalogId,
        string $header,
        string $body,
        array $sections,
        ?string $footer = null,
    ): OutboundMessage {
        Guard::between('Product sections', count($sections), 1, 10);

        return self::interactive(
            $to,
            InteractiveType::ProductList,
            $body,
            new InteractiveAction(catalogId: $catalogId, sections: array_values($sections)),
            $header,
            $footer,
        );
    }

    /** A message that opens the business catalog. */
    public static function catalog(
        string $to,
        string $body,
        ?string $thumbnailProductRetailerId = null,
        ?string $footer = null,
    ): OutboundMessage {
        return self::interactive(
            $to,
            InteractiveType::CatalogMessage,
            $body,
            new InteractiveAction(
                name: 'catalog_message',
                parameters: $thumbnailProductRetailerId === null
                    ? null
                    : ['thumbnail_product_retailer_id' => $thumbnailProductRetailerId],
            ),
            footer: $footer,
        );
    }

    // ------------------------------------------------------------------
    // Template messages
    // ------------------------------------------------------------------

    public static function template(string $to, TemplateBuilder|TemplateContent $template): OutboundMessage
    {
        return new OutboundMessage(
            to: $to,
            type: MessageType::Template,
            template: $template instanceof TemplateBuilder ? $template->build() : $template,
        );
    }

    // ------------------------------------------------------------------
    // Status updates
    // ------------------------------------------------------------------

    /** Marks an inbound message as read; set `$typing` to also show the typing indicator. */
    public static function markAsRead(string $messageId, bool $typing = false): MarkAsRead
    {
        return new MarkAsRead(
            messageId: $messageId,
            typingIndicator: $typing ? ['type' => 'text'] : null,
        );
    }

    // ------------------------------------------------------------------

    private static function interactive(
        string $to,
        InteractiveType $type,
        ?string $body,
        InteractiveAction $action,
        InteractiveHeader|string|null $header = null,
        ?string $footer = null,
    ): OutboundMessage {
        if ($body !== null) {
            Guard::maxLength('Interactive body', $body, 1024);
        }

        if ($footer !== null) {
            Guard::maxLength('Interactive footer', $footer, 60);
        }

        return new OutboundMessage(
            to: $to,
            type: MessageType::Interactive,
            interactive: new InteractiveContent(
                type: $type,
                header: is_string($header) ? InteractiveHeader::ofText($header) : $header,
                body: $body === null ? null : new InteractiveBody($body),
                footer: $footer === null ? null : new InteractiveFooter($footer),
                action: $action,
            ),
        );
    }
}

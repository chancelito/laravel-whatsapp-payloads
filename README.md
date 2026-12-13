# Laravel WhatsApp Payloads

Typed, tested payload formatting for the **Meta WhatsApp Business Cloud API**, built on
[`spatie/laravel-data`](https://github.com/spatie/laravel-data).

* **Outbound** – build the JSON body of `POST /{phone-number-id}/messages` for every message type
  (text, media, location, contacts, reaction, interactive, template) plus *mark as read* / typing indicator.
* **Inbound** – turn a webhook notification into typed objects (messages, statuses, errors, pricing, referrals ...).
* **Webhook helpers** – verify the `X-Hub-Signature-256` header and answer Meta's subscription challenge.

This package deliberately does **not** send HTTP requests. It formats payloads; you decide how to send them
(Laravel `Http` client, Guzzle, a queue job ...). That keeps it small, easy to test and independent of the Graph API version.

- [Requirements](#requirements) · [Installation](#installation) · [Quick start](#quick-start)
- [Sending messages](#sending-messages) – [Text](#text) · [Media](#media) · [Location](#location) · [Contacts](#contacts) · [Reaction](#reaction) · [Interactive](#interactive-messages) · [Templates](#template-messages) · [Mark as read](#mark-as-read--typing-indicator)
- [Receiving webhooks](#receiving-webhooks) – [Verification](#1-subscription-verification-get) · [Signature](#2-signature-verification) · [Parsing](#3-parsing) · [Reference](#inbound-reference)
- [Validation](#built-in-validation) · [Testing](#testing) · [Design notes](#design-notes) · [Troubleshooting](#troubleshooting)

## Requirements

| | |
|---|---|
| PHP | 8.2+ |
| Laravel (`illuminate/support`) | 10, 11 or 12 |
| `spatie/laravel-data` | ^4.0 |

## Installation

```bash
composer require Chancelito/laravel-whatsapp-payloads
```

No service provider, config file or migration is needed. `spatie/laravel-data` registers itself through
Laravel's package auto-discovery.

> **Renaming the package:** the vendor/namespace (`Chancelito\WhatsApp`) is a placeholder. Change `name` and the
> `autoload` namespaces in `composer.json`, then find-and-replace `Chancelito\WhatsApp` across `src/` and `tests/`.

## Quick start

```php
use Chancelito\WhatsApp\Message;
use Illuminate\Support\Facades\Http;

$payload = Message::text('27821234567', 'Hello from Laravel!')->toPayload();

Http::withToken(config('services.whatsapp.token'))
    ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", $payload)
    ->throw();
```

`$payload` is:

```json
{
  "to": "27821234567",
  "type": "text",
  "messaging_product": "whatsapp",
  "recipient_type": "individual",
  "text": { "body": "Hello from Laravel!" }
}
```

Use the Graph API version that is current for your app (e.g. `v23.0` or newer); the payload shapes are version independent.

Every outbound object has:

| Method | Returns |
|---|---|
| `toPayload()` | `array` – snake_case keys, **null values removed**, ready for `Http::post()` |
| `toPayloadJson($flags = 0)` | JSON string of the above |

---

## Sending messages

All factories live on `Chancelito\WhatsApp\Message`. The first argument is always the recipient's phone number
(international format, digits only, as WhatsApp expects it).

### Replying (quoting) and callback data

Any `OutboundMessage` can be turned into a reply, or tagged with opaque data that is echoed back in status webhooks.
Both methods return a **copy**; the original is untouched.

```php
Message::text($to, 'Thanks!')
    ->replyTo('wamid.HBgL...')        // adds "context": {"message_id": "wamid.HBgL..."}
    ->withCallbackData('order-42')    // adds "biz_opaque_callback_data": "order-42"
    ->toPayload();
```

### Text

```php
Message::text($to, 'Visit https://example.com', previewUrl: true);
```

`previewUrl` is only included in the payload when `true`. Body is limited to 4096 characters.

### Media

Reference media either by an uploaded media **`id`** or a public **`link`** (exactly one of them).

```php
Message::image($to, id: '1037543', caption: 'Our new office');
Message::image($to, link: 'https://example.com/office.png');
Message::audio($to, id: '555');
Message::video($to, link: 'https://example.com/tour.mp4', caption: 'Tour');
Message::document($to, link: 'https://example.com/invoice.pdf', caption: 'Invoice', filename: 'invoice-42.pdf');
Message::sticker($to, id: '798');
```

Result for the document above:

```json
{
  "to": "...", "type": "document", "messaging_product": "whatsapp", "recipient_type": "individual",
  "document": { "link": "https://example.com/invoice.pdf", "caption": "Invoice", "filename": "invoice-42.pdf" }
}
```

> Uploading media (`POST /{phone-number-id}/media`) and downloading inbound media are plain HTTP calls and are out of scope.

### Location

```php
Message::location($to, latitude: -26.2041, longitude: 28.0473, name: 'Johannesburg', address: 'Gauteng, South Africa');
```

### Contacts

Build one or more contact cards with the `Data\Shared` objects. Only `name` is mandatory.

```php
use Chancelito\WhatsApp\Data\Shared\{ContactData, ContactName, ContactPhone, ContactEmail, ContactOrg, ContactAddress, ContactUrl};

Message::contacts(
    $to,
    new ContactData(
        name: new ContactName(formattedName: 'Jane Doe', firstName: 'Jane', lastName: 'Doe'),
        phones: [new ContactPhone(phone: '+27 82 123 4567', type: 'WORK', waId: '27821234567')],
        emails: [new ContactEmail('jane@example.com', 'WORK')],
        org: new ContactOrg(company: 'Chancelito', title: 'CTO'),
        addresses: [new ContactAddress(city: 'Johannesburg', countryCode: 'ZA', type: 'WORK')],
        urls: [new ContactUrl('https://example.com', 'WORK')],
        birthday: '1990-01-31',
    ),
);
```

### Reaction

```php
Message::reaction($to, messageId: 'wamid.HBgL...', emoji: "\u{1F44D}");
Message::reaction($to, messageId: 'wamid.HBgL...', emoji: '');   // removes the reaction
```

### Interactive messages

Headers may be a plain string (text header) or an `InteractiveHeader`:

```php
use Chancelito\WhatsApp\Data\Outbound\Interactive\InteractiveHeader;

InteractiveHeader::ofText('Order #42');
InteractiveHeader::ofImage(link: 'https://example.com/a.png');   // or id: '...'
InteractiveHeader::ofVideo(id: '123');
InteractiveHeader::ofDocument(link: 'https://example.com/a.pdf', filename: 'a.pdf');
```

#### Reply buttons (max. 3)

```php
Message::interactiveButtons(
    $to,
    body: 'Do you confirm your booking?',
    buttons: ['confirm' => 'Confirm', 'cancel' => 'Cancel'],   // id => title (max. 20 chars)
    header: 'Booking',
    footer: 'Reply within 24 hours',
);
```

#### List (max. 10 rows in total)

```php
use Chancelito\WhatsApp\Data\Outbound\Interactive\{Section, Row};

Message::interactiveList(
    $to,
    body: 'Pick a plan',
    buttonLabel: 'View plans',
    sections: [
        Section::make('Monthly', Row::make('m_basic', 'Basic', 'R99 per month'), Row::make('m_pro', 'Pro')),
        Section::make('Yearly',  Row::make('y_basic', 'Basic yearly')),
    ],
);
```

#### Call-to-action URL button

```php
Message::ctaUrl($to, body: 'Track your order', displayText: 'Track', url: 'https://example.com/track/42');
```

#### WhatsApp Flow

Provide **either** `flowId` **or** `flowName`.

```php
Message::flow(
    $to,
    body: 'Book an appointment',
    flowCta: 'Book now',
    flowId: '1234567890',
    flowToken: 'token-1',
    screen: 'WELCOME',                 // for the default "navigate" action
    data: ['name' => 'Jane'],
    mode: null,                        // 'draft' to test unpublished flows
);
```

Use `flowAction: 'data_exchange'` for endpoint-powered flows (no `screen`/`data`).

#### Location request, address form

```php
Message::locationRequest($to, 'Please share your location so we can find the nearest branch.');

Message::addressMessage(
    $to,
    body: 'Where should we deliver?',
    country: 'ZA',
    values: ['name' => 'Jane', 'city' => 'Johannesburg'],       // pre-filled
    validationErrors: ['in_pin_code' => 'Invalid postal code'],  // optional
);
```

#### Catalog / product messages

```php
Message::product($to, catalogId: 'CAT-1', productRetailerId: 'SKU-9', body: 'Our bestseller');

Message::productList(
    $to,
    catalogId: 'CAT-1',
    header: 'Our picks',
    body: 'Have a look',
    sections: [Section::ofProducts('Shoes', 'SKU-1', 'SKU-2'), Section::ofProducts('Hats', 'SKU-3')],
);

Message::catalog($to, body: 'Browse our catalog', thumbnailProductRetailerId: 'SKU-1');
```

### Template messages

Templates are the only message type you can send outside the 24-hour customer-service window.
Build them with `TemplateBuilder`; pass the builder (or the built `TemplateContent`) to `Message::template()`.

```php
use Chancelito\WhatsApp\Builders\TemplateBuilder;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateParameter;

$template = TemplateBuilder::make('order_confirmation', 'en_US')
    ->header(TemplateParameter::image(link: 'https://example.com/order.png'))
    ->body(
        TemplateParameter::text('Jessica'),
        TemplateParameter::currency(fallbackValue: '$100.00', code: 'USD', amount1000: 100000),
        TemplateParameter::dateTime('December 9, 2026'),
    )
    ->quickReplyButton(index: 0, payload: 'CONFIRM')
    ->urlButton(index: 1, suffix: 'orders/42');

$payload = Message::template($to, $template)->toPayload();
```

<details><summary>Resulting <code>template</code> object</summary>

```json
{
  "name": "order_confirmation",
  "language": { "code": "en_US" },
  "components": [
    { "type": "header", "parameters": [{ "type": "image", "image": { "link": "https://example.com/order.png" } }] },
    { "type": "body", "parameters": [
      { "type": "text", "text": "Jessica" },
      { "type": "currency", "currency": { "fallback_value": "$100.00", "code": "USD", "amount_1000": 100000 } },
      { "type": "date_time", "date_time": { "fallback_value": "December 9, 2026" } }
    ]},
    { "type": "button", "sub_type": "quick_reply", "index": "0", "parameters": [{ "type": "payload", "payload": "CONFIRM" }] },
    { "type": "button", "sub_type": "url", "index": "1", "parameters": [{ "type": "text", "text": "orders/42" }] }
  ]
}
```
</details>

**Parameters** (`TemplateParameter`)

| Factory | Use for |
|---|---|
| `text($text, ?$name)` | `{{1}}` placeholders; pass `$name` for named placeholders (`{{customer_name}}`) |
| `currency($fallback, $code, $amount1000, ?$name)` | Currency (amount × 1000) |
| `dateTime($fallback, ?$name)` | Date/time (fallback text) |
| `image()`, `video()`, `document()` | Media headers (`id:` or `link:`) |
| `payload($payload)` | Quick-reply payload |
| `couponCode($code)` | Copy-code button |
| `action([...])` | Flow / catalog button actions |
| `limitedTimeOffer($expirationMs)` | Limited-time-offer expiry |

**Builder methods**

| Method | Component |
|---|---|
| `header(...$params)`, `body(...$params)` | header / body |
| `quickReplyButton($i, $payload)` | `button` / `quick_reply` |
| `urlButton($i, $suffix)` | `button` / `url` (dynamic suffix) |
| `copyCodeButton($i, $code)` | `button` / `copy_code` |
| `flowButton($i, ?$token, ?$data)` | `button` / `flow` |
| `catalogButton($i, ?$thumbnailSku)` | `button` / `catalog` |
| `limitedTimeOffer($ms)` | `limited_time_offer` |
| `carousel(...$cards)` | media carousel |
| `component($component)` | escape hatch for any `TemplateComponent` |

**Carousel**

```php
use Chancelito\WhatsApp\Data\Outbound\Template\{TemplateCard, TemplateComponent};
use Chancelito\WhatsApp\Enums\ButtonSubType;

TemplateBuilder::make('carousel_t', 'en_US')
    ->body(TemplateParameter::text('Jessica'))
    ->carousel(
        TemplateCard::make(
            0,
            TemplateComponent::header(TemplateParameter::image(id: '1')),
            TemplateComponent::body(TemplateParameter::text('Card one')),
            TemplateComponent::button(ButtonSubType::QuickReply, 0, TemplateParameter::payload('MORE_1')),
        ),
    );
```

### Mark as read / typing indicator

```php
Message::markAsRead('wamid.HBgL...')->toPayload();
// {"messaging_product":"whatsapp","status":"read","message_id":"wamid.HBgL..."}

Message::markAsRead('wamid.HBgL...', typing: true)->toPayload();
// ... plus "typing_indicator": {"type": "text"}
```

---

## Receiving webhooks

### 1. Subscription verification (GET)

When you register the webhook URL, Meta calls it once with `hub.mode`, `hub.verify_token` and `hub.challenge`.

```php
use Chancelito\WhatsApp\Webhook\WebhookVerification;

Route::get('/webhooks/whatsapp', function (Request $request) {
    $challenge = WebhookVerification::challenge($request->query(), config('services.whatsapp.verify_token'));

    return $challenge === null
        ? response('Forbidden', 403)
        : response($challenge, 200)->header('Content-Type', 'text/plain');
});
```

PHP replaces dots in query keys with underscores (`hub_mode`); both spellings are supported.

### 2. Signature verification

Every notification carries an `X-Hub-Signature-256` header: an HMAC-SHA256 of the **raw body** signed with your App Secret.
Always verify it before trusting the payload.

```php
use Chancelito\WhatsApp\Webhook\WebhookSignature;

$valid = WebhookSignature::verify(
    rawBody: $request->getContent(),                       // raw body, NOT re-encoded JSON
    signatureHeader: $request->header('X-Hub-Signature-256'),
    appSecret: config('services.whatsapp.app_secret'),
);
```

Comparison is constant-time; a missing header, wrong prefix or empty secret returns `false`.

### 3. Parsing

```php
use Chancelito\WhatsApp\Exceptions\InvalidPayloadException;
use Chancelito\WhatsApp\Webhook\WebhookParser;

Route::post('/webhooks/whatsapp', function (Request $request) {
    abort_unless(
        WebhookSignature::verify($request->getContent(), $request->header('X-Hub-Signature-256'), config('services.whatsapp.app_secret')),
        403,
    );

    try {
        $payload = WebhookParser::parse($request->getContent());   // JSON string or decoded array
    } catch (InvalidPayloadException) {
        return response()->noContent();   // not for us; still return 200 so Meta does not retry forever
    }

    foreach ($payload->messages() as $message) {
        ProcessInboundMessage::dispatch($message->toArray());   // or handle inline
    }

    foreach ($payload->statuses() as $status) {
        // update your delivery tracking
    }

    return response()->noContent();   // respond 200 quickly; do heavy work in queued jobs
});
```

Handling a message by type:

```php
use Chancelito\WhatsApp\Enums\InboundMessageType;

match ($message->messageType()) {
    InboundMessageType::Text        => $this->reply($message->from, $message->text->body),
    InboundMessageType::Interactive => $this->onChoice($message->replyId()),     // button / list id
    InboundMessageType::Button      => $this->onChoice($message->replyId()),     // template quick-reply payload
    InboundMessageType::Image,
    InboundMessageType::Video,
    InboundMessageType::Audio,
    InboundMessageType::Document,
    InboundMessageType::Sticker     => $this->downloadMedia($message->content()->id),
    InboundMessageType::Location    => $this->saveLocation($message->location),
    InboundMessageType::Order       => $this->createOrder($message->order),
    default                         => null,   // unsupported / unknown types
};
```

Meta batches notifications: one POST may hold several entries, changes, messages and statuses. `messages()` and
`statuses()` flatten them for you. The sender's profile name lives next to the message:
`$payload->entry[0]->changes[0]->value->contacts[0]->profile->name`; the receiving number is in `->value->metadata`.

### Inbound reference

**`WebhookPayload`** – `object`, `entry[]`; helpers `changes()`, `values()`, `messages()`, `statuses()`, `hasMessages()`, `hasStatuses()` (all return `Illuminate\Support\Collection` / `bool`).
Hierarchy: `WebhookPayload → Entry → Change(field) → ChangeValue(metadata, contacts[], messages[], statuses[], errors[])`.
Notifications for other fields (e.g. `account_update`) parse fine; their message/status collections are simply empty.

**`InboundMessage`**

| Property / method | Description |
|---|---|
| `from`, `id`, `timestamp`, `type` | Common fields. `type` is a **string** so unknown future types never break parsing |
| `messageType()` | `?InboundMessageType` (null for unknown types) |
| `content()` | The type-specific object (`text`, `image`, ...) or `null` |
| `textBody()` | Text body, button/list title, or media caption – whichever applies |
| `replyId()` | Tapped reply-button / list-row id, or template quick-reply payload |
| `repliedToId()` | Id of the quoted message (`context.id`) |
| `sentAt()` | `CarbonImmutable` (UTC) |
| `text` | `InboundText(body)` |
| `image`, `audio`, `video`, `document`, `sticker` | `InboundMedia(id, mimeType, sha256, caption, filename, voice, animated)` |
| `location` | `InboundLocation(latitude, longitude, name, address, url)` |
| `contacts` | `ContactData[]` (same class used for sending) |
| `interactive` | `InboundInteractive(type, buttonReply, listReply, nfmReply)` + `reply()`; `nfmReply->responseData()` decodes the Flow response JSON |
| `button` | `InboundButton(payload, text)` |
| `reaction` | `InboundReaction(messageId, emoji)` – `emoji` is null when removed |
| `order` | `InboundOrder(catalogId, text, productItems[])` |
| `system`, `referral` | `InboundSystem`, `InboundReferral` (click-to-WhatsApp ads) |
| `context` | `InboundContext(from, id, forwarded, frequentlyForwarded, referredProduct)` |
| `errors` | `ErrorData[]` (e.g. for `unsupported` messages) |

**`MessageStatus`** – `id`, `status` (`sent|delivered|read|failed|deleted`), `timestamp`, `recipientId`, `conversation`
(`id`, `origin->type`, `expirationTimestamp`), `pricing` (`billable`, `pricingModel`, `category`, `type`), `errors[]`,
`bizOpaqueCallbackData`; helpers `statusType()`, `isFailed()`, `occurredAt()`.

**`ErrorData`** – `code`, `title`, `message`, `errorData->details`, `href`.

All inbound classes are regular Spatie Data objects, so `toArray()`, `toJson()`, `Class::from([...])` etc. work as documented by Spatie.

---

## Built-in validation

Builders reject obviously invalid input with `Chancelito\WhatsApp\Exceptions\InvalidPayloadException` *before* you hit the API:

| Rule | Limit |
|---|---|
| Text body | ≤ 4096 chars |
| Media | exactly one of `id` / `link`; caption ≤ 1024 |
| Interactive body / footer / header text | ≤ 1024 / 60 / 60 chars |
| Reply buttons | 1–3, title ≤ 20, id ≤ 256 |
| List | button label ≤ 20; 1–10 sections; 1–10 rows in total; row title ≤ 24, description ≤ 72, id ≤ 200 |
| CTA display text / Flow CTA | ≤ 20 / ≤ 30 chars |
| Flow | exactly one of `flowId` / `flowName` |
| Contacts | at least 1 |

These are the limits documented by Meta at the time of writing. Meta changes limits occasionally; if a limit moves,
construct the Data objects directly (they perform no validation) or open an issue.

## Using the Data objects directly

The factories are conveniences. Everything is a Spatie Data object, so you can build payloads explicitly:

```php
use Chancelito\WhatsApp\Data\Outbound\{OutboundMessage, TextContent};
use Chancelito\WhatsApp\Enums\MessageType;

$message = new OutboundMessage(
    to: '27821234567',
    type: MessageType::Text,
    text: new TextContent('Hi'),
);

$message->toPayload();
OutboundMessage::from([...])->toPayload();   // also works from arrays
```

## Testing

```bash
composer install
composer test
```

The suite uses PHPUnit with Orchestra Testbench and covers every outbound type, every inbound type, statuses,
batched notifications, unknown types, signature/challenge verification and validation rules.
`tests/Support/WebhookFactory.php` builds realistic webhook envelopes; reuse it in your own application tests:

```php
$payload = WebhookFactory::message(['type' => 'text', 'text' => ['body' => 'Hello']]);
$this->postJson('/webhooks/whatsapp', $payload, ['X-Hub-Signature-256' => WebhookSignature::compute(json_encode($payload), $secret)]);
```

## Design notes

* **Nulls are stripped, `false`/`0`/`''` are kept.** `toPayload()` removes only `null`, so an empty reaction emoji (remove) is preserved.
* **One polymorphic `OutboundMessage`.** The WhatsApp API uses `type` plus a same-named key (`"type": "text", "text": {...}`). The DTO has one nullable property per type, which maps 1:1 and stays trivial to extend.
* **Inbound enums are lenient.** Unknown `type` / `status` values are kept as strings and `messageType()` / `statusType()` return `null`, so a new Meta message type cannot crash your webhook.
* **Per-class `#[MapName(SnakeCaseMapper::class)]`** keeps output independent of the host application's `data.php` configuration.
* **Immutable-style helpers.** `replyTo()` and `withCallbackData()` return copies.

## Troubleshooting

| Symptom | Cause |
|---|---|
| `InvalidPayloadException: A media object needs either an "id" or a "link"` | Pass exactly one. |
| Signature always invalid | You verified a re-encoded body. Use `$request->getContent()`, and the **App Secret** (not the access token). |
| Challenge returns 403 | Verify token mismatch, or you passed an empty token. |
| Template rejected by the API | Parameter count/order must match the approved template; `index` of buttons is zero-based. |

## License

MIT

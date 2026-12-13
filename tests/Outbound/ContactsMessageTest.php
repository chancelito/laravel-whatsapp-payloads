<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests\Outbound;

use Chancelito\WhatsApp\Data\Shared\ContactAddress;
use Chancelito\WhatsApp\Data\Shared\ContactData;
use Chancelito\WhatsApp\Data\Shared\ContactEmail;
use Chancelito\WhatsApp\Data\Shared\ContactName;
use Chancelito\WhatsApp\Data\Shared\ContactOrg;
use Chancelito\WhatsApp\Data\Shared\ContactPhone;
use Chancelito\WhatsApp\Data\Shared\ContactUrl;
use Chancelito\WhatsApp\Exceptions\InvalidPayloadException;
use Chancelito\WhatsApp\Message;
use Chancelito\WhatsApp\Tests\TestCase;

final class ContactsMessageTest extends TestCase
{
    public function test_minimal_contact(): void
    {
        $payload = Message::contacts('15551234567', new ContactData(name: new ContactName('Jane Doe')))->toPayload();

        $this->assertSame('contacts', $payload['type']);
        $this->assertEquals([['name' => ['formatted_name' => 'Jane Doe']]], $payload['contacts']);
    }

    public function test_full_contact_card(): void
    {
        $contact = new ContactData(
            name: new ContactName('Jane Doe', firstName: 'Jane', lastName: 'Doe', prefix: 'Dr.'),
            addresses: [new ContactAddress(street: '1 Main St', city: 'Menlo Park', countryCode: 'US', type: 'WORK')],
            birthday: '1990-01-31',
            emails: [new ContactEmail('jane@example.com', 'WORK')],
            org: new ContactOrg(company: 'Chancelito', title: 'CTO'),
            phones: [new ContactPhone('+1 555 123 4567', 'WORK', '15551234567')],
            urls: [new ContactUrl('https://example.com', 'WORK')],
        );

        $this->assertEquals([[
            'name' => ['formatted_name' => 'Jane Doe', 'first_name' => 'Jane', 'last_name' => 'Doe', 'prefix' => 'Dr.'],
            'addresses' => [['street' => '1 Main St', 'city' => 'Menlo Park', 'country_code' => 'US', 'type' => 'WORK']],
            'birthday' => '1990-01-31',
            'emails' => [['email' => 'jane@example.com', 'type' => 'WORK']],
            'org' => ['company' => 'Chancelito', 'title' => 'CTO'],
            'phones' => [['phone' => '+1 555 123 4567', 'type' => 'WORK', 'wa_id' => '15551234567']],
            'urls' => [['url' => 'https://example.com', 'type' => 'WORK']],
        ]], Message::contacts('15551234567', $contact)->toPayload()['contacts']);
    }

    public function test_multiple_contacts(): void
    {
        $payload = Message::contacts(
            '15551234567',
            new ContactData(name: new ContactName('A')),
            new ContactData(name: new ContactName('B')),
        )->toPayload();

        $this->assertCount(2, $payload['contacts']);
    }

    public function test_at_least_one_contact_is_required(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Message::contacts('15551234567');
    }
}

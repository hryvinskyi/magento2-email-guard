<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Integration\Plugin;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailTransport\Api\DeliveryNotesInterface;
use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\AddressFactory;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\EmailMessageInterfaceFactory;
use Magento\Framework\Mail\MimeMessageInterfaceFactory;
use Magento\Framework\Mail\MimePartInterfaceFactory;
use Magento\Framework\Mail\TransportInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Mail\TransportInterfaceMock;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The guard sits on the store's mail transport: what the transport is handed is the mail as the guard rewrote it, and
 * a mail the guard holds never reaches the transport and throws nothing to the sender
 *
 * The mail is built by the store's own factories and read only through what every mail model of the store offers,
 * so the test holds on whichever mail model the store runs.
 */
class GuardOutgoingMailTest extends TestCase
{
    /**
     * Untyped, as every property of this test: the integration framework of older Magento releases sets each
     * test property to null when the suite ends.
     *
     * @var ObjectManager
     */
    private $objects;

    /**
     * The mails the transport was handed, in order
     *
     * @var list<EmailMessageInterface>
     */
    private $delivered = [];

    protected function setUp(): void
    {
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objects);
        $this->objects = $objects;
    }

    #[Config('email_guard/general/mode', 'redirect')]
    #[Config('email_guard/general/redirect_to', 'qa@example.com')]
    #[Config('email_guard/general/subject_prefix', '[STAGING]')]
    public function testARedirectedMailReachesTheTransportAddressedOnlyToTheRedirectAddress(): void
    {
        $mail = $this->mail(['jane@example.com'], ['copy@example.com'], ['hidden@example.com']);

        $this->transport($mail)->sendMessage();

        $sent = $this->onlyDelivered();
        self::assertSame(
            [
                ['qa@example.com'],
                [],
                [],
                'jane@example.com, copy@example.com, hidden@example.com',
                '[STAGING] Your order',
            ],
            [
                $this->emails($sent->getTo()),
                $this->emails($sent->getCc()),
                $this->emails($sent->getBcc()),
                $this->renderedHeaders($sent)['X-Original-To'] ?? null,
                $sent->getSubject(),
            ]
        );
        self::assertSame([[DeliveryOutcome::Redirected, ['qa@example.com']]], $this->notesOf($mail));
    }

    #[Config('email_guard/general/mode', 'allowlist')]
    #[Config('email_guard/general/allowed', 'example.com')]
    public function testOnlyTheAllowedRecipientReceivesTheMail(): void
    {
        $mail = $this->mail(['a@example.com', 'b@other.test']);

        $this->transport($mail)->sendMessage();

        self::assertSame(['a@example.com'], $this->emails($this->onlyDelivered()->getTo()));
        self::assertSame([[DeliveryOutcome::Redirected, ['a@example.com']]], $this->notesOf($mail));
    }

    #[Config('email_guard/general/mode', 'allowlist')]
    #[Config('email_guard/general/allowed', 'example.com')]
    public function testAMailWithNoAllowedRecipientNeverReachesTheTransport(): void
    {
        $mail = $this->mail(['b@other.test']);

        $this->transport($mail)->sendMessage();

        self::assertCount(0, $this->delivered, 'The transport was handed nothing.');
        self::assertSame([[DeliveryOutcome::Held, []]], $this->notesOf($mail));
        self::assertSame(
            'None of the recipients of this email is allowed by the email guard, so it was not sent.',
            $this->service(DeliveryNotesInterface::class)->of($mail)[0]->getReason()
        );
    }

    /**
     * @return EmailMessageInterface
     */
    private function onlyDelivered(): EmailMessageInterface
    {
        self::assertCount(1, $this->delivered, 'The transport was handed the mail once.');

        return $this->delivered[0];
    }

    /**
     * The headers of the mail as it is rendered for sending, decoded, by name
     *
     * A header that occurs more than once holds a list of its values, so a second X-Original-To fails the comparison
     * with a single value.
     *
     * @param EmailMessageInterface $mail
     * @return array<mixed>
     */
    private function renderedHeaders(EmailMessageInterface $mail): array
    {
        $block = preg_split('/\r?\n\r?\n/', $mail->toString(), 2);
        self::assertIsArray($block);
        $headers = iconv_mime_decode_headers($block[0], 0, 'UTF-8');
        self::assertIsArray($headers);

        return $headers;
    }

    /**
     * The notes left on the mail, each as its outcome and where it went
     *
     * @param EmailMessageInterface $mail
     * @return list<array{DeliveryOutcome, list<string>}>
     */
    private function notesOf(EmailMessageInterface $mail): array
    {
        return array_map(
            static fn (DeliveryNoteInterface $note): array => [$note->getOutcome(), $note->getDeliveredTo()],
            $this->service(DeliveryNotesInterface::class)->of($mail)
        );
    }

    /**
     * The emails a recipient header names; none for a header the mail does not carry, which one mail model reads as
     * null and another as an empty list
     *
     * @param array<Address>|null $addresses
     * @return list<string>
     */
    private function emails(?array $addresses): array
    {
        return array_values(array_map(
            static fn (Address $address): string => (string) $address->getEmail(),
            $addresses ?? []
        ));
    }

    /**
     * A mail as Magento builds it
     *
     * @param list<string> $to
     * @param list<string> $cc
     * @param list<string> $bcc
     * @return EmailMessageInterface
     */
    private function mail(array $to, array $cc = [], array $bcc = []): EmailMessageInterface
    {
        $part = $this->service(MimePartInterfaceFactory::class)->create(['content' => '<p>Your order</p>']);
        $body = $this->service(MimeMessageInterfaceFactory::class)->create(['parts' => [$part]]);

        return $this->service(EmailMessageInterfaceFactory::class)->create([
            'body' => $body,
            'to' => $this->addresses($to),
            'cc' => $cc === [] ? null : $this->addresses($cc),
            'bcc' => $bcc === [] ? null : $this->addresses($bcc),
            'from' => $this->addresses(['store@example.com']),
            'subject' => 'Your order',
        ]);
    }

    /**
     * @param list<string> $emails
     * @return list<Address>
     */
    private function addresses(array $emails): array
    {
        return array_map(
            fn (string $email): Address => $this->service(AddressFactory::class)->create([
                'email' => $email,
                'name' => null,
            ]),
            $emails
        );
    }

    /**
     * A mail transport with every plugin the store declares on the transport; it hands the mail to a callback instead
     * of a mail server
     *
     * The framework's test transport is asked for by name: the container's choice for the transport interface is the
     * store's real one.
     *
     * @param EmailMessageInterface $mail
     * @return TransportInterface
     */
    private function transport(EmailMessageInterface $mail): TransportInterface
    {
        $transport = $this->objects->create(TransportInterfaceMock::class, [
            'message' => $mail,
            'onMessageSentCallback' => function (EmailMessageInterface $sent): void {
                $this->delivered[] = $sent;
            },
        ]);
        self::assertInstanceOf(TransportInterface::class, $transport);

        return $transport;
    }

    /**
     * A service from the container, typed
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function service(string $class): object
    {
        $service = $this->objects->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}

<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailTransport\Api\DeliveryNoteFactoryInterface;
use Hryvinskyi\EmailTransport\Model\Data\DeliveryNote;
use Hryvinskyi\EmailTransport\Model\DeliveryNotes;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Hryvinskyi\EmailGuard\Model\GuardSettingsFactory;
use Hryvinskyi\EmailGuard\Test\Unit\Fixture\MessageBody;
use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\AddressFactory;
use Magento\Framework\Mail\EmailMessage;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\MimeMessageInterfaceFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Psr\Log\NullLogger;
use Symfony\Component\Mime\Address as SymfonyAddress;
use Symfony\Component\Mime\Header\MailboxListHeader;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\Part\TextPart;

/**
 * Magento's mail as a sender builds it, the kernel's notes, and a logger that keeps what it was told
 *
 * @mixin TestCase
 */
trait BuildsMail
{
    /**
     * A mail with the given recipients by header and subject; an empty subject leaves the mail without one
     *
     * @param list<string> $to
     * @param list<string> $cc
     * @param list<string> $bcc
     * @param string $subject
     * @return EmailMessage
     */
    private function mail(array $to, array $cc = [], array $bcc = [], string $subject = 'Your order'): EmailMessage
    {
        return new EmailMessage(
            new MessageBody(new Message(null, new TextPart('<p>Your order</p>', 'utf-8', 'html'))),
            $this->addresses($to),
            $this->createMock(MimeMessageInterfaceFactory::class),
            $this->createMock(AddressFactory::class),
            cc: $cc === [] ? null : $this->addresses($cc),
            bcc: $bcc === [] ? null : $this->addresses($bcc),
            subject: $subject,
            logger: new NullLogger()
        );
    }

    /**
     * @param list<string> $emails
     * @return list<Address>
     */
    private function addresses(array $emails): array
    {
        return array_map(static fn (string $email): Address => new Address($email, null), $emails);
    }

    /**
     * The guard's settings factory, building the settings it is asked for
     *
     * @return GuardSettingsFactory
     */
    private function settingsFactory(): GuardSettingsFactory
    {
        $factory = $this->createMock(GuardSettingsFactory::class);
        $factory->method('create')->willReturnCallback(
            static fn (array $data): GuardSettings => (new \ReflectionClass(GuardSettings::class))
                ->newInstanceArgs($data)
        );

        return $factory;
    }

    /**
     * The kernel's notes, kept in a map of their own
     *
     * @return DeliveryNotes
     */
    private function deliveryNotes(): DeliveryNotes
    {
        /** @var \WeakMap<EmailMessageInterface, list<DeliveryNoteInterface>> $notes */
        $notes = new \WeakMap();

        return new DeliveryNotes($notes);
    }

    /**
     * The addresses the mail's header names, in order; null when the mail has no such header
     *
     * @param EmailMessage $mail
     * @param string $name
     * @return list<string>|null
     */
    private function header(EmailMessage $mail, string $name): ?array
    {
        $header = $mail->getSymfonyMessage()->getHeaders()->get($name);
        if ($header === null) {
            return null;
        }
        self::assertInstanceOf(MailboxListHeader::class, $header);

        return array_values(array_map(
            static fn (SymfonyAddress $address): string => $address->getAddress(),
            $header->getAddresses()
        ));
    }

    /**
     * The kernel's notes, created as the kernel creates them
     *
     * @return DeliveryNoteFactoryInterface
     */
    private function noteFactory(): DeliveryNoteFactoryInterface
    {
        return new class implements DeliveryNoteFactoryInterface {
            public function held(string $reason): DeliveryNoteInterface
            {
                return new DeliveryNote(DeliveryOutcome::Held, $reason);
            }

            public function redirected(array $deliveredTo, string $reason): DeliveryNoteInterface
            {
                return new DeliveryNote(DeliveryOutcome::Redirected, $reason, $deliveredTo);
            }
        };
    }

    /**
     * A logger that keeps the level and the message of every record
     *
     * @return AbstractLogger&object{records: list<array{string, string}>}
     */
    private function recordingLogger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /**
             * @var list<array{string, string}>
             */
            public array $records = [];

            /**
             * @param mixed $level
             * @param string|\Stringable $message
             * @param array<mixed> $context
             * @return void
             */
            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->records[] = [is_string($level) ? $level : '', (string) $message];
            }
        };
    }
}

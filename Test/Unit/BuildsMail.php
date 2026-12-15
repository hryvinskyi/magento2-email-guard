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
use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterfaceFactory;
use Hryvinskyi\EmailTransport\Api\DeliveryNoteFactoryInterface;
use Hryvinskyi\EmailTransport\Api\MessageRewriterInterface;
use Hryvinskyi\EmailTransport\Model\Data\DeliveryNote;
use Hryvinskyi\EmailTransport\Model\Data\MailAddress;
use Hryvinskyi\EmailTransport\Model\DeliveryNotes;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Hryvinskyi\EmailGuard\Model\GuardSettingsFactory;
use Hryvinskyi\EmailGuard\Model\MailboxHeaders;
use Hryvinskyi\EmailGuard\Model\RecipientFilter;
use Hryvinskyi\EmailGuard\Model\Strategy\AllowlistStrategy;
use Hryvinskyi\EmailGuard\Model\Strategy\RedirectStrategy;
use Hryvinskyi\EmailGuard\Model\SubjectPrefix;
use Hryvinskyi\EmailGuard\Test\Unit\Fixture\InMemoryMail;
use Hryvinskyi\EmailGuard\Test\Unit\Fixture\RecordingLogger;
use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\EmailMessageInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * A mail held in memory, the guard's strategies over a rewriter of it, the kernel's notes, and a logger that keeps
 * what it was told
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
     * @return InMemoryMail
     */
    private function mail(array $to, array $cc = [], array $bcc = [], string $subject = 'Your order'): InMemoryMail
    {
        return new InMemoryMail(
            ['To' => $this->addresses($to), 'Cc' => $this->addresses($cc), 'Bcc' => $this->addresses($bcc)],
            $subject === '' ? null : $subject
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
     * The guard's redirect strategy, rewriting through the given rewriter
     *
     * @param MessageRewriterInterface $rewriter
     * @param LoggerInterface $logger
     * @return RedirectStrategy
     */
    private function redirectStrategy(MessageRewriterInterface $rewriter, LoggerInterface $logger): RedirectStrategy
    {
        return new RedirectStrategy(
            new MailboxHeaders($this->addressFactory(), $rewriter),
            new SubjectPrefix($rewriter),
            $rewriter,
            $this->addressFactory(),
            $this->noteFactory(),
            $logger
        );
    }

    /**
     * The guard's allowlist strategy, rewriting through the given rewriter
     *
     * @param MessageRewriterInterface $rewriter
     * @param LoggerInterface $logger
     * @return AllowlistStrategy
     */
    private function allowlistStrategy(MessageRewriterInterface $rewriter, LoggerInterface $logger): AllowlistStrategy
    {
        return new AllowlistStrategy(
            new MailboxHeaders($this->addressFactory(), $rewriter),
            new SubjectPrefix($rewriter),
            new RecipientFilter(),
            $this->noteFactory(),
            $logger
        );
    }

    /**
     * The email transport's address factory, creating the addresses it is asked for
     *
     * @return MailAddressInterfaceFactory
     */
    private function addressFactory(): MailAddressInterfaceFactory
    {
        $factory = $this->createMock(MailAddressInterfaceFactory::class);
        $factory->method('create')->willReturnCallback(
            static function (array $data): MailAddressInterface {
                $email = $data['email'] ?? '';
                $name = $data['name'] ?? null;

                return new MailAddress(is_string($email) ? $email : '', is_string($name) ? $name : null);
            }
        );

        return $factory;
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
     * @return RecordingLogger
     */
    private function recordingLogger(): RecordingLogger
    {
        return new RecordingLogger();
    }
}

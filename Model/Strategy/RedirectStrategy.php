<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model\Strategy;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterfaceFactory;
use Hryvinskyi\EmailTransport\Api\Data\RecipientHeader;
use Hryvinskyi\EmailTransport\Api\DeliveryNoteFactoryInterface;
use Hryvinskyi\EmailTransport\Api\MessageRewriterInterface;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Hryvinskyi\EmailGuard\Model\MailboxHeaders;
use Hryvinskyi\EmailGuard\Model\SubjectPrefix;
use Magento\Framework\Mail\EmailMessageInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends every mail to the configured addresses instead of its recipients
 *
 * The redirect addresses become the only To recipients; Cc and Bcc are taken off, and the original recipients of all
 * three are kept in the X-Original-To header for whoever reads the redirected mail, spelled as the mail spelled them;
 * a mail that names no recipient carries no such header. A mailbox the setting names more than once, in any spelling,
 * is written once, in the order it first appears, and the note names the addresses exactly as the To header holds
 * them. A configured entry that is not a valid address is skipped and logged; with no valid address left the mail is
 * held.
 */
class RedirectStrategy implements GuardStrategyInterface
{
    private const ORIGINAL_TO = 'X-Original-To';

    /**
     * @param MailboxHeaders $mailboxes
     * @param SubjectPrefix $subjectPrefix
     * @param MessageRewriterInterface $rewriter
     * @param MailAddressInterfaceFactory $addressFactory
     * @param DeliveryNoteFactoryInterface $noteFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly MailboxHeaders $mailboxes,
        private readonly SubjectPrefix $subjectPrefix,
        private readonly MessageRewriterInterface $rewriter,
        private readonly MailAddressInterfaceFactory $addressFactory,
        private readonly DeliveryNoteFactoryInterface $noteFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(EmailMessageInterface $message, GuardSettings $settings): ?DeliveryNoteInterface
    {
        foreach ($settings->getRejectedRedirectTo() as $rejected) {
            $this->logger->warning(sprintf(
                'The email guard skipped the redirect address "%s": it is not a valid email address.',
                $rejected
            ));
        }

        $redirectTo = $settings->getRedirectTo();
        if ($redirectTo === []) {
            return $this->noteFactory->held(
                (string) __('The email guard has no valid address to redirect email to, so it was not sent.')
            );
        }

        $original = [];
        foreach (RecipientHeader::cases() as $header) {
            foreach ($this->mailboxes->mailboxes($message, $header) as ['spelling' => $spelling]) {
                $original[] = $spelling;
            }
            $this->mailboxes->replace($message, $header, []);
        }
        $recipients = $this->recipients($redirectTo);
        $this->mailboxes->replace($message, RecipientHeader::To, $recipients);
        $this->rewriter->replaceTextHeader(
            $message,
            self::ORIGINAL_TO,
            $original === [] ? null : implode(', ', $original)
        );
        $this->subjectPrefix->apply($message, $settings->getSubjectPrefix());

        return $this->noteFactory->redirected(
            array_map(static fn (MailAddressInterface $address): string => $address->getEmail(), $recipients),
            (string) __('The email guard sends all email to its redirect addresses.')
        );
    }

    /**
     * @inheritDoc
     */
    public function describe(GuardSettings $settings): string
    {
        if ($settings->getRedirectTo() === []) {
            return (string) __('it has no valid address to redirect email to, so no email is sent');
        }

        return (string) __('all email goes to %1', implode(', ', array_map(
            static fn (MailAddressInterface $address): string => $address->getEmail(),
            $this->recipients($settings->getRedirectTo())
        )));
    }

    /**
     * The mailboxes the redirect addresses name: each once, in the spelling it is compared by, in the order it first
     * appears
     *
     * @param list<string> $redirectTo
     * @return list<MailAddressInterface>
     */
    private function recipients(array $redirectTo): array
    {
        $recipients = [];
        foreach ($redirectTo as $email) {
            $address = $this->addressFactory->create(['email' => $email]);
            $recipients[$address->getEmail()] ??= $address;
        }

        return array_values($recipients);
    }
}

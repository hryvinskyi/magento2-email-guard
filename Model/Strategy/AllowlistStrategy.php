<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model\Strategy;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\Data\RecipientHeader;
use Hryvinskyi\EmailTransport\Api\DeliveryNoteFactoryInterface;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Hryvinskyi\EmailGuard\Model\MailboxHeaders;
use Hryvinskyi\EmailGuard\Model\RecipientFilter;
use Hryvinskyi\EmailGuard\Model\SubjectPrefix;
use Magento\Framework\Mail\EmailMessageInterface;
use Psr\Log\LoggerInterface;

/**
 * Lets only the allowed recipients receive a mail
 *
 * The recipients that are not allowed are taken off every recipient header, and a header left naming nobody is taken
 * off the mail. A mail with no allowed recipient is held and left as it was; a mail whose recipients are all allowed
 * goes out without a note. A configured entry that is neither a domain nor an address allows no one; it is logged
 * with every mail, and what the admin is told counts such entries without repeating them. The note names the
 * recipients that were kept as the mail spelled them.
 */
class AllowlistStrategy implements GuardStrategyInterface
{
    /**
     * @param MailboxHeaders $mailboxes
     * @param SubjectPrefix $subjectPrefix
     * @param RecipientFilter $filter
     * @param DeliveryNoteFactoryInterface $noteFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly MailboxHeaders $mailboxes,
        private readonly SubjectPrefix $subjectPrefix,
        private readonly RecipientFilter $filter,
        private readonly DeliveryNoteFactoryInterface $noteFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(EmailMessageInterface $message, GuardSettings $settings): ?DeliveryNoteInterface
    {
        foreach ($settings->getRejectedAllowed() as $rejected) {
            $this->logger->warning(sprintf(
                'The email guard ignored the allowed entry "%s": it is neither a domain nor an email address.',
                $rejected
            ));
        }

        $narrowed = [];
        $kept = [];
        foreach (RecipientHeader::cases() as $header) {
            $mailboxes = $this->mailboxes->mailboxes($message, $header);
            $allowed = [];
            foreach ($mailboxes as ['address' => $address, 'spelling' => $spelling]) {
                if ($this->filter->allowed($address->getEmail(), $settings)) {
                    $allowed[] = $address;
                    $kept[] = $spelling;
                }
            }
            if (count($allowed) !== count($mailboxes)) {
                $narrowed[] = [$header, $allowed];
            }
        }

        if ($kept === []) {
            return $this->noteFactory->held((string) __(
                'None of the recipients of this email is allowed by the email guard, so it was not sent.'
            ));
        }

        foreach ($narrowed as [$header, $allowed]) {
            $this->mailboxes->replace($message, $header, $allowed);
        }
        $this->subjectPrefix->apply($message, $settings->getSubjectPrefix());

        if ($narrowed === []) {
            return null;
        }

        return $this->noteFactory->redirected(
            array_values(array_unique($kept)),
            (string) __('The email guard removed the recipients it does not allow.')
        );
    }

    /**
     * @inheritDoc
     */
    public function describe(GuardSettings $settings): string
    {
        $where = $settings->getAllowed() === []
            ? __('it allows no recipient, so no email is sent')
            : __('email goes only to %1', implode(', ', $settings->getAllowed()));
        if ($settings->getRejectedAllowed() === []) {
            return (string) $where;
        }

        return (string) __(
            '%1. Lines of the list that are neither a domain nor an address are ignored: %2',
            $where,
            count($settings->getRejectedAllowed())
        );
    }
}

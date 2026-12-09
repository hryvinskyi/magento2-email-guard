<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model\Strategy;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\DeliveryNoteFactoryInterface;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Hryvinskyi\EmailGuard\Model\MailboxHeaders;
use Hryvinskyi\EmailGuard\Model\SubjectPrefix;
use Magento\Framework\Mail\EmailMessage;
use Psr\Log\LoggerInterface;

/**
 * Sends every mail to the configured addresses instead of its recipients
 *
 * The redirect addresses become the only To recipients; Cc and Bcc are taken off, and the original recipients of all
 * three are kept in the X-Original-To header for whoever reads the redirected mail. A configured entry that is not a
 * valid address is skipped and logged; with no valid address left the mail is held.
 */
class RedirectStrategy implements GuardStrategyInterface
{
    private const RECIPIENT_HEADERS = ['To', 'Cc', 'Bcc'];
    private const ORIGINAL_TO = 'X-Original-To';

    /**
     * @param MailboxHeaders $mailboxes
     * @param SubjectPrefix $subjectPrefix
     * @param DeliveryNoteFactoryInterface $noteFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly MailboxHeaders $mailboxes,
        private readonly SubjectPrefix $subjectPrefix,
        private readonly DeliveryNoteFactoryInterface $noteFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(EmailMessage $message, GuardSettings $settings): ?DeliveryNoteInterface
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

        $headers = $message->getSymfonyMessage()->getHeaders();
        $original = [];
        foreach (self::RECIPIENT_HEADERS as $name) {
            foreach ($this->mailboxes->addresses($headers, $name) as $address) {
                $original[] = $address->getAddress();
            }
            $this->mailboxes->replace($headers, $name, []);
        }
        $this->mailboxes->replace($headers, 'To', $redirectTo);
        $headers->remove(self::ORIGINAL_TO);
        if ($original !== []) {
            $headers->addTextHeader(self::ORIGINAL_TO, implode(', ', $original));
        }
        $this->subjectPrefix->apply($headers, $settings->getSubjectPrefix());

        return $this->noteFactory->redirected(
            $redirectTo,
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

        return (string) __('all email goes to %1', implode(', ', $settings->getRedirectTo()));
    }
}

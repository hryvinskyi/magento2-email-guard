<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model;

use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterfaceFactory;
use Hryvinskyi\EmailTransport\Api\Data\RecipientHeader;
use Hryvinskyi\EmailTransport\Api\MessageRewriterInterface;
use Hryvinskyi\EmailTransport\Exception\UnsupportedMessageException;
use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * Reads the recipients a mail names under one header, and rewrites that header on the mail in place
 *
 * The mail transport reads the recipients from the To, Cc and Bcc headers when it sends, so rewriting them on the
 * mail it was handed is what changes who receives it. A header entry that is not an address, or whose address is
 * empty once trimmed, names nobody and is left out.
 */
class MailboxHeaders
{
    /**
     * @param MailAddressInterfaceFactory $addressFactory
     * @param MessageRewriterInterface $rewriter
     */
    public function __construct(
        private readonly MailAddressInterfaceFactory $addressFactory,
        private readonly MessageRewriterInterface $rewriter
    ) {
    }

    /**
     * The mailboxes the header names, in order; none when the mail has no such header
     *
     * Each mailbox pairs the address in the spelling it is compared by with the email trimmed and spelled as the mail
     * spells it, both taken from the same header entry.
     *
     * @param EmailMessageInterface $message
     * @param RecipientHeader $header
     * @return list<array{address: MailAddressInterface, spelling: string}>
     */
    public function mailboxes(EmailMessageInterface $message, RecipientHeader $header): array
    {
        $mailboxes = [];
        foreach ($this->read($message, $header) ?? [] as $entry) {
            if (!$entry instanceof Address) {
                continue;
            }
            $spelling = trim((string) $entry->getEmail());
            if ($spelling === '') {
                continue;
            }
            $mailboxes[] = [
                'address' => $this->addressFactory->create(['email' => $spelling, 'name' => $entry->getName()]),
                'spelling' => $spelling,
            ];
        }

        return $mailboxes;
    }

    /**
     * Put the given addresses in the header in place of the ones it named; no address takes the header off the mail
     *
     * @param EmailMessageInterface $message
     * @param RecipientHeader $header
     * @param list<MailAddressInterface> $addresses
     * @return void
     * @throws UnsupportedMessageException When the mail cannot be rewritten
     */
    public function replace(EmailMessageInterface $message, RecipientHeader $header, array $addresses): void
    {
        $this->rewriter->replaceRecipients($message, $header, $addresses);
    }

    /**
     * The entries of one recipient header, as the mail's getter of that header returns them
     *
     * @param EmailMessageInterface $message
     * @param RecipientHeader $header
     * @return array<mixed>|null
     */
    private function read(EmailMessageInterface $message, RecipientHeader $header): ?array
    {
        return match ($header) {
            RecipientHeader::To => $message->getTo(),
            RecipientHeader::Cc => $message->getCc(),
            RecipientHeader::Bcc => $message->getBcc(),
        };
    }
}

<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Fixture;

use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailBodyInterface;
use Hryvinskyi\EmailTransport\Api\Data\RecipientHeader;
use Hryvinskyi\EmailTransport\Api\MessageRewriterInterface;
use Hryvinskyi\EmailTransport\Exception\UnsupportedMessageException;
use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * Rewrites a mail held in memory, as the email transport's rewriter rewrites a mail it knows how to
 *
 * A rewriter built not to rewrite answers that it cannot, and refuses every write, as the transport's rewriter does
 * for a mail no adapter of it knows. A body write changes nothing: the guard never writes a body.
 */
class InMemoryRewriter implements MessageRewriterInterface
{
    /**
     * @param bool $rewrites Whether it can rewrite a mail held in memory
     */
    public function __construct(private readonly bool $rewrites = true)
    {
    }

    /**
     * @inheritDoc
     */
    public function canRewrite(EmailMessageInterface $message): bool
    {
        return $this->rewrites && $message instanceof InMemoryMail;
    }

    /**
     * @inheritDoc
     */
    public function replaceRecipients(EmailMessageInterface $message, RecipientHeader $header, array $addresses): void
    {
        $this->mailOf($message)->writeRecipients(
            $header->value,
            array_map(
                static fn (MailAddressInterface $address): Address => new Address(
                    $address->getEmail(),
                    $address->getName()
                ),
                $addresses
            )
        );
    }

    /**
     * @inheritDoc
     */
    public function replaceTextHeader(EmailMessageInterface $message, string $name, ?string $value): void
    {
        $this->mailOf($message)->writeTextHeader($name, $value);
    }

    /**
     * @inheritDoc
     */
    public function replaceSubject(EmailMessageInterface $message, string $subject): void
    {
        $this->mailOf($message)->writeSubject($subject);
    }

    /**
     * @inheritDoc
     */
    public function replaceBody(EmailMessageInterface $message, MailBodyInterface $body, array $files): void
    {
        $this->mailOf($message);
    }

    /**
     * @param EmailMessageInterface $message
     * @return InMemoryMail
     * @throws UnsupportedMessageException When this rewriter cannot rewrite the mail
     */
    private function mailOf(EmailMessageInterface $message): InMemoryMail
    {
        if (!$this->rewrites || !$message instanceof InMemoryMail) {
            throw new UnsupportedMessageException(__('This email cannot be rewritten.'));
        }

        return $message;
    }
}

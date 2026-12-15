<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model;

use Hryvinskyi\EmailTransport\Api\MessageRewriterInterface;
use Hryvinskyi\EmailTransport\Exception\UnsupportedMessageException;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * Marks a mail's subject with the guard's prefix, once
 *
 * A subject that already starts with the prefix is left alone, so a mail guarded twice is not marked twice. A mail
 * without a subject gets the prefix as its subject: a sender that gives no subject adds no Subject header.
 */
class SubjectPrefix
{
    /**
     * @param MessageRewriterInterface $rewriter
     */
    public function __construct(private readonly MessageRewriterInterface $rewriter)
    {
    }

    /**
     * Put the prefix before the mail's subject
     *
     * @param EmailMessageInterface $message
     * @param string $prefix Empty for none
     * @return void
     * @throws UnsupportedMessageException When the mail cannot be rewritten
     */
    public function apply(EmailMessageInterface $message, string $prefix): void
    {
        if ($prefix === '') {
            return;
        }

        $subject = $message->getSubject();
        $subject = is_string($subject) ? $subject : '';
        if (str_starts_with($subject, $prefix)) {
            return;
        }

        $this->rewriter->replaceSubject($message, trim($prefix . ' ' . $subject));
    }
}

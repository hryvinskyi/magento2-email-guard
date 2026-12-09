<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Fixture;

use Magento\Framework\Mail\MimeMessageInterface;
use Symfony\Component\Mime\Message;

/**
 * A mail body that is the given Symfony message, as Magento's own mail body hands it to the mail
 */
class MessageBody implements MimeMessageInterface
{
    /**
     * @param Message $message
     */
    public function __construct(private readonly Message $message)
    {
    }

    /**
     * @return Message
     */
    public function getMimeMessage(): Message
    {
        return $this->message;
    }

    /**
     * @return array<int, mixed>
     */
    public function getParts(): array
    {
        return [];
    }

    /**
     * @return bool
     */
    public function isMultiPart(): bool
    {
        return false;
    }

    /**
     * @param string $endOfLine
     * @return string
     */
    public function getMessage(string $endOfLine = "\n"): string
    {
        return '';
    }

    /**
     * @param int $partNum
     * @return array<int|string, mixed>
     */
    public function getPartHeadersAsArray(int $partNum): array
    {
        return [];
    }

    /**
     * @param int $partNum
     * @param string $endOfLine
     * @return string
     */
    public function getPartHeaders(int $partNum, string $endOfLine = "\n"): string
    {
        return '';
    }

    /**
     * @param int $partNum
     * @param string $endOfLine
     * @return string
     */
    public function getPartContent(int $partNum, string $endOfLine = "\n"): string
    {
        return '';
    }
}

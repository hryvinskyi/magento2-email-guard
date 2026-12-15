<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Fixture;

use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\MimeMessageInterface;

/**
 * A mail held in memory: its recipients by header, its subject and its text headers, read back as they are now
 *
 * A recipient header that names nobody is not on the mail: its getter reads null, and To reads an empty list. The
 * mail is written only through the methods its rewriter calls; the setters of the older mail contract refuse, so a
 * write that goes around the rewriter fails the test.
 */
class InMemoryMail implements EmailMessageInterface
{
    /**
     * @var array<string, list<Address>>
     */
    private array $recipients = [];

    /**
     * @var array<string, string>
     */
    private array $textHeaders = [];

    /**
     * @param array<string, list<Address>> $recipients By header name: To, Cc or Bcc
     * @param string|null $subject Null for a mail without a subject
     */
    public function __construct(array $recipients, private ?string $subject)
    {
        foreach ($recipients as $header => $addresses) {
            $this->writeRecipients($header, $addresses);
        }
    }

    /**
     * Make the addresses the only recipients of the header; none takes the header off
     *
     * @param string $header
     * @param list<Address> $addresses
     * @return void
     */
    public function writeRecipients(string $header, array $addresses): void
    {
        unset($this->recipients[$header]);
        if ($addresses !== []) {
            $this->recipients[$header] = $addresses;
        }
    }

    /**
     * Leave one text header of the name holding the value; null takes it off
     *
     * @param string $name
     * @param string|null $value
     * @return void
     */
    public function writeTextHeader(string $name, ?string $value): void
    {
        unset($this->textHeaders[$name]);
        if ($value !== null) {
            $this->textHeaders[$name] = $value;
        }
    }

    /**
     * @param string $subject
     * @return void
     */
    public function writeSubject(string $subject): void
    {
        $this->subject = $subject;
    }

    /**
     * The emails the header names, in order; null when the mail has no such header
     *
     * @param string $header
     * @return list<string>|null
     */
    public function recipients(string $header): ?array
    {
        if (!isset($this->recipients[$header])) {
            return null;
        }

        return array_map(
            static fn (Address $address): string => (string) $address->getEmail(),
            $this->recipients[$header]
        );
    }

    /**
     * The value of the text header, or null when the mail has none
     *
     * @param string $name
     * @return string|null
     */
    public function textHeader(string $name): ?string
    {
        return $this->textHeaders[$name] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function getEncoding(): string
    {
        return 'utf-8';
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        $headers = [];
        foreach ($this->recipients as $header => $addresses) {
            $headers[$header] = implode(', ', $this->recipients($header) ?? []);
        }
        if ($this->subject !== null) {
            $headers['Subject'] = $this->subject;
        }

        return $headers + $this->textHeaders;
    }

    /**
     * @return list<Address>|null
     */
    public function getFrom(): ?array
    {
        return null;
    }

    /**
     * @return list<Address>
     */
    public function getTo(): array
    {
        return $this->recipients['To'] ?? [];
    }

    /**
     * @return list<Address>|null
     */
    public function getCc(): ?array
    {
        return $this->recipients['Cc'] ?? null;
    }

    /**
     * @return list<Address>|null
     */
    public function getBcc(): ?array
    {
        return $this->recipients['Bcc'] ?? null;
    }

    /**
     * @return list<Address>|null
     */
    public function getReplyTo(): ?array
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function getSender(): ?Address
    {
        return null;
    }

    /**
     * @return string|null
     */
    public function getSubject()
    {
        return $this->subject;
    }

    /**
     * @inheritDoc
     */
    public function getMessageBody(): MimeMessageInterface
    {
        throw new \LogicException('A mail held in memory has no body.');
    }

    /**
     * @inheritDoc
     */
    public function getBodyText(): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    public function toString(): string
    {
        $lines = [];
        foreach ($this->getHeaders() as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }

        return implode("\r\n", $lines) . "\r\n\r\n";
    }

    /**
     * @param mixed $subject
     * @return never
     */
    public function setSubject($subject)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @param mixed $body
     * @return never
     */
    public function setBody($body)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @param mixed $fromAddress
     * @return never
     */
    public function setFrom($fromAddress)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @param mixed $toAddress
     * @return never
     */
    public function addTo($toAddress)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @param mixed $ccAddress
     * @return never
     */
    public function addCc($ccAddress)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @param mixed $bccAddress
     * @return never
     */
    public function addBcc($bccAddress)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @param mixed $replyToAddress
     * @return never
     */
    public function setReplyTo($replyToAddress)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @param mixed $type
     * @return never
     */
    public function setMessageType($type)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @param mixed $html
     * @return never
     */
    public function setBodyHtml($html)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @param mixed $text
     * @return never
     */
    public function setBodyText($text)
    {
        throw new \LogicException('A mail held in memory is written only through its rewriter.');
    }

    /**
     * @return string
     */
    public function getBody()
    {
        return '';
    }

    /**
     * @return string
     */
    public function getRawMessage()
    {
        return $this->toString();
    }
}

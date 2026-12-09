<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model;

use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Header\Headers;
use Symfony\Component\Mime\Header\MailboxListHeader;

/**
 * Reads and rewrites the address lists of a mail's headers in place
 *
 * The mail transport reads the recipients from the To, Cc and Bcc headers when it sends, so rewriting them on the
 * mail it was handed is what changes who receives it.
 */
class MailboxHeaders
{
    /**
     * The addresses the header names; none when the mail has no such header
     *
     * @param Headers $headers
     * @param string $name
     * @return list<Address>
     */
    public function addresses(Headers $headers, string $name): array
    {
        $header = $headers->get($name);

        return $header instanceof MailboxListHeader ? array_values($header->getAddresses()) : [];
    }

    /**
     * Put the given addresses in the header in place of the ones it named; no address takes the header off the mail
     *
     * @param Headers $headers
     * @param string $name
     * @param list<Address|string> $addresses
     * @return void
     */
    public function replace(Headers $headers, string $name, array $addresses): void
    {
        $headers->remove($name);
        if ($addresses !== []) {
            $headers->addMailboxListHeader($name, $addresses);
        }
    }
}

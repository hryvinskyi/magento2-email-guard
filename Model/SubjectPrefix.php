<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model;

use Symfony\Component\Mime\Header\Headers;

/**
 * Marks a mail's subject with the guard's prefix, once
 *
 * A subject that already starts with the prefix is left alone, so a mail guarded twice is not marked twice. A mail
 * without a subject gets the prefix as its subject: a sender that gives no subject adds no Subject header.
 */
class SubjectPrefix
{
    /**
     * Put the prefix before the mail's subject
     *
     * @param Headers $headers
     * @param string $prefix Empty for none
     * @return void
     */
    public function apply(Headers $headers, string $prefix): void
    {
        if ($prefix === '') {
            return;
        }

        $subject = $headers->getHeaderBody('Subject');
        $subject = is_string($subject) ? $subject : '';
        if (str_starts_with($subject, $prefix)) {
            return;
        }

        $headers->setHeaderBody('Text', 'Subject', trim($prefix . ' ' . $subject));
    }
}

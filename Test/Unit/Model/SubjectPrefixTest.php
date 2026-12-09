<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Model;

use Hryvinskyi\EmailGuard\Model\SubjectPrefix;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mime\Header\Headers;

/**
 * A subject gets the prefix once: a subject that already starts with it is left alone, a mail without a subject gets
 * the prefix as its subject, and no prefix changes nothing
 */
class SubjectPrefixTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string, string|null}>
     */
    public static function subjects(): array
    {
        return [
            'a subject without the prefix' => ['Your order', '[STAGING]', '[STAGING] Your order'],
            'a subject that already starts with the prefix' => [
                '[STAGING] Your order',
                '[STAGING]',
                '[STAGING] Your order',
            ],
            'a mail without a subject' => [null, '[STAGING]', '[STAGING]'],
            'no prefix' => [null, '', null],
        ];
    }

    #[DataProvider('subjects')]
    public function testTheSubjectStartsWithThePrefixOnce(?string $subject, string $prefix, ?string $expected): void
    {
        $headers = new Headers();
        if ($subject !== null) {
            $headers->addTextHeader('Subject', $subject);
        }

        (new SubjectPrefix())->apply($headers, $prefix);

        self::assertSame($expected, $headers->getHeaderBody('Subject'));
    }
}

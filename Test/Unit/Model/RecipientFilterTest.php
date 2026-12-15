<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Model;

use Hryvinskyi\EmailGuard\Model\GuardMode;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Hryvinskyi\EmailGuard\Model\RecipientFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A recipient is allowed when its address is listed, or the domain after its last "@" is listed, whatever its case;
 * a listed domain allows that exact domain and none below it
 */
class RecipientFilterTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function recipients(): array
    {
        return [
            'an address that is listed' => ['jane@other.test', true],
            'an address on a listed domain' => ['anyone@example.com', true],
            'an address on a domain that is not listed' => ['john@other.test', false],
            'an address on a subdomain of a listed domain' => ['anyone@mail.example.com', false],
            'an address written in upper case' => ['ANYONE@EXAMPLE.COM', true],
        ];
    }

    /**
     * @dataProvider recipients
     */
    #[DataProvider('recipients')]
    public function testARecipientIsAllowedOnlyByItsListedAddressOrItsExactListedDomain(
        string $email,
        bool $allowed
    ): void {
        $settings = new GuardSettings(GuardMode::Allowlist, allowed: ['example.com', 'jane@other.test']);

        self::assertSame($allowed, (new RecipientFilter())->allowed($email, $settings));
    }
}

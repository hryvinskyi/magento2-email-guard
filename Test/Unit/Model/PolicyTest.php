<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Model;

use Hryvinskyi\EmailGuard\Model\GuardMode;
use Hryvinskyi\EmailGuard\Model\Policy;
use Hryvinskyi\EmailGuard\Test\Unit\BuildsMail;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Validator\EmailAddress;
use PHPUnit\Framework\TestCase;

/**
 * The guard's settings are read from the default scope only: the redirect addresses one by one, an invalid one set
 * apart, the allowed domains and addresses one per line in lower case, a line that is neither set apart, blanks
 * dropped, and the prefix without surrounding spaces
 */
class PolicyTest extends TestCase
{
    use BuildsMail;

    public function testTheSettingsAreReadFromTheDefaultScopeAndNormalised(): void
    {
        $stored = [
            'email_guard/general/redirect_to' => ' qa@example.com, not-an-address ,, second@example.com',
            'email_guard/general/allowed' => "Example.com\r\n\n  Jane@Other.test  \n<img src=x onerror=alert(1)>\n",
            'email_guard/general/subject_prefix' => ' [STAGING] ',
        ];
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(
            static fn (string $path, string $scope = ScopeConfigInterface::SCOPE_TYPE_DEFAULT): ?string =>
                $scope === ScopeConfigInterface::SCOPE_TYPE_DEFAULT ? ($stored[$path] ?? null) : null
        );

        $settings = (new Policy($config, new EmailAddress(), $this->settingsFactory()))
            ->settings(GuardMode::Redirect);

        self::assertSame(
            [
                GuardMode::Redirect,
                ['qa@example.com', 'second@example.com'],
                ['not-an-address'],
                ['example.com', 'jane@other.test'],
                ['<img src=x onerror=alert(1)>'],
                '[STAGING]',
            ],
            [
                $settings->getMode(),
                $settings->getRedirectTo(),
                $settings->getRejectedRedirectTo(),
                $settings->getAllowed(),
                $settings->getRejectedAllowed(),
                $settings->getSubjectPrefix(),
            ]
        );
    }
}

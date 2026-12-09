<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Model\System\Message;

use Hryvinskyi\EmailGuard\Model\MailboxHeaders;
use Hryvinskyi\EmailGuard\Model\Policy;
use Hryvinskyi\EmailGuard\Model\RecipientFilter;
use Hryvinskyi\EmailGuard\Model\Strategy\AllowlistStrategy;
use Hryvinskyi\EmailGuard\Model\Strategy\RedirectStrategy;
use Hryvinskyi\EmailGuard\Model\Strategy\StrategyPool;
use Hryvinskyi\EmailGuard\Model\SubjectPrefix;
use Hryvinskyi\EmailGuard\Model\System\Message\GuardIsOn;
use Hryvinskyi\EmailGuard\Test\Unit\BuildsMail;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Escaper;
use Magento\Framework\Validator\EmailAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * While the guard holds every mail — a mode it does not know, a redirect with no valid address — the admin is told
 * that no email is sent, not where it goes; the message is printed as HTML, so what the settings hold reaches it
 * escaped
 */
class GuardIsOnTest extends TestCase
{
    use BuildsMail;

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function settingsThatHoldEveryMail(): array
    {
        return [
            'a mode the guard does not know' => [
                ['email_guard/general/mode' => 'redriect'],
                'Email guard is on: it cannot apply its settings, so no email is sent.',
            ],
            'a redirect with no valid address' => [
                ['email_guard/general/mode' => 'redirect', 'email_guard/general/redirect_to' => 'not-an-address'],
                'Email guard is on: it has no valid address to redirect email to, so no email is sent.',
            ],
        ];
    }

    /**
     * @param array<string, string> $stored
     * @param string $text
     */
    #[DataProvider('settingsThatHoldEveryMail')]
    public function testTheMessageSaysNoEmailIsSentWhileTheGuardHoldsEveryMail(array $stored, string $text): void
    {
        $message = $this->message($stored);

        self::assertSame([true, $text], [$message->isDisplayed(), (string) $message->getText()]);
    }

    public function testAnAllowedAddressThatHoldsMarkupReachesTheMessageEscaped(): void
    {
        $message = $this->message([
            'email_guard/general/mode' => 'allowlist',
            'email_guard/general/allowed' => '"<b>qa</b>"@example.com',
        ]);

        self::assertSame(
            'Email guard is on: email goes only to &quot;&lt;b&gt;qa&lt;/b&gt;&quot;@example.com.',
            (string) $message->getText()
        );
    }

    /**
     * @param array<string, string> $stored
     * @return GuardIsOn
     */
    private function message(array $stored): GuardIsOn
    {
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(
            static fn (string $path): ?string => $stored[$path] ?? null
        );

        return new GuardIsOn(
            new Policy($config, new EmailAddress(), $this->settingsFactory()),
            new StrategyPool([
                'redirect' => new RedirectStrategy(
                    new MailboxHeaders(),
                    new SubjectPrefix(),
                    $this->noteFactory(),
                    new NullLogger()
                ),
                'allowlist' => new AllowlistStrategy(
                    new MailboxHeaders(),
                    new SubjectPrefix(),
                    new RecipientFilter(),
                    $this->noteFactory(),
                    new NullLogger()
                ),
            ]),
            new Escaper()
        );
    }
}

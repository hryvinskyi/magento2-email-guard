<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Model\Strategy;

use Hryvinskyi\EmailGuard\Model\GuardMode;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Hryvinskyi\EmailGuard\Test\Unit\BuildsMail;
use Hryvinskyi\EmailGuard\Test\Unit\Fixture\InMemoryRewriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * The original recipients of a redirected mail are kept in its X-Original-To header as the mail spelled them, and the
 * note names the addresses the mail is sent to as its To header holds them
 */
class RedirectStrategyTest extends TestCase
{
    use BuildsMail;

    public function testXOriginalToNamesTheOriginalRecipientsAsTheMailSpelledThem(): void
    {
        $mail = $this->mail(['Jane@Example.com'], ['copy@example.com'], ['hidden@example.com']);

        $this->redirectStrategy(new InMemoryRewriter(), new NullLogger())->apply(
            $mail,
            new GuardSettings(GuardMode::Redirect, redirectTo: ['qa@example.com'])
        );

        self::assertSame(
            'Jane@Example.com, copy@example.com, hidden@example.com',
            $mail->textHeader('X-Original-To')
        );
    }

    /**
     * @dataProvider redirectSettings
     * @param list<string> $redirectTo
     * @param list<string> $held
     */
    #[DataProvider('redirectSettings')]
    public function testTheToHeaderTheNoteAndTheAdminNameEachRedirectMailboxAlike(array $redirectTo, array $held): void
    {
        $mail = $this->mail(['jane@example.com']);

        $note = $this->redirectStrategy(new InMemoryRewriter(), new NullLogger())->apply(
            $mail,
            new GuardSettings(GuardMode::Redirect, redirectTo: $redirectTo)
        );

        self::assertSame($held, $mail->recipients('To'));
        self::assertNotNull($note);
        self::assertSame($held, $note->getDeliveredTo());
        self::assertSame(
            'all email goes to ' . implode(', ', $held),
            $this->redirectStrategy(new InMemoryRewriter(), new NullLogger())->describe(
                new GuardSettings(GuardMode::Redirect, redirectTo: $redirectTo)
            ),
            'The admin is told the same mailboxes the mail is sent to.'
        );
    }

    /**
     * @return array<string, array{list<string>, list<string>}>
     */
    public static function redirectSettings(): array
    {
        return [
            'one address is held in the spelling it is compared by' => [
                ['QA.Team@Example.com'],
                ['qa.team@example.com'],
            ],
            'a mailbox named twice in two spellings is held once, in the order it first appears' => [
                ['qa@example.com', 'ops@example.com', 'QA@Example.com'],
                ['qa@example.com', 'ops@example.com'],
            ],
        ];
    }
}

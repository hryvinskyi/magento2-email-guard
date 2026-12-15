<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Model\Strategy;

use Hryvinskyi\EmailGuard\Test\Unit\Fixture\RecordingLogger;
use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailGuard\Model\GuardMode;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Hryvinskyi\EmailGuard\Model\Strategy\AllowlistStrategy;
use Hryvinskyi\EmailGuard\Test\Unit\BuildsMail;
use Hryvinskyi\EmailGuard\Test\Unit\Fixture\InMemoryRewriter;
use PHPUnit\Framework\TestCase;

/**
 * Recipients outside the allowed list are taken off every recipient header, and a header left naming nobody is taken
 * off the mail; a mail whose recipients are all allowed goes out without a note. A line of the list that is neither a
 * domain nor an address is logged with every mail and counted, never printed, in what the admin is told. The note
 * names the recipients that were kept as the mail spelled them.
 */
class AllowlistStrategyTest extends TestCase
{
    use BuildsMail;

    /**
     * @var RecordingLogger
     */
    private RecordingLogger $logger;

    protected function setUp(): void
    {
        $this->logger = $this->recordingLogger();
    }

    public function testARecipientHeaderLeftWithNoAllowedAddressIsRemoved(): void
    {
        $mail = $this->mail(['a@example.com', 'b@other.test'], ['c@other.test'], ['d@example.com']);

        $note = $this->strategy()->apply($mail, $this->settings());

        self::assertSame(
            [['a@example.com'], null, ['d@example.com']],
            [$mail->recipients('To'), $mail->recipients('Cc'), $mail->recipients('Bcc')]
        );
        self::assertNotNull($note);
        self::assertSame(
            [DeliveryOutcome::Redirected, ['a@example.com', 'd@example.com']],
            [$note->getOutcome(), $note->getDeliveredTo()]
        );
    }

    public function testTheNoteNamesTheKeptRecipientAsTheMailSpelledIt(): void
    {
        $note = $this->strategy()->apply($this->mail(['Jane@Example.com', 'b@other.test']), $this->settings());

        self::assertNotNull($note);
        self::assertSame(['Jane@Example.com'], $note->getDeliveredTo());
    }

    public function testAMailWhoseRecipientsAreAllAllowedIsLeftWithoutANote(): void
    {
        $mail = $this->mail(['a@example.com'], ['c@example.com']);

        $note = $this->strategy()->apply($mail, $this->settings());

        self::assertNull($note);
        self::assertSame(
            [['a@example.com'], ['c@example.com']],
            [$mail->recipients('To'), $mail->recipients('Cc')]
        );
    }

    public function testItSaysWhichDomainsAndAddressesMailGoesTo(): void
    {
        self::assertStringContainsString(
            'example.com, jane@other.test',
            $this->strategy()->describe(
                new GuardSettings(GuardMode::Allowlist, allowed: ['example.com', 'jane@other.test'])
            )
        );
    }

    public function testALineThatIsNeitherADomainNorAnAddressIsCountedWithoutBeingPrinted(): void
    {
        self::assertSame(
            'email goes only to example.com. '
            . 'Lines of the list that are neither a domain nor an address are ignored: 1',
            $this->strategy()->describe(new GuardSettings(
                GuardMode::Allowlist,
                allowed: ['example.com'],
                rejectedAllowed: ['<img src=x onerror=alert(1)>']
            ))
        );
    }

    public function testALineThatIsNeitherADomainNorAnAddressIsLoggedWhenAMailIsSent(): void
    {
        $this->strategy()->apply(
            $this->mail(['a@example.com']),
            new GuardSettings(GuardMode::Allowlist, allowed: ['example.com'], rejectedAllowed: ['not a domain'])
        );

        self::assertSame(
            [[
                'warning',
                'The email guard ignored the allowed entry "not a domain": '
                . 'it is neither a domain nor an email address.',
            ]],
            $this->logger->records
        );
    }

    /**
     * @return GuardSettings
     */
    private function settings(): GuardSettings
    {
        return new GuardSettings(GuardMode::Allowlist, allowed: ['example.com']);
    }

    /**
     * @return AllowlistStrategy
     */
    private function strategy(): AllowlistStrategy
    {
        return $this->allowlistStrategy(new InMemoryRewriter(), $this->logger);
    }
}

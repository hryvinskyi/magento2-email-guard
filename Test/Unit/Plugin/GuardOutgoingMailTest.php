<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Plugin;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailTransport\Model\DeliveryNotes;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Hryvinskyi\EmailGuard\Model\MailboxHeaders;
use Hryvinskyi\EmailGuard\Model\Policy;
use Hryvinskyi\EmailGuard\Model\RecipientFilter;
use Hryvinskyi\EmailGuard\Model\Strategy\AllowlistStrategy;
use Hryvinskyi\EmailGuard\Model\Strategy\GuardStrategyInterface;
use Hryvinskyi\EmailGuard\Model\Strategy\RedirectStrategy;
use Hryvinskyi\EmailGuard\Model\Strategy\StrategyPool;
use Hryvinskyi\EmailGuard\Model\SubjectPrefix;
use Hryvinskyi\EmailGuard\Plugin\GuardOutgoingMail;
use Hryvinskyi\EmailGuard\Test\Unit\BuildsMail;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\EmailMessage;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\TransportInterface;
use Magento\Framework\Validator\EmailAddress;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

/**
 * The guard fails closed: only the stored mode "off" lets a mail through untouched. Whatever keeps the guard from
 * applying its rules holds the mail with a note saying why, logs what went wrong, and throws nothing to the sender.
 */
class GuardOutgoingMailTest extends TestCase
{
    use BuildsMail;

    private const COULD_NOT_APPLY = 'The email guard could not apply its rules to this email, so it was not sent.';
    private const COULD_NOT_READ = 'The email guard could not read this email, so it was not sent.';
    private const NO_REDIRECT_ADDRESS
        = 'The email guard has no valid address to redirect email to, so it was not sent.';

    /**
     * @var DeliveryNotes
     */
    private DeliveryNotes $notes;

    /**
     * @var AbstractLogger&object{records: list<array{string, string}>}
     */
    private AbstractLogger $logger;

    /**
     * Whether the transport was asked to send the mail
     *
     * @var bool
     */
    private bool $proceeded = false;

    protected function setUp(): void
    {
        $this->notes = $this->deliveryNotes();
        $this->logger = $this->recordingLogger();
    }

    public function testTheModeOffSendsTheMailUntouchedAndLeavesNoNote(): void
    {
        $mail = $this->mail(['jane@example.com']);

        $this->send($this->guard(['email_guard/general/mode' => 'off']), $mail);

        self::assertTrue($this->proceeded, 'The mail is sent.');
        self::assertSame(['jane@example.com'], $this->header($mail, 'To'));
        self::assertSame([], $this->notes->of($mail));
    }

    public function testAMailIsHeldWhenTheSettingsCannotBeRead(): void
    {
        $mail = $this->mail(['jane@example.com']);
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('getValue')->willThrowException(new \RuntimeException('The configuration is unavailable.'));

        $this->send($this->guardReading($config, $this->strategies()), $mail);

        $this->assertHeld($mail, self::COULD_NOT_APPLY);
        $this->assertErrorLogged();
    }

    public function testAMailIsHeldWhenTheStoredModeIsNotOneTheGuardKnows(): void
    {
        $mail = $this->mail(['jane@example.com']);

        $this->send($this->guard(['email_guard/general/mode' => 'redriect']), $mail);

        $this->assertHeld($mail, self::COULD_NOT_APPLY);
        self::assertSame(['jane@example.com'], $this->header($mail, 'To'), 'The mail is left as it was.');
        $this->assertErrorLogged();
    }

    public function testAMailIsHeldWhenNoStrategyServesTheStoredMode(): void
    {
        $mail = $this->mail(['jane@example.com']);
        $strategies = new StrategyPool(['redirect' => $this->redirectStrategy()]);

        $this->send($this->guard(['email_guard/general/mode' => 'allowlist'], $strategies), $mail);

        $this->assertHeld($mail, self::COULD_NOT_APPLY);
        $this->assertErrorLogged();
    }

    public function testAMailIsHeldWhenItsRewritingFailsHalfway(): void
    {
        $mail = $this->mail(['jane@example.com']);
        $halfway = new class implements GuardStrategyInterface {
            public function apply(EmailMessage $message, GuardSettings $settings): ?DeliveryNoteInterface
            {
                $message->getSymfonyMessage()->getHeaders()->remove('To');
                throw new \RuntimeException('The header could not be written.');
            }

            public function describe(GuardSettings $settings): string
            {
                return '';
            }
        };

        $this->send(
            $this->guard(['email_guard/general/mode' => 'redirect'], new StrategyPool(['redirect' => $halfway])),
            $mail
        );

        $this->assertHeld($mail, self::COULD_NOT_APPLY);
        $this->assertErrorLogged();
    }

    public function testAMailIsHeldWhenNoRedirectAddressIsValid(): void
    {
        $mail = $this->mail(['jane@example.com']);

        $this->send($this->guard([
            'email_guard/general/mode' => 'redirect',
            'email_guard/general/redirect_to' => 'not-an-address, qa@',
        ]), $mail);

        $this->assertHeld($mail, self::NO_REDIRECT_ADDRESS);
        self::assertNotSame(
            [],
            array_filter($this->logger->records, static fn (array $record): bool => str_contains(
                $record[1],
                'not-an-address'
            )),
            'The address that was skipped is logged.'
        );
    }

    public function testAMailOfAnotherKindThanMagentosOwnIsHeldAsUnreadable(): void
    {
        $mail = $this->createMock(EmailMessageInterface::class);

        $this->send($this->guard([
            'email_guard/general/mode' => 'redirect',
            'email_guard/general/redirect_to' => 'qa@example.com',
        ]), $mail);

        $this->assertHeld($mail, self::COULD_NOT_READ);
        $this->assertErrorLogged();
    }

    /**
     * Send the mail through the guard; nothing the guard does reaches the sender
     *
     * @param GuardOutgoingMail $guard
     * @param EmailMessageInterface $mail
     * @return void
     */
    private function send(GuardOutgoingMail $guard, EmailMessageInterface $mail): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->method('getMessage')->willReturn($mail);

        $guard->aroundSendMessage($transport, function (): void {
            $this->proceeded = true;
        });
    }

    /**
     * @param EmailMessageInterface $mail
     * @param string $reason
     * @return void
     */
    private function assertHeld(EmailMessageInterface $mail, string $reason): void
    {
        self::assertFalse($this->proceeded, 'The mail is not sent.');
        self::assertSame(
            [[DeliveryOutcome::Held, $reason]],
            array_map(
                static fn (DeliveryNoteInterface $note): array => [$note->getOutcome(), $note->getReason()],
                $this->notes->of($mail)
            )
        );
    }

    /**
     * @return void
     */
    private function assertErrorLogged(): void
    {
        self::assertContains('error', array_column($this->logger->records, 0), 'What went wrong is logged.');
    }

    /**
     * The guard over the given stored settings
     *
     * @param array<string, string> $stored
     * @param StrategyPool|null $strategies
     * @return GuardOutgoingMail
     */
    private function guard(array $stored, ?StrategyPool $strategies = null): GuardOutgoingMail
    {
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(
            static fn (string $path): ?string => $stored[$path] ?? null
        );

        return $this->guardReading($config, $strategies ?? $this->strategies());
    }

    /**
     * @param ScopeConfigInterface $config
     * @param StrategyPool $strategies
     * @return GuardOutgoingMail
     */
    private function guardReading(ScopeConfigInterface $config, StrategyPool $strategies): GuardOutgoingMail
    {
        return new GuardOutgoingMail(
            $this->policy($config),
            $strategies,
            $this->notes,
            $this->noteFactory(),
            $this->logger
        );
    }

    /**
     * The guard's own strategies for its modes
     *
     * @return StrategyPool
     */
    private function strategies(): StrategyPool
    {
        return new StrategyPool([
            'redirect' => $this->redirectStrategy(),
            'allowlist' => new AllowlistStrategy(
                new MailboxHeaders(),
                new SubjectPrefix(),
                new RecipientFilter(),
                $this->noteFactory(),
                $this->logger
            ),
        ]);
    }

    /**
     * @return RedirectStrategy
     */
    private function redirectStrategy(): RedirectStrategy
    {
        return new RedirectStrategy(new MailboxHeaders(), new SubjectPrefix(), $this->noteFactory(), $this->logger);
    }

    /**
     * @param ScopeConfigInterface $config
     * @return Policy
     */
    private function policy(ScopeConfigInterface $config): Policy
    {
        return new Policy($config, new EmailAddress(), $this->settingsFactory());
    }
}

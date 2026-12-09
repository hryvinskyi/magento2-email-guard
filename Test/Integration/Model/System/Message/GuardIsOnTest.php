<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Integration\Model\System\Message;

use Magento\Framework\Notification\MessageInterface;
use Magento\Framework\Notification\MessageList;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The admin's system messages tell, on every page, that the guard is on and where mail goes; with the guard off the
 * guard's message is asked and not shown
 */
class GuardIsOnTest extends TestCase
{
    private const IDENTITY = 'hryvinskyi_email_guard_on';

    #[AppArea('adminhtml')]
    #[Config('email_guard/general/mode', 'redirect')]
    #[Config('email_guard/general/redirect_to', 'qa@example.com')]
    public function testTheAdminIsToldWhereMailGoesWhileTheGuardIsOn(): void
    {
        self::assertSame(
            [self::IDENTITY => 'Email guard is on: all email goes to qa@example.com.'],
            array_intersect_key($this->shown(), [self::IDENTITY => true])
        );
    }

    #[AppArea('adminhtml')]
    #[Config('email_guard/general/mode', 'off')]
    #[Config('email_guard/general/redirect_to', 'qa@example.com')]
    public function testTheAdminIsToldNothingWhileTheGuardIsOff(): void
    {
        $messages = $this->messages();

        self::assertArrayHasKey(self::IDENTITY, $messages, 'The message is one the admin pages ask.');
        self::assertFalse($messages[self::IDENTITY]->isDisplayed());
    }

    /**
     * The system messages an admin page shows, each as its text by identity
     *
     * @return array<string, string>
     */
    private function shown(): array
    {
        return array_map(
            static fn (MessageInterface $message): string => (string) $message->getText(),
            array_filter(
                $this->messages(),
                static fn (MessageInterface $message): bool => (bool) $message->isDisplayed()
            )
        );
    }

    /**
     * Every system message the admin pages ask whether to show, by identity
     *
     * @return array<string, MessageInterface>
     */
    private function messages(): array
    {
        $list = Bootstrap::getObjectManager()->create(MessageList::class);
        self::assertInstanceOf(MessageList::class, $list);
        $messages = [];
        foreach ($list->asArray() as $message) {
            self::assertInstanceOf(MessageInterface::class, $message);
            $messages[(string) $message->getIdentity()] = $message;
        }

        return $messages;
    }
}

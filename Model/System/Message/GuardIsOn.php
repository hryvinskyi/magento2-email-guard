<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model\System\Message;

use Hryvinskyi\EmailGuard\Model\GuardMode;
use Hryvinskyi\EmailGuard\Model\Policy;
use Hryvinskyi\EmailGuard\Model\Strategy\StrategyPool;
use Magento\Framework\Escaper;
use Magento\Framework\Notification\MessageInterface;

/**
 * Tells the admin, on every page, that the guard is on and where mail goes
 *
 * Shown whenever the stored mode is anything but "off", a mode the guard does not know included: the guard then holds
 * every mail, and the message says so. The admin prints a system message's text as HTML, and a valid address can
 * still hold markup (a quoted local part), so the text is returned escaped for HTML.
 */
class GuardIsOn implements MessageInterface
{
    public const IDENTITY = 'hryvinskyi_email_guard_on';

    /**
     * @param Policy $policy
     * @param StrategyPool $strategies
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly Policy $policy,
        private readonly StrategyPool $strategies,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getIdentity(): string
    {
        return self::IDENTITY;
    }

    /**
     * @inheritDoc
     */
    public function isDisplayed(): bool
    {
        return $this->policy->mode() !== GuardMode::Off;
    }

    /**
     * @inheritDoc
     */
    public function getText(): string
    {
        $mode = $this->policy->mode();
        $strategy = $mode === null ? null : $this->strategies->get($mode);
        $text = $mode === null || $strategy === null
            ? __('Email guard is on: %1.', __('it cannot apply its settings, so no email is sent'))
            : __('Email guard is on: %1.', $strategy->describe($this->policy->settings($mode)));

        // Without escaping single quotes this escapes as escapeHtml() does a string, and it is declared to return a
        // string on every Magento release, where escapeHtml() may also be declared to return an array.
        return $this->escaper->escapeHtmlAttr((string) $text, false);
    }

    /**
     * @inheritDoc
     */
    public function getSeverity(): int
    {
        return self::SEVERITY_MAJOR;
    }
}

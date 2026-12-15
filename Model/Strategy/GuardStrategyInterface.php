<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model\Strategy;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailGuard\Model\GuardSettings;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * What the guard does to a mail in one mode
 *
 * A strategy rewrites the mail in place and returns the note the mail carries afterwards: a held note when no one may
 * receive it, a redirected note when it now goes to other recipients than it named, and null when it goes out to the
 * recipients it named. A strategy may throw; the guard then holds the mail.
 */
interface GuardStrategyInterface
{
    /**
     * Apply the mode to the mail
     *
     * @param EmailMessageInterface $message
     * @param GuardSettings $settings
     * @return DeliveryNoteInterface|null
     */
    public function apply(EmailMessageInterface $message, GuardSettings $settings): ?DeliveryNoteInterface;

    /**
     * Where mail goes in this mode, as the end of the sentence "Email guard is on: …", already translated
     *
     * @param GuardSettings $settings
     * @return string
     */
    public function describe(GuardSettings $settings): string;
}

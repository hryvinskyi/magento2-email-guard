<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model;

/**
 * What the guard does with outgoing mail; the values are the ones stored in the settings and locked per environment
 */
enum GuardMode: string
{
    /**
     * Mail goes out as it is addressed
     */
    case Off = 'off';

    /**
     * Every mail goes to the configured addresses instead of its recipients
     */
    case Redirect = 'redirect';

    /**
     * Only the recipients on the allowed domains and addresses receive the mail
     */
    case Allowlist = 'allowlist';
}

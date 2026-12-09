<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model;

/**
 * Decides whether the guard lets a recipient receive mail
 *
 * An address is allowed when it is listed, or when the domain after its last "@" is listed. The comparison ignores
 * case, and a listed domain allows that exact domain only: neither its subdomains nor wildcards.
 */
class RecipientFilter
{
    /**
     * Whether the recipient may receive mail
     *
     * @param string $email
     * @param GuardSettings $settings
     * @return bool
     */
    public function allowed(string $email, GuardSettings $settings): bool
    {
        $email = strtolower(trim($email));
        $at = strrpos($email, '@');
        $domain = $at === false ? '' : substr($email, $at + 1);

        return in_array($email, $settings->getAllowed(), true)
            || ($domain !== '' && in_array($domain, $settings->getAllowed(), true));
    }
}

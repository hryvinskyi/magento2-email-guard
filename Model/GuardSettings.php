<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model;

/**
 * The guard's settings as one value, read once for one mail
 */
class GuardSettings
{
    /**
     * @param GuardMode $mode
     * @param list<string> $redirectTo The valid addresses mail is redirected to
     * @param list<string> $rejectedRedirectTo The configured redirect entries that are not valid addresses
     * @param list<string> $allowed The allowed domains and addresses, in lower case
     * @param list<string> $rejectedAllowed The configured allowed entries that are neither a domain nor an address
     * @param string $subjectPrefix Put before every subject; empty for none
     */
    public function __construct(
        private readonly GuardMode $mode,
        private readonly array $redirectTo = [],
        private readonly array $rejectedRedirectTo = [],
        private readonly array $allowed = [],
        private readonly array $rejectedAllowed = [],
        private readonly string $subjectPrefix = ''
    ) {
    }

    /**
     * The mode these settings are read for
     *
     * @return GuardMode
     */
    public function getMode(): GuardMode
    {
        return $this->mode;
    }

    /**
     * The valid addresses mail is redirected to
     *
     * @return list<string>
     */
    public function getRedirectTo(): array
    {
        return $this->redirectTo;
    }

    /**
     * The configured redirect entries that are not valid addresses, so mail never goes to them
     *
     * @return list<string>
     */
    public function getRejectedRedirectTo(): array
    {
        return $this->rejectedRedirectTo;
    }

    /**
     * The allowed domains and addresses, in lower case
     *
     * @return list<string>
     */
    public function getAllowed(): array
    {
        return $this->allowed;
    }

    /**
     * The configured allowed entries that are neither a domain nor an address, so they allow no recipient
     *
     * @return list<string> As configured, trimmed
     */
    public function getRejectedAllowed(): array
    {
        return $this->rejectedAllowed;
    }

    /**
     * What goes before the subject of every guarded mail
     *
     * @return string Empty when no prefix is set
     */
    public function getSubjectPrefix(): string
    {
        return $this->subjectPrefix;
    }
}

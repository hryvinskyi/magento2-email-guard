<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Validator\ValidatorInterface;

/**
 * Reads the guard's settings, from the default scope only
 *
 * The settings are meant to be locked per environment, so a store view or website value is never read: one value
 * decides for the whole installation. The mode is read exactly as stored; anything but a known value is no mode at
 * all, and the guard treats it as one it cannot apply. A redirect entry that is not a valid address, and an allowed
 * entry that is neither a valid address nor a domain, is set apart and never used to send mail.
 */
class Policy
{
    public const XML_PATH_MODE = 'email_guard/general/mode';
    public const XML_PATH_REDIRECT_TO = 'email_guard/general/redirect_to';
    public const XML_PATH_ALLOWED = 'email_guard/general/allowed';
    public const XML_PATH_SUBJECT_PREFIX = 'email_guard/general/subject_prefix';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param ValidatorInterface $emailValidator Tells a valid email address from anything else
     * @param GuardSettingsFactory $settingsFactory
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ValidatorInterface $emailValidator,
        private readonly GuardSettingsFactory $settingsFactory
    ) {
    }

    /**
     * The stored mode, or null when the stored value is not one the guard knows
     *
     * @return GuardMode|null
     */
    public function mode(): ?GuardMode
    {
        $value = $this->read(self::XML_PATH_MODE);

        return $value === null ? null : GuardMode::tryFrom($value);
    }

    /**
     * The settings the given mode works with
     *
     * @param GuardMode $mode
     * @return GuardSettings
     */
    public function settings(GuardMode $mode): GuardSettings
    {
        $redirectTo = [];
        $rejected = [];
        foreach ($this->entries((string) $this->read(self::XML_PATH_REDIRECT_TO), '/,/') as $entry) {
            if ($this->emailValidator->isValid($entry)) {
                $redirectTo[] = $entry;
                continue;
            }
            $rejected[] = $entry;
        }

        $allowed = [];
        $rejectedAllowed = [];
        foreach ($this->entries((string) $this->read(self::XML_PATH_ALLOWED), '/\R/') as $entry) {
            if ($this->emailValidator->isValid($entry) || $this->isDomain($entry)) {
                $allowed[] = strtolower($entry);
                continue;
            }
            $rejectedAllowed[] = $entry;
        }

        return $this->settingsFactory->create([
            'mode' => $mode,
            'redirectTo' => $redirectTo,
            'rejectedRedirectTo' => $rejected,
            'allowed' => $allowed,
            'rejectedAllowed' => $rejectedAllowed,
            'subjectPrefix' => trim((string) $this->read(self::XML_PATH_SUBJECT_PREFIX)),
        ]);
    }

    /**
     * Whether the entry is a domain: it holds no "@", and an address at it is a valid one
     *
     * A domain entry allows the addresses whose part after the last "@" equals it, so it is held to the same rule the
     * part after the "@" of a valid address is.
     *
     * @param string $entry
     * @return bool
     */
    private function isDomain(string $entry): bool
    {
        return !str_contains($entry, '@') && $this->emailValidator->isValid('postmaster@' . $entry);
    }

    /**
     * The non-empty entries of a list, trimmed
     *
     * @param string $value
     * @param string $separator
     * @return list<string>
     */
    private function entries(string $value, string $separator): array
    {
        $entries = preg_split($separator, $value);

        return array_values(array_filter(
            array_map('trim', $entries === false ? [] : $entries),
            static fn (string $entry): bool => $entry !== ''
        ));
    }

    /**
     * The value stored at the path in the default scope
     *
     * @param string $path
     * @return string|null
     */
    private function read(string $path): ?string
    {
        $value = $this->scopeConfig->getValue($path, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);

        return is_scalar($value) ? (string) $value : null;
    }
}

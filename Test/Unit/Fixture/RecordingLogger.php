<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Test\Unit\Fixture;

use Psr\Log\AbstractLogger;

/**
 * A logger that keeps the level and the message of every record
 *
 * Its log() leaves the message untyped, so it is compatible with the logger contract of every psr/log release
 * Magento installs.
 */
class RecordingLogger extends AbstractLogger
{
    /**
     * @var list<array{string, string}>
     */
    public array $records = [];

    /**
     * @param mixed $level
     * @param string|\Stringable $message
     * @param array<mixed> $context
     * @return void
     */
    public function log($level, $message, array $context = []): void
    {
        $this->records[] = [is_string($level) ? $level : '', (string) $message];
    }
}

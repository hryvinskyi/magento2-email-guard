<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model\Strategy;

use Hryvinskyi\EmailGuard\Model\GuardMode;

/**
 * The guard's strategies, one per mode, keyed by the mode's stored value; a mode without one has none
 */
class StrategyPool
{
    /**
     * @param array<string,GuardStrategyInterface> $strategies Keyed by the stored value of the mode each serves
     */
    public function __construct(private readonly array $strategies = [])
    {
    }

    /**
     * The strategy that serves the mode, or null when none does
     *
     * @param GuardMode $mode
     * @return GuardStrategyInterface|null
     */
    public function get(GuardMode $mode): ?GuardStrategyInterface
    {
        return $this->strategies[$mode->value] ?? null;
    }
}

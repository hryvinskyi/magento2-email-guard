<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Model\Config\Source;

use Hryvinskyi\EmailGuard\Model\GuardMode;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The guard's modes, as the settings page offers them
 */
class Mode implements OptionSourceInterface
{
    /**
     * Every mode with its label
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        return array_map(
            fn (GuardMode $mode): array => ['value' => $mode->value, 'label' => $this->label($mode)],
            GuardMode::cases()
        );
    }

    /**
     * The label of a mode
     *
     * @param GuardMode $mode
     * @return Phrase
     */
    private function label(GuardMode $mode): Phrase
    {
        return match ($mode) {
            GuardMode::Off => __('Off'),
            GuardMode::Redirect => __('Redirect all mail'),
            GuardMode::Allowlist => __('Only allowed recipients'),
        };
    }
}

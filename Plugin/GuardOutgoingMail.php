<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailGuard\Plugin;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailTransport\Api\DeliveryNoteFactoryInterface;
use Hryvinskyi\EmailTransport\Api\DeliveryNotesInterface;
use Hryvinskyi\EmailTransport\Api\MessageRewriterInterface;
use Hryvinskyi\EmailGuard\Model\GuardMode;
use Hryvinskyi\EmailGuard\Model\Policy;
use Hryvinskyi\EmailGuard\Model\Strategy\StrategyPool;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\TransportInterface;
use Psr\Log\LoggerInterface;

/**
 * Applies the guard's mode to every mail the store hands to its mail transport, failing closed
 *
 * Only the stored mode "off" lets a mail through untouched. A mode the guard does not know, a mode with no strategy,
 * a mail the email transport cannot rewrite, and any error while reading the settings or rewriting the mail hold the
 * mail: it is noted as held, the error is logged, and nothing is thrown to the sender, so a half-rewritten mail never
 * goes out and the sender's own work (an order being placed) goes on. An error of the transport itself, once the
 * guard let the mail through, reaches the sender unchanged.
 */
class GuardOutgoingMail
{
    /**
     * @param Policy $policy
     * @param StrategyPool $strategies
     * @param MessageRewriterInterface $rewriter
     * @param DeliveryNotesInterface $notes
     * @param DeliveryNoteFactoryInterface $noteFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Policy $policy,
        private readonly StrategyPool $strategies,
        private readonly MessageRewriterInterface $rewriter,
        private readonly DeliveryNotesInterface $notes,
        private readonly DeliveryNoteFactoryInterface $noteFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Send the mail only when the guard lets it through
     *
     * @param TransportInterface $subject
     * @param \Closure $proceed
     * @return mixed
     */
    public function aroundSendMessage(TransportInterface $subject, \Closure $proceed): mixed
    {
        if (!$this->letsThrough($subject)) {
            return null;
        }

        return $proceed();
    }

    /**
     * Apply the guard to the transport's mail; whether the mail may be sent
     *
     * @param TransportInterface $transport
     * @return bool
     */
    private function letsThrough(TransportInterface $transport): bool
    {
        try {
            $mode = $this->policy->mode();
            if ($mode === GuardMode::Off) {
                return true;
            }

            $message = $transport->getMessage();
            if ($mode === null) {
                $this->logger->error(
                    'The stored email guard mode is not one the guard knows, so the email was held.'
                );
                return $this->hold($message, $this->couldNotApply());
            }

            $strategy = $this->strategies->get($mode);
            if ($strategy === null) {
                $this->logger->error(sprintf(
                    'The email guard has no strategy for the mode "%s", so the email was held.',
                    $mode->value
                ));
                return $this->hold($message, $this->couldNotApply());
            }

            if (!$message instanceof EmailMessageInterface || !$this->rewriter->canRewrite($message)) {
                $this->logger->error('The email guard could not read the email, so the email was held.');
                return $this->hold(
                    $message,
                    (string) __('The email guard could not read this email, so it was not sent.')
                );
            }

            $note = $strategy->apply($message, $this->policy->settings($mode));
            if ($note === null) {
                return true;
            }
            $this->notes->add($message, $note);

            return $note->getOutcome() !== DeliveryOutcome::Held;
        } catch (\Throwable $exception) {
            $this->logger->error(
                'The email guard could not apply its rules to the email, so the email was held.',
                ['exception' => $exception]
            );
            $this->holdTheTransportsMail($transport);

            return false;
        }
    }

    /**
     * Note the mail as held, when it is a mail notes can be left on
     *
     * @param mixed $message
     * @param string $reason
     * @return false
     */
    private function hold(mixed $message, string $reason): bool
    {
        if ($message instanceof EmailMessageInterface) {
            $this->notes->add($message, $this->noteFactory->held($reason));
        }

        return false;
    }

    /**
     * Note the transport's mail as held after the guard failed; a failure to do even that is logged
     *
     * @param TransportInterface $transport
     * @return void
     */
    private function holdTheTransportsMail(TransportInterface $transport): void
    {
        try {
            $this->hold($transport->getMessage(), $this->couldNotApply());
        } catch (\Throwable $exception) {
            $this->logger->error('The held email could not be noted as held.', ['exception' => $exception]);
        }
    }

    /**
     * Why a mail the guard failed on was held
     *
     * @return string
     */
    private function couldNotApply(): string
    {
        return (string) __('The email guard could not apply its rules to this email, so it was not sent.');
    }
}

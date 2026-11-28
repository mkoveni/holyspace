<?php

declare(strict_types=1);

namespace App\LifeEvents\Infrastructure\Console;

use App\LifeEvents\Application\Command\QueueDailyDigest\QueueDailyDigestCommand;
use App\LifeEvents\Application\Command\RecordDigestFailure\RecordDigestFailureCommand;
use App\LifeEvents\Application\Command\RetryDigestDelivery\RetryDigestDeliveryCommand;
use App\LifeEvents\Application\Digest\DigestPlanner;
use App\Shared\Application\CommandBus;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * Queues the day's birthdays and anniversaries email for each recipient, and asks for a failed one to be sent again.
 * Safe to run every minute: it does nothing before the configured time, and each recipient is queued once per day.
 * One recipient's failure is logged and recorded and never stops the others.
 */
#[AsCommand(name: 'app:life-events:send-digest', description: 'Queue the daily birthdays and anniversaries email for staff who receive it')]
final class SendDailyDigestConsoleCommand extends Command
{
    public function __construct(
        private readonly DigestPlanner $planner,
        private readonly CommandBus $commands,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $plan = $this->planner->plan($this->clock->now());
        if (null === $plan || $plan->isEmpty()) {
            return Command::SUCCESS;
        }
        $failures = 0;
        foreach ($plan->recipientIds as $accountId) {
            try {
                $this->commands->dispatch(new QueueDailyDigestCommand($plan->date, $accountId));
            } catch (Throwable $e) {
                ++$failures;
                $this->logger->error('The daily digest could not be queued.', ['accountId' => $accountId, 'date' => $plan->date->iso(), 'exception' => $e]);
                $this->recordFailure($plan->date, $accountId, $e);
            }
        }
        foreach ($plan->retryDigestIds as $digestId) {
            try {
                $this->commands->dispatch(new RetryDigestDeliveryCommand($digestId));
            } catch (Throwable $e) {
                ++$failures;
                $this->logger->error('A failed daily digest could not be retried.', ['digestId' => $digestId, 'exception' => $e]);
            }
        }
        $output->writeln(sprintf('Daily digest for %s: %d recipients, %d retries, %d failures.', $plan->date->iso(), \count($plan->recipientIds), \count($plan->retryDigestIds), $failures));

        return Command::SUCCESS;
    }

    private function recordFailure(\App\Shared\Domain\CalendarDate $date, string $accountId, Throwable $e): void
    {
        try {
            $this->commands->dispatch(new RecordDigestFailureCommand($date, $accountId, (new ReflectionClass($e))->getShortName()));
        } catch (Throwable $inner) {
            $this->logger->error('The daily digest failure could not be recorded.', ['accountId' => $accountId, 'exception' => $inner]);
        }
    }
}

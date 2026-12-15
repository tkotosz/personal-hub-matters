<?php

declare(strict_types=1);

namespace App\Presentation\Cli\Worker;

use AMQPChannel;
use App\Application\PurgeMatters\Data\PurgeRound;
use App\Application\PurgeMatters\PurgeMatters;
use App\Application\SendReminders\Data\ReminderRound;
use App\Application\SendReminders\SendReminders;
use App\Presentation\Events\HandleEvent;
use App\Presentation\Events\Subscriptions;
use Generator;
use OpenTelemetry\Context\Context;
use PDO;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Tkotosz\CloudEventsOutbox\Amqp\AmqpConsumer;
use Tkotosz\CloudEventsOutbox\Amqp\AmqpPublisher;
use Tkotosz\CloudEventsOutbox\Pdo\OutboxRelay;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Pipeline\Ask;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Effects;
use Turnout\Pipeline\Stop;
use Turnout\Pipelines;

/**
 * The worker's rounds, until asked to stop: once a minute the reminders due sent (into the
 * outbox), once a day the matters deleted more than 30 days ago purged; then the outbox sent to
 * the broker, and the events waiting on the service's queue handled. A round that fails is logged
 * and the next one tries again (a broker restarting, a database busy). After each round it
 * reports, so a stop (Ctrl+C, SIGTERM from `docker stop`) ends it between rounds.
 */
final readonly class Work
{
    public function __construct(
        private PDO $pdo,
        private AMQPChannel $channel,
        private HandleEvent $handle,
        private Pipelines $pipelines,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /** @return Generator<int, Round, mixed, Outcome> */
    #[Effects]
    public function __invoke(WorkerInput $input): Generator
    {
        $relay = new OutboxRelay($this->pdo, new AmqpPublisher($this->channel));
        $consumer = new AmqpConsumer($this->channel, Subscriptions::QUEUE, Subscriptions::PATTERNS);
        $failed = new FailedRounds();
        $minute = '';
        $day = '';
        for ($round = 1;; ++$round) {
            $now = $this->clock->now();
            if ($now->format('Y-m-d H:i') !== $minute) {
                $minute = $now->format('Y-m-d H:i');
                $this->scheduled($now->format('Y-m-d') !== $day);
                $day = $now->format('Y-m-d');
            }
            $result = $this->round($relay, $consumer);
            if ($result === null && $failed->oneMore()) {
                $this->logger->error('Worker rounds failed in a row: stopping, to start again with new connections', [
                    'rounds' => $failed->inARow(),
                ]);

                return Outcome::failure(
                    "{$failed->inARow()} rounds failed in a row: stopping, so the container starts again with new"
                    . ' connections',
                );
            }
            if ($result !== null) {
                $failed->none();
            }
            [$sent, $handled] = $result ?? [0, 0];
            if ($input->once || (yield from Ask::for(new Round($round, $sent, $handled))) instanceof Stop) {
                return Outcome::text()->with(Tone::Note, "Stopped after $round rounds");
            }
            if ($sent === 0 && $handled === 0) {
                sleep($input->pause);
            }
        }
    }

    /**
     * The scheduled jobs on the root context, as a round is: their runs' spans start traces of their
     * own, and their log lines name no trace.
     */
    private function scheduled(bool $newDay): void
    {
        $scope = Context::getRoot()->activate();
        try {
            $this->runScheduled($newDay);
        } finally {
            $scope->detach();
        }
    }

    /** The scheduled jobs: the reminders due (every minute), the purge (once a day, and at the start). */
    private function runScheduled(bool $newDay): void
    {
        $sent = $this->pipelines->run(SendReminders::class, new ReminderRound());
        if ($sent instanceof BrokenPipe) {
            $this->logger->error('Sending reminders failed: {message}', ['message' => $sent->exception->getMessage()]);
        } elseif ($sent->count > 0) {
            $this->logger->info('Reminders sent', ['count' => $sent->count]);
        }
        if ($newDay) {
            $purged = $this->pipelines->run(PurgeMatters::class, new PurgeRound());
            if ($purged instanceof BrokenPipe) {
                $this->logger->error('Purging failed: {message}', ['message' => $purged->exception->getMessage()]);
            } else {
                $this->logger->info('Purged deleted matters', ['count' => $purged->count]);
            }
        }
    }

    /**
     * A round on the root context: its spans (the outbox's queries, an event's consumer span) start
     * traces of their own, and its log lines name no trace. The worker's run has a span too (the
     * container's Observer), open as long as the worker runs: a round inside it would make the
     * worker's whole life one trace.
     *
     * @return array{int, int}|null how many events it sent, and handled; null when the round failed
     */
    private function round(OutboxRelay $relay, AmqpConsumer $consumer): ?array
    {
        $scope = Context::getRoot()->activate();
        try {
            return $this->sendAndHandle($relay, $consumer);
        } finally {
            $scope->detach();
        }
    }

    /** @return array{int, int}|null how many events it sent, and handled; null when the round failed */
    private function sendAndHandle(OutboxRelay $relay, AmqpConsumer $consumer): ?array
    {
        $sent = 0;
        $handled = 0;
        try {
            // at most 100 of each a round, so a stop never waits long
            $sent = $relay->relay(100);
            $handled = $consumer->receive($this->handle, 100);
        } catch (Throwable $exception) {
            $this->logger->error(
                'A worker round failed: {message}',
                ['message' => $exception->getMessage(), 'exception' => $exception],
            );

            return null;
        }
        if ($sent > 0 || $handled > 0) {
            $this->logger->info('Worker round', ['sent' => $sent, 'handled' => $handled]);
        }

        return [$sent, $handled];
    }
}

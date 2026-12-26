<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * Where news comes from, and how the last visit went.
 */
final readonly class Source
{
    /** The scheduled task never starts at exactly the same second. */
    private const int TOLERANCE = 60;
    private const int LONGEST_PAUSE = 86400;

    /**
     * @param string                  $address     the page to fetch; for mail the sender; empty for a webhook
     * @param string                  $header      a line to send along, in which {key} stands for the key
     * @param array<string, string>   $fields      where the parts of a news item are in JSON, by part
     * @param string                  $visited     identity() at the last visit, which etag and modified belong to
     * @param \DateTimeImmutable|null $triedAt     null if there was no visit yet
     * @param int                     $failures    how many visits have failed since the last successful one
     */
    public function __construct(
        public string $name,
        public SourceType $type,
        public string $title,
        public string $address,
        public int $minutes,
        public string $header,
        public array $fields,
        public bool $paused,
        public string $visited = '',
        public string $etag = '',
        public string $modified = '',
        public ?\DateTimeImmutable $triedAt = null,
        public ?\DateTimeImmutable $succeededAt = null,
        public int $failures = 0,
        public string $error = '',
    ) {}

    /**
     * Changes with the settings, so that the source is read again from the beginning.
     */
    public function identity(): string
    {
        return hash('sha256', json_encode([$this->address, $this->header, $this->fields], \JSON_THROW_ON_ERROR));
    }

    public function isDue(\DateTimeImmutable $now): bool
    {
        return $this->lateness($now) !== null;
    }

    /**
     * @return int|null seconds since the source should have been fetched; null if it is not its turn
     */
    public function lateness(\DateTimeImmutable $now): ?int
    {
        if ($this->paused || !$this->type->isFetched()) {
            return null;
        }
        if ($this->triedAt === null || $this->visited !== $this->identity()) {
            return 0;
        }
        // A broken source is tried less and less often, but at least once a day.
        $pause = $this->minutes * 60;
        $pause = max($pause, min(self::LONGEST_PAUSE, $pause << min($this->failures, 10)));
        $late = $now->getTimestamp() - $this->triedAt->getTimestamp() - $pause + self::TOLERANCE;

        return $late >= 0 ? $late : null;
    }

    public function status(): string
    {
        return match (true) {
            $this->paused => 'paused',
            $this->error !== '' => $this->error,
            $this->succeededAt !== null => 'working',
            $this->type->isFetched() => 'not fetched yet',
            default => 'nothing arrived yet',
        };
    }
}

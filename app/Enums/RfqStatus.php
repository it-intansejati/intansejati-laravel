<?php

namespace App\Enums;

/**
 * RFQ lifecycle (docs/architecture/08-rfq-workflow.md §Status dan transisi).
 * Stored values are snake_case keys (spec 23 §4.24); labels follow document 08.
 */
enum RfqStatus: string
{
    case New = 'new';
    case Reviewed = 'reviewed';
    case InProgress = 'in_progress';
    case Quoted = 'quoted';
    case Closed = 'closed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Reviewed => 'Reviewed',
            self::InProgress => 'In Progress',
            self::Quoted => 'Quoted',
            self::Closed => 'Closed',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Reviewed, self::Rejected, self::Cancelled],
            self::Reviewed => [self::InProgress, self::Rejected, self::Cancelled],
            self::InProgress => [self::Quoted, self::Rejected, self::Cancelled],
            self::Quoted => [self::Closed, self::Rejected, self::Cancelled],
            self::Closed, self::Rejected, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}

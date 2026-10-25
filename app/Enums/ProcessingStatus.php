<?php

namespace App\Enums;

enum ProcessingStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Processed = 'processed';
    case Failed = 'failed';

    /**
     * Get the human-readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Processing => 'Processing',
            self::Processed => 'Processed',
            self::Failed => 'Processing failed',
        };
    }

    /**
     * Get the CSS badge classes corresponding to the status.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-page text-muted border border-border',
            self::Processing => 'bg-marigold/20 text-[#6B4F00] border border-marigold/40',
            self::Processed => 'bg-progress text-brand border border-brand/20',
            self::Failed => 'bg-coral/10 text-coral border border-coral/30',
        };
    }
}

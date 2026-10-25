<?php

namespace App\Models;

use App\Enums\ProcessingStatus;
use Database\Factories\ResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'study_session_id',
    'title',
    'type',
    'content',
    'file_path',
    'original_filename',
    'mime_type',
    'file_size',
    'processing_status',
    'processing_error',
    'processed_at',
])]
class Resource extends Model
{
    /** @use HasFactory<ResourceFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'processing_status' => ProcessingStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    /**
     * Get the study session that owns the resource.
     *
     * @return BelongsTo<StudySession, $this>
     */
    public function studySession(): BelongsTo
    {
        return $this->belongsTo(StudySession::class);
    }

    /**
     * Get the chunks for the resource.
     *
     * @return HasMany<ResourceChunk, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(ResourceChunk::class)->orderBy('sequence');
    }

    /**
     * Check if the resource is a text note.
     */
    public function isText(): bool
    {
        return $this->type === 'text';
    }

    /**
     * Check if the resource is a PDF file.
     */
    public function isPdf(): bool
    {
        return $this->type === 'pdf';
    }

    /**
     * Check if the resource is a plain text file.
     */
    public function isTxt(): bool
    {
        return $this->type === 'txt';
    }

    /**
     * Check if the resource has an uploaded file.
     */
    public function isFile(): bool
    {
        return in_array($this->type, ['pdf', 'txt'], true) && ! empty($this->file_path);
    }

    /**
     * Human-readable label for the resource type.
     */
    public function typeLabel(): string
    {
        return match ($this->type) {
            'text' => 'Notes',
            'pdf' => 'PDF',
            'txt' => 'Text file',
            default => ucfirst($this->type),
        };
    }

    /**
     * Badge CSS classes based on the resource type.
     */
    public function badgeClasses(): string
    {
        return match ($this->type) {
            'text' => 'bg-progress text-brand',
            'pdf' => 'bg-coral/10 text-coral',
            'txt' => 'bg-marigold/20 text-[#6B4F00]',
            default => 'bg-page text-muted',
        };
    }

    /**
     * Check if processing is pending.
     */
    public function isPending(): bool
    {
        return $this->processing_status === ProcessingStatus::Pending;
    }

    /**
     * Check if processing is in progress.
     */
    public function isProcessing(): bool
    {
        return $this->processing_status === ProcessingStatus::Processing;
    }

    /**
     * Check if processing has completed successfully.
     */
    public function isProcessed(): bool
    {
        return $this->processing_status === ProcessingStatus::Processed;
    }

    /**
     * Check if processing has failed.
     */
    public function isFailed(): bool
    {
        return $this->processing_status === ProcessingStatus::Failed;
    }

    /**
     * Format the file size in human-readable units.
     */
    public function humanFileSize(): ?string
    {
        if ($this->file_size === null || $this->file_size <= 0) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = (float) $this->file_size;
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, $i === 0 ? 0 : 1).' '.$units[$i];
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::deleted(function (Resource $resource) {
            if (! $resource->file_path) {
                return;
            }

            $filePath = $resource->file_path;

            DB::afterCommit(function () use ($filePath) {
                if (Storage::disk('local')->exists($filePath)) {
                    Storage::disk('local')->delete($filePath);
                }
            });
        });
    }
}

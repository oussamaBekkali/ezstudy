<?php

namespace App\Models;

use Database\Factories\StudySessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'topic', 'description'])]
class StudySession extends Model
{
    /** @use HasFactory<StudySessionFactory> */
    use HasFactory;

    /**
     * Get the resources associated with this study session.
     *
     * @return HasMany<resource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class)->latest();
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::deleting(function (StudySession $session) {
            $session->resources()->each(function (Resource $resource) {
                $resource->delete();
            });
        });

        static::deleted(function (StudySession $session) {
            $directory = "study-sessions/{$session->id}";

            DB::afterCommit(function () use ($directory) {
                if (Storage::disk('local')->exists($directory)) {
                    Storage::disk('local')->deleteDirectory($directory);
                }
            });
        });
    }
}

<?php

namespace App\Jobs;

use App\Models\Resource;
use App\Services\ResourceProcessingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessResource implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Resource $resource
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ResourceProcessingService $service): void
    {
        $service->process($this->resource);
    }
}

<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

use App\Models\Client;
use App\Services\AiSummaryService;

class GenerateClientAiSummary implements ShouldQueue
{
    use Queueable;

    protected $client;

    /**
     * Create a new job instance.
     */
    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Execute the job.
     */
    public function handle(AiSummaryService $aiService): void
    {
        $aiService->generateForClient($this->client);
    }
}

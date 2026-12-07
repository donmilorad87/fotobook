<?php

namespace App\Console\Commands;

use App\Services\ImageCacheService;
use App\Services\ImageFetchHandler;
use App\Services\RabbitMQService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMQImageWorker extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'rabbitmq:image-worker';

    /**
     * The console command description.
     */
    protected $description = 'Process image fetch requests from RabbitMQ queue';

    private RabbitMQService $rabbitMQ;

    private ImageFetchHandler $imageHandler;

    private ImageCacheService $imageCache;

    public function __construct(RabbitMQService $rabbitMQ, ImageFetchHandler $imageHandler, ImageCacheService $imageCache)
    {
        parent::__construct();
        $this->rabbitMQ = $rabbitMQ;
        $this->imageHandler = $imageHandler;
        $this->imageCache = $imageCache;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! config('features.rabbitmq')) {
            $this->warn('RabbitMQ is switched off (RABBITMQ_ENABLED=false); this worker has nothing to do.');

            return Command::SUCCESS;
        }

        $this->info('Starting RabbitMQ image fetch worker...');

        pcntl_async_signals(true);

        pcntl_signal(SIGTERM, function (): void {
            $this->info('Received SIGTERM, shutting down...');
            $this->rabbitMQ->close();
            exit(0);
        });

        pcntl_signal(SIGINT, function (): void {
            $this->info('Received SIGINT, shutting down...');
            $this->rabbitMQ->close();
            exit(0);
        });

        $callback = function (AMQPMessage $message): void {
            $this->processMessage($message);
        };

        $this->rabbitMQ->consumeImageFetchQueue($callback);

        return Command::SUCCESS;
    }

    /**
     * Process a single image fetch message.
     */
    private function processMessage(AMQPMessage $message): void
    {
        $body = json_decode($message->getBody(), true);

        if (! isset($body['file_id'])) {
            Log::warning('RabbitMQ: Received message without file_id');
            $this->rabbitMQ->publishImageResponse($message, [
                'success' => false,
                'error' => 'Missing file_id',
            ]);
            $this->rabbitMQ->ack($message);

            return;
        }

        $fileId = $body['file_id'];
        $this->info("Processing image: {$fileId}");

        $cachedData = $this->imageCache->get($fileId);

        if ($cachedData !== null) {
            $this->info("Cache hit for: {$fileId}");
            $this->rabbitMQ->publishImageResponse($message, $cachedData);
            $this->rabbitMQ->ack($message);

            return;
        }

        $imageData = $this->imageHandler->fetch($fileId);

        if ($imageData === null) {
            $this->warn("Failed to fetch image: {$fileId}");
            $this->rabbitMQ->publishImageResponse($message, [
                'success' => false,
                'error' => 'Failed to fetch image from Google Drive',
            ]);
            $this->rabbitMQ->ack($message);

            return;
        }

        $this->imageCache->put($fileId, $imageData); // no-op when REDIS_ENABLED is off

        $this->info("Successfully fetched and cached: {$fileId}");
        $this->rabbitMQ->publishImageResponse($message, $imageData);
        $this->rabbitMQ->ack($message);
    }
}

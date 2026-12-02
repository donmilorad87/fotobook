<?php

namespace App\Services;

use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AbstractConnection;
use PhpAmqpLib\Connection\AMQPConnectionConfig;
use PhpAmqpLib\Connection\AMQPConnectionFactory;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use Illuminate\Support\Facades\Log;

class RabbitMQService
{
    private ?AbstractConnection $connection = null;
    private ?AMQPChannel $channel = null;
    private array $config;

    public function __construct()
    {
        $this->config = config('rabbitmq');
    }

    /**
     * Connection settings from config/rabbitmq.php. With RABBITMQ_SSL=true the connection uses TLS
     * and verifies the broker certificate (hosted brokers such as CloudAMQP, port 5671).
     */
    public function connectionConfig(): AMQPConnectionConfig
    {
        $connectionConfig = new AMQPConnectionConfig();
        $connectionConfig->setHost($this->config['host']);
        $connectionConfig->setPort($this->config['port']);
        $connectionConfig->setUser($this->config['user']);
        $connectionConfig->setPassword($this->config['password']);
        $connectionConfig->setVhost($this->config['vhost']);
        $connectionConfig->setConnectionTimeout($this->config['connection_timeout']);
        $connectionConfig->setReadTimeout($this->config['read_write_timeout']);
        $connectionConfig->setWriteTimeout($this->config['read_write_timeout']);
        $connectionConfig->setHeartbeat($this->config['heartbeat']);

        if ($this->config['ssl']) {
            $connectionConfig->setIsSecure(true);
            $connectionConfig->setSslVerify(true);
            $connectionConfig->setSslVerifyName(true);
        }

        return $connectionConfig;
    }

    /**
     * Get or create the AMQP connection.
     */
    public function getConnection(): AbstractConnection
    {
        if ($this->connection === null || !$this->connection->isConnected()) {
            $this->connection = AMQPConnectionFactory::create($this->connectionConfig());
        }

        return $this->connection;
    }

    /**
     * Seconds left until a unix-time deadline, never negative. Null means "no deadline".
     */
    public static function secondsUntil(?int $deadline, int $now): ?int
    {
        if ($deadline === null) {
            return null;
        }

        return max(0, $deadline - $now);
    }

    /**
     * Get or create the AMQP channel.
     */
    public function getChannel(): AMQPChannel
    {
        if ($this->channel === null || !$this->channel->is_open()) {
            $this->channel = $this->getConnection()->channel();
        }

        return $this->channel;
    }

    /**
     * Declare the image fetch queue.
     */
    public function declareImageFetchQueue(): void
    {
        $queueConfig = $this->config['queues']['image_fetch'];
        $channel = $this->getChannel();

        $channel->queue_declare(
            $queueConfig['name'],
            false,
            $queueConfig['durable'],
            $queueConfig['exclusive'],
            $queueConfig['auto_delete']
        );
    }

    /**
     * Declare the image upload queue.
     */
    public function declareImageUploadQueue(): void
    {
        $queueConfig = $this->config['queues']['image_upload'];
        $channel = $this->getChannel();

        $channel->queue_declare(
            $queueConfig['name'],
            false,
            $queueConfig['durable'],
            $queueConfig['exclusive'],
            $queueConfig['auto_delete']
        );
    }

    /**
     * Perform an RPC call to fetch an image.
     * Returns the image data or null on failure/timeout.
     */
    public function rpcImageFetch(string $fileId): ?array
    {
        $channel = $this->getChannel();
        $queueConfig = $this->config['queues']['image_fetch'];
        $rpcConfig = $this->config['rpc'];

        $this->declareImageFetchQueue();

        $correlationId = uniqid('rpc_', true);
        $response = null;
        $responseReceived = false;

        list($replyQueue, ,) = $channel->queue_declare(
            '',
            false,
            false,
            true,
            true
        );

        $callback = function (AMQPMessage $message) use ($correlationId, &$response, &$responseReceived): void {
            if ($message->get('correlation_id') === $correlationId) {
                $response = json_decode($message->getBody(), true);
                $responseReceived = true;
            }
        };

        $channel->basic_consume(
            $replyQueue,
            '',
            false,
            true,
            false,
            false,
            $callback
        );

        $requestBody = json_encode(['file_id' => $fileId]);
        $message = new AMQPMessage($requestBody, [
            'correlation_id' => $correlationId,
            'reply_to' => $replyQueue,
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
        ]);

        $channel->basic_publish($message, '', $queueConfig['name']);

        $startTime = time();
        $timeout = $rpcConfig['timeout'];

        while (!$responseReceived) {
            $channel->wait(null, false, $timeout);

            if ((time() - $startTime) >= $timeout) {
                Log::warning("RabbitMQ RPC timeout for image: {$fileId}");
                break;
            }
        }

        return $response;
    }

    /**
     * Perform an RPC call to upload an image.
     * Returns the upload result or null on failure/timeout.
     */
    public function rpcImageUpload(array $payload): ?array
    {
        $channel = $this->getChannel();
        $queueConfig = $this->config['queues']['image_upload'];
        $rpcConfig = $this->config['rpc'];

        $this->declareImageUploadQueue();

        $correlationId = uniqid('rpc_upload_', true);
        $response = null;
        $responseReceived = false;

        list($replyQueue, ,) = $channel->queue_declare(
            '',
            false,
            false,
            true,
            true
        );

        $callback = function (AMQPMessage $message) use ($correlationId, &$response, &$responseReceived): void {
            if ($message->get('correlation_id') === $correlationId) {
                $response = json_decode($message->getBody(), true);
                $responseReceived = true;
            }
        };

        $channel->basic_consume(
            $replyQueue,
            '',
            false,
            true,
            false,
            false,
            $callback
        );

        $requestBody = json_encode($payload);
        $message = new AMQPMessage($requestBody, [
            'correlation_id' => $correlationId,
            'reply_to' => $replyQueue,
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
        ]);

        $channel->basic_publish($message, '', $queueConfig['name']);

        $startTime = time();
        $timeout = $rpcConfig['timeout'];

        while (!$responseReceived) {
            $channel->wait(null, false, $timeout);

            if ((time() - $startTime) >= $timeout) {
                Log::warning("RabbitMQ RPC upload timeout");
                break;
            }
        }

        return $response;
    }

    /**
     * Publish an image fetch response (used by worker).
     */
    public function publishImageResponse(AMQPMessage $request, array $data): void
    {
        $channel = $this->getChannel();
        $replyTo = $request->get('reply_to');
        $correlationId = $request->get('correlation_id');

        $responseMessage = new AMQPMessage(json_encode($data), [
            'correlation_id' => $correlationId,
        ]);

        $channel->basic_publish($responseMessage, '', $replyTo);
    }

    /**
     * Start consuming from the image fetch queue (used by worker).
     */
    public function consumeImageFetchQueue(callable $callback): void
    {
        $channel = $this->getChannel();
        $queueConfig = $this->config['queues']['image_fetch'];

        $this->declareImageFetchQueue();

        $channel->basic_qos(0, 1, false);

        $channel->basic_consume(
            $queueConfig['name'],
            '',
            false,
            false,
            false,
            false,
            $callback
        );

        Log::info('RabbitMQ worker started, waiting for image fetch requests...');

        while ($channel->is_consuming()) {
            $channel->wait();
        }
    }

    /**
     * Start consuming from the image upload queue (used by worker).
     *
     * With $maxSeconds > 0 the worker returns after that many seconds (a message in progress is finished
     * first), so a cron job can start it every minute on hosts that cannot keep a process running.
     */
    public function consumeImageUploadQueue(callable $callback, int $maxSeconds = 0): void
    {
        $channel = $this->getChannel();
        $queueConfig = $this->config['queues']['image_upload'];

        $this->declareImageUploadQueue();

        $channel->basic_qos(0, 1, false);

        $channel->basic_consume(
            $queueConfig['name'],
            '',
            false,
            false,
            false,
            false,
            $callback
        );

        Log::info('RabbitMQ worker started, waiting for image upload requests...');

        $deadline = $maxSeconds > 0 ? time() + $maxSeconds : null;

        while ($channel->is_consuming()) {
            $remaining = self::secondsUntil($deadline, time());
            if ($remaining === 0) {
                break;
            }

            try {
                $channel->wait(null, false, $remaining ?? 0);
            } catch (AMQPTimeoutException) {
                // Time limit reached while idle: the next loop pass sees the deadline and stops.
            }
        }
    }

    /**
     * Acknowledge a message.
     */
    public function ack(AMQPMessage $message): void
    {
        $message->ack();
    }

    /**
     * Close the connection.
     */
    public function close(): void
    {
        if ($this->channel !== null && $this->channel->is_open()) {
            $this->channel->close();
        }

        if ($this->connection !== null && $this->connection->isConnected()) {
            $this->connection->close();
        }

        $this->channel = null;
        $this->connection = null;
    }

    public function __destruct()
    {
        $this->close();
    }
}

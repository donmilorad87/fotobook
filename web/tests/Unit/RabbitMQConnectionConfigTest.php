<?php

namespace Tests\Unit;

use App\Console\Commands\RabbitMQUploadWorker;
use App\Services\RabbitMQService;
use Tests\TestCase;

class RabbitMQConnectionConfigTest extends TestCase
{
    public function test_connection_is_plain_by_default(): void
    {
        config(['rabbitmq.ssl' => false, 'rabbitmq.host' => 'rabbitmq', 'rabbitmq.port' => 5672]);

        $connectionConfig = (new RabbitMQService)->connectionConfig();

        $this->assertFalse($connectionConfig->isSecure());
        $this->assertSame('rabbitmq', $connectionConfig->getHost());
        $this->assertSame(5672, $connectionConfig->getPort());
    }

    public function test_connection_uses_tls_when_enabled(): void
    {
        config([
            'rabbitmq.ssl' => true,
            'rabbitmq.host' => 'broker.example.com',
            'rabbitmq.port' => 5671,
            'rabbitmq.user' => 'tenant',
            'rabbitmq.vhost' => 'tenant',
        ]);

        $connectionConfig = (new RabbitMQService)->connectionConfig();

        $this->assertTrue($connectionConfig->isSecure());
        $this->assertTrue($connectionConfig->getSslVerify());
        $this->assertSame(5671, $connectionConfig->getPort());
        $this->assertSame('tenant', $connectionConfig->getVhost());
    }

    public function test_remaining_seconds_is_unlimited_without_deadline(): void
    {
        $this->assertNull(RabbitMQService::secondsUntil(null, 1000));
    }

    public function test_remaining_seconds_counts_down_to_zero(): void
    {
        $this->assertSame(55, RabbitMQService::secondsUntil(1055, 1000));
        $this->assertSame(0, RabbitMQService::secondsUntil(1055, 1055));
        $this->assertSame(0, RabbitMQService::secondsUntil(1055, 2000));
    }

    public function test_upload_worker_accepts_a_time_limit(): void
    {
        $definition = $this->app->make(RabbitMQUploadWorker::class)->getDefinition();

        $this->assertTrue($definition->hasOption('max-time'));
        $this->assertSame('0', $definition->getOption('max-time')->getDefault());
    }
}

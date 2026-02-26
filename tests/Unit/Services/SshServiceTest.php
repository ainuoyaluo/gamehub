<?php

namespace Tests\Unit\Services;

use App\Models\Server;
use App\Services\SshService;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SshServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_ssh_service_instance(): void
    {
        $server = Server::factory()->create();
        $sshService = new SshService($server);

        $this->assertInstanceOf(SshService::class, $sshService);
    }

    public function test_execute_returns_array_with_required_keys(): void
    {
        $server = Server::factory()->create();
        $sshService = new SshService($server);

        // 注意：这个测试需要 mock SSH 连接
        $result = $sshService->execute('echo "test"');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('output', $result);
        $this->assertArrayHasKey('error', $result);
    }
}

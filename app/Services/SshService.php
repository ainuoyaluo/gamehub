<?php

namespace App\Services;

use App\Models\Server;
use phpseclib3\Net\SSH2;
use Illuminate\Support\Facades\Log;

class SshService
{
    protected SSH2 $ssh;
    protected Server $server;

    public function __construct(Server $server)
    {
        $this->server = $server;
        $this->ssh = new SSH2($server->ip_address, $server->ssh_port);
        $this->ssh->setTimeout(config('deploy.ssh_timeout'));
    }

    /**
     * 连接到服务器
     */
    public function connect(): bool
    {
        try {
            if (!$this->ssh->login($this->server->ssh_username, $this->server->ssh_password)) {
                Log::error('SSH 登录失败', [
                    'server' => $this->server->name,
                    'ip' => $this->server->ip_address,
                ]);
                return false;
            }
            return true;
        } catch (\Exception $e) {
            Log::error('SSH 连接异常', [
                'server' => $this->server->name,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 执行命令
     */
    public function execute(string $command): array
    {
        if (!$this->connect()) {
            return [
                'success' => false,
                'output' => '',
                'error' => 'SSH 连接失败',
            ];
        }

        $output = $this->ssh->exec($command);
        $exitStatus = $this->ssh->getExitStatus();

        return [
            'success' => $exitStatus === 0,
            'output' => $output,
            'error' => $exitStatus !== 0 ? $output : null,
            'exit_status' => $exitStatus,
        ];
    }

    /**
     * 测试连接
     */
    public function testConnection(): bool
    {
        $result = $this->execute('echo "test"');
        return $result['success'] && trim($result['output']) === 'test';
    }

    /**
     * 创建目录
     */
    public function createDirectory(string $path): array
    {
        return $this->execute("mkdir -p {$path}");
    }

    /**
     * 检查文件是否存在
     */
    public function fileExists(string $path): bool
    {
        $result = $this->execute("test -f {$path} && echo 'exists' || echo 'not_exists'");
        return $result['success'] && trim($result['output']) === 'exists';
    }

    /**
     * 检查目录是否存在
     */
    public function directoryExists(string $path): bool
    {
        $result = $this->execute("test -d {$path} && echo 'exists' || echo 'not_exists'");
        return $result['success'] && trim($result['output']) === 'exists';
    }

    /**
     * 上传文件
     */
    public function uploadFile(string $localPath, string $remotePath): bool
    {
        try {
            if (!$this->connect()) {
                return false;
            }
            return $this->ssh->put($remotePath, $localPath, SSH2::SOURCE_LOCAL_FILE);
        } catch (\Exception $e) {
            Log::error('SSH 文件上传失败', [
                'server' => $this->server->name,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 断开连接
     */
    public function disconnect(): void
    {
        $this->ssh->disconnect();
    }
}

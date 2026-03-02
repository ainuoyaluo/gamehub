<?php

namespace App\Services;

use App\Models\Server;
use Illuminate\Support\Facades\Log;
use phpseclib3\Net\SSH2;

class SshService
{
    protected SSH2 $ssh;

    protected Server $server;

    protected bool $connected = false;

    public function __construct(Server $server)
    {
        $this->server = $server;
        $this->ssh = new SSH2($server->ip_address, $server->ssh_port);

        // 设置超时时间（默认 600 秒 = 10 分钟）
        $this->ssh->setTimeout(config('deploy.ssh_timeout', 600));

        // 启用 SSH 保活机制，防止长时间执行时连接断开
        $this->ssh->setKeepAlive(30); // 每 30 秒发送保活包
    }

    /**
     * 连接到服务器
     */
    public function connect(): bool
    {
        // 如果已经连接，直接返回
        if ($this->connected) {
            return true;
        }

        try {
            if (! $this->ssh->login($this->server->ssh_username, $this->server->ssh_password)) {
                $error = $this->ssh->getLastError();
                Log::error('SSH 登录失败', [
                    'server' => $this->server->name,
                    'ip' => $this->server->ip_address,
                    'error' => $error,
                ]);

                return false;
            }

            $this->connected = true;

            return true;
        } catch (\Exception $e) {
            Log::error('SSH 连接异常', [
                'server' => $this->server->name,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }

    /**
     * 重建 SSH 连接对象
     */
    protected function reconnect(): void
    {
        $this->connected = false;
        $this->ssh = new SSH2($this->server->ip_address, $this->server->ssh_port);
        $this->ssh->setTimeout(config('deploy.ssh_timeout', 600));
        $this->ssh->setKeepAlive(30);
    }

    /**
     * 执行命令
     */
    public function execute(string $command, int $retries = 1): array
    {
        $attempt = 0;
        $lastError = '';

        while ($attempt < $retries) {
            $attempt++;

            // 尝试连接
            if (! $this->connect()) {
                $lastError = 'SSH 连接失败';

                // 如果还有重试次数，重建 SSH 对象后重试
                if ($attempt < $retries) {
                    Log::warning('SSH 连接失败，尝试重建连接', [
                        'server' => $this->server->ip_address,
                        'attempt' => $attempt,
                        'max_retries' => $retries,
                    ]);

                    $this->reconnect();
                    sleep(2);
                    continue;
                }

                // 最后一次尝试失败，返回错误
                return [
                    'success' => false,
                    'output' => '',
                    'error' => $lastError,
                ];
            }

            try {
                $output = $this->ssh->exec($command);
                $exitStatus = $this->ssh->getExitStatus();

                return [
                    'success' => $exitStatus === 0,
                    'output' => $output,
                    'error' => $exitStatus !== 0 ? $output : null,
                    'exit_status' => $exitStatus,
                ];
            } catch (\Exception $e) {
                $lastError = $e->getMessage();

                // 如果是连接错误且还有重试次数，重建连接并重试
                if ($attempt < $retries && (
                    str_contains($e->getMessage(), 'Connection closed') ||
                    str_contains($e->getMessage(), 'Error reading') ||
                    str_contains($e->getMessage(), 'Timeout')
                )) {
                    Log::warning('SSH 执行异常，尝试重建连接', [
                        'server' => $this->server->ip_address,
                        'attempt' => $attempt,
                        'max_retries' => $retries,
                        'error' => $e->getMessage(),
                    ]);

                    $this->reconnect();
                    sleep(2);
                    continue;
                }

                Log::error('SSH 命令执行失败', [
                    'server' => $this->server->ip_address,
                    'command' => mb_substr($command, 0, 200, 'UTF-8').'...',
                    'error' => $e->getMessage(),
                ]);

                return [
                    'success' => false,
                    'output' => '',
                    'error' => $lastError,
                ];
            }
        }

        return [
            'success' => false,
            'output' => '',
            'error' => $lastError ?: '达到最大重试次数',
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
     * 断开连接
     */
    public function disconnect(): void
    {
        if ($this->connected) {
            $this->ssh->disconnect();
            $this->connected = false;
        }
    }
}

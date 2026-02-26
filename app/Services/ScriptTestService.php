<?php

namespace App\Services;

use App\Models\Server;

class ScriptTestService
{
    /**
     * 测试脚本执行
     */
    public static function testScript(string $script, Server $server, string $testDomain = 'test.example.com'): array
    {
        try {
            // 创建 SSH 服务
            $sshService = new SshService($server);

            // 创建临时脚本文件
            $tempScriptPath = '/tmp/script_test_'.uniqid().'.sh';

            // 将脚本内容写入临时文件并执行
            $command = sprintf(
                "cat > %s << 'SCRIPT_TEST_EOF'\n%s\nSCRIPT_TEST_EOF\nchmod +x %s && echo '=== 脚本测试开始 ===' && %s %s && echo '=== 脚本测试结束 ==='",
                $tempScriptPath,
                $script,
                $tempScriptPath,
                $tempScriptPath,
                escapeshellarg($testDomain)
            );

            $result = $sshService->execute($command);

            // 清理临时文件
            $sshService->execute("rm -f {$tempScriptPath}");

            return [
                'success' => $result['success'],
                'output' => $result['output'] ?? '',
                'error' => $result['error'] ?? '',
                'message' => $result['success'] ? '脚本测试执行成功' : '脚本测试执行失败',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'output' => '',
                'error' => $e->getMessage(),
                'message' => '脚本测试失败: '.$e->getMessage(),
            ];
        }
    }

    /**
     * 测试脚本语法 (不执行,只检查语法)
     */
    public static function testSyntax(string $script, Server $server): array
    {
        try {
            $sshService = new SshService($server);

            // 创建临时脚本文件
            $tempScriptPath = '/tmp/syntax_test_'.uniqid().'.sh';

            // 将脚本内容写入临时文件
            $command = sprintf(
                "cat > %s << 'SYNTAX_TEST_EOF'\n%s\nSYNTAX_TEST_EOF\nbash -n %s 2>&1",
                $tempScriptPath,
                $script,
                $tempScriptPath
            );

            $result = $sshService->execute($command);

            // 清理临时文件
            $sshService->execute("rm -f {$tempScriptPath}");

            if ($result['success']) {
                return [
                    'success' => true,
                    'message' => 'Bash 语法检查通过',
                    'output' => $result['output'] ?? '',
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Bash 语法错误',
                    'error' => $result['error'] ?? '',
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => '语法检查失败: '.$e->getMessage(),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * 获取可用的测试服务器列表
     */
    public static function getAvailableServers(): array
    {
        return Server::where('status', 'active')->get()->toArray();
    }
}

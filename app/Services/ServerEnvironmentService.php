<?php

namespace App\Services;

use App\Models\Server;

class ServerEnvironmentService
{
    protected SshService $sshService;

    public function __construct(
        protected Server $server,
        ?SshService $sshService = null
    ) {
        $this->sshService = $sshService ?? new SshService($server);
    }

    /**
     * 确保服务器环境已就绪
     */
    public function ensureReady(callable $logger): void
    {
        $logger('开始执行服务器环境预检...');
        $checkResult = $this->check();

        if ($checkResult['ready']) {
            $logger('✓ 服务器环境已就绪，跳过初始化');

            return;
        }

        $missingItems = $this->formatMissingItems($checkResult['missing_items']);
        if ($missingItems !== '') {
            $logger("⚠ 检测到环境缺失项: {$missingItems}");
        } else {
            $logger('⚠ 服务器环境未完成初始化，将执行环境初始化脚本');
        }

        $logger('开始执行服务器环境初始化脚本...');
        $bootstrapResult = $this->bootstrap();
        if (! $bootstrapResult['success']) {
            $error = trim($bootstrapResult['error'] ?? '');
            if ($error === '') {
                $error = 'Bootstrap script failed';
            }

            throw new \RuntimeException("环境初始化失败: {$error}");
        }

        $logger('✓ 环境初始化脚本执行完成，开始复检...');
        $recheckResult = $this->check();

        if (! $recheckResult['ready']) {
            $missingAfterBootstrap = $this->formatMissingItems($recheckResult['missing_items']);
            $error = $recheckResult['error'] ?: 'Environment check failed after bootstrap';

            if ($missingAfterBootstrap !== '') {
                throw new \RuntimeException("环境复检失败，仍缺失: {$missingAfterBootstrap}");
            }

            throw new \RuntimeException("环境复检失败: {$error}");
        }

        $logger('✓ 服务器环境检查通过');
    }

    /**
     * 执行环境检查脚本
     */
    public function check(): array
    {
        $scriptContent = $this->getScriptContent(config('deploy.environment.doctor_script'));
        $commandResult = $this->runScript($scriptContent, 'doctor', [
            config('deploy.environment.bootstrap_version'),
            config('deploy.environment.php_version'),
        ]);

        if (! $commandResult['success']) {
            return [
                'ready' => false,
                'missing_items' => [],
                'marker_exists' => false,
                'bootstrap_version' => config('deploy.environment.bootstrap_version'),
                'error' => trim($commandResult['error'] ?? 'Doctor script execution failed'),
                'raw_output' => $commandResult['output'] ?? '',
            ];
        }

        $parsedResult = $this->parseDoctorOutput($commandResult['output'] ?? '');
        $parsedResult['raw_output'] = $commandResult['output'] ?? '';

        return $parsedResult;
    }

    /**
     * 执行环境初始化脚本
     */
    public function bootstrap(): array
    {
        $scriptContent = $this->getScriptContent(config('deploy.environment.bootstrap_script'));

        return $this->runScript($scriptContent, 'bootstrap', [
            config('deploy.environment.bootstrap_version'),
            $this->server->bt_panel_url ?? '',
            $this->server->bt_panel_key ?? '',
            config('deploy.environment.node_major_version'),
            config('deploy.environment.php_version'),
        ]);
    }

    /**
     * 运行远程脚本
     */
    protected function runScript(string $scriptContent, string $action, array $args = []): array
    {
        $tempScriptPath = "/tmp/server_env_{$this->server->id}_{$action}_".uniqid('', true).'.sh';
        $escapedScriptPath = escapeshellarg($tempScriptPath);
        $escapedArgs = collect($args)
            ->map(fn ($arg) => escapeshellarg((string) $arg))
            ->implode(' ');

        $command = sprintf(
            "cat > %s << 'LARAHUB_ENV_SCRIPT_EOF'\n%s\nLARAHUB_ENV_SCRIPT_EOF\nchmod +x %s && %s %s",
            $escapedScriptPath,
            $scriptContent,
            $escapedScriptPath,
            $escapedScriptPath,
            $escapedArgs
        );

        $result = $this->sshService->execute($command, 2);
        $this->sshService->execute("rm -f {$escapedScriptPath}");

        return $result;
    }

    /**
     * 解析环境检查脚本输出
     */
    protected function parseDoctorOutput(string $output): array
    {
        $ready = $this->extractMarker($output, '__LARAHUB_READY__', '0') === '1';
        $missingCsv = $this->extractMarker($output, '__LARAHUB_MISSING__', '');
        $markerExists = $this->extractMarker($output, '__LARAHUB_MARKER__', '0') === '1';
        $bootstrapVersion = $this->extractMarker(
            $output,
            '__LARAHUB_BOOTSTRAP_VERSION__',
            config('deploy.environment.bootstrap_version')
        );
        $error = $this->extractMarker($output, '__LARAHUB_ERROR__', '');

        $missingItems = array_values(array_filter(array_map(
            static fn ($item) => trim($item),
            explode(',', $missingCsv)
        )));

        return [
            'ready' => $ready,
            'missing_items' => $missingItems,
            'marker_exists' => $markerExists,
            'bootstrap_version' => $bootstrapVersion,
            'error' => $error,
        ];
    }

    /**
     * 解析脚本输出中的标记行
     */
    protected function extractMarker(string $output, string $marker, string $default = ''): string
    {
        if (preg_match('/^'.preg_quote($marker, '/').'=(.*)$/m', $output, $matches)) {
            return trim($matches[1]);
        }

        return $default;
    }

    /**
     * 读取脚本模板内容
     */
    protected function getScriptContent(string $scriptFile): string
    {
        $path = storage_path("deploy-templates/{$scriptFile}");
        if (! file_exists($path)) {
            throw new \RuntimeException("环境脚本不存在: {$path}");
        }

        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            throw new \RuntimeException("环境脚本内容为空: {$path}");
        }

        return $content;
    }

    /**
     * 格式化缺失项日志
     */
    protected function formatMissingItems(array $missingItems): string
    {
        if ($missingItems === []) {
            return '';
        }

        return implode(', ', $missingItems);
    }
}

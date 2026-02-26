<?php

namespace App\Services;

class ScriptValidationService
{
    /**
     * 验证脚本内容
     */
    public static function validate(string $script): array
    {
        $errors = [];
        $warnings = [];

        // 1. 检查脚本是否为空
        if (empty(trim($script))) {
            $errors[] = '脚本内容不能为空';

            return [
                'valid' => false,
                'errors' => $errors,
                'warnings' => $warnings,
            ];
        }

        // 2. 检查是否有 shebang
        if (! str_starts_with($script, '#!/bin/bash') && ! str_starts_with($script, '#!/bin/sh')) {
            $warnings[] = '建议在脚本开头添加 shebang (#!/bin/bash)';
        }

        // 3. 检查是否使用了 $1 参数
        if (! str_contains($script, '$1') && ! str_contains($script, '$DOMAIN')) {
            $warnings[] = '脚本似乎没有使用域名参数 ($1),请确认是否需要';
        }

        // 4. 检查危险命令
        $dangerousCommands = [
            'rm -rf /' => '检测到危险命令: rm -rf / (会删除整个系统)',
            'rm -rf /*' => '检测到危险命令: rm -rf /* (会删除整个系统)',
            'mkfs' => '检测到危险命令: mkfs (会格式化磁盘)',
            'dd if=/dev/zero' => '检测到危险命令: dd if=/dev/zero (会清空磁盘)',
            ':(){ :|:& };:' => '检测到 Fork 炸弹攻击代码',
        ];

        foreach ($dangerousCommands as $cmd => $message) {
            if (str_contains($script, $cmd)) {
                $errors[] = $message;
            }
        }

        // 5. 检查常见的语法错误
        $syntaxIssues = [
            'if [' => '建议使用 [[ ]] 而不是 [ ] 进行条件判断',
            'cd ' => '建议在 cd 命令后添加 || exit 1 以防止目录切换失败',
        ];

        foreach ($syntaxIssues as $pattern => $message) {
            if (str_contains($script, $pattern)) {
                $warnings[] = $message;
            }
        }

        // 6. 检查是否有错误处理
        if (! str_contains($script, 'set -e') && ! str_contains($script, '|| exit')) {
            $warnings[] = '建议添加 set -e 或在关键命令后添加 || exit 1 进行错误处理';
        }

        // 7. 检查是否有日志输出
        if (! str_contains($script, 'echo')) {
            $warnings[] = '建议添加 echo 输出日志信息,便于调试';
        }

        // 8. 检查引号使用
        if (preg_match('/\$\w+[^"\s]/', $script)) {
            $warnings[] = '建议对变量使用引号包裹,如 "$DOMAIN" 而不是 $DOMAIN';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * 验证脚本语法 (使用 bash -n)
     */
    public static function validateSyntax(string $script): array
    {
        // 创建临时文件
        $tempFile = tempnam(sys_get_temp_dir(), 'script_validation_');
        file_put_contents($tempFile, $script);

        // 使用 bash -n 检查语法
        $output = [];
        $returnCode = 0;

        // Windows 环境下可能没有 bash,跳过语法检查
        if (PHP_OS_FAMILY === 'Windows') {
            unlink($tempFile);

            return [
                'valid' => true,
                'message' => 'Windows 环境下跳过 Bash 语法检查',
            ];
        }

        exec("bash -n {$tempFile} 2>&1", $output, $returnCode);

        // 删除临时文件
        unlink($tempFile);

        if ($returnCode === 0) {
            return [
                'valid' => true,
                'message' => 'Bash 语法检查通过',
            ];
        } else {
            return [
                'valid' => false,
                'message' => 'Bash 语法错误: '.implode("\n", $output),
            ];
        }
    }

    /**
     * 获取脚本统计信息
     */
    public static function getStatistics(string $script): array
    {
        $lines = explode("\n", $script);

        return [
            'total_lines' => count($lines),
            'non_empty_lines' => count(array_filter($lines, fn ($line) => ! empty(trim($line)))),
            'comment_lines' => count(array_filter($lines, fn ($line) => str_starts_with(trim($line), '#'))),
            'size_bytes' => strlen($script),
            'size_kb' => round(strlen($script) / 1024, 2),
        ];
    }

    /**
     * 格式化验证结果为 HTML
     */
    public static function formatValidationResult(array $result): string
    {
        $html = '';

        if (! empty($result['errors'])) {
            $html .= '<div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">';
            $html .= '<strong>错误:</strong><ul class="list-disc list-inside mt-2">';
            foreach ($result['errors'] as $error) {
                $html .= '<li>'.htmlspecialchars($error).'</li>';
            }
            $html .= '</ul></div>';
        }

        if (! empty($result['warnings'])) {
            $html .= '<div class="mb-4 bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">';
            $html .= '<strong>警告:</strong><ul class="list-disc list-inside mt-2">';
            foreach ($result['warnings'] as $warning) {
                $html .= '<li>'.htmlspecialchars($warning).'</li>';
            }
            $html .= '</ul></div>';
        }

        if ($result['valid'] && empty($result['warnings'])) {
            $html .= '<div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">';
            $html .= '✓ 脚本验证通过,未发现问题';
            $html .= '</div>';
        }

        return $html;
    }
}

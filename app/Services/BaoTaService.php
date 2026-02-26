<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * 宝塔面板 API 服务
 */
class BaoTaService
{
    protected string $panelUrl;
    protected string $apiKey;
    protected int $timeout;
    protected string $cookieFile;

    public function __construct(string $panelUrl, string $apiKey)
    {
        // 移除安全入口路径（如 /1caf00e0）
        $parsedUrl = parse_url($panelUrl);
        $this->panelUrl = ($parsedUrl['scheme'] ?? 'http').'://'.
                         ($parsedUrl['host'] ?? '').
                         (isset($parsedUrl['port']) ? ':'.$parsedUrl['port'] : '');

        $this->apiKey = $apiKey;
        $this->timeout = config('deploy.baota.timeout', 120);

        // Cookie 文件路径
        $this->cookieFile = storage_path('app/baota-cookies/'.md5($this->panelUrl).'.cookie');

        // 确保目录存在
        $cookieDir = dirname($this->cookieFile);
        if (! file_exists($cookieDir)) {
            mkdir($cookieDir, 0755, true);
        }

        // 确保 Cookie 文件存在
        if (! file_exists($this->cookieFile)) {
            touch($this->cookieFile);
        }
    }

    /**
     * 调用宝塔 API（使用 Cookie 认证）
     */
    protected function callApi(string $endpoint, array $params = []): array
    {
        $timestamp = time();

        // 构建请求参数
        $requestData = array_merge($params, [
            'request_token' => md5($timestamp.''.md5($this->apiKey)),
            'request_time' => $timestamp,
        ]);

        try {
            // 确保 endpoint 以斜杠开头
            $endpoint = '/'.ltrim($endpoint, '/');
            $url = $this->panelUrl.$endpoint;

            // 使用 CURL 发送请求（Laravel HTTP 客户端不支持 Cookie 文件）
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($requestData));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

            // 关键：使用 Cookie 文件
            curl_setopt($ch, CURLOPT_COOKIEJAR, $this->cookieFile);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $this->cookieFile);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                throw new \RuntimeException("CURL 错误: {$curlError}");
            }

            if ($httpCode !== 200) {
                throw new \RuntimeException("API 请求失败: HTTP {$httpCode}, URL: {$url}");
            }

            $result = json_decode($response, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException("JSON 解析失败: ".json_last_error_msg().". 响应: ".substr($response, 0, 200));
            }

            Log::info('宝塔 API 调用', [
                'endpoint' => $endpoint,
                'url' => $url,
                'params' => $params,
                'response' => $result,
            ]);

            return $result;
        } catch (\Exception $e) {
            Log::error('宝塔 API 调用失败', [
                'endpoint' => $endpoint,
                'url' => $url ?? null,
                'error' => $e->getMessage(),
            ]);

            throw new \RuntimeException("宝塔 API 调用失败: {$e->getMessage()}");
        }
    }

    /**
     * 创建网站
     */
    public function createWebsite(
        string $domain,
        string $phpVersion = '74',
        bool $createDatabase = true,
        string $databaseUsername = '',
        ?string $databasePassword = null
    ): array {
        $params = [
            'webname' => json_encode([
                'domain' => $domain,
                'domainlist' => [],
                'count' => 0,
            ]),
            'path' => "/www/wwwroot/{$domain}",
            'type_id' => 0,
            'type' => 'PHP',
            'version' => $phpVersion,
            'port' => '80',
            'ps' => $domain,
            'ftp' => false,
            'sql' => false,
        ];

        $result = $this->callApi('/site?action=AddSite', $params);

        // 检查网站创建状态
        if (! isset($result['siteStatus']) || ! $result['siteStatus']) {
            $errorMsg = $result['msg'] ?? json_encode($result);
            throw new \RuntimeException("创建网站失败: {$errorMsg}");
        }

        $siteId = $result['siteId'] ?? null;

        // 如果需要创建数据库
        $databaseInfo = null;
        if ($createDatabase) {
            try {
                $databaseInfo = $this->createDatabase(
                    $domain,
                    $databaseUsername ?: $domain,
                    $databasePassword
                );
            } catch (\Exception $e) {
                // 数据库创建失败，记录日志但不中断
                Log::warning('数据库创建失败', [
                    'domain' => $domain,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => true,
            'site_id' => $siteId,
            'domain' => $domain,
            'path' => "/www/wwwroot/{$domain}",
            'database' => $databaseInfo,
        ];
    }

    /**
     * 创建数据库
     */
    public function createDatabase(
        string $name,
        string $username = '',
        ?string $password = null
    ): array {
        $dbName = $name;
        $dbUsername = $username ?: $name;
        $dbPassword = $password ?: $name;

        $params = [
            'name' => $dbName,
            'db_user' => $dbUsername,
            'password' => $dbPassword,
            'dataAccess' => '127.0.0.1',   // 本地访问
            'address' => '127.0.0.1',      // 访问地址
            'codeing' => 'utf8mb4',        // 字符集
            'dtype' => 'MySQL',            // 数据库类型
            'ps' => $name,                 // 备注
            'sid' => 0,                    // 服务器ID
        ];

        $result = $this->callApi('/database?action=AddDatabase', $params);

        if (!isset($result['status']) || !$result['status']) {
            $errorMsg = $result['msg'] ?? '未知错误';
            throw new \RuntimeException("创建数据库失败: {$errorMsg}");
        }

        return [
            'name' => $dbName,
            'username' => $dbUsername,
            'password' => $dbPassword,
        ];
    }

    /**
     * 删除网站
     */
    public function deleteWebsite(int $siteId, bool $deleteFiles = true, bool $deleteDatabase = true): array
    {
        $params = [
            'id' => $siteId,
            'webname' => '',
            'ftp' => 0,
            'database' => $deleteDatabase ? 1 : 0,
            'path' => $deleteFiles ? 1 : 0,
        ];

        $result = $this->callApi('/site?action=DeleteSite', $params);

        if (! isset($result['status']) || ! $result['status']) {
            $errorMsg = $result['msg'] ?? json_encode($result);
            throw new \RuntimeException("删除网站失败: {$errorMsg}");
        }

        return [
            'success' => true,
            'message' => '网站删除成功',
        ];
    }

    /**
     * 获取网站列表
     */
    public function getWebsites(string $search = '', int $page = 1, int $limit = 15): array
    {
        $params = [
            'table' => 'sites',
            'search' => $search,
            'p' => $page,
            'limit' => $limit,
            'type' => -1,
            'order' => 'id desc',
            'tojs' => '',
        ];

        $result = $this->callApi('/data?action=getData', $params);

        return $result;
    }

    /**
     * 获取网站信息
     */
    public function getWebsiteByDomain(string $domain): ?array
    {
        $websites = $this->getWebsites($domain);

        if (isset($websites['data']) && is_array($websites['data'])) {
            foreach ($websites['data'] as $site) {
                if ($site['name'] === $domain) {
                    return $site;
                }
            }
        }

        return null;
    }
}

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
    protected int $connectTimeout;
    protected int $maxRetries;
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
        $this->connectTimeout = config('deploy.baota.connect_timeout', 30);
        $this->maxRetries = config('deploy.baota.max_retries', 3);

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

        // 确保 endpoint 以斜杠开头
        $endpoint = '/'.ltrim($endpoint, '/');
        $url = $this->panelUrl.$endpoint;

        // 重试机制
        $lastException = null;
        for ($attempt = 1; $attempt <= $this->maxRetries; $attempt++) {
            try {
                Log::debug("宝塔 API 调用尝试 {$attempt}/{$this->maxRetries}", [
                    'endpoint' => $endpoint,
                    'url' => $url,
                ]);

                // 使用 CURL 发送请求（Laravel HTTP 客户端不支持 Cookie 文件）
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($requestData));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->connectTimeout);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

                // 关键：使用 Cookie 文件
                curl_setopt($ch, CURLOPT_COOKIEJAR, $this->cookieFile);
                curl_setopt($ch, CURLOPT_COOKIEFILE, $this->cookieFile);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                $curlErrno = curl_errno($ch);
                $connectTime = curl_getinfo($ch, CURLINFO_CONNECT_TIME);
                $totalTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
                curl_close($ch);

                if ($curlError) {
                    $errorType = in_array($curlErrno, [7, 28]) ? '连接超时' : 'CURL 错误';
                    throw new \RuntimeException("{$errorType}: {$curlError} (errno: {$curlErrno}, 连接耗时: {$connectTime}s, 总耗时: {$totalTime}s)");
                }

                if ($httpCode !== 200) {
                    throw new \RuntimeException("API 请求失败: HTTP {$httpCode}, URL: {$url}");
                }

                $result = json_decode($response, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new \RuntimeException("JSON 解析失败: ".json_last_error_msg().". 响应: ".substr($response, 0, 200));
                }

                Log::info('宝塔 API 调用成功', [
                    'endpoint' => $endpoint,
                    'url' => $url,
                    'attempt' => $attempt,
                    'connect_time' => $connectTime,
                    'total_time' => $totalTime,
                    'params' => $params,
                    'response' => $result,
                ]);

                return $result;
            } catch (\Exception $e) {
                $lastException = $e;

                Log::warning("宝塔 API 调用失败 (尝试 {$attempt}/{$this->maxRetries})", [
                    'endpoint' => $endpoint,
                    'url' => $url,
                    'error' => $e->getMessage(),
                    'will_retry' => $attempt < $this->maxRetries,
                ]);

                // 如果还有重试次数,等待后重试
                if ($attempt < $this->maxRetries) {
                    $waitTime = $attempt * 2; // 递增等待时间: 2s, 4s, 6s...
                    Log::debug("等待 {$waitTime} 秒后重试");
                    sleep($waitTime);
                }
            }
        }

        // 所有重试都失败
        Log::error('宝塔 API 调用最终失败', [
            'endpoint' => $endpoint,
            'url' => $url,
            'total_attempts' => $this->maxRetries,
            'last_error' => $lastException->getMessage(),
        ]);

        throw new \RuntimeException("宝塔 API 调用失败 (已重试 {$this->maxRetries} 次): {$lastException->getMessage()}");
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
     * 获取数据库列表
     */
    public function getDatabases(string $search = '', int $page = 1, int $limit = 15): array
    {
        $params = [
            'table' => 'databases',
            'search' => $search,
            'p' => $page,
            'limit' => $limit,
            'order' => 'id desc',
            'tojs' => '',
        ];

        $result = $this->callApi('/data?action=getData', $params);

        return $result;
    }

    /**
     * 根据数据库名获取数据库信息
     */
    public function getDatabaseByName(string $databaseName): ?array
    {
        $databases = $this->getDatabases($databaseName);

        if (isset($databases['data']) && is_array($databases['data'])) {
            foreach ($databases['data'] as $db) {
                if ($db['name'] === $databaseName) {
                    return $db;
                }
            }
        }

        return null;
    }

    /**
     * 删除数据库
     */
    public function deleteDatabase(string $databaseName): array
    {
        Log::info('开始删除数据库', [
            'database' => $databaseName,
            'api_timeout' => $this->timeout,
        ]);

        try {
            // 1. 先查询数据库获取 ID
            $dbInfo = $this->getDatabaseByName($databaseName);

            if (! $dbInfo) {
                throw new \RuntimeException("数据库不存在: {$databaseName}");
            }

            // 2. 使用 ID 删除数据库
            $params = [
                'id' => $dbInfo['id'],
                'name' => $databaseName,
            ];

            $result = $this->callApi('/database?action=DeleteDatabase', $params);

            if (! isset($result['status']) || ! $result['status']) {
                $errorMsg = $result['msg'] ?? json_encode($result);
                throw new \RuntimeException("删除数据库失败: {$errorMsg}");
            }

            Log::info('数据库删除成功', [
                'database' => $databaseName,
                'database_id' => $dbInfo['id'],
                'response' => $result,
            ]);

            return [
                'success' => true,
                'message' => '数据库删除成功',
            ];
        } catch (\Exception $e) {
            Log::error('删除数据库异常', [
                'database' => $databaseName,
                'error' => $e->getMessage(),
                'error_type' => get_class($e),
            ]);
            throw $e;
        }
    }

    /**
     * 删除网站(包括数据库和文件)
     *
     * 注意:由于我们是单独创建网站和数据库,宝塔不知道它们的关联关系
     * 所以需要先手动删除数据库,再删除网站
     */
    public function deleteWebsite(int $siteId, bool $deleteFiles = true, ?string $databaseName = null): array
    {
        $databaseDeleteStatus = null;
        $databaseDeleteError = null;

        // 1. 如果提供了数据库名,先单独删除数据库
        if ($databaseName) {
            try {
                $this->deleteDatabase($databaseName);
                Log::info('数据库删除成功', ['database' => $databaseName]);
                $databaseDeleteStatus = 'success';
            } catch (\Exception $e) {
                // 数据库删除失败,记录警告但继续删除网站
                // 原因可能是:
                // - 数据库不存在
                // - API 超时(但实际可能已删除)
                // - 权限问题
                Log::warning('删除数据库失败,继续删除网站', [
                    'database' => $databaseName,
                    'error' => $e->getMessage(),
                ]);
                $databaseDeleteStatus = 'failed';
                $databaseDeleteError = $e->getMessage();
            }
        }

        // 2. 删除网站和文件
        $params = [
            'id' => $siteId,
            'webname' => '',
            'ftp' => 0,
            'database' => 0,  // 数据库已单独处理
            'path' => $deleteFiles ? 1 : 0,
        ];

        $result = $this->callApi('/site?action=DeleteSite', $params);

        if (! isset($result['status']) || ! $result['status']) {
            $errorMsg = $result['msg'] ?? json_encode($result);
            throw new \RuntimeException("删除网站失败: {$errorMsg}");
        }

        return [
            'success' => true,
            'message' => $result['msg'] ?? '网站删除成功',
            'database_attempted' => $databaseName !== null,
            'database_status' => $databaseDeleteStatus,
            'database_error' => $databaseDeleteError,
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

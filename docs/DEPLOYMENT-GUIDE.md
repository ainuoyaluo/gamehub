# 部署功能使用指南

## 概述

本系统采用**方案 1+**（后台进程 + 数据库轮询）实现实时部署展示功能。

## 核心特性

- ✅ **同步执行**：部署在后台进程中执行，不依赖队列服务
- ✅ **实时展示**：通过 Livewire 轮询机制每 2 秒更新部署日志
- ✅ **支持断线重连**：关闭页面后部署继续执行，重新打开可继续查看
- ✅ **自动滚动**：日志自动滚动到底部，方便查看最新输出
- ✅ **进度指示**：显示部署状态（等待中、运行中、成功、失败）

## 工作流程

### 1. 创建网站部署

1. 访问"网站管理" → 点击"部署网站"
2. 填写网站信息（服务器、项目、域名等）
3. 点击"保存"
4. 系统自动：
   - 创建 Website 记录
   - 创建 Deployment 记录（状态：pending）
   - 启动后台进程执行部署
   - 跳转到部署详情页面

### 2. 更新网站部署

1. 访问"网站管理"列表
2. 找到要更新的网站，点击"更新"
3. 系统自动：
   - 创建 Deployment 记录（类型：update）
   - 启动后台进程执行更新
   - 跳转到部署详情页面

### 3. 查看部署进度

部署详情页面会显示：
- 网站基本信息（域名、服务器、项目）
- 部署状态（等待中 → 运行中 → 成功/失败）
- 实时日志输出（每 2 秒自动刷新）
- 开始时间、完成时间、耗时
- 错误信息（如果失败）

## 技术架构

### 后台进程执行

```php
// Livewire 组件中启动后台进程
Process::start(sprintf(
    'php "%s" deploy:execute %d create',
    base_path('artisan'),
    $deployment->id
));
```

### Artisan 命令

```bash
# 执行部署命令
php artisan deploy:execute {deploymentId} {action}

# 参数说明
# deploymentId: 部署记录 ID
# action: 操作类型（create/update/delete）
```

### 数据库轮询

```php
// Livewire 组件中每 2 秒刷新数据
public function refreshDeployment()
{
    $this->deployment->refresh();

    if ($this->deployment->isSuccess() || $this->deployment->isFailed()) {
        $this->isPolling = false; // 完成后停止轮询
    }
}
```

### 前端自动滚动

```javascript
// Livewire 更新后自动滚动到日志底部
Livewire.hook('commit', ({ component, respond }) => {
    respond(() => {
        setTimeout(scrollToBottom, 100);
    });
});
```

## 配置说明

配置文件：`config/deploy.php`

```php
// 轮询配置
'polling' => [
    'interval' => 2,  // 轮询间隔（秒）
    'max_concurrent_per_server' => 3,  // 每个服务器最大并发数
],

// 后台进程配置
'process' => [
    'timeout' => 600,  // 进程超时（秒，0 表示无限制）
],
```

## 性能考虑

### 数据库压力

- 每个部署页面每 2 秒查询一次数据库
- 10 个并发部署 = 每秒 5 次查询（可接受）
- 部署完成后自动停止轮询，减少不必要的查询

### 进程管理

- 使用 `Process::start()` 在后台启动，不阻塞主进程
- 父进程立即返回，用户可以继续其他操作
- 子进程独立执行，不受父进程影响

### 适用场景

✅ **适合：**
- 团队规模 < 20 人
- 每天部署次数 < 50 次
- 单次部署时间 < 10 分钟

⚠️ **不适合：**
- 高频部署（每小时 > 10 次）
- 大规模团队（> 50 人）
- 需要毫秒级实时性

## 故障排查

### 问题 1：部署一直显示"等待中"

**可能原因：**
- 后台进程未启动成功
- PHP 路径配置错误

**解决方法：**
```bash
# 手动执行命令测试
php artisan deploy:execute {deployment_id} create

# 检查错误日志
tail -f storage/logs/laravel.log
```

### 问题 2：日志不更新

**可能原因：**
- DeployService 未正确写入日志
- 数据库连接问题

**解决方法：**
```bash
# 检查 Deployment 记录是否更新
php artisan tinker
> Deployment::find($id)->log
```

### 问题 3：进程超时

**可能原因：**
- 部署时间超过配置的超时时间
- SSH 连接超时

**解决方法：**
```php
// 增加超时配置（config/deploy.php）
'ssh_timeout' => 600,  // 从 300 增加到 600 秒
'process' => [
    'timeout' => 1200,  // 从 600 增加到 1200 秒
],
```

## 未来优化方向

如果遇到性能瓶颈，可以升级到以下方案：

### 方案 2：Server-Sent Events (SSE)
- 真正的实时推送
- 减少数据库查询
- 实现复杂度中等

### 方案 3：WebSocket (Laravel Reverb)
- 最佳性能
- 双向通信
- 适合大规模部署

## 相关文件

- **命令**：`app/Console/Commands/ExecuteDeployment.php`
- **服务**：`app/Services/DeployService.php`
- **组件**：
  - `app/Livewire/Websites/Create.php`
  - `app/Livewire/Websites/Index.php`
  - `app/Livewire/Deployments/Show.php`
- **视图**：`resources/views/livewire/deployments/show.blade.php`
- **配置**：`config/deploy.php`

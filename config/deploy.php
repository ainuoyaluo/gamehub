<?php

return [
    // SSH 连接超时（秒）
    'ssh_timeout' => 90,

    // 默认 SSH 端口
    'default_ssh_port' => 22,

    // 部署脚本目录
    'deploy_scripts_path' => '/root/deploy-scripts',

    // 部署日志保留天数
    'log_retention_days' => 90,

    // 支持的项目类型
    'project_types' => [
        'laravel' => 'Laravel 项目',
        'laravel-news' => 'Laravel 资讯类项目',
        'thinkphp' => 'ThinkPHP 项目',
        'wordpress' => 'WordPress 项目',
        'static' => '静态网站',
    ],

    // Git 默认配置
    'git' => [
        'default_branch' => 'master',
        'timeout' => 300,
    ],

    // 宝塔 API 配置
    'baota' => [
        // API 请求超时（秒）- 整个请求的最大时长
        'timeout' => 120,

        // 连接超时（秒）- TCP 连接建立的最大时长
        'connect_timeout' => 30,

        // 最大重试次数
        'max_retries' => 3,
    ],

    // 部署轮询配置
    'polling' => [
        // 轮询间隔（秒）
        'interval' => 2,

        // 最大并发部署数（每个服务器）
        'max_concurrent_per_server' => 3,
    ],

    // 后台进程配置
    'process' => [
        // 进程超时（秒，0 表示无限制）
        'timeout' => 600,
    ],

    // 服务器环境初始化配置
    'environment' => [
        // 环境初始化脚本版本（变更后可触发重新初始化）
        'bootstrap_version' => 'v4',

        // 环境检查脚本
        'doctor_script' => 'server-doctor.sh',

        // 环境初始化脚本
        'bootstrap_script' => 'server-bootstrap.sh',

        // Node.js 主版本
        'node_major_version' => '20',

        // 默认 PHP 版本（宝塔约定：82 表示 PHP 8.2）
        'php_version' => '82',
    ],
];

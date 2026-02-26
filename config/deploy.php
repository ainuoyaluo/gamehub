<?php

return [
    // SSH 连接超时（秒）
    'ssh_timeout' => 300,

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
        'timeout' => 120,
        'retry_times' => 3,
    ],
];

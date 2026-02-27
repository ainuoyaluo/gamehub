@props(['environment'])

@php
    $config = [
        'production' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'label' => '生产环境'],
        'staging' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-800', 'label' => '预发布'],
        'development' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => '开发环境'],
    ];

    $style = $config[$environment] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'label' => $environment];
@endphp

<span class="px-2 py-0.5 text-xs rounded-full {{ $style['bg'] }} {{ $style['text'] }}">
    {{ $style['label'] }}
</span>

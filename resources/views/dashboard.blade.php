<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            控制台
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold mb-4">欢迎使用 Web 部署管理平台</h3>
                    <p class="text-gray-600 mb-4">这是一个基于 Laravel 的 Web 部署管理平台，支持多服务器、多项目的自动化部署。</p>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                        <a href="{{ route('servers.index') }}" class="block p-6 bg-blue-50 rounded-lg hover:bg-blue-100 transition">
                            <h4 class="text-lg font-semibold text-blue-900">服务器管理</h4>
                            <p class="text-sm text-blue-700 mt-2">管理部署服务器</p>
                        </a>

                        <a href="{{ route('projects.index') }}" class="block p-6 bg-green-50 rounded-lg hover:bg-green-100 transition">
                            <h4 class="text-lg font-semibold text-green-900">项目管理</h4>
                            <p class="text-sm text-green-700 mt-2">管理 Git 项目</p>
                        </a>

                        <a href="{{ route('websites.index') }}" class="block p-6 bg-purple-50 rounded-lg hover:bg-purple-100 transition">
                            <h4 class="text-lg font-semibold text-purple-900">网站管理</h4>
                            <p class="text-sm text-purple-700 mt-2">部署和管理网站</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

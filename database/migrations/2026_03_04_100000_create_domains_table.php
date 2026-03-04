<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique()->comment('域名');
            $table->text('remark')->nullable()->comment('备注');
            $table->boolean('is_approved')->default(false)->comment('是否过审');
            $table->timestamp('ssl_expires_at')->nullable()->comment('证书过期时间');
            $table->date('domain_expires_at')->nullable()->comment('域名过期日期');
            $table->timestamps();

            $table->index('is_approved');
            $table->index('ssl_expires_at');
            $table->index('domain_expires_at');
        });

        Schema::table('websites', function (Blueprint $table) {
            $table->foreignId('domain_id')
                ->nullable()
                ->after('project_id')
                ->constrained('domains')
                ->nullOnDelete()
                ->comment('域名主表ID');

            $table->index(['domain_id', 'server_id', 'status'], 'websites_domain_id_server_status_index');
        });

        $this->backfillDomains();
    }

    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropIndex('websites_domain_id_server_status_index');
            $table->dropConstrainedForeignId('domain_id');
        });

        Schema::dropIfExists('domains');
    }

    private function backfillDomains(): void
    {
        $now = now();

        $domains = DB::table('websites')
            ->whereNotNull('domain')
            ->where('domain', '!=', '')
            ->select('domain')
            ->distinct()
            ->pluck('domain')
            ->map(static function (string $domain) use ($now): array {
                return [
                    'name' => $domain,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->values()
            ->all();

        if (!empty($domains)) {
            DB::table('domains')->insert($domains);
        }

        DB::statement("
            UPDATE websites
            INNER JOIN domains ON domains.name = websites.domain
            SET websites.domain_id = domains.id
            WHERE websites.domain IS NOT NULL AND websites.domain != ''
        ");
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('marketplace_notices', 'scope')) {
            Schema::table('marketplace_notices', fn (Blueprint $table) => $table->string('scope', 20)->default('marketplace'));
        }
        Schema::table('marketplace_notices', function (Blueprint $table) {
            $table->unique(['user_id', 'scope', 'event_key'], 'marketplace_notice_scope_unique');
            $table->index(['user_id', 'scope', 'read_at'], 'marketplace_notice_inbox_index');
        });
        Schema::table('marketplace_notices', fn (Blueprint $table) => $table->dropUnique(['user_id', 'event_key']));
        DB::table('marketplace_notices')->where('path', 'like', '/admin/%')->update(['scope' => 'admin']);
        DB::table('marketplace_notices as n')->join('users as u', 'u.id', '=', 'n.user_id')
            ->where('u.role', 'admin')->where('n.path', 'like', '/pesanan/%/penyelesaian')
            ->select('n.*')->orderBy('n.id')->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    if (!preg_match('~^/pesanan/(\d+)/penyelesaian$~', $row->path, $match)) continue;
                    $participant = DB::table('orders')->where('id', $match[1])->where('user_id', $row->user_id)->exists()
                        || DB::table('order_items')->where('order_id', $match[1])->where('seller_id', $row->user_id)->exists();
                    if ($participant) {
                        $copy = (array) $row;
                        unset($copy['id']);
                        $copy['scope'] = 'admin';
                        DB::table('marketplace_notices')->insertOrIgnore($copy);
                    } else {
                        DB::table('marketplace_notices')->where('id', $row->id)->update(['scope' => 'admin']);
                    }
                }
            }, 'n.id', 'id');
    }

    public function down(): void
    {
        if (DB::table('marketplace_notices')->select('user_id', 'event_key')->groupBy('user_id', 'event_key')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Gabungkan notifikasi duplikat antar-inbox sebelum rollback.');
        }
        Schema::table('marketplace_notices', fn (Blueprint $table) => $table->unique(['user_id', 'event_key']));
        Schema::table('marketplace_notices', function (Blueprint $table) {
            $table->dropIndex('marketplace_notice_inbox_index');
            $table->dropUnique('marketplace_notice_scope_unique');
            $table->dropColumn('scope');
        });
    }
};

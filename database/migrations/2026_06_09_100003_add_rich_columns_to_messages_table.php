<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->foreignId('broadcast_id')->nullable()->after('device_id')
                ->constrained()->nullOnDelete();
            $table->string('media_url', 2048)->nullable()->after('body');
            $table->string('mime')->nullable()->after('media_url');
            $table->string('filename')->nullable()->after('mime');
            $table->decimal('latitude', 10, 7)->nullable()->after('filename');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->json('meta')->nullable()->after('longitude');
            $table->timestamp('delivered_at')->nullable()->after('wa_message_id');
            $table->timestamp('read_at')->nullable()->after('delivered_at');

            $table->index('wa_message_id');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('broadcast_id');
            $table->dropIndex(['wa_message_id']);
            $table->dropColumn([
                'media_url', 'mime', 'filename', 'latitude', 'longitude',
                'meta', 'delivered_at', 'read_at',
            ]);
        });
    }
};

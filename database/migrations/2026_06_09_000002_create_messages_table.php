<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->string('direction'); // in | out
            $table->string('from')->nullable();
            $table->string('to')->nullable();
            $table->string('type')->default('text');
            $table->text('body')->nullable();
            $table->string('status')->default('pending'); // pending | sent | failed | received
            $table->string('wa_message_id')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};

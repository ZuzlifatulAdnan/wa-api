<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();

            // Message template — supports {name} and {column} placeholders.
            $table->string('type')->default('text'); // text|image|video|audio|document|location
            $table->text('message')->nullable();
            $table->string('media_url', 2048)->nullable();
            $table->string('filename')->nullable();
            $table->string('mimetype')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Anti-ban pacing: random pause between each send, in seconds.
            $table->unsignedInteger('delay_min')->default(3);
            $table->unsignedInteger('delay_max')->default(8);

            // queued|scheduled|processing|completed|canceled|failed
            $table->string('status')->default('queued');
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->unsignedInteger('failed')->default(0);

            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcasts');
    }
};

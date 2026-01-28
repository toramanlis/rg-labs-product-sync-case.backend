<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\SyncLog as Source;

return new class extends Migration
{
    public const TABLE_NAME = 'sync_logs';

    public function getSource(): string
    {
        return Source::class;
    }

    public function tableUp(Blueprint $table): void
    {
        $table->id();
        $table->foreignId('provider_id')->constrained('providers');
        $table->char('sync_key', 36);
        $table->enum('job_type', ['bulk', 'single']);
        $table->unsignedTinyInteger('job_status');
        $table->enum('log_level', ['Debug', 'Info', 'Notice', 'Warning', 'Error', 'Critical', 'Alert', 'Emergency']);
        $table->timestamp('started_at')->index()->nullable();
        $table->timestamp('completed_at')->nullable();
        $table->text('error_message')->nullable();
        $table->text('error_trace')->nullable();
        $table->json('metadata')->nullable();
        $table->timestamps();
        $table->softDeletes();

        $table->index(['provider_id', 'job_type']);
        $table->index(['sync_key', 'log_level']);
    }

    public function up(): void
    {
        Schema::create(static::TABLE_NAME, function (Blueprint $table) {
            $this->tableUp($table);
        });
    }

    public function down(): void
    {
        Schema::drop(static::TABLE_NAME);
    }
};

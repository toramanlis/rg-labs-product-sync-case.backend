<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\SyncLogProduct as Source;

return new class () extends Migration {
    public const TABLE_NAME = 'sync_log_product';

    public function getSource(): string
    {
        return Source::class;
    }

    public function tableUp(Blueprint $table): void
    {
        $table->id();
        $table->foreignId('sync_log_id')->constrained('sync_logs');
        $table->bigInteger('product_id')->nullable()->unsigned();
        $table->string('external_id', 16);

        $table->index(['sync_log_id', 'product_id']);
        $table->index(['sync_log_id', 'external_id']);
        $table->foreign('product_id')->on('products')->references('id');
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

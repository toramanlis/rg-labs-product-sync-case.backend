<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Product as Source;

return new class () extends Migration {
    public const TABLE_NAME = 'products';

    public function getSource(): string
    {
        return Source::class;
    }

    public function tableUp(Blueprint $table): void
    {
        $table->id();
        $table->foreignId('provider_id')->constrained('providers');
        $table->string('external_id', 16);
        $table->string('name', 500);
        $table->decimal('price', 10);
        $table->integer('stock');
        $table->text('description')->nullable();
        $table->char('data_hash', 64)->index();
        $table->timestamp('last_synced_at')->index()->nullable();
        $table->timestamps();
        $table->softDeletes();

        $table->unique(['provider_id', 'external_id']);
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

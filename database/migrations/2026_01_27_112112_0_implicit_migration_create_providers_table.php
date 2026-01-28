<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Provider as Source;

return new class () extends Migration {
    public const TABLE_NAME = 'providers';

    public function getSource(): string
    {
        return Source::class;
    }

    public function tableUp(Blueprint $table): void
    {
        $table->id();
        $table->string('type', 50);
        $table->string('name');
        $table->json('config');
        $table->boolean('is_active');
        $table->timestamps();
        $table->softDeletes();

        $table->index(['type', 'is_active']);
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

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partnerships')) {
            Schema::create('partnerships', function (Blueprint $table) {
                $table->id();
                $table->foreignId('province_id')->constrained('provinces')->cascadeOnDelete();
                $table->string('institution_name');
                $table->date('expiry_date')->nullable();
                $table->string('expiry_note')->nullable();
                $table->enum('contract_type', ['mou', 'moa', 'ia', 'pks', 'swakelola'])->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['province_id', 'is_active', 'expiry_date'], 'partnerships_province_active_expiry_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partnerships');
    }
};

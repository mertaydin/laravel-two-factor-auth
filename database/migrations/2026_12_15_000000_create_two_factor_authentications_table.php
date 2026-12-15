<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('two-factor-auth.table', 'two_factor_authentications'), function (Blueprint $table) {
            $table->id();
            $table->morphs('authenticatable');
            $table->text('secret')->nullable();
            $table->timestamp('enabled_at')->nullable();
            $table->json('recovery_codes')->nullable();
            $table->timestamps();

            $table->unique(['authenticatable_type', 'authenticatable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('two-factor-auth.table', 'two_factor_authentications'));
    }
};

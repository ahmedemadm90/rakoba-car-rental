<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->foreignId('branch_id')
                ->nullable()
                ->after('company_id')
                ->constrained()
                ->nullOnDelete();
            $table->index(['company_id', 'branch_id', 'incurred_on']);
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropIndex(['company_id', 'branch_id', 'incurred_on']);
            $table->dropConstrainedForeignId('branch_id');
        });
    }
};

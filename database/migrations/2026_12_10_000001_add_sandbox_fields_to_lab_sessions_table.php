<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_sessions', function (Blueprint $table): void {
            if (! Schema::hasColumn('lab_sessions', 'is_sandbox')) {
                $table->boolean('is_sandbox')->default(false)->index()->after('learning_mode');
            }
            if (! Schema::hasColumn('lab_sessions', 'sandbox_title')) {
                $table->string('sandbox_title', 160)->nullable()->after('is_sandbox');
            }
            if (! Schema::hasColumn('lab_sessions', 'sandbox_notes')) {
                $table->text('sandbox_notes')->nullable()->after('sandbox_title');
            }
            if (! Schema::hasColumn('lab_sessions', 'sandbox_template')) {
                $table->string('sandbox_template', 40)->nullable()->after('sandbox_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_sessions', function (Blueprint $table): void {
            $cols = array_values(array_filter(
                ['is_sandbox', 'sandbox_title', 'sandbox_notes', 'sandbox_template'],
                fn (string $c): bool => Schema::hasColumn('lab_sessions', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};

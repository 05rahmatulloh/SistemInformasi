<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alternatifs', function (Blueprint $t) {
            $t->index('prodi');
            $t->index('status_manual_narasumber');
        });
    }

    public function down(): void
    {
        Schema::table('alternatifs', function (Blueprint $t) {
            $t->dropIndex(['prodi']);
            $t->dropIndex(['status_manual_narasumber']);
        });
    }
};

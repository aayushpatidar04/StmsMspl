<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ticket_sequences', function (Blueprint $table) {
            $table->renameColumn('year', 'date_key');
            $table->unsignedInteger('date_key')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ticket_sequences', function (Blueprint $table) {
            $table->renameColumn('date_key', 'year');
            $table->unsignedSmallInteger('year')->change();
        });
    }
};

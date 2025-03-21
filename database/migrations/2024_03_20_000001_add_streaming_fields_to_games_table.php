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
        Schema::table('games', function (Blueprint $table) {
            $table->string('stream_id')->nullable()->after('analytics');
            $table->string('stream_url')->nullable()->after('stream_id');
            $table->string('stream_status')->nullable()->after('stream_url');
            $table->string('ingest_id')->nullable()->after('stream_status');
            $table->string('ingest_url')->nullable()->after('ingest_id');
            $table->string('ingest_status')->nullable()->after('ingest_url');

            $table->index(['stream_id']);
            $table->index(['stream_status']);
            $table->index(['ingest_id']);
            $table->index(['ingest_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropIndex(['stream_id']);
            $table->dropIndex(['stream_status']);
            $table->dropIndex(['ingest_id']);
            $table->dropIndex(['ingest_status']);

            $table->dropColumn([
                'stream_id',
                'stream_url',
                'stream_status',
                'ingest_id',
                'ingest_url',
                'ingest_status'
            ]);
        });
    }
}; 
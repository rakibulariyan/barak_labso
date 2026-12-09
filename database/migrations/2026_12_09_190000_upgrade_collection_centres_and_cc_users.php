<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_centres', function (Blueprint $table) {
            $table->string('code')->nullable()->unique()->after('id');
            $table->string('alternative_mobile')->nullable()->after('mobile');
            $table->string('state')->nullable()->after('email');
            $table->string('district')->nullable()->after('state');
            $table->string('police_station')->nullable()->after('district');
            $table->string('pincode', 20)->nullable()->after('police_station');
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('collection_centre_id')->nullable()->after('email')->constrained('collection_centres')->nullOnDelete();
            $table->string('account_type')->default('laboratory')->after('collection_centre_id');
            $table->string('mobile')->nullable()->after('account_type');
            $table->index(['account_type', 'collection_centre_id']);
        });

        // Backfill legacy centres deterministically. Codes are never generated from
        // a mutable count, so later deletes/deactivations cannot recycle a code.
        DB::table('collection_centres')->orderBy('id')->get()->each(function ($centre, $index) {
            DB::table('collection_centres')->where('id', $centre->id)->update([
                'code' => 'CC' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['collection_centre_id']);
            $table->dropIndex(['account_type', 'collection_centre_id']);
            $table->dropColumn(['collection_centre_id', 'account_type', 'mobile']);
        });
        Schema::table('collection_centres', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'alternative_mobile', 'state', 'district', 'police_station', 'pincode', 'deleted_at']);
        });
    }
};

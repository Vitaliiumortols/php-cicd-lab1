<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->index(['user_id', 'active']);
        });

        if (DB::table('products')->exists()) {
            $ownerId = DB::table('users')->where('role', 'admin')->value('id')
                ?? DB::table('users')->value('id');

            if (! $ownerId) {
                $ownerId = DB::table('users')->insertGetId([
                    'name' => 'Адміністратор iPhoneHub',
                    'email' => 'admin@iphonehub.test',
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('products')->whereNull('user_id')->update(['user_id' => $ownerId]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->boolean('active')->default(true)->index()->after('slug');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'active']);
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->dropColumn('active');
        });
    }
};

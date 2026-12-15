<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->string('bin', 20)->default('')->after('description');
            $table->unsignedInteger('qty')->default(0)->after('bin');
            $table->string('unit', 10)->nullable()->after('qty');
            $table->string('category', 20)->default('other')->after('unit')->index();
            $table->index('description');
            $table->index('part_number');
            $table->unique(['part_number', 'bin']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action', 20);          // ditambahkan | dihapus | diubah | diimpor
            $table->string('part_number')->nullable();
            $table->string('part_name')->nullable();
            $table->string('detail')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('username'));
        Schema::table('parts', function (Blueprint $table) {
            $table->dropUnique(['part_number', 'bin']);
            $table->dropIndex(['description']);
            $table->dropIndex(['part_number']);
            $table->dropColumn(['bin', 'qty', 'unit', 'category']);
        });
    }
};

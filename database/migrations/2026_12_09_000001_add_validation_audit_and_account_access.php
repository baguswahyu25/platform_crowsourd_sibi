<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('account_access_version')->default(0);
        });

        Schema::table('datasets', function (Blueprint $table) {
            $table->boolean('requires_layered_validation')->default(false);
        });

        Schema::create('initial_validation_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('dataset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category_id')->index();
            $table->string('sign_label');
            $table->string('status')->index();
            $table->json('indicators')->nullable();
            $table->json('failure_reasons')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('initial_validation_attempts');
        Schema::table('datasets', fn (Blueprint $table) => $table->dropColumn('requires_layered_validation'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('account_access_version'));
    }
};

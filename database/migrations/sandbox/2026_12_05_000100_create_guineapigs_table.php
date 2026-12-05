<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// RBAC test subject. Only loaded in the local and testing environments (see AppServiceProvider).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guineapigs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guineapigs');
    }
};

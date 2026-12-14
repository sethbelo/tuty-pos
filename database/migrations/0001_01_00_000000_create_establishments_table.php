<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('establishments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('legal_name')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('tax_id')->nullable();          // NIF / N° fiscal
            $table->string('registry_number')->nullable(); // RCCM / SIRET
            $table->string('currency', 10)->default('FC');
            $table->unsignedTinyInteger('currency_decimals')->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);  // % de taxe incluse dans les prix
            $table->string('logo_path')->nullable();
            $table->text('receipt_header')->nullable();
            $table->text('receipt_footer')->nullable();
            $table->text('receipt_legal')->nullable();     // mentions légales
            $table->string('receipt_format', 10)->default('80');
            $table->boolean('receipt_show_logo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('establishments');
    }
};

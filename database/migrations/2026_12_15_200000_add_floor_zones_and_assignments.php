<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Personnalisation de la salle zone par zone et affectation du personnel :
 * - une « salle » devient une zone (couleur, description, active ou non) ;
 * - une table a une forme et un ordre d'affichage ;
 * - zone_assignments : serveurs, serveuses (comptes du personnel ou non) et prestataires affectés à une zone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->string('description')->nullable()->after('name');
            $table->string('color', 20)->default('zinc')->after('description');
            $table->boolean('is_active')->default(true)->after('position');
        });

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->string('shape', 10)->default('square')->after('seats');
            $table->unsignedInteger('position')->default(0)->after('shape');
        });

        Schema::create('zone_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('establishment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('waiter'); // waiter | contractor
            $table->string('name')->nullable();            // personne sans compte (prestataire, extra…)
            $table->string('company')->nullable();         // société du prestataire
            $table->string('phone', 30)->nullable();
            $table->string('shift', 50)->nullable();       // ex. « Midi », « Soir », « Week-end »
            $table->string('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['establishment_id', 'room_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_assignments');
        Schema::table('dining_tables', fn (Blueprint $t) => $t->dropColumn(['shape', 'position']));
        Schema::table('rooms', fn (Blueprint $t) => $t->dropColumn(['description', 'color', 'is_active']));
    }
};

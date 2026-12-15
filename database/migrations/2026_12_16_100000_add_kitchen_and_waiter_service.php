<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Service en salle et cuisine :
 * - code-barres des articles (lecteur code-barres / QR) ;
 * - catégories « envoyées en cuisine » ;
 * - code PIN à 6 chiffres pour les serveurs, serveuses et la cuisine (e-mail facultatif) ;
 * - serveur·se de la commande, quantités déjà envoyées en cuisine ;
 * - bons de cuisine et leurs lignes, avec horodatage de chaque étape.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('barcode', 64)->nullable()->after('sku');
            $table->index(['establishment_id', 'barcode']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('sends_to_kitchen')->default(false)->after('color');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('pin_hash', 64)->nullable()->unique()->after('password');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('waiter_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('sent_quantity', 12, 3)->default(0)->after('quantity');
        });

        Schema::create('kitchen_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('establishment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('waiter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('number');
            $table->string('status', 20)->default('pending'); // pending | preparing | ready | served | rejected
            $table->string('note')->nullable();
            $table->string('reject_reason')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamps();
            $table->index(['establishment_id', 'status']);
        });

        Schema::create('kitchen_ticket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->decimal('quantity', 12, 3);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_ticket_items');
        Schema::dropIfExists('kitchen_tickets');
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('sent_quantity'));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('waiter_id');
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['pin_hash']);
            $t->dropColumn('pin_hash');
        });
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('sends_to_kitchen'));
        Schema::table('products', function (Blueprint $t) {
            $t->dropIndex(['establishment_id', 'barcode']);
            $t->dropColumn('barcode');
        });
    }
};

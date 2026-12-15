<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Panneau de paramètres : devise ISO et taux de change, permissions par rôle,
 * intégrations (API), réglages des factures et devis, préférences des utilisateurs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('establishments', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('CDF')->after('currency');
            $table->string('secondary_currency', 3)->nullable()->default('USD')->after('currency_decimals');
            // 1 unité de la devise secondaire (ex. 1 USD) = exchange_rate unités de la devise principale.
            $table->decimal('exchange_rate', 18, 6)->nullable()->after('secondary_currency');
            $table->string('exchange_rate_mode', 10)->default('manual')->after('exchange_rate');
            $table->timestamp('exchange_rate_updated_at')->nullable()->after('exchange_rate_mode');
            $table->boolean('show_secondary_currency')->default(false)->after('exchange_rate_updated_at');
            $table->boolean('accept_secondary_payments')->default(false)->after('show_secondary_currency');
            $table->json('role_permissions')->nullable();
            $table->text('integrations')->nullable(); // chiffré (clés d'API)
            $table->json('invoice_settings')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('job_title', 100)->nullable()->after('phone');
            $table->string('avatar_path')->nullable()->after('job_title');
            $table->json('permissions')->nullable()->after('role'); // null = permissions du rôle
            $table->json('preferences')->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            // Paiement reçu en devise secondaire (ex. 10 USD convertis au taux du jour).
            $table->string('currency', 3)->nullable()->after('reference');
            $table->decimal('foreign_amount', 14, 2)->nullable()->after('currency');
            $table->decimal('exchange_rate', 18, 6)->nullable()->after('foreign_amount');
        });

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('establishment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('base', 3);  // ex. USD
            $table->string('quote', 3); // ex. CDF
            $table->decimal('rate', 18, 6);
            $table->string('source', 20)->default('manual'); // manual | api
            $table->timestamps();
            $table->index(['establishment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['currency', 'foreign_amount', 'exchange_rate']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['job_title', 'avatar_path', 'permissions', 'preferences']);
        });

        Schema::table('establishments', function (Blueprint $table) {
            $table->dropColumn([
                'currency_code', 'secondary_currency', 'exchange_rate', 'exchange_rate_mode', 'exchange_rate_updated_at',
                'show_secondary_currency', 'accept_secondary_payments', 'role_permissions', 'integrations', 'invoice_settings',
            ]);
        });
    }
};

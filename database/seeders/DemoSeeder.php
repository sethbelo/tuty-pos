<?php

namespace Database\Seeders;

use App\Enums\AssignmentKind;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Establishment;
use App\Models\ExchangeRate;
use App\Models\Product;
use App\Models\Room;
use App\Models\User;
use App\Models\ZoneAssignment;
use App\Services\OrderService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Établissement de démonstration avec un compte par rôle, un catalogue,
 * un plan de salle, ~15 mois d'historique de ventes et l'activité du jour.
 *
 * Comptes (mot de passe « password ») :
 *  - admin@tuty.test   (administrateur)
 *  - gerant@tuty.test  (gérant)
 *  - caisse@tuty.test  (caissière)
 *  - caisse2@tuty.test (caissier)
 * Un second établissement (admin@terrasse.test) montre l'isolation des données.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $password = Hash::make('password');

        $demo = Establishment::create([
            'name' => 'Restaurant Le Baobab',
            'slug' => 'le-baobab',
            'legal_name' => 'Le Baobab SARL',
            'address' => '12, avenue du Commerce',
            'city' => 'Kinshasa',
            'phone' => '+243 81 000 00 00',
            'email' => 'contact@lebaobab.test',
            'tax_id' => 'A0000000X',
            'registry_number' => 'CD/KIN/RCCM/00-B-00000',
            'currency' => 'FC',
            'currency_code' => 'CDF',
            'currency_decimals' => 0,
            'tax_rate' => 16,
            // Taux de démonstration (fictif) : 1 USD = 2 850 FC, saisi à la main.
            'secondary_currency' => 'USD',
            'exchange_rate' => 2850,
            'exchange_rate_mode' => 'manual',
            'exchange_rate_updated_at' => now(),
            'show_secondary_currency' => true,
            'accept_secondary_payments' => true,
            'invoice_settings' => [
                'payment_terms' => 'Paiement à réception de la facture.',
                'bank_details' => "Banque de démonstration · Le Baobab SARL\nCompte n° 0000 0000 0000 · M-Pesa 081 000 00 00",
            ] + Establishment::INVOICE_DEFAULTS,
            'receipt_header' => 'Cuisine maison · Ouvert 7j/7 de 11h à 23h',
            'receipt_footer' => 'Merci de votre visite, à bientôt !',
            'receipt_legal' => 'Prix TTC, TVA 16 % incluse. Ce ticket fait office de reçu.',
            'receipt_format' => '80',
        ]);

        $admin = User::create(['establishment_id' => $demo->id, 'name' => 'Aline Mbuyi', 'email' => 'admin@tuty.test', 'password' => $password, 'role' => Role::Admin, 'email_verified_at' => now()]);
        $manager = User::create(['establishment_id' => $demo->id, 'name' => 'Patrick Kabongo', 'email' => 'gerant@tuty.test', 'password' => $password, 'role' => Role::Manager, 'email_verified_at' => now()]);
        $cashier = User::create(['establishment_id' => $demo->id, 'name' => 'Grâce Ilunga', 'email' => 'caisse@tuty.test', 'password' => $password, 'role' => Role::Cashier, 'email_verified_at' => now()]);
        ExchangeRate::create(['establishment_id' => $demo->id, 'user_id' => $admin->id, 'base' => 'USD', 'quote' => 'CDF', 'rate' => 2850, 'source' => 'manual']);
        $cashier2 = User::create(['establishment_id' => $demo->id, 'name' => 'Junior Tshibanda', 'email' => 'caisse2@tuty.test', 'password' => $password, 'role' => Role::Cashier, 'email_verified_at' => now()]);

        // Personnel de service : connexion par code PIN sur /service/code/le-baobab.
        $waiter = User::create(['establishment_id' => $demo->id, 'name' => 'Sarah Mukendi', 'password' => $password, 'role' => Role::Waiter, 'job_title' => 'Serveuse']);
        $waiter->forceFill(['pin_hash' => User::pinFingerprint($demo->id, '123456')])->save();
        $cook = User::create(['establishment_id' => $demo->id, 'name' => 'Cuisine Baobab', 'password' => $password, 'role' => Role::Kitchen, 'job_title' => 'Chef de cuisine']);
        $cook->forceFill(['pin_hash' => User::pinFingerprint($demo->id, '654321')])->save();

        $catalog = [
            ['Entrées', 'lime', [['Salade avocat', 6000], ['Soupe de légumes', 5000], ['Beignets haricots', 4000]]],
            ['Plats', 'orange', [['Poulet mayo', 15000], ['Poisson braisé', 18000], ['Liboké de poisson', 20000], ['Pondu & riz', 9000], ['Moambe poulet', 16000]]],
            ['Grillades', 'red', [['Brochettes de bœuf', 12000], ['Côtelettes de chèvre', 14000], ['Saucisses grillées', 8000]]],
            ['Accompagnements', 'amber', [['Frites', 4000], ['Bananes plantain', 4000], ['Chikwangue', 3000], ['Riz blanc', 3000]]],
            ['Desserts', 'pink', [['Salade de fruits', 5000], ['Gâteau maison', 6000], ['Glace 2 boules', 5000]]],
            ['Boissons fraîches', 'sky', [['Eau 50 cl', 1500], ['Soda 33 cl', 2500], ['Jus de gingembre', 3000], ['Jus de bissap', 3000]]],
            ['Bières', 'yellow', [['Primus 72 cl', 4000], ['Skol 65 cl', 4000], ['Heineken 33 cl', 5000], ['Tembo 65 cl', 4500]]],
            ['Vins & spiritueux', 'purple', [['Verre de vin rouge', 8000], ['Bouteille de vin', 45000], ['Whisky (verre)', 10000]]],
            ['Cafés', 'zinc', [['Café', 3000], ['Thé', 2500], ['Cappuccino', 5000]]],
        ];

        $products = [];
        foreach ($catalog as $i => [$catName, $color, $items]) {
            $category = Category::create([
                'establishment_id' => $demo->id, 'name' => $catName, 'color' => $color, 'position' => $i,
                'sends_to_kitchen' => in_array($catName, ['Entrées', 'Plats', 'Grillades', 'Accompagnements', 'Desserts'], true),
            ]);
            foreach ($items as [$name, $price]) {
                $isDrink = in_array($catName, ['Boissons fraîches', 'Bières', 'Vins & spiritueux']);
                $products[] = Product::create([
                    'establishment_id' => $demo->id,
                    'category_id' => $category->id,
                    'name' => $name,
                    'sku' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $name)), 0, 4)).'-'.(count($products) + 1),
                    // Codes-barres EAN-13 fictifs pour les boissons (scan à la douchette).
                    'barcode' => $isDrink ? '200000'.str_pad((string) (count($products) + 1), 6, '0', STR_PAD_LEFT).'0' : null,
                    'price' => $price,
                    'cost' => round($price * ($isDrink ? 0.55 : 0.35), -2),
                    'unit' => $isDrink ? 'bouteille' : 'portion',
                    'track_stock' => true,
                    'stock_quantity' => $isDrink ? mt_rand(30, 120) : mt_rand(15, 60),
                    'alert_threshold' => $isDrink ? 24 : 10,
                ]);
            }
        }
        // Quelques produits sous le seuil pour illustrer les alertes.
        $products[1]->update(['stock_quantity' => 4]);
        $products[22]->update(['stock_quantity' => 6]);

        $tables = [];
        $zones = [
            ['Salle principale', 'T', 8, 4, 'square', 'orange', 'Salle climatisée, côté cuisine'],
            ['Terrasse', 'E', 6, 4, 'round', 'emerald', 'En plein air, ouverte le soir'],
            ['Salon VIP', 'V', 3, 8, 'rect', 'violet', 'Sur réservation'],
        ];
        $rooms = [];
        foreach ($zones as $pos => [$roomName, $prefix, $count, $seats, $shape, $color, $description]) {
            $room = $rooms[] = Room::create(['establishment_id' => $demo->id, 'name' => $roomName, 'description' => $description, 'color' => $color, 'position' => $pos]);
            for ($n = 1; $n <= $count; $n++) {
                $tables[] = DiningTable::create(['establishment_id' => $demo->id, 'room_id' => $room->id, 'name' => $prefix.$n, 'seats' => $seats, 'shape' => $shape, 'position' => $n]);
            }
        }

        // Personnel affecté aux zones : serveurs du personnel et prestataires sans compte.
        ZoneAssignment::create(['establishment_id' => $demo->id, 'room_id' => $rooms[0]->id, 'user_id' => $cashier->id, 'kind' => AssignmentKind::Waiter, 'shift' => 'Midi']);
        ZoneAssignment::create(['establishment_id' => $demo->id, 'room_id' => $rooms[0]->id, 'user_id' => $cashier2->id, 'kind' => AssignmentKind::Waiter, 'shift' => 'Soir']);
        ZoneAssignment::create(['establishment_id' => $demo->id, 'room_id' => $rooms[1]->id, 'user_id' => $waiter->id, 'kind' => AssignmentKind::Waiter, 'shift' => 'Soir']);
        ZoneAssignment::create(['establishment_id' => $demo->id, 'room_id' => $rooms[2]->id, 'name' => 'Dieudonné Kasongo', 'company' => 'Élite Service', 'kind' => AssignmentKind::Contractor, 'shift' => 'Week-end']);

        $this->seedHistory($demo, [$cashier, $cashier2, $manager], $products, $tables);
        $this->seedToday($demo, $cashier, $cashier2, $products, $tables);

        // Second établissement : données totalement séparées.
        $other = Establishment::create(['name' => 'Bar La Terrasse', 'slug' => 'la-terrasse', 'currency' => 'FC', 'receipt_footer' => 'À la prochaine !']);
        User::create(['establishment_id' => $other->id, 'name' => 'Admin Terrasse', 'email' => 'admin@terrasse.test', 'password' => $password, 'role' => Role::Admin, 'email_verified_at' => now()]);
        $cat = Category::create(['establishment_id' => $other->id, 'name' => 'Cocktails', 'color' => 'teal']);
        Product::create(['establishment_id' => $other->id, 'category_id' => $cat->id, 'name' => 'Mojito', 'price' => 9000, 'cost' => 3000, 'stock_quantity' => 40, 'alert_threshold' => 5]);
        $room = Room::create(['establishment_id' => $other->id, 'name' => 'Comptoir']);
        DiningTable::create(['establishment_id' => $other->id, 'room_id' => $room->id, 'name' => 'C1', 'seats' => 2]);
    }

    /** Historique de ventes clôturées et payées (insertion en masse, sans mouvements de stock). */
    private function seedHistory(Establishment $est, array $staff, array $products, array $tables): void
    {
        $start = CarbonImmutable::today()->subMonths(15)->startOfMonth();
        $end = CarbonImmutable::yesterday();
        $number = 0;
        $methods = [PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::MobileMoney, PaymentMethod::MobileMoney, PaymentMethod::Card, PaymentMethod::Transfer];

        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            // Croissance progressive et pic du week-end.
            $growth = 1 + $start->diffInDays($day) / 600;
            $base = $day->isWeekend() ? 14 : 8;
            $count = (int) round(mt_rand($base - 3, $base + 4) * $growth);

            $orders = $items = $payments = [];
            for ($i = 0; $i < $count; $i++) {
                $number++;
                $openedAt = $day->setTime(mt_rand(11, 22), mt_rand(0, 59));
                $closedAt = $openedAt->addMinutes(mt_rand(15, 90));
                $user = $staff[array_rand($staff)];
                $table = mt_rand(1, 10) <= 8 ? $tables[array_rand($tables)] : null;
                $lines = [];
                $total = 0;
                foreach ((array) array_rand($products, mt_rand(1, 5)) as $idx) {
                    $p = $products[$idx];
                    $q = mt_rand(1, 3);
                    $lines[] = [$p, $q];
                    $total += $q * (float) $p->price;
                }
                $orders[] = [
                    'establishment_id' => $est->id, 'number' => $number, 'dining_table_id' => $table?->id, 'user_id' => $user->id,
                    'type' => $table ? OrderType::DineIn->value : OrderType::Takeaway->value, 'status' => 'closed', 'payment_status' => 'paid',
                    'subtotal' => $total, 'discount' => 0, 'tax_amount' => round($total * 16 / 116), 'total' => $total, 'amount_paid' => $total,
                    'closed_at' => $closedAt, 'created_at' => $openedAt, 'updated_at' => $closedAt,
                ];
                $items[$number] = $lines;
                $payments[$number] = [$methods[array_rand($methods)], $total, $user->id, $closedAt];
            }

            if (! $orders) {
                continue;
            }
            DB::table('orders')->insert($orders);
            $ids = DB::table('orders')->where('establishment_id', $est->id)->whereIn('number', array_keys($items))->pluck('id', 'number');

            $itemRows = $paymentRows = [];
            foreach ($items as $num => $lines) {
                foreach ($lines as [$p, $q]) {
                    $itemRows[] = ['order_id' => $ids[$num], 'product_id' => $p->id, 'name' => $p->name, 'unit_price' => $p->price, 'quantity' => $q, 'total' => $q * (float) $p->price, 'created_at' => $payments[$num][3], 'updated_at' => $payments[$num][3]];
                }
                [$method, $amount, $userId, $at] = $payments[$num];
                $paymentRows[] = ['establishment_id' => $est->id, 'order_id' => $ids[$num], 'user_id' => $userId, 'method' => $method->value, 'amount' => $amount, 'tendered' => $method === PaymentMethod::Cash ? $amount : null, 'change' => 0, 'created_at' => $at, 'updated_at' => $at];
            }
            DB::table('order_items')->insert($itemRows);
            DB::table('payments')->insert($paymentRows);
        }
    }

    /** Activité du jour, créée via le service métier (stock, sessions de caisse…). */
    private function seedToday(Establishment $est, User $cashier, User $cashier2, array $products, array $tables): void
    {
        $service = app(OrderService::class);

        Auth::setUser($cashier);
        $session = $service->openCashSession($cashier, 50000);
        $session->update(['opened_at' => now()->setTime(10, 30)]);

        // Ventes déjà réglées aujourd'hui.
        foreach ([[PaymentMethod::Cash, 0], [PaymentMethod::MobileMoney, 3], [PaymentMethod::Card, 5]] as [$method, $t]) {
            $order = $service->open($cashier, $tables[$t]);
            $service->addProduct($order, $products[4], 2);
            $service->addProduct($order, $products[17], 2);
            $service->addProduct($order, $products[22], 1);
            $service->pay($order, $cashier, $method, $method === PaymentMethod::Cash ? (float) $order->fresh()->total + 2000 : (float) $order->fresh()->total);
        }

        // Paiement partiel puis clôture avec solde (à régler plus tard).
        $partial = $service->open($cashier, null, OrderType::Takeaway);
        $service->addProduct($partial, $products[5], 3);
        $service->pay($partial, $cashier, PaymentMethod::Cash, 20000);
        $service->close($partial->fresh(), $cashier);

        // Commande clôturée sans paiement (client en compte).
        $unpaid = $service->open($cashier, null, OrderType::Takeaway);
        $unpaid->update(['customer_name' => 'M. Lukusa (compte)']);
        $service->addProduct($unpaid, $products[8], 2);
        $service->close($unpaid->fresh(), $cashier);

        // Tables actuellement occupées.
        foreach ([1, 9, 14] as $t) {
            $order = $service->open($cashier, $tables[$t]);
            $service->addProduct($order, $products[mt_rand(3, 10)], mt_rand(1, 3));
            $service->addProduct($order, $products[mt_rand(18, 25)], mt_rand(1, 4));
        }

        // Session de caisse clôturée hier pour le second caissier.
        Auth::setUser($cashier2);
        $yesterday = $service->openCashSession($cashier2, 30000);
        $yesterday->update(['opened_at' => now()->subDay()->setTime(11, 0)]);
        $service->closeCashSession($yesterday, 29500, 'Pièce de 500 manquante.');
        $yesterday->update(['closed_at' => now()->subDay()->setTime(23, 15)]);

        Auth::logout();
    }
}

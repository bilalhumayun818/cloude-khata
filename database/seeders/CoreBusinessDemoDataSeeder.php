<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

class CoreBusinessDemoDataSeeder extends Seeder
{
    private const RECORDS_PER_AREA = 10;

    private $columns = [];

    public function run($businessId = null)
    {
        if (empty($businessId) || ! is_numeric($businessId) || (int) $businessId < 1) {
            throw new InvalidArgumentException('A valid existing business ID is required. Run demo:seed-core <business_id>.');
        }

        return DB::transaction(function () use ($businessId) {
            $business = DB::table('business')->where('id', (int) $businessId)->first();
            if (empty($business)) {
                throw new InvalidArgumentException('Business '.$businessId.' does not exist.');
            }

            $creatorId = $business->owner_id;
            if (empty($creatorId) || ! DB::table('users')->where('id', $creatorId)->exists()) {
                throw new RuntimeException('The selected business has no existing owner user to attribute demo records to.');
            }

            $location = DB::table('business_locations')
                ->where('business_id', $businessId)
                ->where('is_active', 1)
                ->orderBy('id')
                ->first();

            if (empty($location)) {
                throw new RuntimeException('The selected business needs at least one active location before demo data can be seeded.');
            }

            $now = now()->toDateTimeString();
            $units = $this->seedUnits($businessId, $creatorId, $now);
            $brands = $this->seedBrands($businessId, $creatorId, $now);
            $categories = $this->seedCategories($businessId, $creatorId, $now);
            $taxRates = $this->seedTaxRates($businessId, $creatorId, $now);
            $customerGroups = $this->seedCustomerGroups($businessId, $creatorId, $now);
            $expenseCategories = $this->seedExpenseCategories($businessId, $now);
            $contacts = $this->seedContacts($businessId, $creatorId, $customerGroups, $now);
            $accounts = $this->seedAccounts($businessId, $creatorId, $now);
            $products = $this->seedProducts(
                $businessId,
                $creatorId,
                $location->id,
                $units,
                $brands,
                $categories,
                $taxRates,
                $now
            );
            $supportingData = $this->seedSupportingBusinessData(
                $businessId,
                $creatorId,
                $location->id,
                $contacts,
                $products,
                $now
            );
            $workflowData = $this->seedUnprocessedWorkflows(
                $businessId,
                $creatorId,
                $location->id,
                $contacts,
                $products,
                $now
            );

            $purchaseCount = $this->seedPurchases(
                $businessId,
                $creatorId,
                $location->id,
                $contacts['suppliers'],
                $products,
                $accounts,
                $now
            );
            $stockAdjustmentCount = $this->seedStockAdjustments(
                $businessId,
                $creatorId,
                $location->id,
                $products,
                $now
            );
            $activeLocations = DB::table('business_locations')
                ->where('business_id', $businessId)
                ->where('is_active', 1)
                ->orderBy('id')
                ->limit(2)
                ->get();
            $stockTransferCount = $activeLocations->count() === 2
                ? $this->seedStockTransfers(
                    $businessId,
                    $creatorId,
                    $activeLocations[0]->id,
                    $activeLocations[1]->id,
                    $products,
                    $now
                )
                : 0;
            $saleCount = $this->seedSales(
                $businessId,
                $creatorId,
                $location->id,
                $contacts['customers'],
                $products,
                $accounts,
                $now
            );
            $expenseCount = $this->seedExpenses(
                $businessId,
                $creatorId,
                $location->id,
                $expenseCategories,
                $accounts,
                $now
            );
            $dashboardCounts = $this->seedDashboardSummaryTransactions(
                $businessId,
                $creatorId,
                $location->id,
                $contacts['customers'],
                $contacts['suppliers'],
                $products,
                $now
            );

            return array_merge([
                'units' => count($units),
                'brands' => count($brands),
                'categories' => count($categories),
                'tax_rates' => count($taxRates),
                'customer_groups' => count($customerGroups),
                'suppliers' => count($contacts['suppliers']),
                'customers' => count($contacts['customers']),
                'expense_categories' => count($expenseCategories),
                'accounts' => count($accounts),
                'products' => count($products),
                'purchases' => $purchaseCount + $dashboardCounts['purchases_due'],
                'sales' => $saleCount + $dashboardCounts['sales_due'],
                'stock_adjustments' => $stockAdjustmentCount,
                'stock_transfers' => $stockTransferCount,
                'expenses' => $expenseCount,
            ], $supportingData, $workflowData, $dashboardCounts);
        });
    }

    public function runForAll()
    {
        $businessIds = DB::table('business')->orderBy('id')->pluck('id');
        if ($businessIds->isEmpty()) {
            throw new RuntimeException('No existing businesses were found to seed.');
        }

        return DB::transaction(function () use ($businessIds) {
            $summaries = [];
            foreach ($businessIds as $businessId) {
                $summaries[$businessId] = $this->run($businessId);
            }

            return $summaries;
        });
    }

    private function seedUnits($businessId, $creatorId, $now)
    {
        $definitions = [
            ['Piece', 'pc', false],
            ['Box', 'box', false],
            ['Kilogram', 'kg', true],
            ['Gram', 'g', true],
            ['Litre', 'L', true],
            ['Millilitre', 'mL', true],
            ['Pack', 'pk', false],
            ['Dozen', 'dz', false],
            ['Metre', 'm', true],
            ['Pair', 'pr', false],
        ];
        $records = [];

        foreach ($definitions as $index => $definition) {
            $records[] = $this->ensureRecord('units', [
                'business_id' => $businessId,
                'actual_name' => 'Demo '.$definition[0],
            ], [
                'short_name' => 'd'.$definition[1],
                'allow_decimal' => $definition[2],
                'created_by' => $creatorId,
                'base_unit_id' => null,
                'base_unit_multiplier' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $records;
    }

    private function seedBrands($businessId, $creatorId, $now)
    {
        $records = [];
        for ($index = 1; $index <= self::RECORDS_PER_AREA; $index++) {
            $records[] = $this->ensureRecord('brands', [
                'business_id' => $businessId,
                'name' => sprintf('Demo Brand %02d', $index),
            ], [
                'description' => 'Sample brand created by the core demo seeder.',
                'created_by' => $creatorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $records;
    }

    private function seedCategories($businessId, $creatorId, $now)
    {
        $records = [];
        for ($index = 1; $index <= self::RECORDS_PER_AREA; $index++) {
            $records[] = $this->ensureRecord('categories', [
                'business_id' => $businessId,
                'name' => sprintf('Demo Category %02d', $index),
            ], [
                'short_code' => sprintf('DMC%02d', $index),
                'parent_id' => 0,
                'created_by' => $creatorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $records;
    }

    private function seedTaxRates($businessId, $creatorId, $now)
    {
        $amounts = [0, 3, 5, 7.5, 10, 12, 15, 18, 20, 25];
        $records = [];

        foreach ($amounts as $index => $amount) {
            $records[] = $this->ensureRecord('tax_rates', [
                'business_id' => $businessId,
                'name' => sprintf('Demo Tax %02d', $index + 1),
            ], [
                'amount' => $amount,
                'is_tax_group' => 0,
                'created_by' => $creatorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $records;
    }

    private function seedCustomerGroups($businessId, $creatorId, $now)
    {
        $records = [];
        for ($index = 1; $index <= self::RECORDS_PER_AREA; $index++) {
            $records[] = $this->ensureRecord('customer_groups', [
                'business_id' => $businessId,
                'name' => sprintf('Demo Customer Group %02d', $index),
            ], [
                'amount' => ($index % 4) * 2.5,
                'created_by' => $creatorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $records;
    }

    private function seedExpenseCategories($businessId, $now)
    {
        $names = [
            'Demo Rent',
            'Demo Utilities',
            'Demo Transport',
            'Demo Supplies',
            'Demo Internet',
            'Demo Repairs',
            'Demo Packaging',
            'Demo Marketing',
            'Demo Cleaning',
            'Demo Other',
        ];
        $records = [];

        foreach ($names as $name) {
            $records[] = $this->ensureRecord('expense_categories', [
                'business_id' => $businessId,
                'name' => $name,
            ], [
                'code' => strtoupper(substr(str_replace(' ', '', $name), 0, 8)),
                'parent_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $records;
    }

    private function seedContacts($businessId, $creatorId, array $customerGroups, $now)
    {
        $suppliers = [];
        $customers = [];

        for ($index = 1; $index <= self::RECORDS_PER_AREA; $index++) {
            $supplierName = sprintf('Demo Supplier %02d', $index);
            $suppliers[] = $this->ensureRecord('contacts', [
                'business_id' => $businessId,
                'type' => 'supplier',
                'name' => $supplierName,
            ], [
                'supplier_business_name' => sprintf('Demo Supply Co. %02d', $index),
                'contact_id' => sprintf('DMSUP%03d', $index),
                'mobile' => sprintf('555010%04d', $index),
                'email' => sprintf('supplier%02d@example.test', $index),
                'contact_status' => 'active',
                'created_by' => $creatorId,
                'is_default' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $customerName = sprintf('Demo Customer %02d', $index);
            $customers[] = $this->ensureRecord('contacts', [
                'business_id' => $businessId,
                'type' => 'customer',
                'name' => $customerName,
            ], [
                'contact_id' => sprintf('DMCUS%03d', $index),
                'mobile' => sprintf('555011%04d', $index),
                'email' => sprintf('customer%02d@example.test', $index),
                'contact_status' => 'active',
                'customer_group_id' => $customerGroups[$index - 1]->id,
                'created_by' => $creatorId,
                'is_default' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return ['suppliers' => $suppliers, 'customers' => $customers];
    }

    private function seedAccounts($businessId, $creatorId, $now)
    {
        $records = [];
        for ($index = 1; $index <= self::RECORDS_PER_AREA; $index++) {
            $account = $this->ensureRecord('accounts', [
                'business_id' => $businessId,
                'name' => sprintf('Demo Account %02d', $index),
            ], [
                'account_number' => sprintf('DEMO-%04d', $index),
                'account_type' => 'saving_current',
                'note' => 'Sample account created by the core demo seeder.',
                'created_by' => $creatorId,
                'is_closed' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $records[] = $account;

            $openingBalanceExists = DB::table('account_transactions')
                ->where('account_id', $account->id)
                ->where('sub_type', 'opening_balance')
                ->where('note', 'CORE_DEMO_SEED_OPENING')
                ->exists();

            if (! $openingBalanceExists) {
                $this->insertRecord('account_transactions', [
                    'account_id' => $account->id,
                    'type' => 'credit',
                    'sub_type' => 'opening_balance',
                    'amount' => 1000,
                    'reff_no' => sprintf('DEMO-OPEN-%02d', $index),
                    'operation_date' => $now,
                    'created_by' => $creatorId,
                    'note' => 'CORE_DEMO_SEED_OPENING',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        return $records;
    }

    private function seedProducts($businessId, $creatorId, $locationId, array $units, array $brands, array $categories, array $taxRates, $now)
    {
        $names = [
            'Demo Notebook',
            'Demo Ballpoint Pen',
            'Demo Desk Lamp',
            'Demo Coffee Mug',
            'Demo USB Cable',
            'Demo Water Bottle',
            'Demo Storage Box',
            'Demo Hand Soap',
            'Demo Phone Stand',
            'Demo Tote Bag',
        ];
        $records = [];

        foreach ($names as $offset => $name) {
            $index = $offset + 1;
            $sku = sprintf('CKDEMO-SKU-%03d', $index);
            $taxRate = $taxRates[$offset];
            $purchasePrice = 10 + ($index * 2);
            $sellPrice = $purchasePrice * 1.5;

            $product = $this->ensureRecord('products', [
                'business_id' => $businessId,
                'sku' => $sku,
            ], [
                'name' => $name,
                'type' => 'single',
                'unit_id' => $units[$offset]->id,
                'brand_id' => $brands[$offset]->id,
                'category_id' => $categories[$offset]->id,
                'sub_category_id' => null,
                'tax' => $taxRate->id,
                'tax_type' => 'exclusive',
                'enable_stock' => 1,
                'alert_quantity' => 5,
                'barcode_type' => 'C128',
                'created_by' => $creatorId,
                'is_inactive' => 0,
                'not_for_selling' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $productVariation = $this->ensureRecord('product_variations', [
                'product_id' => $product->id,
                'name' => 'DUMMY',
            ], [
                'is_dummy' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $variation = $this->ensureRecord('variations', [
                'product_id' => $product->id,
                'sub_sku' => $sku,
            ], [
                'name' => 'DUMMY',
                'product_variation_id' => $productVariation->id,
                'default_purchase_price' => $purchasePrice,
                'dpp_inc_tax' => $purchasePrice * (1 + ($taxRate->amount / 100)),
                'profit_percent' => 50,
                'default_sell_price' => $sellPrice,
                'sell_price_inc_tax' => $sellPrice * (1 + ($taxRate->amount / 100)),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->ensurePivot('product_locations', [
                'product_id' => $product->id,
                'location_id' => $locationId,
            ], $now);

            $this->ensureRecord('variation_location_details', [
                'variation_id' => $variation->id,
                'location_id' => $locationId,
            ], [
                'product_id' => $product->id,
                'product_variation_id' => $productVariation->id,
                'qty_available' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $records[] = (object) [
                'product' => $product,
                'variation' => $variation,
                'tax_rate' => $taxRate,
                'purchase_price' => $purchasePrice,
                'sell_price' => $sellPrice,
            ];
        }

        return $records;
    }

    private function seedSupportingBusinessData($businessId, $creatorId, $locationId, array $contacts, array $products, $now)
    {
        $warranties = $this->seedWarranties($businessId, $now);
        $priceGroups = $this->seedSellingPriceGroups($businessId, $products, $now);
        $serviceTypes = $this->seedTypesOfService($businessId, $now);
        $tables = $this->seedRestaurantTables($businessId, $creatorId, $locationId, $now);

        return [
            'warranties' => $warranties,
            'selling_price_groups' => count($priceGroups['groups']),
            'selling_price_group_prices' => $priceGroups['prices'],
            'types_of_service' => $serviceTypes,
            'restaurant_tables' => count($tables),
            'bookings' => $this->seedBookings($businessId, $creatorId, $locationId, $contacts['customers'], $tables),
            'notification_templates' => $this->seedNotificationTemplates($businessId, $now),
            'inactive_discounts' => $this->seedInactiveDiscounts($businessId, $locationId, $products, $now),
            'product_racks' => $this->seedProductRacks($businessId, $locationId, $products, $now),
        ];
    }

    private function seedWarranties($businessId, $now)
    {
        $durations = [
            [7, 'days'],
            [14, 'days'],
            [30, 'days'],
            [60, 'days'],
            [90, 'days'],
            [6, 'months'],
            [12, 'months'],
            [24, 'months'],
            [3, 'years'],
            [5, 'years'],
        ];

        foreach ($durations as $offset => $duration) {
            $index = $offset + 1;
            $this->ensureRecord('warranties', [
                'business_id' => $businessId,
                'name' => sprintf('Demo Warranty %02d', $index),
            ], [
                'description' => 'Sample warranty option created by the core demo seeder.',
                'duration' => $duration[0],
                'duration_type' => $duration[1],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return count($durations);
    }

    private function seedSellingPriceGroups($businessId, array $products, $now)
    {
        $groups = [];
        $priceCount = 0;

        for ($index = 1; $index <= self::RECORDS_PER_AREA; $index++) {
            $group = $this->ensureRecord('selling_price_groups', [
                'business_id' => $businessId,
                'name' => sprintf('Demo Price Group %02d', $index),
            ], [
                'description' => 'Sample price list created by the core demo seeder.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $groups[] = $group;

            foreach ($products as $item) {
                $this->ensureRecord('variation_group_prices', [
                    'variation_id' => $item->variation->id,
                    'price_group_id' => $group->id,
                ], [
                    'price_inc_tax' => $item->variation->sell_price_inc_tax + $index,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $priceCount++;
            }
        }

        return ['groups' => $groups, 'prices' => $priceCount];
    }

    private function seedTypesOfService($businessId, $now)
    {
        $names = [
            'Demo Pickup',
            'Demo Delivery',
            'Demo Dine In',
            'Demo Takeaway',
            'Demo Curbside',
            'Demo Catering',
            'Demo Express',
            'Demo Standard',
            'Demo Priority',
            'Demo Collection',
        ];

        foreach ($names as $name) {
            $this->ensureRecord('types_of_services', [
                'business_id' => $businessId,
                'name' => $name,
            ], [
                'description' => 'Sample service option created by the core demo seeder.',
                'location_price_group' => json_encode([]),
                'packing_charge' => 0,
                'packing_charge_type' => 'fixed',
                'enable_custom_fields' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return count($names);
    }

    private function seedRestaurantTables($businessId, $creatorId, $locationId, $now)
    {
        $tables = [];
        for ($index = 1; $index <= self::RECORDS_PER_AREA; $index++) {
            $tables[] = $this->ensureRecord('res_tables', [
                'business_id' => $businessId,
                'location_id' => $locationId,
                'name' => sprintf('Demo Table %02d', $index),
            ], [
                'description' => 'Sample restaurant table created by the core demo seeder.',
                'created_by' => $creatorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $tables;
    }

    private function seedBookings($businessId, $creatorId, $locationId, array $customers, array $tables)
    {
        for ($offset = 0; $offset < self::RECORDS_PER_AREA; $offset++) {
            $index = $offset + 1;
            $start = now()->subDays($index);
            $this->ensureRecord('bookings', [
                'business_id' => $businessId,
                'booking_note' => sprintf('CORE_DEMO_SEED_BOOKING_%02d', $index),
            ], [
                'contact_id' => $customers[$offset]->id,
                'waiter_id' => null,
                'table_id' => $tables[$offset]->id,
                'correspondent_id' => null,
                'location_id' => $locationId,
                'booking_start' => $start->toDateTimeString(),
                'booking_end' => $start->copy()->addHour()->toDateTimeString(),
                'created_by' => $creatorId,
                'booking_status' => $index % 2 === 0 ? 'cancelled' : 'completed',
                'created_at' => $start->toDateTimeString(),
                'updated_at' => $start->toDateTimeString(),
            ]);
        }

        return self::RECORDS_PER_AREA;
    }

    private function seedNotificationTemplates($businessId, $now)
    {
        $templates = \App\NotificationTemplate::defaultNotificationTemplates($businessId);

        foreach ($templates as $template) {
            $values = array_diff_key($template, array_flip(['business_id', 'template_for']));
            $this->ensureRecord('notification_templates', [
                'business_id' => $businessId,
                'template_for' => $template['template_for'],
            ], array_merge($values, [
                'auto_send' => 0,
                'auto_send_sms' => 0,
                'auto_send_wa_notif' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        return count($templates);
    }

    private function seedInactiveDiscounts($businessId, $locationId, array $products, $now)
    {
        $expiredAt = now()->subDay()->toDateTimeString();
        $startedAt = now()->subYear()->toDateTimeString();

        foreach ($products as $offset => $item) {
            $index = $offset + 1;
            $discount = $this->ensureRecord('discounts', [
                'business_id' => $businessId,
                'name' => sprintf('Demo Inactive Discount %02d', $index),
            ], [
                'brand_id' => $item->product->brand_id,
                'category_id' => $item->product->category_id,
                'location_id' => $locationId,
                'priority' => $index,
                'discount_type' => 'percentage',
                'discount_amount' => 5,
                'starts_at' => $startedAt,
                'ends_at' => $expiredAt,
                'is_active' => 0,
                'applicable_in_spg' => 0,
                'applicable_in_cg' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->ensureRelation('discount_variations', [
                'discount_id' => $discount->id,
                'variation_id' => $item->variation->id,
            ]);
        }

        return count($products);
    }

    private function seedProductRacks($businessId, $locationId, array $products, $now)
    {
        foreach ($products as $offset => $item) {
            $index = $offset + 1;
            $this->ensureRecord('product_racks', [
                'business_id' => $businessId,
                'location_id' => $locationId,
                'product_id' => $item->product->id,
            ], [
                'rack' => sprintf('Demo Rack %02d', $index),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return count($products);
    }

    private function seedUnprocessedWorkflows($businessId, $creatorId, $locationId, array $contacts, array $products, $now)
    {
        $workflows = [
            'sales_orders' => ['sales_order', 'ordered', 'sell', 'customers', false],
            'quotations' => ['sell', 'draft', 'sell', 'customers', true],
            'draft_sales' => ['sell', 'draft', 'sell', 'customers', false],
            'purchase_orders' => ['purchase_order', 'ordered', 'purchase', 'suppliers', false],
            'purchase_requisitions' => ['purchase_requisition', 'ordered', 'requisition', null, false],
        ];
        $counts = [];

        foreach ($workflows as $area => $definition) {
            [$type, $status, $lineType, $contactType, $isQuotation] = $definition;

            for ($offset = 0; $offset < self::RECORDS_PER_AREA; $offset++) {
                $index = $offset + 1;
                $item = $products[$offset];
                $contactId = $contactType === null ? null : $contacts[$contactType][$offset]->id;
                $reference = sprintf('CKDEMO-%s-%03d', strtoupper($area), $index);
                $date = now()->subDays(20 + $index)->toDateTimeString();
                $linePrice = $lineType === 'sell'
                    ? $item->variation->sell_price_inc_tax
                    : ($lineType === 'purchase' ? $item->variation->dpp_inc_tax : 0);

                $transaction = $this->ensureRecord('transactions', [
                    'business_id' => $businessId,
                    'type' => $type,
                    'ref_no' => $reference,
                ], [
                    'status' => $status,
                    'payment_status' => 'due',
                    'contact_id' => $contactId,
                    'location_id' => $locationId,
                    'invoice_no' => $reference,
                    'transaction_date' => $date,
                    'total_before_tax' => $linePrice,
                    'tax_amount' => 0,
                    'discount_amount' => 0,
                    'shipping_charges' => 0,
                    'final_total' => $linePrice,
                    'created_by' => $creatorId,
                    'is_quotation' => $isQuotation ? 1 : 0,
                    'sub_status' => $isQuotation ? 'quotation' : null,
                    'additional_notes' => 'CORE_DEMO_SEED',
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                if ($lineType === 'sell') {
                    $this->ensureRecord('transaction_sell_lines', [
                        'transaction_id' => $transaction->id,
                        'variation_id' => $item->variation->id,
                    ], [
                        'product_id' => $item->product->id,
                        'quantity' => 1,
                        'unit_price_before_discount' => $linePrice,
                        'unit_price' => $linePrice,
                        'line_discount_amount' => 0,
                        'unit_price_inc_tax' => $linePrice,
                        'item_tax' => 0,
                        'tax_id' => null,
                        'sell_line_note' => 'CORE_DEMO_SEED',
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);
                } else {
                    $purchasePrice = $lineType === 'purchase' ? $item->purchase_price : 0;
                    $this->ensureRecord('purchase_lines', [
                        'transaction_id' => $transaction->id,
                        'variation_id' => $item->variation->id,
                    ], [
                        'product_id' => $item->product->id,
                        'quantity' => 1,
                        'pp_without_discount' => $purchasePrice,
                        'discount_percent' => 0,
                        'purchase_price' => $purchasePrice,
                        'purchase_price_inc_tax' => $linePrice,
                        'item_tax' => 0,
                        'tax_id' => null,
                        'quantity_sold' => 0,
                        'quantity_adjusted' => 0,
                        'quantity_returned' => 0,
                        'mfg_quantity_used' => 0,
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);
                }
            }

            $counts[$area] = self::RECORDS_PER_AREA;
        }

        return $counts;
    }

    private function seedPurchases($businessId, $creatorId, $locationId, array $suppliers, array $products, array $accounts, $now)
    {
        foreach ($products as $offset => $item) {
            $index = $offset + 1;
            $quantity = 30;
            $unitTax = round($item->purchase_price * ((float) $item->tax_rate->amount / 100), 2);
            $unitPriceWithTax = $item->purchase_price + $unitTax;
            $subtotal = $item->purchase_price * $quantity;
            $tax = $unitTax * $quantity;
            $total = $subtotal + $tax;
            $date = now()->subDays($index)->toDateTimeString();
            $reference = sprintf('CKDEMO-PUR-%03d', $index);
            $transaction = $this->ensureRecord('transactions', [
                'business_id' => $businessId,
                'type' => 'purchase',
                'ref_no' => $reference,
            ], [
                'status' => 'received',
                'payment_status' => 'paid',
                'contact_id' => $suppliers[$offset]->id,
                'location_id' => $locationId,
                'invoice_no' => $reference,
                'transaction_date' => $date,
                'total_before_tax' => $subtotal,
                'tax_amount' => $tax,
                'discount_amount' => 0,
                'shipping_charges' => 0,
                'final_total' => $total,
                'created_by' => $creatorId,
                'additional_notes' => 'CORE_DEMO_SEED',
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            $purchaseLine = DB::table('purchase_lines')
                ->where('transaction_id', $transaction->id)
                ->where('variation_id', $item->variation->id)
                ->first();
            if (empty($purchaseLine)) {
                $this->insertRecord('purchase_lines', [
                    'transaction_id' => $transaction->id,
                    'product_id' => $item->product->id,
                    'variation_id' => $item->variation->id,
                    'quantity' => $quantity,
                    'pp_without_discount' => $item->purchase_price,
                    'discount_percent' => 0,
                    'purchase_price' => $item->purchase_price,
                    'purchase_price_inc_tax' => $unitPriceWithTax,
                    'item_tax' => $unitTax,
                    'tax_id' => $item->tax_rate->id,
                    'quantity_sold' => 0,
                    'quantity_adjusted' => 0,
                    'quantity_returned' => 0,
                    'mfg_quantity_used' => 0,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
                DB::table('variation_location_details')
                    ->where('variation_id', $item->variation->id)
                    ->where('location_id', $locationId)
                    ->increment('qty_available', $quantity, ['updated_at' => $date]);
            }

            $payment = $this->seedPayment($transaction, $businessId, $creatorId, $accounts[$offset], $total, $date, 'purchase');
            $this->seedAccountTransaction($payment, $accounts[$offset], $creatorId, 'debit', $transaction->id, $date);
        }

        return count($products);
    }

    private function seedSales($businessId, $creatorId, $locationId, array $customers, array $products, array $accounts, $now)
    {
        foreach ($products as $offset => $item) {
            $index = $offset + 1;
            $quantity = 1 + ($index % 3);
            $unitTax = round($item->sell_price * ((float) $item->tax_rate->amount / 100), 2);
            $unitPriceWithTax = $item->sell_price + $unitTax;
            $subtotal = $item->sell_price * $quantity;
            $tax = $unitTax * $quantity;
            $total = $subtotal + $tax;
            $date = now()->subDays($index)->toDateTimeString();
            $reference = sprintf('CKDEMO-SAL-%03d', $index);
            $transaction = $this->ensureRecord('transactions', [
                'business_id' => $businessId,
                'type' => 'sell',
                'ref_no' => $reference,
            ], [
                'status' => 'final',
                'payment_status' => 'paid',
                'contact_id' => $customers[$offset]->id,
                'location_id' => $locationId,
                'invoice_no' => $reference,
                'transaction_date' => $date,
                'total_before_tax' => $subtotal,
                'tax_amount' => $tax,
                'discount_amount' => 0,
                'shipping_charges' => 0,
                'final_total' => $total,
                'created_by' => $creatorId,
                'additional_notes' => 'CORE_DEMO_SEED',
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            $sellLine = DB::table('transaction_sell_lines')
                ->where('transaction_id', $transaction->id)
                ->where('variation_id', $item->variation->id)
                ->first();
            if (empty($sellLine)) {
                $sellLineId = $this->insertRecord('transaction_sell_lines', [
                    'transaction_id' => $transaction->id,
                    'product_id' => $item->product->id,
                    'variation_id' => $item->variation->id,
                    'quantity' => $quantity,
                    'unit_price_before_discount' => $item->sell_price,
                    'unit_price' => $item->sell_price,
                    'line_discount_amount' => 0,
                    'unit_price_inc_tax' => $unitPriceWithTax,
                    'item_tax' => $unitTax,
                    'tax_id' => $item->tax_rate->id,
                    'sell_line_note' => 'CORE_DEMO_SEED',
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                DB::table('variation_location_details')
                    ->where('variation_id', $item->variation->id)
                    ->where('location_id', $locationId)
                    ->decrement('qty_available', $quantity, ['updated_at' => $date]);

                $sourcePurchase = DB::table('transactions')
                    ->where('business_id', $businessId)
                    ->where('type', 'purchase')
                    ->where('ref_no', sprintf('CKDEMO-PUR-%03d', $index))
                    ->where('additional_notes', 'CORE_DEMO_SEED')
                    ->first();
                $purchaseLine = empty($sourcePurchase) ? null : DB::table('purchase_lines')
                    ->where('transaction_id', $sourcePurchase->id)
                    ->where('variation_id', $item->variation->id)
                    ->first();

                if (! empty($purchaseLine)) {
                    DB::table('purchase_lines')
                        ->where('id', $purchaseLine->id)
                        ->increment('quantity_sold', $quantity, ['updated_at' => $date]);
                    $this->ensureRecord('transaction_sell_lines_purchase_lines', [
                        'sell_line_id' => $sellLineId,
                        'purchase_line_id' => $purchaseLine->id,
                    ], [
                        'quantity' => $quantity,
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);
                }
            }

            $payment = $this->seedPayment($transaction, $businessId, $creatorId, $accounts[$offset], $total, $date, 'sell');
            $this->seedAccountTransaction($payment, $accounts[$offset], $creatorId, 'credit', $transaction->id, $date);
        }

        return count($products);
    }

    private function seedStockAdjustments($businessId, $creatorId, $locationId, array $products, $now)
    {
        foreach ($products as $offset => $item) {
            $index = $offset + 1;
            $quantity = 1;
            $date = now()->subDays($index)->toDateTimeString();
            $reference = sprintf('CKDEMO-ADJ-%03d', $index);
            $total = $item->purchase_price * $quantity;
            $transaction = $this->ensureRecord('transactions', [
                'business_id' => $businessId,
                'type' => 'stock_adjustment',
                'ref_no' => $reference,
            ], [
                'status' => 'final',
                'payment_status' => 'paid',
                'contact_id' => null,
                'location_id' => $locationId,
                'invoice_no' => $reference,
                'transaction_date' => $date,
                'total_before_tax' => $total,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'shipping_charges' => 0,
                'final_total' => $total,
                'total_amount_recovered' => 0,
                'adjustment_type' => 'abnormal',
                'created_by' => $creatorId,
                'additional_notes' => 'CORE_DEMO_SEED',
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            $adjustmentLine = DB::table('stock_adjustment_lines')
                ->where('transaction_id', $transaction->id)
                ->where('variation_id', $item->variation->id)
                ->first();
            if (empty($adjustmentLine)) {
                $adjustmentLineId = $this->insertRecord('stock_adjustment_lines', [
                    'transaction_id' => $transaction->id,
                    'product_id' => $item->product->id,
                    'variation_id' => $item->variation->id,
                    'quantity' => $quantity,
                    'unit_price' => $item->purchase_price,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
                DB::table('variation_location_details')
                    ->where('variation_id', $item->variation->id)
                    ->where('location_id', $locationId)
                    ->decrement('qty_available', $quantity, ['updated_at' => $date]);

                $purchaseLine = DB::table('purchase_lines')
                    ->where('variation_id', $item->variation->id)
                    ->orderBy('id')
                    ->first();
                if (! empty($purchaseLine)) {
                    DB::table('purchase_lines')
                        ->where('id', $purchaseLine->id)
                        ->increment('quantity_adjusted', $quantity, ['updated_at' => $date]);
                    $this->ensureRecord('transaction_sell_lines_purchase_lines', [
                        'sell_line_id' => null,
                        'stock_adjustment_line_id' => $adjustmentLineId,
                        'purchase_line_id' => $purchaseLine->id,
                    ], [
                        'quantity' => $quantity,
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);
                }
            }
        }

        return count($products);
    }

    private function seedStockTransfers($businessId, $creatorId, $sourceLocationId, $destinationLocationId, array $products, $now)
    {
        foreach ($products as $offset => $item) {
            $index = $offset + 1;
            $quantity = 1;
            $date = now()->subDays($index)->toDateTimeString();
            $reference = sprintf('CKDEMO-TRF-%03d', $index);
            $total = $item->purchase_price * $quantity;
            $source = $this->ensureRecord('transactions', [
                'business_id' => $businessId,
                'type' => 'sell_transfer',
                'ref_no' => $reference,
            ], [
                'status' => 'final',
                'payment_status' => 'paid',
                'contact_id' => null,
                'location_id' => $sourceLocationId,
                'invoice_no' => $reference,
                'transaction_date' => $date,
                'total_before_tax' => $total,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'shipping_charges' => 0,
                'final_total' => $total,
                'created_by' => $creatorId,
                'additional_notes' => 'CORE_DEMO_SEED',
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            $destination = $this->ensureRecord('transactions', [
                'business_id' => $businessId,
                'type' => 'purchase_transfer',
                'ref_no' => $reference,
            ], [
                'status' => 'received',
                'payment_status' => 'paid',
                'contact_id' => null,
                'location_id' => $destinationLocationId,
                'invoice_no' => $reference,
                'transfer_parent_id' => $source->id,
                'transaction_date' => $date,
                'total_before_tax' => $total,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'shipping_charges' => 0,
                'final_total' => $total,
                'created_by' => $creatorId,
                'additional_notes' => 'CORE_DEMO_SEED',
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            $sellLine = DB::table('transaction_sell_lines')
                ->where('transaction_id', $source->id)
                ->where('variation_id', $item->variation->id)
                ->first();
            if (empty($sellLine)) {
                $sellLineId = $this->insertRecord('transaction_sell_lines', [
                    'transaction_id' => $source->id,
                    'product_id' => $item->product->id,
                    'variation_id' => $item->variation->id,
                    'quantity' => $quantity,
                    'unit_price_before_discount' => $item->purchase_price,
                    'unit_price' => $item->purchase_price,
                    'line_discount_amount' => 0,
                    'unit_price_inc_tax' => $item->purchase_price,
                    'item_tax' => 0,
                    'tax_id' => null,
                    'sell_line_note' => 'CORE_DEMO_SEED',
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                $purchaseLine = DB::table('purchase_lines')
                    ->where('variation_id', $item->variation->id)
                    ->orderBy('id')
                    ->first();
                if (! empty($purchaseLine)) {
                    DB::table('purchase_lines')
                        ->where('id', $purchaseLine->id)
                        ->increment('quantity_sold', $quantity, ['updated_at' => $date]);
                    $this->ensureRecord('transaction_sell_lines_purchase_lines', [
                        'sell_line_id' => $sellLineId,
                        'purchase_line_id' => $purchaseLine->id,
                    ], [
                        'quantity' => $quantity,
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);
                }

                DB::table('variation_location_details')
                    ->where('variation_id', $item->variation->id)
                    ->where('location_id', $sourceLocationId)
                    ->decrement('qty_available', $quantity, ['updated_at' => $date]);
            }

            $purchaseLine = DB::table('purchase_lines')
                ->where('transaction_id', $destination->id)
                ->where('variation_id', $item->variation->id)
                ->first();
            if (empty($purchaseLine)) {
                $this->insertRecord('purchase_lines', [
                    'transaction_id' => $destination->id,
                    'product_id' => $item->product->id,
                    'variation_id' => $item->variation->id,
                    'quantity' => $quantity,
                    'pp_without_discount' => $item->purchase_price,
                    'discount_percent' => 0,
                    'purchase_price' => $item->purchase_price,
                    'purchase_price_inc_tax' => $item->purchase_price,
                    'item_tax' => 0,
                    'tax_id' => null,
                    'quantity_sold' => 0,
                    'quantity_adjusted' => 0,
                    'quantity_returned' => 0,
                    'mfg_quantity_used' => 0,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
                $this->ensurePivot('product_locations', [
                    'product_id' => $item->product->id,
                    'location_id' => $destinationLocationId,
                ], $date);
                $destinationStock = $this->ensureRecord('variation_location_details', [
                    'variation_id' => $item->variation->id,
                    'location_id' => $destinationLocationId,
                ], [
                    'product_id' => $item->product->id,
                    'product_variation_id' => $item->variation->product_variation_id,
                    'qty_available' => 0,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
                DB::table('variation_location_details')
                    ->where('id', $destinationStock->id)
                    ->increment('qty_available', $quantity, ['updated_at' => $date]);
            }
        }

        return count($products);
    }

    private function seedExpenses($businessId, $creatorId, $locationId, array $categories, array $accounts, $now)
    {
        foreach ($categories as $offset => $category) {
            $index = $offset + 1;
            $amount = 75 + ($index * 11);
            $date = now()->subDays($index)->toDateTimeString();
            $reference = sprintf('CKDEMO-EXP-%03d', $index);
            $transaction = $this->ensureRecord('transactions', [
                'business_id' => $businessId,
                'type' => 'expense',
                'ref_no' => $reference,
            ], [
                'status' => 'final',
                'payment_status' => 'paid',
                'contact_id' => null,
                'location_id' => $locationId,
                'invoice_no' => $reference,
                'transaction_date' => $date,
                'total_before_tax' => $amount,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'shipping_charges' => 0,
                'final_total' => $amount,
                'expense_category_id' => $category->id,
                'expense_for' => $creatorId,
                'created_by' => $creatorId,
                'additional_notes' => 'CORE_DEMO_SEED',
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            $payment = $this->seedPayment($transaction, $businessId, $creatorId, $accounts[$offset], $amount, $date, 'expense');
            $this->seedAccountTransaction($payment, $accounts[$offset], $creatorId, 'debit', $transaction->id, $date);
        }

        return count($categories);
    }

    private function seedDashboardSummaryTransactions($businessId, $creatorId, $locationId, array $customers, array $suppliers, array $products, $now)
    {
        $this->moveDemoTransactionToToday($businessId, 'purchase', 'CKDEMO-PUR-001', $now);
        $this->moveDemoTransactionToToday($businessId, 'sell', 'CKDEMO-SAL-001', $now);
        $this->moveDemoTransactionToToday($businessId, 'expense', 'CKDEMO-EXP-001', $now);

        $product = $products[0];
        $dashboardPurchaseDue = $this->seedDashboardPurchaseDue(
            $businessId,
            $creatorId,
            $locationId,
            $suppliers[0],
            $product,
            $now
        );
        $dashboardSaleDue = $this->seedDashboardSaleDue(
            $businessId,
            $creatorId,
            $locationId,
            $customers[0],
            $product,
            $now
        );

        return [
            'sales_due' => $dashboardSaleDue,
            'purchases_due' => $dashboardPurchaseDue,
            'sell_returns' => $this->seedDashboardSellReturn($businessId, $creatorId, $locationId, $now),
            'purchase_returns' => $this->seedDashboardPurchaseReturn($businessId, $creatorId, $locationId, $now),
        ];
    }

    private function moveDemoTransactionToToday($businessId, $type, $reference, $date)
    {
        $transaction = DB::table('transactions')
            ->where('business_id', $businessId)
            ->where('type', $type)
            ->where('ref_no', $reference)
            ->where('additional_notes', 'CORE_DEMO_SEED')
            ->first();

        if (empty($transaction)) {
            return;
        }

        DB::table('transactions')
            ->where('id', $transaction->id)
            ->update(['transaction_date' => $date, 'updated_at' => $date]);

        DB::table('transaction_payments')
            ->where('transaction_id', $transaction->id)
            ->where('note', 'CORE_DEMO_SEED_'.$type)
            ->update(['paid_on' => $date, 'updated_at' => $date]);

        DB::table('account_transactions')
            ->where('transaction_id', $transaction->id)
            ->where('note', 'CORE_DEMO_SEED')
            ->update(['operation_date' => $date, 'updated_at' => $date]);
    }

    private function seedDashboardPurchaseDue($businessId, $creatorId, $locationId, $supplier, $item, $now)
    {
        $quantity = 1;
        $unitTax = round($item->purchase_price * ((float) $item->tax_rate->amount / 100), 2);
        $unitPriceWithTax = $item->purchase_price + $unitTax;
        $reference = 'CKDEMO-DASH-PUR-DUE';
        $transaction = $this->ensureRecord('transactions', [
            'business_id' => $businessId,
            'type' => 'purchase',
            'ref_no' => $reference,
        ], [
            'status' => 'received',
            'payment_status' => 'due',
            'contact_id' => $supplier->id,
            'location_id' => $locationId,
            'invoice_no' => $reference,
            'transaction_date' => $now,
            'total_before_tax' => $item->purchase_price,
            'tax_amount' => $unitTax,
            'discount_amount' => 0,
            'shipping_charges' => 0,
            'final_total' => $unitPriceWithTax,
            'created_by' => $creatorId,
            'additional_notes' => 'CORE_DEMO_SEED',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->moveDemoTransactionToToday($businessId, 'purchase', $reference, $now);

        $purchaseLine = DB::table('purchase_lines')
            ->where('transaction_id', $transaction->id)
            ->where('variation_id', $item->variation->id)
            ->first();
        if (empty($purchaseLine)) {
            $this->insertRecord('purchase_lines', [
                'transaction_id' => $transaction->id,
                'product_id' => $item->product->id,
                'variation_id' => $item->variation->id,
                'quantity' => $quantity,
                'pp_without_discount' => $item->purchase_price,
                'discount_percent' => 0,
                'purchase_price' => $item->purchase_price,
                'purchase_price_inc_tax' => $unitPriceWithTax,
                'item_tax' => $unitTax,
                'tax_id' => $item->tax_rate->id,
                'quantity_sold' => 0,
                'quantity_adjusted' => 0,
                'quantity_returned' => 0,
                'mfg_quantity_used' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->adjustDemoStock($item->variation->id, $locationId, $quantity, true, $now);
        }

        return 1;
    }

    private function seedDashboardSaleDue($businessId, $creatorId, $locationId, $customer, $item, $now)
    {
        $quantity = 1;
        $unitTax = round($item->sell_price * ((float) $item->tax_rate->amount / 100), 2);
        $unitPriceWithTax = $item->sell_price + $unitTax;
        $reference = 'CKDEMO-DASH-SAL-DUE';
        $transaction = $this->ensureRecord('transactions', [
            'business_id' => $businessId,
            'type' => 'sell',
            'ref_no' => $reference,
        ], [
            'status' => 'final',
            'payment_status' => 'due',
            'contact_id' => $customer->id,
            'location_id' => $locationId,
            'invoice_no' => $reference,
            'transaction_date' => $now,
            'total_before_tax' => $item->sell_price,
            'tax_amount' => $unitTax,
            'discount_amount' => 0,
            'shipping_charges' => 0,
            'final_total' => $unitPriceWithTax,
            'created_by' => $creatorId,
            'additional_notes' => 'CORE_DEMO_SEED',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->moveDemoTransactionToToday($businessId, 'sell', $reference, $now);

        $sellLine = DB::table('transaction_sell_lines')
            ->where('transaction_id', $transaction->id)
            ->where('variation_id', $item->variation->id)
            ->first();
        if (empty($sellLine)) {
            $sourcePurchase = DB::table('transactions')
                ->where('business_id', $businessId)
                ->where('type', 'purchase')
                ->where('ref_no', 'CKDEMO-PUR-001')
                ->where('additional_notes', 'CORE_DEMO_SEED')
                ->first();
            $purchaseLine = empty($sourcePurchase) ? null : DB::table('purchase_lines')
                ->where('transaction_id', $sourcePurchase->id)
                ->where('variation_id', $item->variation->id)
                ->first();
            if (empty($purchaseLine) || $purchaseLine->quantity - $purchaseLine->quantity_sold - $purchaseLine->quantity_adjusted - $purchaseLine->quantity_returned < $quantity) {
                throw new RuntimeException('A dashboard demo sale needs available stock from its demo purchase.');
            }

            $sellLineId = $this->insertRecord('transaction_sell_lines', [
                'transaction_id' => $transaction->id,
                'product_id' => $item->product->id,
                'variation_id' => $item->variation->id,
                'quantity' => $quantity,
                'unit_price_before_discount' => $item->sell_price,
                'unit_price' => $item->sell_price,
                'line_discount_amount' => 0,
                'unit_price_inc_tax' => $unitPriceWithTax,
                'item_tax' => $unitTax,
                'tax_id' => $item->tax_rate->id,
                'quantity_returned' => 0,
                'sell_line_note' => 'CORE_DEMO_SEED',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->adjustDemoStock($item->variation->id, $locationId, $quantity, false, $now);
            DB::table('purchase_lines')
                ->where('id', $purchaseLine->id)
                ->increment('quantity_sold', $quantity, ['updated_at' => $now]);
            $this->ensureRecord('transaction_sell_lines_purchase_lines', [
                'sell_line_id' => $sellLineId,
                'purchase_line_id' => $purchaseLine->id,
            ], [
                'quantity' => $quantity,
                'qty_returned' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return 1;
    }

    private function seedDashboardSellReturn($businessId, $creatorId, $locationId, $now)
    {
        $sale = DB::table('transactions')
            ->where('business_id', $businessId)
            ->where('type', 'sell')
            ->where('ref_no', 'CKDEMO-SAL-001')
            ->where('additional_notes', 'CORE_DEMO_SEED')
            ->first();
        if (empty($sale)) {
            return 0;
        }

        $existingReturn = DB::table('transactions')
            ->where('business_id', $businessId)
            ->where('type', 'sell_return')
            ->where('return_parent_id', $sale->id)
            ->first();
        if (! empty($existingReturn)) {
            if ($existingReturn->ref_no === 'CKDEMO-DASH-SELL-RETURN' && $existingReturn->additional_notes === 'CORE_DEMO_SEED') {
                $this->moveDemoTransactionToToday($businessId, 'sell_return', 'CKDEMO-DASH-SELL-RETURN', $now);

                return 1;
            }

            return 0;
        }

        $sellLine = DB::table('transaction_sell_lines')
            ->where('transaction_id', $sale->id)
            ->orderBy('id')
            ->first();
        if (empty($sellLine) || $sellLine->quantity - $sellLine->quantity_returned < 1) {
            return 0;
        }

        $purchaseLineLink = DB::table('transaction_sell_lines_purchase_lines')
            ->where('sell_line_id', $sellLine->id)
            ->whereRaw('quantity - COALESCE(qty_returned, 0) >= 1')
            ->first();
        if (empty($purchaseLineLink)) {
            return 0;
        }

        $purchaseLine = DB::table('purchase_lines')->where('id', $purchaseLineLink->purchase_line_id)->first();
        if (empty($purchaseLine) || $purchaseLine->quantity_sold < 1) {
            return 0;
        }

        $returnQuantity = 1;
        $returnTransaction = $this->ensureRecord('transactions', [
            'business_id' => $businessId,
            'type' => 'sell_return',
            'ref_no' => 'CKDEMO-DASH-SELL-RETURN',
        ], [
            'status' => 'final',
            'payment_status' => 'due',
            'contact_id' => $sale->contact_id,
            'location_id' => $locationId,
            'invoice_no' => 'CKDEMO-DASH-SELL-RETURN',
            'transaction_date' => $now,
            'total_before_tax' => $sellLine->unit_price_before_discount * $returnQuantity,
            'tax_amount' => $sellLine->item_tax * $returnQuantity,
            'discount_type' => 'fixed',
            'discount_amount' => 0,
            'tax_id' => $sellLine->tax_id,
            'shipping_charges' => 0,
            'final_total' => $sellLine->unit_price_inc_tax * $returnQuantity,
            'created_by' => $creatorId,
            'return_parent_id' => $sale->id,
            'additional_notes' => 'CORE_DEMO_SEED',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('transaction_sell_lines')
            ->where('id', $sellLine->id)
            ->update(['quantity_returned' => $returnQuantity, 'updated_at' => $now]);
        DB::table('transaction_sell_lines_purchase_lines')
            ->where('id', $purchaseLineLink->id)
            ->increment('qty_returned', $returnQuantity, ['updated_at' => $now]);
        DB::table('purchase_lines')
            ->where('id', $purchaseLine->id)
            ->decrement('quantity_sold', $returnQuantity, ['updated_at' => $now]);
        $this->adjustDemoStock($sellLine->variation_id, $locationId, $returnQuantity, true, $now);
        $this->moveDemoTransactionToToday($businessId, 'sell_return', $returnTransaction->ref_no, $now);

        return 1;
    }

    private function seedDashboardPurchaseReturn($businessId, $creatorId, $locationId, $now)
    {
        $purchase = DB::table('transactions')
            ->where('business_id', $businessId)
            ->where('type', 'purchase')
            ->where('ref_no', 'CKDEMO-PUR-001')
            ->where('additional_notes', 'CORE_DEMO_SEED')
            ->first();
        if (empty($purchase)) {
            return 0;
        }

        $existingReturn = DB::table('transactions')
            ->where('business_id', $businessId)
            ->where('type', 'purchase_return')
            ->where('return_parent_id', $purchase->id)
            ->first();
        if (! empty($existingReturn)) {
            if ($existingReturn->ref_no === 'CKDEMO-DASH-PUR-RETURN' && $existingReturn->additional_notes === 'CORE_DEMO_SEED') {
                $this->moveDemoTransactionToToday($businessId, 'purchase_return', 'CKDEMO-DASH-PUR-RETURN', $now);

                return 1;
            }

            return 0;
        }

        $purchaseLine = DB::table('purchase_lines')
            ->where('transaction_id', $purchase->id)
            ->orderBy('id')
            ->first();
        if (empty($purchaseLine) || $purchaseLine->quantity - $purchaseLine->quantity_sold - $purchaseLine->quantity_adjusted - $purchaseLine->quantity_returned < 1) {
            return 0;
        }

        $returnQuantity = 1;
        $returnTransaction = $this->ensureRecord('transactions', [
            'business_id' => $businessId,
            'type' => 'purchase_return',
            'ref_no' => 'CKDEMO-DASH-PUR-RETURN',
        ], [
            'status' => 'final',
            'payment_status' => 'due',
            'contact_id' => $purchase->contact_id,
            'location_id' => $locationId,
            'invoice_no' => 'CKDEMO-DASH-PUR-RETURN',
            'transaction_date' => $now,
            'total_before_tax' => $purchaseLine->purchase_price * $returnQuantity,
            'tax_amount' => $purchaseLine->item_tax * $returnQuantity,
            'discount_type' => 'fixed',
            'discount_amount' => 0,
            'tax_id' => $purchaseLine->tax_id,
            'shipping_charges' => 0,
            'final_total' => $purchaseLine->purchase_price_inc_tax * $returnQuantity,
            'created_by' => $creatorId,
            'return_parent_id' => $purchase->id,
            'additional_notes' => 'CORE_DEMO_SEED',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('purchase_lines')
            ->where('id', $purchaseLine->id)
            ->update(['quantity_returned' => $returnQuantity, 'updated_at' => $now]);
        $this->adjustDemoStock($purchaseLine->variation_id, $locationId, $returnQuantity, false, $now);
        $this->moveDemoTransactionToToday($businessId, 'purchase_return', $returnTransaction->ref_no, $now);

        return 1;
    }

    private function adjustDemoStock($variationId, $locationId, $quantity, $increase, $now)
    {
        $stock = DB::table('variation_location_details')
            ->where('variation_id', $variationId)
            ->where('location_id', $locationId)
            ->first();

        if (empty($stock) || (! $increase && $stock->qty_available < $quantity)) {
            throw new RuntimeException('Insufficient demo stock to seed the dashboard transaction.');
        }

        $query = DB::table('variation_location_details')
            ->where('variation_id', $variationId)
            ->where('location_id', $locationId);
        $updated = $increase
            ? $query->increment('qty_available', $quantity, ['updated_at' => $now])
            : $query->decrement('qty_available', $quantity, ['updated_at' => $now]);

        if ($updated === 0) {
            throw new RuntimeException('Unable to update stock for a dashboard demo transaction.');
        }
    }

    private function seedPayment($transaction, $businessId, $creatorId, $account, $amount, $date, $type)
    {
        $payment = $this->ensureRecord('transaction_payments', [
            'transaction_id' => $transaction->id,
            'method' => 'cash',
        ], [
            'business_id' => $businessId,
            'amount' => $amount,
            'account_id' => $account->id,
            'paid_on' => $date,
            'created_by' => $creatorId,
            'note' => 'CORE_DEMO_SEED_'.$type,
            'payment_ref_no' => 'DEMO-PAY-'.$transaction->id,
            'created_at' => $date,
            'updated_at' => $date,
        ]);

        return $payment;
    }

    private function seedAccountTransaction($payment, $account, $creatorId, $type, $transactionId, $date)
    {
        $exists = DB::table('account_transactions')
            ->where('transaction_payment_id', $payment->id)
            ->exists();

        if (! $exists) {
            $this->insertRecord('account_transactions', [
                'account_id' => $account->id,
                'type' => $type,
                'amount' => $payment->amount,
                'operation_date' => $date,
                'created_by' => $creatorId,
                'transaction_id' => $transactionId,
                'transaction_payment_id' => $payment->id,
                'note' => 'CORE_DEMO_SEED',
                'created_at' => $date,
                'updated_at' => $date,
            ]);
        }
    }

    private function ensureRecord($table, array $identity, array $values)
    {
        $query = DB::table($table);
        foreach ($identity as $column => $value) {
            $value === null ? $query->whereNull($column) : $query->where($column, $value);
        }

        $record = $query->first();
        if (! empty($record)) {
            return $record;
        }

        $attributes = array_merge($identity, $values);
        $id = $this->insertRecord($table, $attributes);

        return DB::table($table)->where('id', $id)->first();
    }

    private function ensurePivot($table, array $identity, $now)
    {
        $query = DB::table($table);
        foreach ($identity as $column => $value) {
            $query->where($column, $value);
        }

        if (! $query->exists()) {
            $this->insertRecord($table, array_merge($identity, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    private function ensureRelation($table, array $identity)
    {
        $query = DB::table($table);
        foreach ($identity as $column => $value) {
            $query->where($column, $value);
        }

        if (! $query->exists()) {
            DB::table($table)->insert($identity);
        }
    }

    private function insertRecord($table, array $attributes)
    {
        $attributes = $this->existingColumns($table, $attributes);

        return DB::table($table)->insertGetId($attributes);
    }

    private function existingColumns($table, array $attributes)
    {
        if (! array_key_exists($table, $this->columns)) {
            $this->columns[$table] = Schema::getColumnListing($table);
        }

        return array_intersect_key($attributes, array_flip($this->columns[$table]));
    }
}

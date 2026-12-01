<?php

namespace Tests\Feature;

use Database\Seeders\CoreBusinessDemoDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoreBusinessDemoDataSeederTest extends TestCase
{
    public function test_it_seeds_a_business_idempotently_without_creating_businesses_or_users(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');

        $this->createSeederSchema();
        DB::table('business')->insert(['id' => 1, 'owner_id' => 10]);
        DB::table('users')->insert(['id' => 10]);
        DB::table('business_locations')->insert([
            ['id' => 20, 'business_id' => 1, 'is_active' => 1],
            ['id' => 21, 'business_id' => 1, 'is_active' => 1],
        ]);

        $seeder = new CoreBusinessDemoDataSeeder();
        $summary = $seeder->run(1);
        $firstCounts = $this->demoCounts();
        $firstStock = DB::table('variation_location_details')->orderBy('variation_id')->pluck('qty_available')->all();
        $secondSummary = $seeder->run(1);

        $this->assertSame($summary, $secondSummary);
        $this->assertSame($firstCounts, $this->demoCounts());
        $this->assertSame($firstStock, DB::table('variation_location_details')->orderBy('variation_id')->pluck('qty_available')->all());
        $this->assertSame(1, DB::table('business')->count());
        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(10, $summary['products']);
        $this->assertSame(11, $summary['purchases']);
        $this->assertSame(11, $summary['sales']);
        $this->assertSame(10, $summary['stock_adjustments']);
        $this->assertSame(10, $summary['stock_transfers']);
        $this->assertSame(10, $summary['expenses']);
        $this->assertSame(1, $summary['sales_due']);
        $this->assertSame(1, $summary['purchases_due']);
        $this->assertSame(1, $summary['sell_returns']);
        $this->assertSame(1, $summary['purchase_returns']);

        $today = now()->toDateString();
        $this->assertSame(2, DB::table('transactions')->where('business_id', 1)->where('type', 'sell')->whereDate('transaction_date', $today)->count());
        $this->assertSame(2, DB::table('transactions')->where('business_id', 1)->where('type', 'purchase')->whereDate('transaction_date', $today)->count());
        $this->assertSame(1, DB::table('transactions')->where('business_id', 1)->where('type', 'expense')->whereDate('transaction_date', $today)->count());
        $this->assertSame(1, DB::table('transactions')->where('business_id', 1)->where('type', 'sell_return')->whereDate('transaction_date', $today)->count());
        $this->assertSame(1, DB::table('transactions')->where('business_id', 1)->where('type', 'purchase_return')->whereDate('transaction_date', $today)->count());
        $paidSaleId = DB::table('transactions')->where('business_id', 1)->where('ref_no', 'CKDEMO-SAL-001')->value('id');
        $sellReturnParentId = DB::table('transactions')->where('business_id', 1)->where('type', 'sell_return')->value('return_parent_id');
        $this->assertSame($paidSaleId, $sellReturnParentId);
        $dashboardSales = DB::table('transactions')
            ->where('business_id', 1)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereDate('transaction_date', $today)
            ->sum('final_total');
        $dashboardSalesDue = DB::table('transactions as t')
            ->where('t.business_id', 1)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->whereDate('t.transaction_date', $today)
            ->sum(DB::raw('t.final_total - (SELECT COALESCE(SUM(tp.amount), 0) FROM transaction_payments tp WHERE tp.transaction_id = t.id)'));
        $dashboardPurchases = DB::table('transactions')
            ->where('business_id', 1)
            ->where('type', 'purchase')
            ->whereDate('transaction_date', $today)
            ->sum('final_total');
        $dashboardPurchasesDue = DB::table('transactions as t')
            ->where('t.business_id', 1)
            ->where('t.type', 'purchase')
            ->whereDate('t.transaction_date', $today)
            ->sum(DB::raw('t.final_total - (SELECT COALESCE(SUM(tp.amount), 0) FROM transaction_payments tp WHERE tp.transaction_id = t.id)'));
        $dashboardSellReturns = DB::table('transactions')
            ->where('business_id', 1)
            ->where('type', 'sell_return')
            ->whereDate('transaction_date', $today)
            ->sum('final_total');
        $dashboardPurchaseReturns = DB::table('transactions')
            ->where('business_id', 1)
            ->where('type', 'purchase_return')
            ->whereDate('transaction_date', $today)
            ->sum('final_total');
        $dashboardExpenses = DB::table('transactions')
            ->where('business_id', 1)
            ->where('type', 'expense')
            ->whereDate('transaction_date', $today)
            ->sum('final_total');

        $this->assertGreaterThan(0, $dashboardSales);
        $this->assertGreaterThan(0, $dashboardSalesDue);
        $this->assertGreaterThan(0, $dashboardPurchases);
        $this->assertGreaterThan(0, $dashboardPurchasesDue);
        $this->assertGreaterThan(0, $dashboardSellReturns);
        $this->assertGreaterThan(0, $dashboardPurchaseReturns);
        $this->assertGreaterThan(0, $dashboardExpenses);
        $this->assertNotEquals(0, $dashboardSales - $dashboardSalesDue - $dashboardExpenses);

        DB::disconnect('sqlite');
    }

    public function test_it_requires_an_existing_business_id(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');
        Schema::create('business', function (Blueprint $table): void {
            $table->increments('id');
        });

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid existing business ID is required');

        (new CoreBusinessDemoDataSeeder())->run();
    }

    public function test_it_can_seed_all_existing_businesses_idempotently(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');

        $this->createSeederSchema();
        DB::table('business')->insert([
            ['id' => 1, 'owner_id' => 10],
            ['id' => 2, 'owner_id' => 11],
        ]);
        DB::table('users')->insert([['id' => 10], ['id' => 11]]);
        DB::table('business_locations')->insert([
            ['id' => 20, 'business_id' => 1, 'is_active' => 1],
            ['id' => 21, 'business_id' => 1, 'is_active' => 1],
            ['id' => 22, 'business_id' => 2, 'is_active' => 1],
        ]);

        $exitCode = Artisan::call('demo:seed-core', ['--all' => true]);
        $firstOutput = Artisan::output();
        $firstCounts = $this->demoCounts();
        $secondExitCode = Artisan::call('demo:seed-core', ['--all' => true]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Business #1', $firstOutput);
        $this->assertStringContainsString('Business #2', $firstOutput);
        $this->assertStringContainsString('Stock transfers', $firstOutput);
        $this->assertSame(Command::SUCCESS, $secondExitCode);
        $this->assertSame($firstCounts, $this->demoCounts());
        $this->assertSame(20, DB::table('products')->count());
        $this->assertSame(10, DB::table('transactions')->where('type', 'sell_transfer')->count());
        $this->assertSame(10, DB::table('transactions')->where('type', 'purchase_transfer')->count());
        $this->assertSame(20, DB::table('transactions')->where('type', 'sales_order')->count());
        $this->assertSame(20, DB::table('transactions')->where('type', 'purchase_order')->count());
        $this->assertSame(20, DB::table('transactions')->where('type', 'purchase_requisition')->count());
        $this->assertSame(200, DB::table('variation_group_prices')->count());
        $this->assertSame(20, DB::table('discounts')->count());
        $this->assertSame(0, DB::table('discounts')->where('is_active', 1)->count());
        $this->assertSame(0, DB::table('notification_templates')->where('auto_send', 1)->count());
        $this->assertSame(0, DB::table('notification_templates')->where('auto_send_sms', 1)->count());
        $this->assertSame(0, DB::table('notification_templates')->where('auto_send_wa_notif', 1)->count());
        $this->assertSame(0, DB::table('bookings')->where('booking_status', 'booked')->count());
        $this->assertSame(2, DB::table('users')->count());

        DB::disconnect('sqlite');
    }

    public function test_all_business_seed_rolls_back_if_one_business_is_not_ready(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');

        $this->createSeederSchema();
        DB::table('business')->insert([
            ['id' => 1, 'owner_id' => 10],
            ['id' => 2, 'owner_id' => 11],
        ]);
        DB::table('users')->insert([['id' => 10], ['id' => 11]]);
        DB::table('business_locations')->insert([
            ['id' => 20, 'business_id' => 1, 'is_active' => 1],
        ]);

        $exitCode = Artisan::call('demo:seed-core', ['--all' => true]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('needs at least one active location', Artisan::output());
        $this->assertSame(0, DB::table('products')->count());
        $this->assertSame(0, DB::table('transactions')->count());
        $this->assertSame(0, DB::table('units')->count());

        DB::disconnect('sqlite');
    }

    public function test_it_requires_force_before_seeding_in_a_production_environment(): void
    {
        $this->app->detectEnvironment(function (): string {
            return 'production';
        });

        $exitCode = Artisan::call('demo:seed-core', ['business_id' => 1]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('Refusing to seed demo data', Artisan::output());
    }

    private function demoCounts(): array
    {
        $tables = [
            'units',
            'brands',
            'categories',
            'tax_rates',
            'customer_groups',
            'expense_categories',
            'warranties',
            'selling_price_groups',
            'variation_group_prices',
            'types_of_services',
            'res_tables',
            'bookings',
            'notification_templates',
            'discounts',
            'discount_variations',
            'product_racks',
            'contacts',
            'accounts',
            'products',
            'product_variations',
            'variations',
            'transactions',
            'purchase_lines',
            'transaction_sell_lines',
            'transaction_sell_lines_purchase_lines',
            'stock_adjustment_lines',
            'transaction_payments',
            'account_transactions',
        ];
        $counts = [];

        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }

    private function createSeederSchema(): void
    {
        Schema::create('business', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('owner_id');
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
        });
        Schema::create('business_locations', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->boolean('is_active');
        });
        Schema::create('units', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('actual_name');
            $table->string('short_name');
            $table->boolean('allow_decimal');
            $table->integer('created_by');
            $table->integer('base_unit_id')->nullable();
            $table->decimal('base_unit_multiplier')->nullable();
            $table->timestamps();
        });
        Schema::create('brands', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('created_by');
            $table->timestamps();
        });
        Schema::create('categories', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('name');
            $table->string('short_code')->nullable();
            $table->integer('parent_id');
            $table->integer('created_by');
            $table->timestamps();
        });
        Schema::create('tax_rates', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('name');
            $table->float('amount');
            $table->boolean('is_tax_group');
            $table->integer('created_by');
            $table->timestamps();
        });
        Schema::create('customer_groups', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('name');
            $table->float('amount');
            $table->integer('created_by');
            $table->timestamps();
        });
        Schema::create('expense_categories', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('name');
            $table->string('code')->nullable();
            $table->integer('parent_id')->nullable();
            $table->timestamps();
        });
        Schema::create('warranties', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->integer('business_id');
            $table->text('description')->nullable();
            $table->integer('duration');
            $table->string('duration_type');
            $table->timestamps();
        });
        Schema::create('selling_price_groups', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('business_id');
            $table->timestamps();
        });
        Schema::create('variation_group_prices', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('variation_id');
            $table->integer('price_group_id');
            $table->decimal('price_inc_tax');
            $table->timestamps();
        });
        Schema::create('types_of_services', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('business_id');
            $table->text('location_price_group')->nullable();
            $table->decimal('packing_charge')->nullable();
            $table->string('packing_charge_type')->nullable();
            $table->boolean('enable_custom_fields')->default(false);
            $table->timestamps();
        });
        Schema::create('res_tables', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->integer('location_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('created_by');
            $table->timestamps();
        });
        Schema::create('bookings', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('contact_id');
            $table->integer('waiter_id')->nullable();
            $table->integer('table_id')->nullable();
            $table->integer('correspondent_id')->nullable();
            $table->integer('business_id');
            $table->integer('location_id');
            $table->dateTime('booking_start');
            $table->dateTime('booking_end');
            $table->integer('created_by');
            $table->string('booking_status');
            $table->text('booking_note')->nullable();
            $table->timestamps();
        });
        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('template_for');
            $table->text('email_body')->nullable();
            $table->text('sms_body')->nullable();
            $table->string('subject')->nullable();
            $table->boolean('auto_send')->default(false);
            $table->boolean('auto_send_sms')->default(false);
            $table->boolean('auto_send_wa_notif')->default(false);
            $table->timestamps();
        });
        Schema::create('discounts', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->integer('business_id');
            $table->integer('brand_id')->nullable();
            $table->integer('category_id')->nullable();
            $table->integer('location_id')->nullable();
            $table->integer('priority')->nullable();
            $table->string('discount_type')->nullable();
            $table->decimal('discount_amount')->default(0);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('applicable_in_spg')->nullable();
            $table->boolean('applicable_in_cg')->nullable();
            $table->timestamps();
        });
        Schema::create('discount_variations', function (Blueprint $table): void {
            $table->integer('discount_id');
            $table->integer('variation_id');
        });
        Schema::create('product_racks', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->integer('location_id');
            $table->integer('product_id');
            $table->string('rack')->nullable();
            $table->timestamps();
        });
        Schema::create('contacts', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('type');
            $table->string('name');
            $table->string('supplier_business_name')->nullable();
            $table->string('contact_id')->nullable();
            $table->string('mobile');
            $table->string('email')->nullable();
            $table->string('contact_status')->nullable();
            $table->integer('customer_group_id')->nullable();
            $table->integer('created_by');
            $table->boolean('is_default');
            $table->timestamps();
        });
        Schema::create('accounts', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('name');
            $table->string('account_number');
            $table->string('account_type')->nullable();
            $table->text('note')->nullable();
            $table->integer('created_by');
            $table->boolean('is_closed');
            $table->timestamps();
        });
        Schema::create('account_transactions', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('account_id');
            $table->string('type');
            $table->string('sub_type')->nullable();
            $table->decimal('amount');
            $table->string('reff_no')->nullable();
            $table->dateTime('operation_date');
            $table->integer('created_by');
            $table->integer('transaction_id')->nullable();
            $table->integer('transaction_payment_id')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('sku');
            $table->string('name');
            $table->string('type');
            $table->integer('unit_id');
            $table->integer('brand_id')->nullable();
            $table->integer('category_id')->nullable();
            $table->integer('sub_category_id')->nullable();
            $table->integer('tax')->nullable();
            $table->string('tax_type');
            $table->boolean('enable_stock');
            $table->decimal('alert_quantity');
            $table->string('barcode_type');
            $table->integer('created_by');
            $table->boolean('is_inactive');
            $table->boolean('not_for_selling');
            $table->timestamps();
        });
        Schema::create('product_variations', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('product_id');
            $table->string('name');
            $table->boolean('is_dummy');
            $table->timestamps();
        });
        Schema::create('variations', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('product_id');
            $table->string('sub_sku')->nullable();
            $table->string('name');
            $table->integer('product_variation_id');
            $table->decimal('default_purchase_price')->nullable();
            $table->decimal('dpp_inc_tax');
            $table->decimal('profit_percent');
            $table->decimal('default_sell_price')->nullable();
            $table->decimal('sell_price_inc_tax')->nullable();
            $table->timestamps();
        });
        Schema::create('product_locations', function (Blueprint $table): void {
            $table->integer('product_id');
            $table->integer('location_id');
            $table->timestamps();
        });
        Schema::create('variation_location_details', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('product_id');
            $table->integer('product_variation_id');
            $table->integer('variation_id');
            $table->integer('location_id');
            $table->decimal('qty_available');
            $table->timestamps();
        });
        Schema::create('transactions', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('business_id');
            $table->string('type');
            $table->string('ref_no')->nullable();
            $table->string('status');
            $table->string('payment_status');
            $table->integer('contact_id')->nullable();
            $table->integer('location_id')->nullable();
            $table->string('invoice_no')->nullable();
            $table->dateTime('transaction_date');
            $table->decimal('total_before_tax');
            $table->decimal('tax_amount');
            $table->decimal('discount_amount');
            $table->decimal('shipping_charges');
            $table->decimal('final_total');
            $table->integer('created_by');
            $table->text('additional_notes')->nullable();
            $table->integer('expense_category_id')->nullable();
            $table->integer('expense_for')->nullable();
            $table->integer('transfer_parent_id')->nullable();
            $table->integer('return_parent_id')->nullable();
            $table->integer('tax_id')->nullable();
            $table->string('discount_type')->nullable();
            $table->string('adjustment_type')->nullable();
            $table->decimal('total_amount_recovered')->nullable();
            $table->boolean('is_quotation')->default(false);
            $table->string('sub_status')->nullable();
            $table->timestamps();
        });
        Schema::create('purchase_lines', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('transaction_id');
            $table->integer('product_id');
            $table->integer('variation_id');
            $table->decimal('quantity');
            $table->decimal('pp_without_discount');
            $table->decimal('discount_percent');
            $table->decimal('purchase_price');
            $table->decimal('purchase_price_inc_tax');
            $table->decimal('item_tax');
            $table->integer('tax_id')->nullable();
            $table->decimal('quantity_sold')->default(0);
            $table->decimal('quantity_adjusted')->default(0);
            $table->decimal('quantity_returned')->default(0);
            $table->decimal('mfg_quantity_used')->default(0);
            $table->timestamps();
        });
        Schema::create('transaction_sell_lines', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('transaction_id');
            $table->integer('product_id');
            $table->integer('variation_id');
            $table->decimal('quantity');
            $table->decimal('unit_price_before_discount');
            $table->decimal('unit_price');
            $table->decimal('line_discount_amount');
            $table->decimal('unit_price_inc_tax');
            $table->decimal('item_tax');
            $table->integer('tax_id')->nullable();
            $table->decimal('quantity_returned')->default(0);
            $table->string('sell_line_note')->nullable();
            $table->timestamps();
        });
        Schema::create('transaction_sell_lines_purchase_lines', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('sell_line_id')->nullable();
            $table->integer('stock_adjustment_line_id')->nullable();
            $table->integer('purchase_line_id');
            $table->decimal('quantity');
            $table->decimal('qty_returned')->default(0);
            $table->timestamps();
        });
        Schema::create('stock_adjustment_lines', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('transaction_id');
            $table->integer('product_id');
            $table->integer('variation_id');
            $table->decimal('quantity');
            $table->decimal('unit_price')->nullable();
            $table->timestamps();
        });
        Schema::create('transaction_payments', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('transaction_id');
            $table->integer('business_id')->nullable();
            $table->decimal('amount');
            $table->string('method');
            $table->integer('account_id')->nullable();
            $table->dateTime('paid_on')->nullable();
            $table->integer('created_by')->nullable();
            $table->string('note')->nullable();
            $table->string('payment_ref_no')->nullable();
            $table->timestamps();
        });
    }
}

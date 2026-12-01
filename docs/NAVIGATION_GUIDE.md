# Cloud Khata navigation guide

This guide describes the main application navigation from the code in `resources/views/layouts/partials/header.blade.php` and `app/Http/Middleware/AdminSidebarMenu.php`.

## What this system is for

Cloud Khata is a browser-based business operations system built around point of sale, inventory, purchasing, customer/supplier records, expenses, payment accounts, and reports. It is intended for a business that needs to keep product stock and money-related transactions connected to its sales and purchases. Restaurant, repair, staff, and other add-on workflows can appear when their modules and business settings are enabled.

The business and current location matter: products, stock, sales, purchases, cash registers, and reports are generally scoped to the selected business and one or more business locations. Which actions a staff member can see and perform depends on their role permissions.

## End-to-end business workflow

1. **Set up the business** in **Settings > Business Settings**. Set the business identity, currency, tax and date preferences, and turn on only the features the business uses.
2. **Set up locations and staff access.** Add each branch under **Business Locations**, then use **User Management > Roles** to give staff only the permissions needed for their work. Add the staff accounts under **Users**.
3. **Create the catalog and opening inventory.** Add units, categories, brands, products and variations under **Products**. Configure taxes, selling prices, barcodes, and warranties as needed. Record starting quantities using **Import Opening Stock** or the product's opening-stock workflow.
4. **Add contacts.** Create suppliers for purchasing and customers for sales. Customer groups can be used to organize customers and support group-based pricing.
5. **Record inventory coming in.** Use **Purchases > Add Purchase** when buying stock from a supplier. Use purchase requisitions/orders first if those workflows are enabled. Purchases increase stock when processed according to their status. Use transfers to move stock between locations and adjustments to correct counted, damaged, lost, or expired quantities.
6. **Sell products.** Use **POS Sale** for cashier checkout, or **Sales > Add Sale** for a non-POS invoice. Save a draft when the sale is not ready to complete; use a quotation for a proposed sale. Sales reduce stock for the relevant location when processed. Collect payments against the sale and print or share the invoice/receipt where configured.
7. **Handle after-sale and operating transactions.** Use **Sell Return** for customer returns, **Purchase Return** for supplier returns, **Expenses** for operating costs, and **Payment Accounts** for cash/bank accounts, deposits, transfers, and account balance tracking.
8. **Review the business.** Use the dashboard for summaries and **Reports** for profit/loss, stock, tax, customer/supplier, payment, expense, register, and product-performance views. Filter by date and location where available; reports reflect the data entered into the system.

The menu is not a checklist of enabled capabilities: a menu item can be hidden when the user lacks permission, the business feature is disabled, or an optional module is unavailable.

## First: why buttons can be different for each user

The application does **not** show every button to every user. A menu item appears only when all required conditions are true:

1. The user has the required permission. Permissions are assigned from **User Management > Roles**.
2. The related business feature is enabled in **Settings > Business Settings**. For example: POS, purchases, expenses, accounts, stock transfers, tables, or bookings.
3. For add-on modules, the module is installed and active.

Manufacturing is disabled in this installation, so its provider does not register its routes or add its module-specific sidebar entry. The separate **Modules** management page is controlled by the `manage_modules` permission.

## Top bar

From left to right, the main top bar contains the following controls.

| Button or dropdown | What it does | When it appears |
| --- | --- | --- |
| Mobile menu button | Opens the sidebar on small screens. | Small screens only. |
| Collapse sidebar | Minimizes or expands the left sidebar. | Desktop screens. |
| Active subscription | Shows subscription/package information. | Superadmin module is available. |
| Back to previous user | Returns a Superadmin to the user account they were impersonating. | Only while using “sign in as user”. |
| Plus dropdown | Opens quick actions: Calendar, Add To Do, and Application Tour. | Calendar is standard; To Do needs Essentials; Tour needs the business Admin role. |
| Calculator | Opens the built-in calculator popup. | Medium screen and wider. |
| POS Sale | Opens the POS sale screen. | POS is enabled and the user has `sell.create`. |
| Repair quick action | Opens the Repair module’s header action. | Repair module is installed and its header is enabled. |
| Today’s Profit | Opens today’s profit information. | User has `profit_loss_report.view`. |
| Date | Displays today’s date. | Large screens. |
| Bell | Opens unread notifications and loads more notifications when available. | Standard. |
| User dropdown | Opens Profile and Sign Out. | Standard. |

### User dropdown

- **Profile**: view or update the current user’s profile and password.
- **Sign Out**: clears the current session and returns to the login screen.

## POS screen toolbar

The POS screen uses a separate header instead of the normal top bar. Depending on permissions, device size, POS settings, and enabled modules, its toolbar can include:

- **Location**: choose the branch for this sale when more than one location is available.
- **Keyboard shortcuts**: show the POS shortcut help.
- **View products**: open product suggestions on mobile when product suggestions are not hidden in POS settings.
- **Menu toggle**: show or hide the extra toolbar controls on small screens.
- **Go back**: return to the POS list, or to a module-provided return page.
- **Recent transactions**: open recent sales when this feature is not hidden in POS settings.
- **Service staff availability**: view staff availability when inline staff is enabled.
- **Close register**: close the current cash register; requires `close_cash_register`.
- **Service staff replacement**: enter an invoice number to reassign service staff; requires tables, service staff, or inline staff support.
- **Register details**: view the current register's details; requires `view_cash_register`.
- **Calculator**: open the calculator.
- **Sell return**: enter an invoice number to start a customer return.
- **Full Screen**: toggle full-screen display.
- **Suspended sales**: reopen sales that were paused for later.
- **Repair controls**: added when the Repair module is available and the sale is not itself a repair.
- **POS Sale**: switch back to a normal POS sale for a module-specific transaction; shown only in that transaction context and with `sell.create`.
- **Add Expense**: open the expense form; requires `expense.add`.

## Sidebar: normal working order

The business name at the top returns to **Home**. The adjacent green dot is a visual indicator, not a live connectivity check. The remaining sidebar entries are described below in the order the application creates them.

### 1. Home

Opens the dashboard. Use it to see business summaries, charts, recent activity, and the dashboard widgets that your role can access.

### 2. User Management

Visible when the user can view/create users or view roles.

- **Users**: create, edit, activate/deactivate, and manage staff login access.
- **Roles**: create roles and choose what each role can view, create, update, or delete.
- **Sales Commission Agents**: manage staff who receive sales commission.

### 3. Contacts

Visible to users with customer or supplier access.

- **Suppliers**: companies/people you buy from.
- **Customers**: people/companies you sell to.
- **Customer Groups**: group customers for pricing, reporting, or organization.
- **Import Contacts**: upload contacts in bulk when create permission is available.
- **Map**: shows contact locations; only appears when `GOOGLE_MAP_API_KEY` is configured.

### 4. Products

Visible when the user has product, brand, unit, or category permission.

- **List Products**: browse, search, edit, duplicate, or remove products.
- **Add Product**: create a product, variations, prices, stock settings, and tax settings.
- **Update Product Price**: change selling prices in bulk.
- **Print Labels**: generate barcode/label sheets for selected products.
- **Variations**: manage reusable variation templates such as Size or Color.
- **Import Products**: upload product data in bulk.
- **Import Opening Stock**: import initial stock quantities and values.
- **Selling Price Groups**: maintain different price lists for different customer groups or locations.
- **Units**: manage units such as Piece, Kg, Box, or Litre.
- **Categories**: manage product categories/subcategories.
- **Brands**: manage product brands.
- **Warranties**: create warranty options used by products and sales.

### 5. Purchases

Visible only when the **Purchases** business feature is enabled and the user has purchase permission.

- **Purchase Requisition**: internal request to buy stock; shown only when enabled in Common Settings.
- **Purchase Order**: formal supplier order; shown only when enabled in Common Settings.
- **List Purchases**: see received/draft/pending purchases and payments.
- **Add Purchase**: enter a new supplier purchase and received stock.
- **List Purchase Return**: return purchased items to suppliers.

### 6. Sales

Visible when the user has at least one sales-related permission.

- **Sales Order**: customer order before final sale; needs Sales Order setting and permission.
- **All Sales**: search and manage completed/direct sales.
- **Add Sale**: create a direct sale/invoice without the POS screen.
- **List POS**: review POS sales.
- **POS Sale**: open the cashier POS screen.
- **Add Draft / List Drafts**: save a sale for later completion.
- **Add Quotation / List Quotations**: prepare and manage customer quotations.
- **List Sell Return**: process customer returns.
- **Shipments**: manage delivery/shipping information.
- **Discounts**: create product/category/date-based discounts.
- **Subscriptions**: recurring customer subscriptions; only when enabled.
- **Import Sales**: import sales from a spreadsheet.

### 7. Stock Transfers

Visible when **Stock Transfers** is enabled and the user has purchase access.

- **List Stock Transfers**: view transfers between business locations.
- **Add Stock Transfer**: send stock from one location to another.

### 8. Stock Adjustment

Visible when **Stock Adjustment** is enabled and the user has purchase access.

- **List Stock Adjustments**: view adjustments already made.
- **Add Stock Adjustment**: correct stock for damage, loss, counting differences, or expiry.

### 9. Expenses

Visible when **Expenses** is enabled and the user can access expenses.

- **List Expenses**: review recorded operating expenses.
- **Add Expense**: record an expense and payment details.
- **Expense Categories**: create categories such as Rent, Utilities, or Transport.

### 10. Payment Accounts

Visible when **Accounts** is enabled and the user has account access.

- **List Accounts**: manage cash, bank, and other payment accounts.
- **Balance Sheet**: assets, liabilities, and equity overview.
- **Trial Balance**: debit/credit balance check.
- **Cash Flow**: incoming and outgoing money analysis.
- **Payment Account Report**: account transactions and balances.

### 11. Reports

Visible when the user has at least one report permission. Each report is also permission-controlled.

- **Profit/Loss**: sales income, purchases, expenses, and profit.
- **Purchase & Sell Report**: compare purchasing and selling activity.
- **Tax Report**: sales/purchase tax totals.
- **Contacts / Customer Groups**: customer and supplier balances/activity.
- **Stock Report**: current stock, value, and movement.
- **Stock Expiry Report**: only when product expiry is enabled.
- **Lot Report**: only when lot numbers are enabled.
- **Stock Adjustment Report**: only when stock adjustment is enabled.
- **Trending Products**: products with strongest demand.
- **Items, Product Purchase, Product Sell**: product-level performance reports.
- **Purchase Payment / Sell Payment**: payment collection and payment-out reports.
- **Expense Report**: expense totals and filters.
- **Register Report**: cash-register opening, closing, and activity.
- **Sales Representative**: sales and commission staff results.
- **Table Report**: restaurant tables; only when tables are enabled.
- **GST Sales / GST Purchase**: only when the GST configuration is enabled.
- **Service Staff Report**: only when service staff is enabled.
- **Activity Log**: actions taken in the system; business Admin only.

### 12. Backup
Visible to users with the `backup` permission. Use it to create or download backups. Treat backup files as sensitive because they can contain business data.

### 13. Modules and Superadmin
**Modules** is visible to users with the `manage_modules` permission and manages installed modules. The separately injected **Superadmin** menu requires the `superadmin` permission; an optional **Subscription** entry is added under Settings for users with the relevant subscription and business-settings permissions. Manufacturing is disabled in this installation, so its provider does not register its routes or add its menu.

### 14. Restaurant/service menus

These only appear when their matching business features are enabled.

- **Bookings**: create and manage customer reservations.
- **Kitchen**: kitchen order queue and cooking status.
- **Orders**: service-staff order list and serving status.
- **Tables**: restaurant table setup, under Settings.
- **Modifiers**: product add-ons/modifiers, under Settings.
- **Types of Service**: delivery, dine-in, takeaway, etc., under Settings.

### 15. Notification Templates

Visible with `send_notifications` permission. Create reusable messages used for invoices, receipts, and other customer/staff notifications.

### 16. Settings
Visible when the user has one or more settings permissions.

- **Business Settings**: business profile, currency, date/time, enabled features, POS settings, tax labels, and operational preferences.
- **Business Locations**: create/manage branches, addresses, and location-specific settings.
- **Invoice Settings**: invoice schemes and layouts.
- **Barcode Settings**: barcode type and label configuration.
- **Receipt Printers**: configure compatible receipt printers.
- **Tax Rates**: create and manage tax percentages.
- **Tables, Modifiers, Types of Service**: restaurant-specific settings, when their features are enabled.
- **Subscription**: appears only when the Superadmin module and the required permissions are available.

Active add-on modules can contribute extra menus and header controls. For example, the Essentials module can add header shortcuts, and the Repair module can add repair actions. Therefore, the items above describe the core menu; a particular installation may show additional module-specific entries.

## Optional demo data (manual)

To populate an existing business with clearly labeled sample records, run this command manually from the project directory:

```bash
php artisan demo:seed-core <business_id>
```

To seed every existing business instead, run:

```bash
php artisan demo:seed-core --all
```

Each business must have an existing owner user and at least one active location. The all-business run is one transaction: if any business is missing a prerequisite or seeding fails, the whole batch is rolled back. The command does not create businesses, users, locations, permissions, or module settings. It refuses to run in `production` or `live` unless `--force` is explicitly supplied; use that override only when demo data in that environment is intentional.

For each selected business, the repeatable seed creates 10 records per area for the main catalog and transaction workflows: units, brands, categories, tax rates, customer groups, suppliers, customers, expense categories, payment accounts, products, purchases, sales, stock adjustments, expenses, warranties, selling-price groups, service types, restaurant tables, bookings, notification templates, inactive discounts, product racks, sales orders, quotations, draft sales, purchase orders, and purchase requisitions. It also creates 10 stock transfers when that business has at least two active locations; otherwise transfers are skipped. Each of the 10 selling-price groups receives a demo price for each of the 10 demo products. In addition, it seeds a due sale, a due purchase, one linked sell return, and one linked purchase return so the dashboard's due and return totals have representative data. A paid sale, purchase, and expense are dated today so the default dashboard date filter shows non-zero totals.

The extra fixtures are deliberately safe for demonstration: bookings are historical and completed or cancelled, discounts are inactive and expired, notification auto-send options are off, and drafts/orders/quotations do not post payments or change stock. Demo sales, purchases, and returns update stock consistently; the due transactions have no payment records. Re-running the command reuses its `CKDEMO` records rather than adding another batch.

This intentionally does not create users, roles, or permissions, and does not change business feature toggles, locations, invoice schemes, printer configuration, payment-account/location assignments, cash registers, platform subscriptions, or disabled/add-on modules. Those can affect access, live accounting/stock, or platform configuration. Some dropdowns are sourced from built-in options, so they are intentionally left alone. The command is opt-in and is not part of the normal `db:seed` flow.

## Safe daily workflow

1. Set up **Settings** first: business details, locations, taxes, invoices, units, categories, and printers.
2. Add **Contacts**: suppliers and customers.
3. Add **Products** and then record opening stock or purchases.
4. Use **POS Sale** or **Add Sale** to make sales.
5. Use **Expenses**, **Payment Accounts**, and **Reports** for financial tracking.
6. Use **User Management > Roles** before giving staff access, so they only see the functions they need.

## If a button is missing

Check these in order:

1. Sign in with the correct user.
2. Go to **User Management > Roles** and grant the matching permission.
3. Go to **Settings > Business Settings** and enable the related business feature.
4. If it belongs to an add-on, confirm the module is installed/active and the business subscription allows it.
5. Log out and log back in so the business session refreshes.

## Code locations for future updates

- Sidebar rules: `app/Http/Middleware/AdminSidebarMenu.php`
- Top bar controls: `resources/views/layouts/partials/header.blade.php`
- Sidebar display: `resources/views/layouts/partials/sidebar.blade.php`
- Main application routes: `routes/web.php`
- Module availability check: `app/Utils/ModuleUtil.php`
 
<?php

use App\Http\Controllers\AccountGroupController;
use App\Http\Controllers\BankOtherController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CashbookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\ConsignorController;
use App\Http\Controllers\CostController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DummyInvoiceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FixedAssetController;
use App\Http\Controllers\FreightController;
use App\Http\Controllers\FreightRecordController;
use App\Http\Controllers\FreightServiceController;
use App\Http\Controllers\GeneralLedgerController;
use App\Http\Controllers\InvoiceCompanyProfileController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LandingCostController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\PackingController;
use App\Http\Controllers\PackingUsageController;
use App\Http\Controllers\PaymentEntryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseInventoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalaryAdvanceController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SalesProfitLossController;
use App\Http\Controllers\ShipmentPlanController;
use App\Http\Controllers\StaffLoanController;
use App\Http\Controllers\StaffLoanRepaymentController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SubLedgerController;
use App\Http\Controllers\SupplierAdvanceController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware(['auth'])->group(function () {

    Route::resource('employees', EmployeeController::class)->except(['show']);
    Route::put(
        '/employees/{employee}/salary-advances/{salaryAdvance}/payments/{payment}',
        [SalaryAdvanceController::class, 'updateReturn']
    )->name('employees.salary-advances.payments.update');
    Route::resource(
        'invoice-company-profiles',
        InvoiceCompanyProfileController::class
    )->only(['index', 'create', 'store', 'edit', 'update']);

    Route::get(
        'cashbooks',
        [CashbookController::class, 'index']
    )->name('cashbooks.index');

    Route::get(
        'cashbooks/create',
        [CashbookController::class, 'create']
    )->name('cashbooks.create');

    Route::post(
        'cashbooks',
        [CashbookController::class, 'store']
    )->name('cashbooks.store');

    Route::get(
        'cashbooks/ledger/{ledger}/subledgers',
        [CashbookController::class, 'subLedgers']
    )->name('cashbooks.subledgers');

    Route::get(
        'items/parent-search',
        [ItemController::class, 'parentSearch']
    )->name('items.parent.search');

    Route::post(
        'items/update-parent',
        [ItemController::class, 'updateParent']
    )->name('items.parent.update');

    Route::resource('salary-advances', SalaryAdvanceController::class);

    Route::get('salary-advances/{salaryAdvance}/return', [SalaryAdvanceController::class, 'returnForm'])
        ->name('salary-advances.return');

    Route::post('salary-advances/{salaryAdvance}/return', [SalaryAdvanceController::class, 'storeReturn'])
        ->name('salary-advances.store-return');

    Route::get('reports/general-ledger', [GeneralLedgerController::class, 'index'])
        ->name('reports.general-ledger');

    Route::post('reports/general-ledger', [GeneralLedgerController::class, 'report'])
        ->name('reports.general-ledger.report');
    Route::get('/reports/trial-balance', [ReportController::class, 'trialBalance'])->name('reports.trial_balance');
    Route::get('/reports/balance-sheet', [ReportController::class, 'balanceSheet'])->name('reports.balance-sheet');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('categories', CategoryController::class);
    Route::resource('items', ItemController::class);
    Route::get('/items/{item}/purchase-history',[PurchaseController::class, 'purchaseHistory'])->name('items.purchase-history');
    Route::resource('purchases', PurchaseController::class);
    Route::post(
        '/purchases/{purchase}/amendment',
        [PurchaseController::class, 'storeAmendment']
    )->name('purchases.amendment.store');
    Route::resource('sales', SaleController::class);
    Route::get('suppliers/supplier-summary', [ReportController::class, 'supplierSummary'])->name('reports.supplier-summary');
    Route::resource('suppliers', SupplierController::class);
    Route::get('/customers/local', [CustomerController::class, 'local'])
        ->middleware('permission:customers.local')
        ->name('customers.local');
    Route::get('/customers/export', [CustomerController::class, 'export'])
        ->middleware('permission:customers.export')
        ->name('customers.export');
    Route::get('customers/customer-summary-local', [ReportController::class, 'customerSummaryLocal'])->name('reports.customer-summary-local');
    Route::get('customers/customer-summary-export', [ReportController::class, 'customerSummaryExport'])->name('reports.customer-summary-export');
    Route::resource('customers', CustomerController::class);
    Route::put(
        '/customers/{customerId}/payments/{paymentId}',
        [CustomerController::class, 'updatePayment']
    )->name('customers.payments.update');

    Route::post(
        '/customers/{id}/amendments',
        [SaleController::class, 'storeAmendment']
    )->name('customers.amendments.store');

    Route::prefix('dummy-invoices')->name('dummy-invoices.')->group(function () {

        Route::get('/', [DummyInvoiceController::class, 'index'])
            ->name('index');

        Route::get('/sales/create', [DummyInvoiceController::class, 'createSales'])
            ->name('sales.create');

        Route::get('/purchases/create', [DummyInvoiceController::class, 'createPurchase'])
            ->name('purchases.create');

        Route::get('/sales/{id}', [DummyInvoiceController::class, 'getSale'])
            ->name('get-sale');

        Route::get('/purchases/{id}', [DummyInvoiceController::class, 'getPurchase'])
            ->name('get-purchase');

        Route::post('/', [DummyInvoiceController::class, 'store'])
            ->name('store');

        Route::get('/{dummyInvoice}/edit', [DummyInvoiceController::class, 'edit'])
            ->name('edit');

        Route::put('/{dummyInvoice}', [DummyInvoiceController::class, 'update'])
            ->name('update');

        Route::delete('/{dummyInvoice}', [DummyInvoiceController::class, 'destroy'])
            ->name('destroy');
    });

    Route::resource('staff-loans', StaffLoanController::class)
        ->names('staff-loans');

    Route::get('staff-loan-repayments',
        [StaffLoanRepaymentController::class, 'index']
    )->name('staff-loan-repayments.index');

    Route::get('staff-loans/{staffLoan}/repayments/create',
        [StaffLoanRepaymentController::class, 'create']
    )->name('staff-loan-repayments.create');

    Route::post('staff-loans/{staffLoan}/repayments',
        [StaffLoanRepaymentController::class, 'store']
    )->name('staff-loan-repayments.store');

    Route::get('staff-loan-repayments/{repayment}/edit',
        [StaffLoanRepaymentController::class, 'edit']
    )->name('staff-loan-repayments.edit');

    Route::put('staff-loan-repayments/{repayment}',
        [StaffLoanRepaymentController::class, 'update']
    )->name('staff-loan-repayments.update');

    Route::delete('staff-loan-repayments/{repayment}',
        [StaffLoanRepaymentController::class, 'destroy']
    )->name('staff-loan-repayments.destroy');

    // Customer Currency Statement
    Route::get(
        '/customers/{id}/currency-statement/{currency}',
        [CustomerController::class, 'currencyStatement']
    )->name('customers.currency-statement');

    // Currency Opening Balance
    Route::post(
        '/customers/{id}/currency-statement/{currency}/opening-balance',
        [CustomerController::class, 'storeCurrencyOpeningBalance']
    )->name('customers.currency-opening-balance.store');

    // Currency Payment
    Route::post(
        '/customers/{id}/currency-statement/{currency}/payments',
        [CustomerController::class, 'storeCurrencyPayment']
    )->name('customers.currency-payments.store');

    Route::put(
        '/customers/{id}/currency-statement/{currency}/payments/{paymentId}',
        [CustomerController::class, 'updateCurrencyPayment']
    )->name('customers.currency-payments.update');

    Route::delete(
        '/customers/{id}/currency-statement/{currency}/payments/{paymentId}',
        [CustomerController::class, 'deleteCurrencyPayment']
    )->name('customers.currency-payments.delete');

    Route::resource('fixed-assets', FixedAssetController::class);
    Route::post('/fixed-assets/{id}/opening-balance', [
        FixedAssetController::class,
        'storeOpeningBalance',
    ])->name('fixed-assets.opening-balance');
    Route::get('/purchases/{purchase}/invoice', [PurchaseController::class, 'invoice'])->name('purchases.invoice');
    Route::get('/purchases/{purchase}/invoice/pdf', [PurchaseController::class, 'invoicePdf'])->name('purchases.invoice.pdf');
    Route::get('/sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
    Route::get('/sales/{id}/invoice-pdf', [SaleController::class, 'invoicePdf'])->name('sales.invoice.pdf');
    Route::get(
        '/sales/{id}/export-invoice-pdf',
        [SaleController::class, 'invoiceExportPdf']
    )->name('sales.export.invoice.pdf');
    Route::get('/export-sales/{sale}/invoice', [SaleController::class, 'invoiceExport'])->name('export-sales.invoice');
    Route::get('/stock-summary', [StockController::class, 'summary'])->name('stock.summary');
    Route::resource('purchase-inventories', PurchaseInventoryController::class);
    Route::resource('expenses', ExpenseController::class);
    Route::patch('expenses/{id}/mark-paid', [ExpenseController::class, 'markPaid'])
        ->name('expenses.mark-paid');
    Route::resource('packing-usages', PackingUsageController::class);
    Route::resource('expense-categories', ExpenseCategoryController::class);
    Route::get('/expense-categories/{id}/statement', [ExpenseCategoryController::class, 'statement'])->name('expense-categories.statement');
    Route::get('/inventory-summary', [PurchaseInventoryController::class, 'inventorySummary'])->name('inventory.summary');
    Route::get('/export-sales/create', [SaleController::class, 'createExport'])->name('export-sales.create');
    Route::post('/export-sales/store', [SaleController::class, 'storeExport'])->name('export-sales.store');
    Route::get('/export-sales/{id}/edit', [SaleController::class, 'editExport'])->name('export-sales.edit');
    Route::put('/export-sales/{id}', [SaleController::class, 'updateExport'])->name('export-sales.update');
    Route::delete('/export-sales/{id}', [SaleController::class, 'destroyExport'])->name('export-sales.destroy');
    Route::get('/export-sales', [SaleController::class, 'indexExport'])->name('export-sales.index');
    Route::get('/customers/{id}/statement', [CustomerController::class, 'statement'])->name('customers.statement');
    Route::post('/customers/{id}/payment', [CustomerController::class, 'storePayment'])->name('customers.payment.store');
    Route::get('/suppliers/{id}/statement', [SupplierController::class, 'statement'])->name('suppliers.statement');
    Route::post('/suppliers/{id}/payment', [SupplierController::class, 'storePayment'])->name('suppliers.payment.store');
    Route::post('/suppliers/{id}/inventory-payment', [SupplierController::class, 'storeInventoryPayment'])->name('suppliers.inventory.payment.store');
    Route::post('/suppliers/{id}/asset-payment', [SupplierController::class, 'storeAssetPayment'])->name('suppliers.asset.payment.store');
    Route::post('/suppliers/{supplier}/opening-balance', [SupplierController::class, 'storeOpeningBalance'])->name('suppliers.opening-balance');
    Route::put(
        '/suppliers/{supplierId}/payments/{paymentId}',
        [SupplierController::class, 'updatePayment']
    )->name('suppliers.payment.update');
    Route::post('/customers/{customer}/opening-balance', [CustomerController::class, 'storeOpeningBalance'])->name('customers.opening-balance');

    Route::get('/salaryadvances/employees', [EmployeeController::class, 'salaryAdvanceIndex'])
        ->name('salaryadvances.employees.index');

    Route::get('/employees/{id}/statement', [EmployeeController::class, 'statement'])
        ->name('employees.statement');

    Route::post('/employees/{employee}/opening-balance', [
        EmployeeController::class,
        'storeOpeningBalance',
    ])->name('employees.opening-balance');

    Route::prefix('pos')->group(function () {

        Route::get('/local', [PosController::class, 'local'])->name('pos.local');
        Route::get('/export', [PosController::class, 'export'])->name('pos.export');
    });

    Route::prefix('costs')->name('costs.')->controller(CostController::class)->group(function () {

        Route::get('/', 'index')->name('index');
        Route::get('/cost-category', 'indexCostCategory')->name('index.costcategory');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');

        Route::get('/sub-categories/{categoryId}', 'getSubCategories')
            ->name('sub-categories');

        Route::post(
            '/sub-categories/{id}/opening-balance',
            'storeOpeningBalance'
        )->name('sub-categories.opening-balance');

        Route::put('/{id}', 'updateCost')->name('update');

        Route::put('/payments/{paymentId}', 'updatePayment')
            ->name('payments.update');

        Route::get('/sub-categories/{id}/statement', 'statementSubCategory')
            ->name('sub-categories.statement');

        Route::post('/categories', 'storeCategory')
            ->name('categories.store');

        Route::post('/sub-categories', 'storeSubCategory')
            ->name('sub-categories.store');

        Route::get('/{id}', 'show')->name('show');

        Route::post('/{id}/payments', 'storePayment')
            ->name('payments.store');
    });

    Route::resource('shipment-plans', ShipmentPlanController::class);
    Route::get('/shipment-plans/{id}/pdf', [ShipmentPlanController::class, 'pdf'])
        ->name('shipment-plans.pdf');
    Route::resource('packings', PackingController::class);
    Route::get('/packings/{id}/pdf', [PackingController::class, 'pdf'])
        ->name('packings.pdf');
    Route::prefix('reports')->group(function () {

        Route::get('/item-profit-analysis', [ReportController::class, 'itemProfitAnalysis'])
            ->name('reports.item-profit-analysis');

        Route::get('/item-profit-analysis/pdf', [ReportController::class, 'itemProfitAnalysisPdf'])
            ->name('reports.item-profit-analysis-pdf');

        Route::get('/invoice-profit-analysis', [ReportController::class, 'invoiceProfitAnalysis'])
            ->name('reports.invoice-profit-analysis');

        Route::post('/invoice-profit-analysis-save', [ReportController::class, 'invoiceProfitAnalysisStore'])
            ->name('reports.invoice-profit-analysis-save');

        Route::get('/invoice-profit-analysis/{sale}/pdf', [ReportController::class, 'invoiceProfitAnalysisPdf'])
            ->name('reports.invoice-profit-analysis-pdf');

        Route::get('/branch-comparison', [ReportController::class, 'indexBranchComparison'])
            ->name('reports.branch-comparison');

        Route::post('/branch-comparison', [ReportController::class, 'generateBranchComparison'])
            ->name('reports.branch-comparison.generate');
    });

    Route::prefix('sales-profit-loss')
        ->name('sales-profit-loss.')
        ->group(function () {

            Route::get('/', [
                SalesProfitLossController::class,
                'index',
            ])->name('index');

            Route::get('/create', [
                SalesProfitLossController::class,
                'create',
            ])->name('create');

            Route::post('/', [
                SalesProfitLossController::class,
                'store',
            ])->name('store');

            Route::get('/{sale}/edit', [
                SalesProfitLossController::class,
                'edit',
            ])->name('edit');

            Route::put('/{salesProfitLoss}', [
                SalesProfitLossController::class,
                'update',
            ])->name('update');

            Route::get(
                '/{sale}/pdf',
                [SalesProfitLossController::class, 'pdf']
            )->name('pdf');
        });

    Route::get('/payment-entries', [PaymentEntryController::class, 'index'])
        ->name('payment-entries.index');

    Route::get('/payment-entries/parties', [PaymentEntryController::class, 'getParties'])
        ->name('payment-entries.parties');

    Route::post('/payment-entries', [PaymentEntryController::class, 'store'])
        ->name('payment-entries.store');

    Route::get('/supplier-advances',
        [SupplierAdvanceController::class, 'index']
    )->name('supplier-advances.index');

    Route::post('/supplier-advances',
        [SupplierAdvanceController::class, 'store']
    )->name('supplier-advances.store');

    Route::resource('freight-records', FreightRecordController::class);
    Route::get('/freight-records/{id}/pdf', [FreightRecordController::class, 'pdf'])
        ->name('freight-records.pdf');
    Route::resource('/landing-costs', LandingCostController::class);

    Route::get('/freight-expenses/{id}/statement', [
        FreightController::class,
        'statement',
    ])->name('freight-expenses.statement');

    Route::resource('consignors', ConsignorController::class)
        ->except(['show']);

    Route::post('/freights/bulk-payment', [FreightController::class, 'bulkPayment'])
        ->name('freights.bulk-payment');

    Route::post('/freight-expenses/{id}/opening-balance', [
        FreightController::class,
        'storeOpeningBalance',
    ])->name('freight-expenses.opening-balance');

    // freight Currency Statement
    Route::get(
        '/freight-expenses/{id}/currency-statement/{currency}',
        [FreightController::class, 'currencyStatement']
    )->name('freight-expenses.currency-statement');

    // Currency Payment
    Route::post(
        '/freight-expenses/{id}/currency-statement/{currency}/payments',
        [FreightController::class, 'storeCurrencyPayment']
    )->name('freight-expenses.currency-payments.store');

    Route::put(
        '/freight-expenses/{id}/currency-statement/{currency}/payments/{paymentId}',
        [FreightController::class, 'updateCurrencyPayment']
    )->name('freight-expenses.currency-payments.update');

    Route::delete(
        '/freight-expenses/{id}/currency-statement/{currency}/payments/{paymentId}',
        [FreightController::class, 'deleteCurrencyPayment']
    )->name('freight-expenses.currency-payments.delete');

    Route::get('/freights/{id}/edit-data', [
        FreightController::class,
        'editData',
    ])->name('freights.edit-data');

    Route::put('/freight-services/{serviceId}/invoices/{freightId}', [
        FreightController::class,
        'updateInvoice',
    ])->name('freight-services.invoice.update');

    Route::get('/freight-expenses/{id}/statement-service', [FreightController::class, 'statementService'])->name('freight-services.statement');

    Route::resource('freight-services', FreightServiceController::class)->except(['show', 'destroy']);
    Route::resource('freights', FreightController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('freights/{id}/payment', [FreightController::class, 'payment'])->name('freights.payment');
    Route::post('freights/{id}/cancel', [FreightController::class, 'cancel'])->name('freights.cancel');
    Route::put(
        '/freight-services/{serviceId}/payments/{paymentId}',
        [FreightController::class, 'updateServicePayment']
    )->name('freight-services.payment.update');
});

Route::prefix('bank-others')
    ->name('bank-others.')
    ->controller(BankOtherController::class)
    ->group(function () {

        // Banks & Others
        Route::get('/', 'index')->name('index');

        Route::get('/create-type', 'createType')
            ->name('create-type');

        Route::post('/store-type', 'storeType')
            ->name('store-type');

        // Entries
        Route::get('/entries', 'entries')
            ->name('entries');

        Route::get('/entries/create', 'createEntry')
            ->name('create-entry');

        Route::post('/entries/store', 'storeEntry')
            ->name('store-entry');

        // Individual statement
        Route::get('/{id}/statement', 'statement')
            ->name('statement');

        // Payment
        Route::post('/{id}/payment', 'storePayment')
            ->name('payment');
    });

Route::middleware(['auth'])->prefix('accounting')->name('accounting.')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Chart of Accounts
    |--------------------------------------------------------------------------
    */

    Route::get(
        'chart-of-accounts',
        [ChartOfAccountController::class, 'index']
    )->name('chart-of-accounts.index');

    /*
    |--------------------------------------------------------------------------
    | Account Groups
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'account-groups',
        AccountGroupController::class
    )->except(['show']);

    /*
    |--------------------------------------------------------------------------
    | Ledgers
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'ledgers',
        LedgerController::class
    )->except(['show']);

    /*
    |--------------------------------------------------------------------------
    | Sub Ledgers
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'sub-ledgers',
        SubLedgerController::class
    )->except(['show']);

    /*
    |--------------------------------------------------------------------------
    | AJAX
    |--------------------------------------------------------------------------
    */

    Route::get(
        'ledgers/by-account-group/{accountGroup}',
        [LedgerController::class, 'byAccountGroup']
    )->name('ledgers.by-account-group');
});

use App\Http\Controllers\JournalEntryController;
use App\Http\Controllers\RoleController;

Route::middleware(['auth'])
    ->prefix('accounting')
    ->name('accounting.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Journal Entries
        |--------------------------------------------------------------------------
        */

        Route::resource(
            'journal-entries',
            JournalEntryController::class
        );

        /*
        |--------------------------------------------------------------------------
        | Journal Entry AJAX
        |--------------------------------------------------------------------------
        */

        Route::get(
            'journal-entries/account-groups/{accountType}',
            [JournalEntryController::class, 'accountGroups']
        )->name('journal-entries.account-groups');

        Route::get(
            'journal-entries/ledgers/{accountGroup}',
            [JournalEntryController::class, 'ledgers']
        )->name('journal-entries.ledgers');

        Route::get(
            'journal-entries/sub-ledgers/{ledger}',
            [JournalEntryController::class, 'subLedgers']
        )->name('journal-entries.sub-ledgers');
    });

Route::middleware(['auth', 'head.office'])
    ->prefix('branches')
    ->name('branches.')
    ->group(function () {

        // Branch management
        Route::get('/', [BranchController::class, 'index'])
            ->name('index');

        Route::get('/create', [BranchController::class, 'create'])
            ->name('create');

        Route::post('/', [BranchController::class, 'store'])
            ->name('store');

        Route::get('/{branch}/edit', [BranchController::class, 'edit'])
            ->name('edit');

        Route::put('/{branch}', [BranchController::class, 'update'])
            ->name('update');

        Route::post('/{branch}/toggle-status', [
            BranchController::class,
            'toggleStatus',
        ])->name('toggle-status');

        // Branch users
        Route::get('/{branch}/users', [
            BranchController::class,
            'users',
        ])->name('users');

        Route::get('/{branch}/users/create', [
            BranchController::class,
            'createUser',
        ])->name('users.create');

        Route::post('/{branch}/users', [
            BranchController::class,
            'storeUser',
        ])->name('users.store');

        Route::get('/{branch}/users/{user}/edit', [
            BranchController::class,
            'editUser',
        ])->name('users.edit');

        Route::put('/{branch}/users/{user}', [
            BranchController::class,
            'updateUser',
        ])->name('users.update');

        Route::post('/{branch}/users/{user}/toggle-status', [
            BranchController::class,
            'toggleUserStatus',
        ])->name('users.toggle-status');

        Route::delete('/{branch}/users/{user}', [
            BranchController::class,
            'destroyUser',
        ])->name('users.destroy');
    });

Route::middleware(['auth', 'permission:roles.manage'])
    ->prefix('roles')
    ->name('roles.')
    ->controller(RoleController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{role}/edit', 'edit')->name('edit');
        Route::put('/{role}', 'update')->name('update');
        Route::delete('/{role}', 'destroy')->name('destroy');
    });

use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatementOfAccountController;

Route::middleware(['auth'])
    ->prefix('settings')
    ->name('settings.')
    ->controller(SettingsController::class)
    ->group(function () {
        Route::get('/invoice-logo', 'invoiceLogo')
            ->name('invoice-logo');

        Route::post('/invoice-logo/{type}', 'updateInvoiceLogo')
            ->name('invoice-logo.update');
    });

Route::middleware(['auth', 'permission:accounting.chart-of-accounts'])
    ->prefix('account-setup')
    ->name('account-setup.')
    ->controller(ChartOfAccountController::class)
    ->group(function () {
        Route::get('/', 'create')->name('create');
        Route::post('/', 'store')->name('store');

        Route::get('/account-types/{accountType}/groups', 'groups')
            ->name('groups');

        Route::get('/groups/{accountGroup}/ledgers', 'ledgers')
            ->name('ledgers');

        Route::get('/ledgers/{ledger}/subledgers', 'subLedgers')
            ->name('subledgers');
    });

Route::middleware(['auth'])
    ->prefix('statements')
    ->name('statements.')
    ->controller(StatementOfAccountController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');

        // Branch 2 creates drafts.
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');

        // Submit a Branch 2 draft to Branch 1.
        Route::post('/{statement}/submit', 'submit')
            ->name('submit');

        // View and edit, with authorization enforced in the controller.
        Route::get('/{statement}/edit', 'edit')->name('edit');
        Route::put('/{statement}', 'update')->name('update');
        Route::get('/{statement}', 'show')->name('show');
    });

use App\Http\Controllers\ProfitLossController;

Route::middleware(['auth'])->group(function () {
    Route::get('/reports/profit-loss', [
        ProfitLossController::class,
        'index',
    ])->name('reports.profit-loss');
});

Route::get('/test/clear-erp-data', function () {

    // Allow only local and testing environments
    abort_unless(app()->environment(['local', 'testing']), 403);

    $tables = [
        'branch_item_stocks',
        'cashbook_transactions',
        'consignors',
        'costs',
        'cost_categories',
        'cost_payments',
        'cost_sub_categories',
        'customers',
        'customer_currency_opening_balances',
        'customer_currency_payments',
        'employees',
        'expenses',
        'expense_categories',
        'expense_details',
        'expense_detail_fifos',
        'fixed_assets',
        'fixed_asset_payments',
        'freights',
        'freight_currency_payments',
        'freight_payments',
        'freight_records',
        'freight_services',
        'invoice_profit_reports',
        'invoice_profit_report_items',
        'journal_entries',
        'journal_entry_details',
        'journal_entry_references',
        'landing_costs',
        'packings',
        'packing_items',
        'packing_item_customers',
        'purchases',
        'purchase_amendments',
        'purchase_inventories',
        'purchase_inventory_items',
        'purchase_inventory_payments',
        'purchase_items',
        'purchase_payments',
        'salary_advances',
        'salary_advance_payments',
        'sales',
        'sales_amendments',
        'sales_payments',
        'sales_profit_losses',
        'sales_profit_loss_items',
        'sale_items',
        'sale_item_fifos',
        'shipment_plans',
        'shipment_plan_items',
        'shipment_plan_item_customers',
        'suppliers',
    ];

    DB::statement('SET FOREIGN_KEY_CHECKS = 0');

    try {
        foreach ($tables as $table) {

            // Ensure table exists before truncating
            if (DB::getSchemaBuilder()->hasTable($table)) {
                DB::table($table)->truncate();
            }
        }
    } finally {
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    }
    // Recreate Chart of Accounts
    Artisan::call('db:seed', [
        '--class' => 'ChartOfAccountsSeeder',
    ]);

    return response()->json([
        'success' => true,
        'message' => 'ERP tables cleared and Chart of Accounts recreated successfully.',
        'tables_cleared' => count($tables),
        'seeder_output' => Artisan::output(),
    ]);
});

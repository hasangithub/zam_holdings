<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AccountType;
use App\Models\AccountGroup;
use App\Models\Ledger;
use App\Models\SubLedger;
use Illuminate\Support\Facades\DB;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            SubLedger::truncate();
            Ledger::truncate();
            AccountGroup::truncate();
            AccountType::truncate();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        }

        /*
        =========================
        ACCOUNT TYPES (ORDERED)
        =========================
        */
        $assets     = AccountType::firstOrCreate(['name' => 'Assets']);
        $expenses   = AccountType::firstOrCreate(['name' => 'Expenses']);
        $income     = AccountType::firstOrCreate(['name' => 'Income']);
        $liability  = AccountType::firstOrCreate(['name' => 'Liability']);

        /*
        =========================
        ACCOUNT GROUPS
        =========================
        */

        // ASSETS
        $currentAssets = AccountGroup::firstOrCreate([
            'account_type_id' => $assets->id,
            'name' => 'Current Assets'
        ]);

        $fixedAssets = AccountGroup::firstOrCreate([
            'account_type_id' => $assets->id,
            'name' => 'Fixed Assets'
        ]);

        // LIABILITY
        $currentLiab = AccountGroup::firstOrCreate([
            'account_type_id' => $liability->id,
            'name' => 'Current Liabilities'
        ]);

        $nonCurrentLiab = AccountGroup::firstOrCreate([
            'account_type_id' => $liability->id,
            'name' => 'Non Current Liabilities'
        ]);

        // INCOME
        $sales = AccountGroup::firstOrCreate([
            'account_type_id' => $income->id,
            'name' => 'Sales'
        ]);

        // EXPENSES
        $cogs = AccountGroup::firstOrCreate([
            'account_type_id' => $expenses->id,
            'name' => 'Cost of Goods Sold'
        ]);

        $operating = AccountGroup::firstOrCreate([
            'account_type_id' => $expenses->id,
            'name' => 'Operating Expenses'
        ]);

        /*
        =========================
        LEDGERS
        =========================
        */

        // CASH & BANK
        $cash = Ledger::firstOrCreate([
            'account_group_id' => $currentAssets->id,
            'name' => 'Cash and Bank Account'
        ]);

        $salaryAdvance = Ledger::firstOrCreate([
            'account_group_id' => $currentAssets->id,
            'name' => 'Salary Advance'
        ]);

        $buildingsProperty = Ledger::firstOrCreate([
            'account_group_id' => $fixedAssets->id,
            'name' => 'Buildings & Property'
        ]);

        $officeFurniture = Ledger::firstOrCreate([
            'account_group_id' => $fixedAssets->id,
            'name' => 'Office Furniture & Fixtures'
        ]);

        $vehicles = Ledger::firstOrCreate([
            'account_group_id' => $fixedAssets->id,
            'name' => 'Vehicles'
        ]);

        // RECEIVABLES
        $ar = Ledger::firstOrCreate([
            'account_group_id' => $currentAssets->id,
            'name' => 'Accounts Receivable'
        ]);

        // INVENTORY
        $inventory = Ledger::firstOrCreate([
            'account_group_id' => $currentAssets->id,
            'name' => 'Inventory'
        ]);

        // LIABILITY
        $ap = Ledger::firstOrCreate([
            'account_group_id' => $currentLiab->id,
            'name' => 'Accounts Payable'
        ]);

        $accruedExpenses = Ledger::firstOrCreate([
            'account_group_id' => $currentLiab->id,
            'name' => 'Accrued Expenses'
        ]);

        $nap = Ledger::firstOrCreate([
            'account_group_id' => $nonCurrentLiab->id,
            'name' => 'Non-Current Accounts Payable'
        ]);

        // INCOME
        $localSales = Ledger::firstOrCreate([
            'account_group_id' => $sales->id,
            'name' => 'Local Sales'
        ]);

        $exportSales = Ledger::firstOrCreate([
            'account_group_id' => $sales->id,
            'name' => 'Export Sales'
        ]);

        // EXPENSES
        $salaryExpense = Ledger::firstOrCreate([
            'account_group_id' => $cogs->id,
            'name' => 'Local'
        ]);

        $electricity = Ledger::firstOrCreate([
            'account_group_id' => $cogs->id,
            'name' => 'Export'
        ]);

        $fuel = Ledger::firstOrCreate([
            'account_group_id' => $cogs->id,
            'name' => 'Freight Charges'
        ]);

        $rent = Ledger::firstOrCreate([
            'account_group_id' => $cogs->id,
            'name' => ' Packing Material'
        ]);

        SubLedger::firstOrCreate([
            'ledger_id' => $inventory->id,
            'name' => 'Trading Goods Inventory'
        ]);

        SubLedger::firstOrCreate([
            'ledger_id' => $inventory->id,
            'name' => 'Packing Material Inventory'
        ]);

        $otherIncome = AccountGroup::firstOrCreate([
            'account_type_id' => $income->id,
            'name' => 'Other Income'
        ]);

        $equity = AccountGroup::firstOrCreate([
            'account_type_id' => $liability->id,
            'name' => 'Equity'
        ]);

        $equity = Ledger::firstOrCreate([
            'account_group_id' => $equity->id,
            'name' => 'Capital'
        ]);

        $accruedFreightExpenses = Ledger::firstOrCreate([
            'account_group_id' => $currentLiab->id,
            'name' => 'Accrued Freight Expenses'
        ]);

        $staffLoan = Ledger::firstOrCreate([
            'account_group_id' => $fixedAssets->id,
            'name' => 'Staff Loan'
        ]);

        $supplierAdvance = Ledger::firstOrCreate([
            'account_group_id' => $currentAssets->id,
            'name' => 'Supplier Advance'
        ]);
    }
}

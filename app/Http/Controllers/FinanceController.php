<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\Invoice;
use App\Models\PurchaseInvoice;
use App\Models\Voucher;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinanceController extends Controller
{
    public function index()
    {
        // Cashiers see their own branch, current day only.
        $user = Auth::user();
        $isCashier = $user->hasRole('cashier');
        $branchId = $isCashier ? $user->branch_id : null;

        // Scoped cashiers never receive the chart of accounts at all —
        // neither loaded nor passed to the view (server-side restriction).
        $accounts = $isCashier ? collect() : FinancialAccount::all();
        $showAccountsChart = ! $isCashier;
        $vouchers = Voucher::with(['account', 'contraAccount', 'branch'])
            ->when($isCashier, fn ($q) => $q->where('branch_id', $branchId)->whereDate('voucher_date', today()))
            ->latest('voucher_date')->take(25)->get();
        $expenses = Expense::with('branch')
            ->when($isCashier, fn ($q) => $q->where('branch_id', $branchId)->whereDate('expense_date', today()))
            ->latest('expense_date')->take(20)->get();
        $branches = Branch::where('is_active', true)->get();

        $invoiceBase = Invoice::where('status', '!=', 'cancelled')
            ->when($isCashier, fn ($q) => $q->where('branch_id', $branchId)->whereDate('billed_at', today()));
        $totalSales = (clone $invoiceBase)->sum('grand_total');
        $totalMakingRevenue = (clone $invoiceBase)->sum('making_total');
        $totalPurchases = PurchaseInvoice::when($isCashier, fn ($q) => $q->where('branch_id', $branchId)->whereDate('bill_date', today()))->sum('total_amount');
        $totalExpenses = Expense::when($isCashier, fn ($q) => $q->where('branch_id', $branchId)->whereDate('expense_date', today()))->sum('amount');
        $totalCgst = (clone $invoiceBase)->sum('cgst_amount');
        $totalSgst = (clone $invoiceBase)->sum('sgst_amount');
        $totalIgst = (clone $invoiceBase)->sum('igst_amount');
        $inputGst = PurchaseInvoice::when($isCashier, fn ($q) => $q->where('branch_id', $branchId)->whereDate('bill_date', today()))->sum('gst_amount');
        $netReceivables = (clone $invoiceBase)->sum('balance_due');
        $netPayables = PurchaseInvoice::when($isCashier, fn ($q) => $q->where('branch_id', $branchId)->whereDate('bill_date', today()))
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as due')->value('due');

        return view('finance.index', compact(
            'accounts', 'showAccountsChart', 'vouchers', 'expenses', 'branches',
            'totalSales', 'totalMakingRevenue', 'totalPurchases', 'totalExpenses',
            'totalCgst', 'totalSgst', 'totalIgst', 'inputGst', 'netReceivables', 'netPayables'
        ));
    }

    public function storeVoucher(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'type' => 'required|in:payment,receipt,journal,contra',
            'account_id' => 'required|exists:financial_accounts,id',
            'contra_account_id' => 'nullable|exists:financial_accounts,id',
            'amount' => 'required|numeric|min:1',
            'voucher_date' => 'required|date',
            'narration' => 'required|string',
        ]);

        $voucher = DB::transaction(function () use ($data) {
            $voucher = Voucher::create($data + [
                'voucher_no' => 'VCH-'.strtoupper(Str::random(6)),
                'created_by' => Auth::id(),
            ]);

            $acc = FinancialAccount::findOrFail($data['account_id']);
            if ($data['type'] === 'receipt') {
                $acc->increment('balance', $data['amount']);
            } elseif ($data['type'] === 'payment') {
                $acc->decrement('balance', $data['amount']);
            }

            return $voucher;
        });

        AuditService::log('Finance', 'create_voucher', "Posted voucher {$voucher->voucher_no} ({$data['type']}) for ₹{$data['amount']}", $voucher);

        return back()->with('success', "Voucher {$voucher->voucher_no} posted.");
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'category' => 'required|string',
            'amount' => 'required|numeric|min:1',
            'expense_date' => 'required|date',
            'paid_via' => 'required|string',
            'description' => 'required|string',
        ]);

        $expense = Expense::create($data + ['created_by' => Auth::id()]);

        AuditService::log('Finance', 'create_expense', "Recorded expense {$data['category']} (₹{$data['amount']})", $expense);

        return back()->with('success', 'Expense recorded.');
    }

    public function destroyVoucher(Voucher $voucher)
    {
        $vchNo = $voucher->voucher_no;

        // Deleting a posted voucher must reverse its balance effect,
        // otherwise account balances silently diverge from the ledger.
        DB::transaction(function () use ($voucher) {
            $acc = FinancialAccount::find($voucher->account_id);
            if ($acc) {
                if ($voucher->type === 'receipt') {
                    $acc->decrement('balance', $voucher->amount);
                } elseif ($voucher->type === 'payment') {
                    $acc->increment('balance', $voucher->amount);
                }
            }

            $voucher->delete();
        });

        AuditService::log('Finance', 'delete_voucher', "Deleted voucher {$vchNo} and reversed its balance effect");

        return back()->with('success', "Voucher {$vchNo} deleted.");
    }

    public function destroyExpense(Expense $expense)
    {
        $category = $expense->category;
        $amount = $expense->amount;
        $expense->delete();
        AuditService::log('Finance', 'delete_expense', "Deleted expense {$category} (₹{$amount})");

        return back()->with('success', "Expense {$category} (₹{$amount}) deleted.");
    }
}

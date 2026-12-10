<?php

namespace App\Http\Controllers;

use App\Models\CashMovement;
use App\Models\CashShift;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Support\Audit;
use App\Support\Msg;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = $request->filled('month') ? Carbon::createFromFormat('!Y-m', $request->query('month'))->startOfMonth() : now()->startOfMonth();

        $expenses = Expense::with(['category', 'creator'])
            ->whereBetween('expense_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('expense_date')->orderByDesc('id')
            ->get();

        return view('finance.expenses', [
            'month'      => $month,
            'expenses'   => $expenses,
            'total'      => (int) $expenses->sum('amount'),
            'prevTotal'  => (int) Expense::whereBetween('expense_date', [
                $month->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $month->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ])->sum('amount'),
            'categories' => ExpenseCategory::orderByDesc('is_active')->orderBy('name')->get(),
            'openShift'  => CashShift::where('status', 'OPEN')->exists(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'amount'              => ['required', 'integer', 'min:1', 'max:1000000000'],
            'expense_date'        => ['required', 'date', 'before_or_equal:today'],
            'note'                => ['nullable', 'string', 'max:150'],
            'source'              => ['required', Rule::in(['OTHER', 'DRAWER'])],
        ], array_merge(Msg::messages(), [
            'date'            => ':attribute tidak valid.',
            'before_or_equal' => ':attribute tidak boleh di masa depan.',
        ]), [
            'expense_category_id' => 'Kategori',
            'amount'              => 'Jumlah',
            'expense_date'        => 'Tanggal',
            'note'                => 'Keterangan',
            'source'              => 'Sumber dana',
        ]);

        $shift = null;
        if ($data['source'] === 'DRAWER') {
            $shift = CashShift::where('status', 'OPEN')->latest('id')->first();
            if (! $shift) {
                return back()->withInput()->with('error', 'Tidak ada shift terbuka. Buka shift dulu, atau pilih sumber dana "Lainnya".');
            }
        }

        DB::transaction(function () use ($data, $request, $shift) {
            $expense = Expense::create([
                'expense_category_id' => (int) $data['expense_category_id'],
                'amount'              => (int) $data['amount'],
                'expense_date'        => $data['expense_date'],
                'note'                => $data['note'] ?? null,
                'source'              => $data['source'],
                'created_by'          => $request->user()->id,
            ]);

            if ($shift) {
                $cat = ExpenseCategory::find($expense->expense_category_id);
                CashMovement::create([
                    'cash_shift_id' => $shift->id,
                    'type'          => 'OUT',
                    'amount'        => $expense->amount,
                    'note'          => 'Pengeluaran: ' . ($cat?->name ?? '-') . ($expense->note ? ' - ' . $expense->note : ''),
                    'expense_id'    => $expense->id,
                    'user_id'       => $request->user()->id,
                ]);
            }
        });

        Audit::log('expense.created', 'Catat pengeluaran Rp ' . number_format((int) $data['amount'], 0, ',', '.')
            . ' (' . ($data['source'] === 'DRAWER' ? 'kas laci' : 'lainnya') . ')' . (! empty($data['note']) ? ': ' . $data['note'] : ''));

        return back()->with('success', 'Pengeluaran dicatat.');
    }

    public function destroy(Expense $expense)
    {
        if ($expense->source === 'DRAWER') {
            return back()->with('error', 'Pengeluaran dari kas laci tidak bisa dihapus (sudah masuk hitungan kas shift). Catat koreksinya sebagai "Kas masuk" di menu Kas.');
        }

        Audit::log('expense.deleted', 'Hapus pengeluaran Rp ' . number_format((int) $expense->amount, 0, ',', '.') . ' (' . $expense->expense_date->format('d/m/Y') . ')', $expense);
        $expense->delete();

        return back()->with('success', 'Pengeluaran dihapus.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:expense_categories,name'],
        ], Msg::messages(), ['name' => 'Nama kategori']);

        ExpenseCategory::create(['name' => trim($data['name'])]);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function toggleCategory(ExpenseCategory $category)
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', $category->is_active ? 'Kategori diaktifkan.' : 'Kategori dinonaktifkan.');
    }
}

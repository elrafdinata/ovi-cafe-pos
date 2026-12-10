<?php

namespace App\Http\Controllers;

use App\Models\CapitalEntry;
use App\Models\OwnerWithdrawal;
use App\Support\Audit;
use App\Support\Msg;
use Illuminate\Http\Request;

class CapitalController extends Controller
{
    private function rules(string $dateField): array
    {
        return [
            'amount'   => ['required', 'integer', 'min:1', 'max:10000000000'],
            $dateField => ['required', 'date', 'before_or_equal:today'],
            'note'     => ['nullable', 'string', 'max:150'],
        ];
    }

    private function messages(): array
    {
        return array_merge(Msg::messages(), [
            'date'            => ':attribute tidak valid.',
            'before_or_equal' => ':attribute tidak boleh di masa depan.',
        ]);
    }

    public function index(Request $request)
    {
        $capital     = CapitalEntry::orderByDesc('entry_date')->orderByDesc('id')->limit(50)->get();
        $withdrawals = OwnerWithdrawal::orderByDesc('withdrawal_date')->orderByDesc('id')->limit(50)->get();

        $capitalTotal     = (int) CapitalEntry::sum('amount');
        $withdrawalsTotal = (int) OwnerWithdrawal::sum('amount');

        // Rekap 6 bulan terakhir (bulan ini di atas).
        $start = now()->startOfMonth()->subMonthsNoOverflow(5);
        $capByMonth = CapitalEntry::where('entry_date', '>=', $start->toDateString())->get()
            ->groupBy(fn ($e) => $e->entry_date->format('Y-m'))->map(fn ($g) => (int) $g->sum('amount'));
        $wdByMonth = OwnerWithdrawal::where('withdrawal_date', '>=', $start->toDateString())->get()
            ->groupBy(fn ($e) => $e->withdrawal_date->format('Y-m'))->map(fn ($g) => (int) $g->sum('amount'));

        $months = [];
        for ($i = 0; $i < 6; $i++) {
            $m = now()->startOfMonth()->subMonthsNoOverflow($i);
            $k = $m->format('Y-m');
            $months[] = ['label' => $m->translatedFormat('F Y'), 'capital' => $capByMonth[$k] ?? 0, 'withdrawals' => $wdByMonth[$k] ?? 0];
        }

        return view('finance.capital', [
            'capital'          => $capital,
            'withdrawals'      => $withdrawals,
            'capitalTotal'     => $capitalTotal,
            'withdrawalsTotal' => $withdrawalsTotal,
            'balance'          => $capitalTotal - $withdrawalsTotal,
            'months'           => $months,
            'tab'              => $request->query('tab') === 'penarikan' ? 'penarikan' : 'modal',
        ]);
    }

    public function storeCapital(Request $request)
    {
        $data = $request->validate($this->rules('entry_date'), $this->messages(),
            ['amount' => 'Jumlah', 'entry_date' => 'Tanggal', 'note' => 'Keterangan']);

        CapitalEntry::create([
            'amount'     => (int) $data['amount'],
            'entry_date' => $data['entry_date'],
            'note'       => $data['note'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        Audit::log('capital.created', 'Catat modal masuk Rp ' . number_format((int) $data['amount'], 0, ',', '.'));

        return redirect()->route('finance.capital', ['tab' => 'modal'])->with('success', 'Modal masuk dicatat.');
    }

    public function storeWithdrawal(Request $request)
    {
        $data = $request->validate($this->rules('withdrawal_date'), $this->messages(),
            ['amount' => 'Jumlah', 'withdrawal_date' => 'Tanggal', 'note' => 'Keterangan']);

        OwnerWithdrawal::create([
            'amount'          => (int) $data['amount'],
            'withdrawal_date' => $data['withdrawal_date'],
            'note'            => $data['note'] ?? null,
            'created_by'      => $request->user()->id,
        ]);

        Audit::log('withdrawal.created', 'Catat penarikan Owner Rp ' . number_format((int) $data['amount'], 0, ',', '.'));

        return redirect()->route('finance.capital', ['tab' => 'penarikan'])->with('success', 'Penarikan Owner dicatat.');
    }

    public function destroyCapital(CapitalEntry $entry)
    {
        Audit::log('capital.deleted', 'Hapus catatan modal Rp ' . number_format((int) $entry->amount, 0, ',', '.'), $entry);
        $entry->delete();

        return redirect()->route('finance.capital', ['tab' => 'modal'])->with('success', 'Catatan modal dihapus.');
    }

    public function destroyWithdrawal(OwnerWithdrawal $withdrawal)
    {
        Audit::log('withdrawal.deleted', 'Hapus catatan penarikan Rp ' . number_format((int) $withdrawal->amount, 0, ',', '.'), $withdrawal);
        $withdrawal->delete();

        return redirect()->route('finance.capital', ['tab' => 'penarikan'])->with('success', 'Catatan penarikan dihapus.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\FinanceReport;
use App\Services\ReportExport;
use App\Support\BusinessDay;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class FinanceController extends Controller
{
    public function index()
    {
        return view('finance.index', [
            'r' => FinanceReport::profit(BusinessDay::today()->startOfMonth(), BusinessDay::today()->endOfDay()),
        ]);
    }

    public function profit(Request $request)
    {
        [$from, $to] = $this->range($request);
        $t = BusinessDay::today(); // tanggal hari operasional sekarang
        [$pf, $pt] = ReportExport::previousRange($from, $to);

        $dl = fn (string $format) => URL::temporarySignedRoute(
            'finance.profit.download', now()->addMinutes(15),
            ['format' => $format, 'from' => $from->toDateString(), 'to' => $to->toDateString()]
        );

        return view('finance.profit', [
            'from'    => $from,
            'to'      => $to,
            'r'       => FinanceReport::profit($from, $to),
            'prev'    => FinanceReport::profit($pf, $pt),
            'prevFrom' => $pf,
            'prevTo'  => $pt,
            'xlsxUrl' => $dl('xlsx'),
            'pdfUrl'  => $dl('pdf'),
            'quick'   => [
                'Hari ini'   => [$t->toDateString(), $t->toDateString()],
                '7 hari'     => [$t->copy()->subDays(6)->toDateString(), $t->toDateString()],
                'Bulan ini'  => [$t->copy()->startOfMonth()->toDateString(), $t->toDateString()],
                'Bulan lalu' => [$t->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $t->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            ],
        ]);
    }

    /** Unduh Excel/PDF laba rugi. Dijaga tanda tangan URL (tautan dibuat hanya di halaman Laba rugi milik Owner). */
    public function download(Request $request, string $format)
    {
        [$from, $to] = $this->range($request);
        $name = 'laba-rugi-' . $from->format('Ymd') . ($from->isSameDay($to) ? '' : '-' . $to->format('Ymd'));

        if ($format === 'xlsx') {
            abort_unless(class_exists(\ZipArchive::class), 500, 'Ekstensi PHP "zip" belum aktif. Aktifkan extension=zip di php.ini.');
            $path = ReportExport::profitXlsx($from, $to);

            return response()->download($path, $name . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        $pdf = ReportExport::profitPdf($from, $to);

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '.pdf"',
            'Content-Length'      => (string) strlen($pdf),
        ]);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : BusinessDay::today()->startOfMonth();
        $to   = $request->filled('to')   ? Carbon::parse($request->query('to'))->endOfDay()     : BusinessDay::today()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366)->startOfDay();
        }

        return [$from, $to];
    }
}

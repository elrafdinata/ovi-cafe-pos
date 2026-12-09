<?php

namespace App\Http\Controllers;

use App\Services\ReportExport;
use App\Services\SalesReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        // Tautan unduhan bertanda tangan (berlaku 15 menit) agar bisa dibuka di peramban HP tanpa login ulang.
        $dl = fn (string $format) => URL::temporarySignedRoute(
            'reports.download', now()->addMinutes(15),
            ['format' => $format, 'from' => $from->toDateString(), 'to' => $to->toDateString()]
        );

        return view('reports.index', [
            'from'  => $from,
            'to'    => $to,
            'r'     => SalesReport::summary($from, $to),
            'xlsxUrl' => $dl('xlsx'),
            'pdfUrl'  => $dl('pdf'),
            'quick' => [
                'Hari ini'  => [now()->toDateString(), now()->toDateString()],
                'Kemarin'   => [now()->subDay()->toDateString(), now()->subDay()->toDateString()],
                '7 hari'    => [now()->subDays(6)->toDateString(), now()->toDateString()],
                'Bulan ini' => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            ],
        ]);
    }

    /** Unduh Excel/PDF. Dilindungi tanda tangan URL (middleware "signed"), bukan sesi login. */
    public function download(Request $request, string $format)
    {
        [$from, $to] = $this->range($request);

        $name = 'laporan-penjualan-' . $from->format('Ymd') . ($from->isSameDay($to) ? '' : '-' . $to->format('Ymd'));

        if ($format === 'xlsx') {
            abort_unless(class_exists(\ZipArchive::class), 500, 'Ekstensi PHP "zip" belum aktif. Aktifkan extension=zip di php.ini.');
            $path = ReportExport::xlsx($from, $to);

            return response()->download($path, $name . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        $pdf = ReportExport::pdf($from, $to);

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

        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfDay();
        $to   = $request->filled('to')   ? Carbon::parse($request->query('to'))->endOfDay()     : now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366)->startOfDay();
        }

        return [$from, $to];
    }
}

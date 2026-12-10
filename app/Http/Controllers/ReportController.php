<?php

namespace App\Http\Controllers;

use App\Services\Reporting\CsvFormatter;
use App\Services\Reporting\MonthlySeries;
use App\Services\Reporting\ReportPeriod;
use App\Services\Reporting\StatisticsService;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan perpustakaan (anggota 5), khusus admin dan petugas.
 * Route ada di routes/modules/laporan.php.
 */
class ReportController extends Controller
{
    private const TOP_LIMIT = 10;

    public function __construct(private readonly StatisticsService $stats)
    {
    }

    public function index(Request $request): View
    {
        $period = $this->period($request);

        $fines = $this->stats->fineSummary($period);
        $trend = $this->stats->loanTrend($period);

        return view('reports.index', [
            'period' => $period,
            'presets' => ReportPeriod::PRESETS,
            'topBooks' => $this->stats->topBooks($period, self::TOP_LIMIT),
            'topMembers' => $this->stats->topMembers($period, self::TOP_LIMIT),
            'fines' => $fines,
            'loanTotal' => (int) array_sum($trend),
            'labels' => array_map(MonthlySeries::label(...), array_keys($trend)),
            'loanValues' => array_values($trend),
            'fineValues' => array_values($fines['by_month']),
            'query' => $request->only(['periode', 'dari', 'sampai']),
        ]);
    }

    /** Ekspor CSV: buku | anggota | denda, untuk periode yang sama dengan halaman laporan. */
    public function export(Request $request, string $type): StreamedResponse
    {
        $period = $this->period($request);

        [$header, $rows] = match ($type) {
            'buku' => [
                ['Peringkat', 'Judul', 'Penulis', 'Kategori', 'Jumlah dipinjam'],
                array_map(
                    fn ($r) => [$r['rank'], $r['name'], $r['author'], $r['category'], $r['loan_count']],
                    $this->stats->topBooks($period, 1000)
                ),
            ],
            'anggota' => [
                ['Peringkat', 'Kode anggota', 'Nama', 'Jumlah transaksi', 'Jumlah buku'],
                array_map(
                    fn ($r) => [$r['rank'], $r['member_code'], $r['name'], $r['loan_count'], $r['book_count']],
                    $this->stats->topMembers($period, 1000)
                ),
            ],
            'denda' => [
                ['Kode anggota', 'Nama', 'Jatuh tempo', 'Dikembalikan', 'Hari terlambat', 'Denda (Rp)', 'Status', 'Tanggal lunas'],
                array_map(
                    fn ($r) => [
                        $r['member_code'], $r['name'], $r['due_date'], $r['returned_at'],
                        $r['days_late'], $r['amount'], $r['status'], $r['paid_at'],
                    ],
                    $this->stats->fineRows($period)
                ),
            ],
            default => abort(404),
        };

        $filename = sprintf('laporan-%s-%s_%s.csv', $type, $period->startDate(), $period->endDate());

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
            fputcsv($out, $header, ',', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($out, CsvFormatter::row($row), ',', '"', '\\');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function period(Request $request): ReportPeriod
    {
        $request->validate([
            'periode' => ['nullable', Rule::in(array_keys(ReportPeriod::PRESETS))],
            'dari' => ['nullable', 'date_format:Y-m-d', 'required_if:periode,custom'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'required_if:periode,custom', 'after_or_equal:dari'],
        ], [
            'dari.required_if' => 'Isi tanggal mulai untuk rentang kustom.',
            'sampai.required_if' => 'Isi tanggal akhir untuk rentang kustom.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ]);

        return ReportPeriod::fromInput(
            $request->only(['periode', 'dari', 'sampai']),
            new DateTimeImmutable(now()->toDateString())
        );
    }
}

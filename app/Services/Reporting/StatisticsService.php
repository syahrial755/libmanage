<?php

namespace App\Services\Reporting;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Algoritma 6: statistik dashboard dan laporan.
 *
 *  - Buku terpopuler   : jumlah baris loan_details per buku, untuk peminjaman
 *                        yang tanggal pinjamnya (loans.loan_date) ada di periode.
 *  - Anggota teraktif  : jumlah transaksi peminjaman per anggota di periode
 *                        (seri diputus jumlah buku, lalu nama).
 *  - Denda per periode : denda dihitung pada tanggal pengembalian
 *                        (loans.returned_at), karena denda lahir saat buku kembali.
 *
 * Agregasi dikerjakan database (GROUP BY); pengurutan/peringkat dan pengisian bulan
 * kosong dikerjakan kelas murni (Ranking, MonthlySeries) supaya bisa diuji tanpa DB.
 * Hanya memakai query builder (tanpa model) agar portabel MySQL/SQLite.
 */
class StatisticsService
{
    /**
     * Angka ringkas untuk dashboard admin/petugas. "Aktif" = returned_at IS NULL.
     *
     * @return array<string, int|float>
     */
    public function overview(DateTimeImmutable $today): array
    {
        $day = $today->format('Y-m-d');

        $unpaid = DB::table('fines')
            ->where('status', 'belum_lunas')
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(amount), 0) as total')
            ->first();

        return [
            'titles' => (int) DB::table('books')->count(),
            'out_of_stock' => (int) DB::table('books')->where('stock', '<', 1)->count(),
            'active_members' => (int) DB::table('members')->where('status', 'aktif')->count(),
            'active_loans' => (int) DB::table('loans')->whereNull('returned_at')->count(),
            'overdue_loans' => (int) DB::table('loans')
                ->whereNull('returned_at')
                ->where('due_date', '<', $day)
                ->count(),
            'unpaid_fines' => (int) $unpaid->n,
            'unpaid_fine_total' => (float) $unpaid->total,
            'open_reservations' => (int) DB::table('reservations')
                ->whereIn('status', ['menunggu', 'siap_diambil'])
                ->count(),
        ];
    }

    /**
     * Peminjaman yang lewat jatuh tempo dan belum kembali, paling lama di atas.
     *
     * @return list<array{loan_id:int, member_code:string, name:string, due_date:string, days_late:int}>
     */
    public function overdueLoans(DateTimeImmutable $today, int $limit = 5): array
    {
        $day = $today->format('Y-m-d');

        return DB::table('loans')
            ->join('members', 'members.id', '=', 'loans.member_id')
            ->join('users', 'users.id', '=', 'members.user_id')
            ->whereNull('loans.returned_at')
            ->where('loans.due_date', '<', $day)
            ->orderBy('loans.due_date')
            ->orderBy('loans.id')
            ->limit($limit)
            ->get(['loans.id as loan_id', 'members.member_code', 'users.name', 'loans.due_date'])
            ->map(function ($row) use ($today) {
                $due = new DateTimeImmutable(substr((string) $row->due_date, 0, 10));

                return [
                    'loan_id' => (int) $row->loan_id,
                    'member_code' => (string) $row->member_code,
                    'name' => (string) $row->name,
                    'due_date' => $due->format('Y-m-d'),
                    'days_late' => (int) $due->diff($today)->days,
                ];
            })
            ->all();
    }

    /**
     * @return list<array{rank:int, id:int, name:string, author:?string, category:?string, loan_count:int}>
     */
    public function topBooks(ReportPeriod $period, int $limit = 10): array
    {
        $rows = DB::table('loan_details')
            ->join('loans', 'loans.id', '=', 'loan_details.loan_id')
            ->join('books', 'books.id', '=', 'loan_details.book_id')
            ->leftJoin('authors', 'authors.id', '=', 'books.author_id')
            ->leftJoin('categories', 'categories.id', '=', 'books.category_id')
            ->whereBetween('loans.loan_date', [$period->startDate(), $period->endDate()])
            ->groupBy('books.id', 'books.title', 'authors.name', 'categories.name')
            ->select([
                'books.id as id',
                'books.title as name',
                'authors.name as author',
                'categories.name as category',
                DB::raw('COUNT(loan_details.id) as loan_count'),
            ])
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'author' => $r->author,
                'category' => $r->category,
                'loan_count' => (int) $r->loan_count,
            ])
            ->all();

        return Ranking::top($rows, 'loan_count', $limit);
    }

    /**
     * @return list<array{rank:int, id:int, member_code:string, name:string, loan_count:int, book_count:int}>
     */
    public function topMembers(ReportPeriod $period, int $limit = 10): array
    {
        $rows = DB::table('loans')
            ->join('members', 'members.id', '=', 'loans.member_id')
            ->join('users', 'users.id', '=', 'members.user_id')
            ->leftJoin('loan_details', 'loan_details.loan_id', '=', 'loans.id')
            ->whereBetween('loans.loan_date', [$period->startDate(), $period->endDate()])
            ->groupBy('members.id', 'members.member_code', 'users.name')
            ->select([
                'members.id as id',
                'members.member_code as member_code',
                'users.name as name',
                DB::raw('COUNT(DISTINCT loans.id) as loan_count'),
                DB::raw('COUNT(loan_details.id) as book_count'),
            ])
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'member_code' => (string) $r->member_code,
                'name' => (string) $r->name,
                'loan_count' => (int) $r->loan_count,
                'book_count' => (int) $r->book_count,
            ])
            ->all();

        return Ranking::top($rows, 'loan_count', $limit, 'name', 'book_count');
    }

    /**
     * Ringkasan denda yang jatuh (buku kembali) dalam periode.
     *
     * @return array{count:int, days:int, total:float, paid:float, unpaid:float, by_month:array<string,float>}
     */
    public function fineSummary(ReportPeriod $period): array
    {
        $base = fn () => DB::table('fines')
            ->join('loans', 'loans.id', '=', 'fines.loan_id')
            ->whereBetween('loans.returned_at', [$period->startDate(), $period->endDate()]);

        $t = $base()->selectRaw(
            'COUNT(*) as n,
             COALESCE(SUM(fines.days_late), 0) as days,
             COALESCE(SUM(fines.amount), 0) as total,
             COALESCE(SUM(CASE WHEN fines.status = \'lunas\' THEN fines.amount ELSE 0 END), 0) as paid'
        )->first();

        $perMonth = [];
        foreach ($base()
            ->selectRaw($this->monthExpr('loans.returned_at').' as ym, SUM(fines.amount) as total')
            ->groupBy('ym')
            ->get() as $row) {
            $perMonth[(string) $row->ym] = (float) $row->total;
        }

        $total = (float) $t->total;
        $paid = (float) $t->paid;

        return [
            'count' => (int) $t->n,
            'days' => (int) $t->days,
            'total' => $total,
            'paid' => $paid,
            'unpaid' => $total - $paid,
            'by_month' => MonthlySeries::fill($period->monthKeys(), $perMonth),
        ];
    }

    /**
     * Jumlah transaksi peminjaman per bulan (berdasarkan tanggal pinjam).
     *
     * @return array<string, float>
     */
    public function loanTrend(ReportPeriod $period): array
    {
        $perMonth = [];

        foreach (DB::table('loans')
            ->whereBetween('loan_date', [$period->startDate(), $period->endDate()])
            ->selectRaw($this->monthExpr('loan_date').' as ym, COUNT(*) as n')
            ->groupBy('ym')
            ->get() as $row) {
            $perMonth[(string) $row->ym] = (float) $row->n;
        }

        return MonthlySeries::fill($period->monthKeys(), $perMonth);
    }

    /**
     * Baris denda terperinci untuk ekspor CSV.
     *
     * @return list<array<string, mixed>>
     */
    public function fineRows(ReportPeriod $period): array
    {
        return DB::table('fines')
            ->join('loans', 'loans.id', '=', 'fines.loan_id')
            ->join('members', 'members.id', '=', 'loans.member_id')
            ->join('users', 'users.id', '=', 'members.user_id')
            ->whereBetween('loans.returned_at', [$period->startDate(), $period->endDate()])
            ->orderBy('loans.returned_at')
            ->orderBy('fines.id')
            ->get([
                'members.member_code', 'users.name', 'loans.due_date', 'loans.returned_at',
                'fines.days_late', 'fines.amount', 'fines.status', 'fines.paid_at',
            ])
            ->map(fn ($r) => [
                'member_code' => (string) $r->member_code,
                'name' => (string) $r->name,
                'due_date' => substr((string) $r->due_date, 0, 10),
                'returned_at' => substr((string) $r->returned_at, 0, 10),
                'days_late' => (int) $r->days_late,
                'amount' => (float) $r->amount,
                'status' => (string) $r->status,
                'paid_at' => $r->paid_at ? substr((string) $r->paid_at, 0, 16) : '',
            ])
            ->all();
    }

    /**
     * Ringkasan pribadi untuk dashboard anggota.
     *
     * @return array{active_books:int, overdue_loans:int, next_due:?string, unpaid_fine_total:float, open_reservations:int}
     */
    public function memberOverview(int $memberId, DateTimeImmutable $today): array
    {
        $day = $today->format('Y-m-d');

        $activeLoans = fn () => DB::table('loans')
            ->where('member_id', $memberId)
            ->whereNull('returned_at');

        $nextDue = $activeLoans()->min('due_date');

        return [
            'active_books' => (int) DB::table('loan_details')
                ->join('loans', 'loans.id', '=', 'loan_details.loan_id')
                ->where('loans.member_id', $memberId)
                ->whereNull('loan_details.returned_at')
                ->count(),
            'overdue_loans' => (int) $activeLoans()->where('due_date', '<', $day)->count(),
            'next_due' => $nextDue ? substr((string) $nextDue, 0, 10) : null,
            'unpaid_fine_total' => (float) DB::table('fines')
                ->join('loans', 'loans.id', '=', 'fines.loan_id')
                ->where('loans.member_id', $memberId)
                ->where('fines.status', 'belum_lunas')
                ->sum('fines.amount'),
            'open_reservations' => (int) DB::table('reservations')
                ->where('member_id', $memberId)
                ->whereIn('status', ['menunggu', 'siap_diambil'])
                ->count(),
        ];
    }

    /** Ekspresi SQL "YYYY-MM" menurut driver. $column selalu konstanta internal, bukan input pengguna. */
    private function monthExpr(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }
}

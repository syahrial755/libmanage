<?php

namespace App\Http\Controllers;

use App\Exceptions\LoanRuleViolation;
use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use App\Services\LoanService;
use App\Services\ReservationQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengelolaan peminjaman oleh admin/petugas (role dibatasi di routes/modules/loans.php).
 */
class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $query = Loan::with(['member.user', 'details.book', 'fine'])->latest('id');

        $status = $request->query('status');

        if ($status === 'aktif') {
            $query->whereNull('returned_at');
        } elseif (in_array($status, ['dipinjam', 'terlambat', 'dikembalikan'], true)) {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->whereHas('member', function ($member) use ($search) {
                $member->where('member_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
            });
        }

        $loans = $query->paginate(15)->withQueryString();

        return view('loans.index', compact('loans', 'status', 'search'));
    }

    public function create(ReservationQueue $queue): View
    {
        $members = Member::with('user')->where('status', 'aktif')->orderBy('member_code')->get();

        $books = Book::with('author')
            ->where('stock', '>', 0)
            ->orderBy('title')
            ->get()
            ->each(function (Book $book) use ($queue) {
                $book->held = $queue->heldCount($book);
            });

        return view('loans.create', compact('members', 'books'));
    }

    public function store(Request $request, LoanService $service): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'book_ids' => ['required', 'array', 'min:1'],
            'book_ids.*' => ['integer', 'exists:books,id'],
        ], [
            'member_id.required' => 'Pilih anggota.',
            'book_ids.required' => 'Pilih minimal satu buku.',
            'book_ids.min' => 'Pilih minimal satu buku.',
        ]);

        try {
            $loan = $service->checkout(Member::findOrFail($data['member_id']), $data['book_ids'], $request->user());
        } catch (LoanRuleViolation $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Peminjaman berhasil dicatat. Jatuh tempo: ' . $loan->due_date->format('d/m/Y') . '.');
    }

    public function show(Loan $loan): View
    {
        $loan->load(['member.user', 'officer', 'details.book.author', 'fine']);

        return view('loans.show', compact('loan'));
    }

    public function returnLoan(Loan $loan, LoanService $service): RedirectResponse
    {
        try {
            $loan = $service->returnLoan($loan);
        } catch (LoanRuleViolation $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = 'Buku berhasil dikembalikan.';

        if ($loan->fine) {
            $message .= ' Terlambat ' . $loan->fine->days_late . ' hari, denda Rp'
                . number_format((float) $loan->fine->amount, 0, ',', '.') . '.';
        }

        return redirect()->route('loans.show', $loan)->with('success', $message);
    }

    public function payFine(Fine $fine, LoanService $service): RedirectResponse
    {
        try {
            $service->markFinePaid($fine);
        } catch (LoanRuleViolation $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Denda ditandai lunas.');
    }
}

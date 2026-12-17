<?php

namespace App\Http\Controllers;

use App\Exceptions\LoanRuleViolation;
use App\Models\Book;
use App\Models\LoanRequest;
use App\Services\LoanRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanRequestController extends Controller
{
    /** Staf melihat semua pengajuan; anggota hanya miliknya sendiri. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = LoanRequest::with(['book.author', 'member.user'])->latest('id');
        $status = $request->query('status');

        if ($user->isAnggota()) {
            $query->where('member_id', $user->member?->id ?? 0);
        } else {
            // Staf: default tampilkan yang menunggu.
            $status = $status ?? 'menunggu';

            if (in_array($status, ['menunggu', 'disetujui', 'ditolak', 'dibatalkan'], true)) {
                $query->where('status', $status);
            }
        }

        $requests = $query->paginate(15)->withQueryString();

        return view('loan-requests.index', compact('requests', 'status'));
    }

    public function store(Request $request, LoanRequestService $service): RedirectResponse
    {
        $data = $request->validate(['book_id' => ['required', 'exists:books,id']]);

        $member = $request->user()->member;

        if (! $member) {
            return back()->with('error', 'Profil anggota tidak ditemukan.');
        }

        try {
            $service->submit($member, Book::findOrFail($data['book_id']));
        } catch (LoanRuleViolation $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('loan-requests.index')
            ->with('success', 'Pengajuan terkirim. Ambil bukunya di perpustakaan setelah petugas menyetujui.');
    }

    public function approve(Request $request, LoanRequest $loanRequest, LoanRequestService $service): RedirectResponse
    {
        try {
            $loan = $service->approve($loanRequest, $request->user());
        } catch (LoanRuleViolation $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Pengajuan disetujui. Jatuh tempo: ' . $loan->due_date->format('d/m/Y') . '.');
    }

    public function reject(Request $request, LoanRequest $loanRequest, LoanRequestService $service): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        try {
            $service->reject($loanRequest, $request->user(), $data['note'] ?? null);
        } catch (LoanRuleViolation $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan ditolak.');
    }

    public function destroy(Request $request, LoanRequest $loanRequest, LoanRequestService $service): RedirectResponse
    {
        if ($loanRequest->member_id !== $request->user()->member?->id) {
            abort(403, 'Anda tidak berhak membatalkan pengajuan ini.');
        }

        try {
            $service->cancel($loanRequest);
        } catch (LoanRuleViolation $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan dibatalkan.');
    }
}

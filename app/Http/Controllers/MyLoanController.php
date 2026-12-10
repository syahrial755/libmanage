<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Riwayat pinjaman milik anggota yang sedang login (role: anggota).
 */
class MyLoanController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user()->member;

        $loans = $member
            ? $member->loans()->with(['details.book', 'fine'])->latest('id')->paginate(10)
            : null;

        return view('my-loans.index', compact('member', 'loans'));
    }
}

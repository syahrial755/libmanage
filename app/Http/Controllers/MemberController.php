<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberRequest;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberCodeGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);
        $q = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? '';
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';

        $members = Member::query()
            ->join('users', 'users.id', '=', 'members.user_id')
            ->select('members.*', 'users.name as user_name', 'users.email as user_email')
            ->selectSub(
                DB::table('loans')->selectRaw('count(*)')
                    ->whereColumn('loans.member_id', 'members.id')->whereNull('loans.returned_at'),
                'active_loans'
            )
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('users.name', 'like', $like)
                ->orWhere('users.email', 'like', $like)
                ->orWhere('members.member_code', 'like', $like)
                ->orWhere('members.phone', 'like', $like)))
            ->when($status === 'active', fn ($w) => $w->where('members.status', 'aktif'))
            ->when($status === 'inactive', fn ($w) => $w->where('members.status', 'nonaktif'))
            ->orderBy('users.name')
            ->paginate(10)
            ->withQueryString();

        return view('members.index', compact('members', 'q', 'status'));
    }

    public function create()
    {
        return view('members.form', ['member' => (new Member())->forceFill(['status' => 'aktif']), 'user' => new User()]);
    }

    public function store(MemberRequest $request, MemberCodeGenerator $codes)
    {
        $data = $request->validated();
        $password = $data['password'] ?? null;
        $generated = $password === null || $password === '';
        if ($generated) {
            $password = Str::random(10);
        }

        $member = $this->createWithRetry($data, $password, $codes);

        return redirect()->route('members.show', $member)
            ->with('success', 'Anggota berhasil ditambahkan dengan kode ' . $member->member_code . '.')
            ->with('generated_password', $generated ? $password : null);
    }

    public function show(Member $member)
    {
        $user = User::findOrFail($member->user_id);

        $loans = DB::table('loans')->where('member_id', $member->id)->orderByDesc('id')->limit(10)->get();
        $titles = DB::table('loan_details')
            ->join('books', 'books.id', '=', 'loan_details.book_id')
            ->whereIn('loan_details.loan_id', $loans->pluck('id'))
            ->get(['loan_details.loan_id', 'books.title'])
            ->groupBy('loan_id');

        $stats = [
            'total' => DB::table('loans')->where('member_id', $member->id)->count(),
            'active' => DB::table('loans')->where('member_id', $member->id)->whereNull('returned_at')->count(),
        ];

        return view('members.show', compact('member', 'user', 'loans', 'titles', 'stats'));
    }

    public function edit(Member $member)
    {
        return view('members.form', ['member' => $member, 'user' => User::findOrFail($member->user_id)]);
    }

    public function update(MemberRequest $request, Member $member)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $member) {
            $userData = ['name' => $data['name'], 'email' => $data['email']];
            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }
            User::findOrFail($member->user_id)->forceFill($userData)->save();

            $member->forceFill([
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => $data['status'],
            ])->save();
        });

        return redirect()->route('members.show', $member)->with('success', 'Data anggota diperbarui.');
    }

    public function toggle(Member $member)
    {
        $member->forceFill(['status' => $member->status === 'aktif' ? 'nonaktif' : 'aktif'])->save();

        return back()->with('success', $member->status === 'aktif' ? 'Anggota diaktifkan.' : 'Anggota dinonaktifkan.');
    }

    public function destroy(Member $member)
    {
        $used = DB::table('loans')->where('member_id', $member->id)->exists()
            || DB::table('reservations')->where('member_id', $member->id)->exists();

        if ($used) {
            return back()->with('error', 'Anggota punya riwayat peminjaman/reservasi dan tidak dapat dihapus. Nonaktifkan saja.');
        }

        DB::transaction(function () use ($member) {
            $userId = $member->user_id;
            $member->delete();
            User::whereKey($userId)->delete();
        });

        return redirect()->route('members.index')->with('success', 'Anggota dihapus.');
    }

    /** Buat user + profil anggota; ulangi jika kode anggota bentrok (dua petugas menyimpan bersamaan). */
    private function createWithRetry(array $data, string $password, MemberCodeGenerator $codes): Member
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $password, $codes) {
                    $user = new User();
                    $user->forceFill([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'password' => Hash::make($password),
                        'role' => 'anggota',
                    ])->save();

                    $member = new Member();
                    $member->forceFill([
                        'user_id' => $user->getKey(),
                        'member_code' => $codes->generate(),
                        'phone' => $data['phone'] ?? null,
                        'address' => $data['address'] ?? null,
                        'status' => $data['status'],
                    ])->save();

                    return $member;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
            }
        }
    }
}

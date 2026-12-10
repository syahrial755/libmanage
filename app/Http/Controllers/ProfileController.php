<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.show', ['user' => $request->user(), 'member' => $this->memberOf($request)]);
    }

    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user(), 'member' => $this->memberOf($request)]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $member = $this->memberOf($request);

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->getKey())],
            'password' => ['nullable', 'string', 'min:8', 'max:100', 'confirmed'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
        ];
        if ($member) {
            $rules['phone'] = ['nullable', 'regex:/^[0-9+()\s-]{6,20}$/'];
            $rules['address'] = ['nullable', 'string', 'max:500'];
        }
        $data = $request->validate($rules, [
            'phone.regex' => 'Telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung (6-20 karakter).',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'current_password.required_with' => 'Isi kata sandi saat ini untuk mengganti kata sandi.',
        ]);

        DB::transaction(function () use ($user, $member, $data) {
            $userData = ['name' => $data['name'], 'email' => strtolower($data['email'])];
            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }
            $user->forceFill($userData)->save();

            $member?->forceFill(['phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null])->save();
        });

        return redirect()->route('profile.show')->with('success', 'Profil diperbarui.');
    }

    private function memberOf(Request $request): ?Member
    {
        return Member::where('user_id', $request->user()->getKey())->first();
    }
}

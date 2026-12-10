<?php

namespace App\Services;

use App\Models\Member;

/** Kode anggota berurutan: MBR-0001, MBR-0002, ... (melebar otomatis setelah MBR-9999). */
class MemberCodeGenerator
{
    public const PREFIX = 'MBR-';

    public function format(int $number): string
    {
        return self::PREFIX . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    public function next(?string $lastCode): string
    {
        if ($lastCode !== null && preg_match('/^' . preg_quote(self::PREFIX, '/') . '(\d+)$/', $lastCode, $m)) {
            return $this->format((int) $m[1] + 1);
        }

        return $this->format(1);
    }

    public function generate(): string
    {
        $last = Member::query()
            ->where('member_code', 'like', self::PREFIX . '%')
            ->orderByRaw('LENGTH(member_code) DESC')
            ->orderByDesc('member_code')
            ->value('member_code');

        return $this->next($last);
    }
}

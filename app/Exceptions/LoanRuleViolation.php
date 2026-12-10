<?php

namespace App\Exceptions;

use DomainException;

/**
 * Dilempar saat aturan peminjaman/reservasi dilanggar.
 * Pesannya sudah ramah pengguna dan boleh ditampilkan langsung.
 */
class LoanRuleViolation extends DomainException
{
}

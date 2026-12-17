<?php

namespace App\Exceptions;

use RuntimeException;

/** Tindakan ditolak oleh aturan presensi. Pesannya ditampilkan apa adanya ke pengguna. */
class AturanDilanggar extends RuntimeException {}

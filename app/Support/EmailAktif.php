<?php

namespace App\Support;

/** Apakah website bisa benar-benar mengirim email (bukan hanya ditulis ke log)? */
class EmailAktif
{
    public static function bisa(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null, ''], true);
    }
}

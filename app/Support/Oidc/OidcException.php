<?php

namespace App\Support\Oidc;

/** Galat alur OIDC. Pesan aman ditampilkan ke pengguna; detail teknis hanya untuk log. */
class OidcException extends \RuntimeException
{
    public function __construct(string $message, public readonly ?string $detail = null)
    {
        parent::__construct($message);
    }
}

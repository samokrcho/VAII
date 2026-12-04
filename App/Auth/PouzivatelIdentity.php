<?php

namespace App\Auth;

use Framework\Core\IIdentity;

/**
 * Identita prihláseného používateľa uložená v session (id, meno a rola z tabuľky `pouzivatel`).
 *
 * Neobsahuje heslo ani hash – do session sa ukladajú len údaje potrebné na autorizáciu.
 */
class PouzivatelIdentity implements IIdentity
{
    public const ROLA_USER = 'user';
    public const ROLA_GM = 'gm';
    public const ROLA_ADMIN = 'admin';

    public function __construct(
        private int $id,
        private string $meno,
        private string $rola
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->meno;
    }

    public function getRole(): string
    {
        return $this->rola;
    }

    public function isAdmin(): bool
    {
        return $this->rola === self::ROLA_ADMIN;
    }

    /** GM aj admin môžu prezerať všetky denníky. */
    public function isGm(): bool
    {
        return $this->rola === self::ROLA_GM || $this->isAdmin();
    }
}

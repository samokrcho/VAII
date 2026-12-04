<?php

namespace App\Auth;

use App\Models\Pouzivatel;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

/**
 * Autentifikácia používateľov z databázy (tabuľka `pouzivatel`).
 *
 * Prihlásiť sa dá menom alebo e-mailom. Heslo sa overuje proti bcrypt hashu (`password_verify`),
 * po úspešnom prihlásení sa obnoví ID session (ochrana pred session fixation).
 */
class DatabaseAuthenticator extends SessionAuthenticator
{
    /** Hash na vyrovnanie času odpovede, keď používateľ neexistuje (náhodné heslo, nikto ho nepozná). */
    private const DUMMY_HASH = '$2y$10$zdKIE6Vg2tsIyD.Gu.SgDeyqq.zeZ/ER6EjEy/WcV9C8VxZIFMA2e';

    protected function authenticate(string $username, string $password): ?IIdentity
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return null;
        }

        $pouzivatel = Pouzivatel::getAll('meno = ? OR email = ?', [$username, $username], limit: 1)[0] ?? null;
        $hash = $pouzivatel?->hesloHash ?? self::DUMMY_HASH;
        if (!password_verify($password, $hash) || $pouzivatel === null) {
            return null;
        }
        return new PouzivatelIdentity((int)$pouzivatel->idPouzivatel, $pouzivatel->meno, $pouzivatel->rola);
    }

    public function login(string $username, string $password): bool
    {
        $ok = parent::login($username, $password);
        if ($ok && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        return $ok;
    }
}

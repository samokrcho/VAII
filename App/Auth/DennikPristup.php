<?php

namespace App\Auth;

use App\Models\Dennik;
use Framework\Auth\AppUser;

/**
 * Pravidlá prístupu k denníkom podľa roly (jediné miesto, kde sa o oprávneniach rozhoduje):
 *  - guest  – vidí iba verejné denníky,
 *  - user   – verejné + vlastné; upravuje a maže len vlastné,
 *  - gm     – vidí všetky denníky, upravuje len vlastné,
 *  - admin  – vidí a upravuje všetky.
 */
class DennikPristup
{
    public function __construct(private AppUser $user)
    {
    }

    public function jePrihlaseny(): bool
    {
        return $this->user->isLoggedIn();
    }

    /** Smie používateľ denník zobraziť? */
    public function mozeVidiet(Dennik $dennik): bool
    {
        return (int)$dennik->jeVerejny === 1 || $this->jeVlastnik($dennik) || $this->vidiVsetky();
    }

    /** Smie používateľ denník upraviť / zmazať? */
    public function mozeUpravit(Dennik $dennik): bool
    {
        return $this->jePrihlaseny() && ($this->jeVlastnik($dennik) || $this->user->isAdmin());
    }

    /**
     * Podmienka (WHERE) pre zoznam denníkov, ktoré môže používateľ vidieť.
     *
     * @return array{0: string, 1: array<int, mixed>} dvojica [SQL podmienka, parametre]
     */
    public function podmienkaZoznamu(): array
    {
        if ($this->vidiVsetky()) {
            return ['1 = 1', []];
        }
        if ($this->jePrihlaseny()) {
            return ['(je_verejny = 1 OR id_pouzivatel = ?)', [$this->user->getId()]];
        }
        return ['je_verejny = 1', []];
    }

    private function jeVlastnik(Dennik $dennik): bool
    {
        return $this->jePrihlaseny() && (int)$dennik->idPouzivatel === $this->user->getId();
    }

    private function vidiVsetky(): bool
    {
        return $this->jePrihlaseny() && $this->user->isGm();
    }
}

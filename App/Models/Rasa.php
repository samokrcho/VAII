<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Model tabuľky `rasa` (názov tabuľky a kľúčov určuje App\Support\IdConventions).
 */
class Rasa extends Model
{
    protected static ?array $fillable = [];

    public ?int $idRasa = null;
    public string $nazov = '';
    public ?string $popis = null;
    /** dlhší popis rasy; odseky sú oddelené prázdnym riadkom */
    public ?string $text = null;

    /** @return RasovaSchopnost[] rasové schopnosti tejto rasy */
    public function getRasoveSchopnosti(): array
    {
        return $this->getAllRelated(RasovaSchopnost::class);
    }

    /**
     * Názov súboru s obrázkom rasy v `public/images` (podľa názvu rasy v DB).
     * Rasy mimo zoznamu dostanú null, teda ostane prázdne miesto na obrázok.
     */
    public function obrazok(): ?string
    {
        $mapa = [
            'Lidé' => 'clovek.png', 'Elfové' => 'elf.png', 'Trpaslíci' => 'trpaslik.png',
            'Hobiti' => 'hobit.png', 'Krollové' => 'kroll.png',
        ];
        return $mapa[$this->nazov] ?? null;
    }
}

<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Model tabuľky `povolanie` (názov tabuľky a kľúčov určuje App\Support\IdConventions).
 */
class Povolanie extends Model
{
    protected static ?array $fillable = [];

    public ?int $idPovolanie = null;
    public string $nazov = '';
    public ?string $popis = null;

    /** @return ZvlastnaSchopnost[] zvláštne schopnosti tohto povolania */
    public function getZvlastneSchopnosti(): array
    {
        return $this->getAllRelated(ZvlastnaSchopnost::class);
    }

    /**
     * Názov povolania bez diakritiky malými písmenami (napr. "Kejklíř" -> "kejklir").
     * Používa sa ako CSS trieda `job--...`, ktorá určuje farebnú schému povolania.
     */
    public function trieda(): string
    {
        return strtr(mb_strtolower($this->nazov), [
            'á' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'í' => 'i', 'ň' => 'n',
            'ó' => 'o', 'ř' => 'r', 'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u', 'ý' => 'y', 'ž' => 'z',
        ]);
    }

    /** Názov súboru s obrázkom povolania v `public/images/` (napr. kejklir.png). */
    public function obrazok(): string
    {
        return $this->trieda() . '.png';
    }
}

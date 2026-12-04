<?php

namespace App\Models;

use Framework\Core\Model;
use Framework\DB\Connection;

/**
 * Model tabuľky `dennik` (názov tabuľky a kľúčov určuje App\Support\IdConventions).
 *
 * Obsahuje aj pravidlá vytvárania nového denníka ({@see overNovy()}, {@see vytvorNovy()}):
 * hráč si pri vytvorení vyberie meno, rasu a rasovú schopnosť, rozdelí 16 bodov vlastností (každá 1–10),
 * 3 úrovne povolaní (napr. 1+1+1 alebo 3 v jednom) a zvláštne schopnosti povolaní (toľko, aká je úroveň povolania).
 */
class Dennik extends Model
{
    protected static ?array $fillable = ['menoPostavy', 'popis', 'idRasa', 'idRasovaSchopnost', 'jeVerejny', 'telo', 'dusa', 'vplyv', 'teloMax', 'dusaMax', 'vplyvMax', 'ohrozenie', 'vyhoda', 'dukaty', 'grose', 'haliere', 'vybavenie'];

    public ?int $idDennik = null;
    public int $idPouzivatel = 0;
    public int $idRasa = 0;
    public int $idRasovaSchopnost = 0;
    public string $menoPostavy = '';
    public ?string $popis = null;
    public int $jeVerejny = 0;
    public int $telo = 0;
    public int $dusa = 0;
    public int $vplyv = 0;
    public int $teloMax = 5;
    public int $dusaMax = 5;
    public int $vplyvMax = 5;
    public int $ohrozenie = 0;
    public int $vyhoda = 0;
    public int $dukaty = 0;
    public int $grose = 0;
    public int $haliere = 0;
    public ?string $vybavenie = null;
    public ?string $vytvoreny = null;
    public ?string $upraveny = null;

    public function getPouzivatel(): ?Pouzivatel
    {
        return $this->getOneRelated(Pouzivatel::class);
    }

    public function getRasa(): ?Rasa
    {
        return $this->getOneRelated(Rasa::class);
    }

    public function getRasovaSchopnost(): ?RasovaSchopnost
    {
        return $this->getOneRelated(RasovaSchopnost::class);
    }

    /** @return DennikPovolanie[] povolania postavy s úrovňou */
    public function getPovolania(): array
    {
        return $this->getAllRelated(DennikPovolanie::class);
    }

    /** @return DennikZvlastnaSchopnost[] vybrané zvláštne schopnosti postavy */
    public function getZvlastneSchopnosti(): array
    {
        return $this->getAllRelated(DennikZvlastnaSchopnost::class);
    }

    public const NAZVY_VLASTNOSTI = ['telo' => 'Tělo', 'dusa' => 'Duše', 'vplyv' => 'Vliv'];
    public const VLASTNOSTI_SPOLU = 16;
    public const VLASTNOST_MIN = 1;
    public const VLASTNOST_MAX = 10;
    public const UROVNE_SPOLU = 3;
    public const MAX_POPIS = 2000;

    /** Začiatočné zdroje a stavy každej novej postavy. */
    public const START = ['dukaty' => 10, 'grose' => 5, 'haliere' => 5, 'ohrozenie' => 2, 'vyhoda' => 0];

    /**
     * Skontroluje odoslané hodnoty formulára.
     *
     * @param array<string, mixed> $post
     * @return array{0: array<string, mixed>, 1: array<string, string>} [normalizované údaje, chyby podľa poľa]
     */
    public static function overNovy(array $post): array
    {
        $errors = [];
        $data = [
            'meno' => trim((string)($post['menoPostavy'] ?? '')),
            'idRasa' => (int)($post['idRasa'] ?? 0),
            'idRasovaSchopnost' => (int)($post['idRasovaSchopnost'] ?? 0),
            'verejny' => !empty($post['jeVerejny']) ? 1 : 0,
            'popis' => trim((string)($post['popis'] ?? '')),
            'vlastnosti' => [],
            'urovne' => [],
            'schopnosti' => [],
        ];

        if ($data['meno'] === '' || mb_strlen($data['meno']) > 120) {
            $errors['menoPostavy'] = 'Zadej jméno postavy (nejvýše 120 znaků).';
        }
        if (mb_strlen($data['popis']) > self::MAX_POPIS) {
            $errors['popis'] = 'Poznámky mohou mít nejvýše ' . self::MAX_POPIS . ' znaků.';
        }

        self::overRasu($data, $errors);
        self::overVlastnosti($post, $data, $errors);
        self::overPovolania($post, $data, $errors);
        return [$data, $errors];
    }

    /**
     * Uloží denník, jeho povolania a schopnosti v jednej transakcii (pri chybe sa neuloží nič).
     *
     * @param array<string, mixed> $data údaje z {@see overNovy()}
     */
    public static function vytvorNovy(int $idPouzivatel, array $data): Dennik
    {
        $db = Connection::getInstance();
        $db->beginTransaction();
        try {
            $dennik = new self();
            $dennik->idPouzivatel = $idPouzivatel;
            $dennik->menoPostavy = $data['meno'];
            $dennik->idRasa = $data['idRasa'];
            $dennik->idRasovaSchopnost = $data['idRasovaSchopnost'];
            $dennik->jeVerejny = $data['verejny'];
            $dennik->popis = $data['popis'] !== '' ? $data['popis'] : null;
            // zdatnosť (max) aj zdroj (aktuálna hodnota) sú na začiatku rovnaké
            $dennik->telo = $dennik->teloMax = $data['vlastnosti']['telo'];
            $dennik->dusa = $dennik->dusaMax = $data['vlastnosti']['dusa'];
            $dennik->vplyv = $dennik->vplyvMax = $data['vlastnosti']['vplyv'];
            $dennik->dukaty = self::START['dukaty'];
            $dennik->grose = self::START['grose'];
            $dennik->haliere = self::START['haliere'];
            $dennik->ohrozenie = self::START['ohrozenie'];
            $dennik->vyhoda = self::START['vyhoda'];
            $dennik->vytvoreny = $dennik->upraveny = date('Y-m-d H:i:s');
            $dennik->save();

            foreach ($data['urovne'] as $idPovolanie => $uroven) {
                $dp = new DennikPovolanie();
                $dp->idDennik = (int)$dennik->idDennik;
                $dp->idPovolanie = $idPovolanie;
                $dp->uroven = $uroven;
                $dp->save();

                foreach ($data['schopnosti'][$idPovolanie] as [$idSchopnost, $urovenZiskania]) {
                    $dzs = new DennikZvlastnaSchopnost();
                    $dzs->idDennik = (int)$dennik->idDennik;
                    $dzs->idPovolanie = $idPovolanie;
                    $dzs->idSchopnost = $idSchopnost;
                    $dzs->urovenZiskania = $urovenZiskania;
                    $dzs->save();
                }
            }
            $db->commit();
            return $dennik;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** Rasa a rasová schopnosť (musí patriť k vybranej rase). */
    private static function overRasu(array $data, array &$errors): void
    {
        if ($data['idRasa'] <= 0 || Rasa::getOne($data['idRasa']) === null) {
            $errors['idRasa'] = 'Vyber rasu.';
            return;
        }
        $rs = $data['idRasovaSchopnost'] > 0 ? RasovaSchopnost::getOne($data['idRasovaSchopnost']) : null;
        if ($rs === null) {
            $errors['idRasovaSchopnost'] = 'Vyber rasovou schopnost.';
        } elseif ((int)$rs->idRasa !== $data['idRasa']) {
            $errors['idRasovaSchopnost'] = 'Rasová schopnost neodpovídá vybrané rase.';
        }
    }

    /** Tři vlastnosti, každá 1–10, spolu přesně 16. */
    private static function overVlastnosti(array $post, array &$data, array &$errors): void
    {
        $soucet = 0;
        foreach (self::NAZVY_VLASTNOSTI as $klic => $nazov) {
            $hodnota = filter_var($post[$klic] ?? null, FILTER_VALIDATE_INT);
            if ($hodnota === false || $hodnota < self::VLASTNOST_MIN || $hodnota > self::VLASTNOST_MAX) {
                $errors[$klic] = "$nazov musí být celé číslo " . self::VLASTNOST_MIN . ' až ' . self::VLASTNOST_MAX . '.';
                continue;
            }
            $data['vlastnosti'][$klic] = $hodnota;
            $soucet += $hodnota;
        }
        if (!array_intersect_key(self::NAZVY_VLASTNOSTI, $errors) && $soucet !== self::VLASTNOSTI_SPOLU) {
            $errors['vlastnosti'] = 'Vlastnosti musí dohromady dávat ' . self::VLASTNOSTI_SPOLU . ' bodů (teď ' . $soucet . ').';
        }
    }

    /** Úrovně povolání (spolu 3) a pro každé povolání právě tolik zvláštních schopností, kolik má úrovní. */
    private static function overPovolania(array $post, array &$data, array &$errors): void
    {
        $zadane = is_array($post['uroven'] ?? null) ? $post['uroven'] : [];
        $soucet = 0;
        foreach (Povolanie::getAll(orderBy: 'id_povolanie') as $povolanie) {
            $uroven = filter_var($zadane[$povolanie->idPovolanie] ?? 0, FILTER_VALIDATE_INT);
            if ($uroven === false || $uroven < 0 || $uroven > self::UROVNE_SPOLU) {
                $errors['povolania'] = 'Úroveň povolání musí být 0 až ' . self::UROVNE_SPOLU . '.';
                return;
            }
            if ($uroven > 0) {
                $data['urovne'][(int)$povolanie->idPovolanie] = $uroven;
                $soucet += $uroven;
            }
        }
        if ($soucet !== self::UROVNE_SPOLU) {
            $errors['povolania'] = 'Rozděl přesně ' . self::UROVNE_SPOLU . ' úrovně povolání (teď ' . $soucet . ').';
            return;
        }

        foreach ($data['urovne'] as $idPovolanie => $uroven) {
            $vybrane = $post['schopnosti'][$idPovolanie] ?? [];
            $prirazene = self::priradUrovne($idPovolanie, $uroven, is_array($vybrane) ? $vybrane : []);
            if ($prirazene === null) {
                $errors['schopnosti'][$idPovolanie] = "Vyber přesně $uroven různé schopnosti tohoto povolání (každá musí být dostupná na dané úrovni).";
            } else {
                $data['schopnosti'][$idPovolanie] = $prirazene;
            }
        }
    }

    /**
     * Priradí vybraným schopnostiam úroveň získania. Schopnosti zoradené podľa minimálnej úrovne dostanú
     * úrovne 1, 2, 3, … (vtedy je splnená podmienka "úroveň ≥ minimálna úroveň" vždy, keď sa vôbec dá splniť).
     *
     * @param array<int, mixed> $vybrane ID schopností z formulára
     * @return array<int, array{0: int, 1: int}>|null dvojice [ID schopnosti, úroveň získania] alebo null, ak výber nie je platný
     */
    private static function priradUrovne(int $idPovolanie, int $uroven, array $vybrane): ?array
    {
        $ids = array_values(array_unique(array_map('intval', $vybrane)));
        if (count($ids) !== $uroven) {
            return null;
        }
        $schopnosti = [];
        foreach (ZvlastnaSchopnost::getAll('id_povolanie = ?', [$idPovolanie]) as $zs) {
            $schopnosti[(int)$zs->idSchopnost] = (int)$zs->minimalnaUroven;
        }
        $vyber = [];
        foreach ($ids as $id) {
            if (!isset($schopnosti[$id])) {
                return null;      // schopnosť neexistuje alebo patrí inému povolaniu
            }
            $vyber[$id] = $schopnosti[$id];
        }
        asort($vyber);
        $vysledok = [];
        $poradie = 0;
        foreach ($vyber as $id => $minimalna) {
            $poradie++;
            if ($minimalna > $poradie) {
                return null;
            }
            $vysledok[] = [$id, $poradie];
        }
        return $vysledok;
    }
}

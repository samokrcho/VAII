<?php

use App\Models\Dennik;

/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Rasa[] $rasy */
/** @var \App\Models\RasovaSchopnost[] $rasoveSchopnosti */
/** @var \App\Models\Povolanie[] $povolania */
/** @var \App\Models\ZvlastnaSchopnost[] $schopnostiPovolani */
/** @var array<string, mixed> $errors */
/** @var array<string, mixed> $old */

$val = fn(string $k, mixed $default = '') => $old[$k] ?? $default;
$invalid = fn(string $k) => isset($errors[$k]) ? ' is-invalid' : '';
$err = fn(string $k) => isset($errors[$k]) && is_string($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$nazvy = Dennik::NAZVY_VLASTNOSTI;
$vlastnostiDefault = ['telo' => 5, 'dusa' => 5, 'vplyv' => 6];   // spolu 16
?>

<main class="info flex-grow-1">
    <div class="container px-3 px-md-4 py-4 py-md-5" style="max-width: 820px;">
        <h1 class="info__title">Nový deník</h1>
        <p class="info__lead">Vytvoř postavu: jméno, rasa, vlastnosti, povolání a schopnosti. Výbavu doplníš později přímo v deníku.
            Postava začíná s <?= Dennik::START['dukaty'] ?> dukáty, <?= Dennik::START['grose'] ?> groši a
            <?= Dennik::START['haliere'] ?> haléři, Ohrožení <?= Dennik::START['ohrozenie'] ?> a Výhodou <?= Dennik::START['vyhoda'] ?>.</p>

        <form method="post" action="<?= $link->url('dennik.store') ?>" novalidate id="novy-dennik"
              data-vlastnosti-spolu="<?= Dennik::VLASTNOSTI_SPOLU ?>" data-urovne-spolu="<?= Dennik::UROVNE_SPOLU ?>">

            <!-- 1) Základ -->
            <fieldset class="mb-4">
                <legend class="h5">Postava</legend>
                <div class="mb-3">
                    <label class="form-label" for="menoPostavy">Jméno postavy</label>
                    <input class="form-control<?= $invalid('menoPostavy') ?>" type="text" id="menoPostavy" name="menoPostavy"
                           maxlength="120" required value="<?= e($val('menoPostavy')) ?>">
                    <?= $err('menoPostavy') ?>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="idRasa">Rasa</label>
                    <select class="form-select<?= $invalid('idRasa') ?>" id="idRasa" name="idRasa" required>
                        <option value="">– vyber rasu –</option>
                        <?php foreach ($rasy as $rasa) : ?>
                            <option value="<?= (int)$rasa->idRasa ?>"<?= (string)$val('idRasa') === (string)$rasa->idRasa ? ' selected' : '' ?>><?= e($rasa->nazov) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $err('idRasa') ?>
                </div>

                <!-- celé pole se zobrazí (JS) až po výběru rasy -->
                <div class="mb-3" id="rasova-schopnost-box">
                    <label class="form-label" for="idRasovaSchopnost">Rasová schopnost</label>
                    <select class="form-select<?= $invalid('idRasovaSchopnost') ?>" id="idRasovaSchopnost" name="idRasovaSchopnost" required aria-describedby="rs-help">
                        <option value="">– nejdřív vyber rasu –</option>
                        <?php foreach ($rasoveSchopnosti as $rs) : ?>
                            <option value="<?= (int)$rs->idRasovaSchopnost ?>" data-rasa="<?= (int)$rs->idRasa ?>"
                                    data-popis="<?= e(($rs->citat ? $rs->citat . ' – ' : '') . ($nazvy[$rs->vlastnost] ?? $rs->vlastnost)) ?>"
                                    <?= (string)$val('idRasovaSchopnost') === (string)$rs->idRasovaSchopnost ? ' selected' : '' ?>><?= e($rs->nazov) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div id="rs-help" class="form-text">Nabízí se jen schopnosti vybrané rasy.</div>
                    <?= $err('idRasovaSchopnost') ?>
                </div>
            </fieldset>

            <!-- 2) Vlastnosti: 16 bodů, každá 1–10 -->
            <fieldset class="mb-4">
                <legend class="h5">Vlastnosti</legend>
                <p class="form-text mt-0">Rozděl <?= Dennik::VLASTNOSTI_SPOLU ?> bodů. Každá vlastnost má
                    <?= Dennik::VLASTNOST_MIN ?> až <?= Dennik::VLASTNOST_MAX ?> bodů.
                    Rozděleno: <strong id="vlastnosti-soucet">0</strong> / <?= Dennik::VLASTNOSTI_SPOLU ?></p>
                <div class="row g-3">
                    <?php foreach ($nazvy as $klic => $nazov) : ?>
                        <div class="col-4">
                            <label class="form-label" for="<?= $klic ?>"><?= e($nazov) ?></label>
                            <input class="form-control<?= $invalid($klic) ?>" type="number" id="<?= $klic ?>" name="<?= $klic ?>" data-vlastnost
                                   min="<?= Dennik::VLASTNOST_MIN ?>" max="<?= Dennik::VLASTNOST_MAX ?>" step="1" required
                                   value="<?= (int)$val($klic, $vlastnostiDefault[$klic]) ?>">
                            <?= $err($klic) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?= $err('vlastnosti') ?>
            </fieldset>

            <!-- 3) Povolání: 3 úrovně dohromady -->
            <fieldset class="mb-4">
                <legend class="h5">Povolání</legend>
                <p class="form-text mt-0">Rozděl <?= Dennik::UROVNE_SPOLU ?> úrovně (třeba 1 + 1 + 1, nebo všechny v jednom povolání).
                    Zbývá: <strong id="urovne-zbyva"><?= Dennik::UROVNE_SPOLU ?></strong></p>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($povolania as $p) :
                        $uroven = (int)($old['uroven'][$p->idPovolanie] ?? 0); ?>
                        <li class="d-flex align-items-center gap-3 mb-2" data-povolanie="<?= (int)$p->idPovolanie ?>">
                            <span class="flex-grow-1"><?= e($p->nazov) ?></span>
                            <button type="button" class="btn btn-outline-dark btn-sm" data-krok="-1" aria-label="Snížit úroveň: <?= e($p->nazov) ?>">−</button>
                            <input class="form-control form-control-sm text-center" style="width: 4rem;" type="number" readonly
                                   name="uroven[<?= (int)$p->idPovolanie ?>]" min="0" max="<?= Dennik::UROVNE_SPOLU ?>" value="<?= $uroven ?>"
                                   aria-label="Úroveň: <?= e($p->nazov) ?>" data-uroven>
                            <button type="button" class="btn btn-outline-dark btn-sm" data-krok="1" aria-label="Zvýšit úroveň: <?= e($p->nazov) ?>">+</button>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?= $err('povolania') ?>
            </fieldset>

            <!-- 4) Zvláštní schopnosti vybraných povolání (tolik, kolik má povolání úrovní) -->
            <fieldset class="mb-4" id="schopnosti-povolani">
                <legend class="h5">Zvláštní schopnosti</legend>
                <p class="form-text mt-0" id="schopnosti-napoveda">Nejdřív rozděl úrovně povolání.</p>
                <?php foreach ($povolania as $p) :
                    $vybrane = array_map('intval', (array)($old['schopnosti'][$p->idPovolanie] ?? [])); ?>
                    <div class="mb-3" data-skupina="<?= (int)$p->idPovolanie ?>" hidden>
                        <h3 class="h6"><?= e($p->nazov) ?> <small class="text-muted">– vybráno <span data-vybrano>0</span> z <span data-limit>0</span></small></h3>
                        <?php foreach ($schopnostiPovolani as $zs) :
                            if ((int)$zs->idPovolanie !== (int)$p->idPovolanie) :
                                continue;
                            endif; ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="zs<?= (int)$zs->idSchopnost ?>"
                                       name="schopnosti[<?= (int)$p->idPovolanie ?>][]" value="<?= (int)$zs->idSchopnost ?>"
                                       data-min="<?= (int)$zs->minimalnaUroven ?>"<?= in_array((int)$zs->idSchopnost, $vybrane, true) ? ' checked' : '' ?>>
                                <label class="form-check-label" for="zs<?= (int)$zs->idSchopnost ?>">
                                    <?= e($zs->nazov) ?> <small class="text-muted">(<?= e($nazvy[$zs->vlastnost] ?? $zs->vlastnost) ?> · od úrovně <?= (int)$zs->minimalnaUroven ?>)</small>
                                    <?php if ($zs->citat) : ?>
                                        <small class="d-block fst-italic text-muted"><?= e($zs->citat) ?></small>
                                    <?php endif; ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                        <?= isset($errors['schopnosti'][$p->idPovolanie]) ? '<div class="invalid-feedback d-block">' . e($errors['schopnosti'][$p->idPovolanie]) . '</div>' : '' ?>
                    </div>
                <?php endforeach; ?>
            </fieldset>

            <!-- 5) Poznámky a viditelnost -->
            <fieldset class="mb-4">
                <legend class="h5">Poznámky</legend>
                <div class="mb-3">
                    <label class="form-label" for="popis">Poznámky k postavě (nepovinné)</label>
                    <textarea class="form-control<?= $invalid('popis') ?>" id="popis" name="popis" rows="4"
                              maxlength="<?= Dennik::MAX_POPIS ?>"><?= e($val('popis')) ?></textarea>
                    <?= $err('popis') ?>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="jeVerejny" name="jeVerejny" value="1"<?= $val('jeVerejny') ? ' checked' : '' ?>>
                    <label class="form-check-label" for="jeVerejny">Veřejný deník (uvidí ho i nepřihlášení)</label>
                </div>
            </fieldset>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-dark">Vytvořit deník</button>
                <a class="btn btn-outline-dark" href="<?= $link->url('dennik.index') ?>">Zpět</a>
            </div>
        </form>
    </div>
</main>

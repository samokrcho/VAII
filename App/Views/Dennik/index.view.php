<?php

/** @var \Framework\Auth\AppUser $user */
/** @var array<int, array<string, mixed>> $denniky */
/** @var string $q */
/** @var array<int, string> $povolaniaVyber */
/** @var int $idPovolania */
/** @var string $zobrazit */
/** @var \Framework\Support\LinkGenerator $link */
?>

<main class="diaries flex-grow-1">
    <div class="diaries__inner container-fluid px-3 px-md-4">

        <h1 class="diaries__title" aria-label="Dračí Doupě II">
            <span class="diaries__fraktur">Dračí Doupě</span>
            <span class="diaries__roman">II</span>
        </h1>

        <!-- Vyhledávání a filtry (odesílá se GET formulářem; JS navíc seznam obnovuje bez načtení stránky) -->
        <form class="row g-2 mb-4" role="search" action="<?= $link->url('dennik.index') ?>" method="get" id="filtr-deniku">
            <input type="hidden" name="c" value="dennik">
            <div class="col-12 col-md">
                <input class="form-control" type="search" name="q" value="<?= e($q) ?>" maxlength="100"
                       placeholder="Hledat podle jména postavy nebo hráče…" aria-label="Hledat deník">
            </div>
            <div class="col-6 col-md-auto">
                <select class="form-select" name="povolani" aria-label="Filtrovat podle povolání">
                    <option value="">Všechna povolání</option>
                    <?php foreach ($povolaniaVyber as $idP => $nazovP) : ?>
                        <option value="<?= (int)$idP ?>"<?= $idPovolania === (int)$idP ? ' selected' : '' ?>><?= e($nazovP) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($user->isLoggedIn()) : ?>
                <div class="col-6 col-md-auto">
                    <select class="form-select" name="zobrazit" aria-label="Zobrazit deníky">
                        <option value="">Všechny deníky</option>
                        <option value="moje"<?= $zobrazit === 'moje' ? ' selected' : '' ?>>Moje deníky</option>
                        <option value="ostatni"<?= $zobrazit === 'ostatni' ? ' selected' : '' ?>>Deníky spoluhráčů</option>
                    </select>
                </div>
            <?php endif; ?>
            <div class="col-12 col-md-auto">
                <?php if ($user->isLoggedIn()) : ?>
                    <a class="btn btn-dark w-100" href="<?= $link->url('dennik.create') ?>">+ Nový deník</a>
                <?php else : ?>
                    <a class="btn btn-outline-dark w-100" href="<?= $link->url('auth.login') ?>">Přihlas se a vytvoř deník</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Seznam deníků: 2 sloupce na mobilu, 3 na tabletu, 4 na desktopu -->
        <section aria-label="Deníky postav" id="seznam-deniku" aria-live="polite">
            <?php if (!$denniky) : ?>
                <p class="text-center fst-italic py-5">Žádný deník neodpovídá zadanému hledání.</p>
            <?php endif; ?>
            <ul class="row row-cols-2 row-cols-lg-3 row-cols-xl-4 g-3 g-md-4 list-unstyled mb-0">
                <?php foreach ($denniky as $dennik) : ?>
                    <li class="col">
                        <a class="diary d-block text-decoration-none"
                           href="<?= $link->url('dennik.detail', ['id' => $dennik['id']]) ?>">
                            <img class="diary__img img-fluid w-100"
                                 src="<?= $link->asset('images/dennik_placeholder.png') ?>"
                                 alt="Náhled deníku: <?= e($dennik['jmeno']) ?>" width="442" height="584">
                            <span class="diary__meta d-block mt-2 px-1">
                                <strong class="d-block"><?= e($dennik['jmeno']) ?> (úr. <?= (int)$dennik['uroven'] ?>)</strong>
                                <small class="d-block diary__owner">Hráč: <?= e($dennik['hrac']) ?><?= $dennik['verejny'] ? '' : ' · soukromý' ?></small>
                                <span class="d-block fst-italic"><?= e($dennik['rasa']) ?></span>
                                <?php if ($dennik['povolani']) : ?>
                                    <ul class="diary__jobs list-unstyled mb-0">
                                        <?php foreach ($dennik['povolani'] as $p) : ?>
                                            <li><?= e($p['nazov']) ?> – <?= (int)$p['uroven'] ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else : ?>
                                    <span class="d-block diary__jobs">bez povolání</span>
                                <?php endif; ?>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

    </div>
</main>

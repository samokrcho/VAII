<?php

/** @var array<string, string> $errors */
/** @var array{meno: string, email: string} $old */
/** @var \Framework\Support\LinkGenerator $link */

$invalid = fn(string $pole): string => isset($errors[$pole]) ? ' is-invalid' : '';
$chyba = fn(string $pole): string => isset($errors[$pole]) ? '<div class="invalid-feedback">' . e($errors[$pole]) . '</div>' : '';
?>

<main class="container flex-grow-1 py-5">
    <div class="row">
        <div class="col-sm-10 col-md-8 col-lg-6 mx-auto">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 text-center mb-3">Registrace</h1>
                    <form method="post" action="<?= $link->url('auth.register') ?>" novalidate data-validate>
                        <div class="mb-3">
                            <label for="meno" class="form-label">Jméno</label>
                            <input name="meno" id="meno" type="text" class="form-control<?= $invalid('meno') ?>" required
                                   minlength="3" maxlength="50" autocomplete="username" value="<?= e($old['meno']) ?>">
                            <?= $chyba('meno') ?>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">E-mail</label>
                            <input name="email" id="email" type="email" class="form-control<?= $invalid('email') ?>" required
                                   maxlength="190" autocomplete="email" value="<?= e($old['email']) ?>">
                            <?= $chyba('email') ?>
                        </div>
                        <div class="mb-3">
                            <label for="heslo" class="form-label">Heslo</label>
                            <input name="heslo" id="heslo" type="password" class="form-control<?= $invalid('heslo') ?>" required
                                   minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="heslo-help">
                            <div id="heslo-help" class="form-text">Alespoň 8 znaků, písmeno a číslice.</div>
                            <?= $chyba('heslo') ?>
                        </div>
                        <div class="mb-3">
                            <label for="heslo2" class="form-label">Heslo znovu</label>
                            <input name="heslo2" id="heslo2" type="password" class="form-control<?= $invalid('heslo2') ?>" required
                                   maxlength="72" autocomplete="new-password">
                            <?= $chyba('heslo2') ?>
                        </div>
                        <button class="btn btn-dark w-100" type="submit">Vytvořit účet</button>
                    </form>
                    <p class="text-center mt-3 mb-0">Už máš účet? <a href="<?= $link->url('auth.login') ?>">Přihlas se</a></p>
                </div>
            </div>
        </div>
    </div>
</main>

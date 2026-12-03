<?php

/** @var string|null $message */
/** @var string $username */
/** @var \Framework\Support\LinkGenerator $link */
?>

<main class="container flex-grow-1 py-5">
    <div class="row">
        <div class="col-sm-10 col-md-7 col-lg-5 mx-auto">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 text-center mb-3">Přihlášení</h1>
                    <?php if ($message) : ?>
                        <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
                    <?php endif; ?>
                    <form method="post" action="<?= $link->url('auth.login') ?>" data-validate>
                        <div class="mb-3">
                            <label for="username" class="form-label">Jméno nebo e-mail</label>
                            <input name="username" type="text" id="username" class="form-control" required autofocus
                                   maxlength="190" autocomplete="username" value="<?= e($username) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Heslo</label>
                            <input name="password" type="password" id="password" class="form-control" required
                                   maxlength="72" autocomplete="current-password">
                        </div>
                        <button class="btn btn-dark w-100" type="submit">Přihlásit se</button>
                    </form>
                    <p class="text-center mt-3 mb-0">Nemáš účet? <a href="<?= $link->url('auth.register') ?>">Zaregistruj se</a></p>
                </div>
            </div>
        </div>
    </div>
</main>

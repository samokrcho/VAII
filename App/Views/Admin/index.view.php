<?php

/** @var \Framework\Auth\AppUser $user */
/** @var \App\Models\Pouzivatel[] $pouzivatelia */
?>

<main class="container flex-grow-1 py-4">
    <h1 class="h3">Administrace</h1>
    <p>Přihlášen: <strong><?= e($user->getName()) ?></strong> (role <?= e($user->getRole()) ?>). Tato část je přístupná jen administrátorovi.</p>

    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <caption class="visually-hidden">Registrovaní uživatelé</caption>
            <thead><tr><th scope="col">ID</th><th scope="col">Jméno</th><th scope="col">E-mail</th><th scope="col">Role</th><th scope="col">Vytvořen</th></tr></thead>
            <tbody>
            <?php foreach ($pouzivatelia as $p) : ?>
                <tr>
                    <td><?= (int)$p->idPouzivatel ?></td>
                    <td><?= e($p->meno) ?></td>
                    <td><?= e($p->email) ?></td>
                    <td><?= e($p->rola) ?></td>
                    <td><?= e($p->vytvoreny) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

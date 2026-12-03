<?php

namespace App\Controllers;

use App\Auth\PouzivatelIdentity;
use App\Configuration;
use App\Models\Pouzivatel;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class AuthController
 *
 * Prihlásenie, registrácia a odhlásenie používateľov. Prihlasovanie rieši
 * {@see \App\Auth\DatabaseAuthenticator} (nastavený v Configuration::AUTH_CLASS).
 *
 * @package App\Controllers
 */
class AuthController extends BaseController
{
    /** Akcie tohto kontroléra sú dostupné všetkým (hosť sa musí vedieť prihlásiť aj zaregistrovať). */
    public function authorize(Request $request, string $action): bool
    {
        return true;
    }

    public function index(Request $request): Response
    {
        return $this->redirect(Configuration::LOGIN_URL);
    }

    /**
     * Prihlasovací formulár (GET) a jeho spracovanie (POST).
     */
    public function login(Request $request): Response
    {
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('dennik.index'));
        }

        $message = null;
        $username = '';
        if ($request->isPost()) {
            $username = trim((string)$request->post('username'));
            if ($this->app->getAuthenticator()->login($username, (string)$request->post('password'))) {
                return $this->redirect($this->url('dennik.index'));
            }
            // zámerne rovnaká správa pre neexistujúce meno aj zlé heslo
            $message = 'Nesprávné jméno nebo heslo.';
        }
        return $this->html(compact('message', 'username'));
    }

    /**
     * Registrácia nového používateľa (rola `user`). Po úspešnej registrácii sa používateľ rovno prihlási.
     */
    public function register(Request $request): Response
    {
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('dennik.index'));
        }

        $old = ['meno' => '', 'email' => ''];
        $errors = [];
        if ($request->isPost()) {
            $meno = trim((string)$request->post('meno'));
            $email = trim((string)$request->post('email'));
            $heslo = (string)$request->post('heslo');
            $old = ['meno' => $meno, 'email' => $email];
            $errors = $this->validujRegistraciu($meno, $email, $heslo, (string)$request->post('heslo2'));

            if (!$errors) {
                $pouzivatel = new Pouzivatel();
                $pouzivatel->meno = $meno;
                $pouzivatel->email = $email;
                $pouzivatel->hesloHash = password_hash($heslo, PASSWORD_DEFAULT);   // heslo sa nikdy neukladá ako text
                $pouzivatel->rola = PouzivatelIdentity::ROLA_USER;                  // rolu si používateľ nevie zvoliť
                $pouzivatel->vytvoreny = date('Y-m-d H:i:s');
                $pouzivatel->save();

                $this->app->getAuthenticator()->login($meno, $heslo);
                return $this->redirect($this->url('dennik.index'));
            }
        }
        return $this->html(compact('errors', 'old'));
    }

    /**
     * Odhlásenie – len metódou POST (aby ho nevyvolal cudzí odkaz alebo obrázok).
     */
    public function logout(Request $request): Response
    {
        if ($request->isPost()) {
            $this->app->getAuthenticator()->logout();
        }
        return $this->redirect($this->url('home.index'));
    }

    /**
     * Validácia registračného formulára na strane servera.
     *
     * @return array<string, string> chyby podľa názvu poľa
     */
    private function validujRegistraciu(string $meno, string $email, string $heslo, string $heslo2): array
    {
        $errors = [];
        if (mb_strlen($meno) < 3 || mb_strlen($meno) > 50 || !preg_match('/^[\p{L}\p{N}_.-]+$/u', $meno)) {
            $errors['meno'] = 'Jméno má mít 3 až 50 znaků: písmena, číslice, tečka, podtržítko nebo pomlčka.';
        } elseif (Pouzivatel::getCount('meno = ?', [$meno]) > 0) {
            $errors['meno'] = 'Toto jméno už někdo používá.';
        }

        if (mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Zadej platný e-mail.';
        } elseif (Pouzivatel::getCount('email = ?', [$email]) > 0) {
            $errors['email'] = 'Tento e-mail už je zaregistrovaný.';
        }

        // bcrypt zpracuje najviac 72 bajtov hesla
        if (strlen($heslo) < 8 || strlen($heslo) > 72 || !preg_match('/\p{L}/u', $heslo) || !preg_match('/\d/', $heslo)) {
            $errors['heslo'] = 'Heslo musí mít 8 až 72 znaků a obsahovat písmeno i číslici.';
        } elseif ($heslo !== $heslo2) {
            $errors['heslo2'] = 'Hesla se neshodují.';
        }
        return $errors;
    }
}

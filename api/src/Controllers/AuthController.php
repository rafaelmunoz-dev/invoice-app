<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\User;

final class AuthController
{
    /**
     * GET /api/csrf
     * The React app calls this once at the start and after login/logout.
     */
    public function csrf(): void
    {
        Response::json(['token' => Csrf::token()]);
    }

    /**
     * POST /api/register
     */
    public function register(): void
    {
        $data = Request::body();

        $v = (new Validator($data))
            ->required('name', 'Name')->max('name', 100, 'Name')
            ->required('email', 'Email')->email('email', 'Email')->max('email', 150, 'Email')
            // bcrypt only uses the first 72 bytes, so longer passwords would give a false sense of security.
            ->required('password', 'Password')->min('password', 8, 'Password')->max('password', 72, 'Password')
            ->same('password_confirmation', 'password', 'Password confirmation');

        if (!isset($v->errors()['email']) && User::findByEmail(input($data, 'email')) !== null) {
            $v->addError('email', 'This email is already registered.');
        }

        if ($v->fails()) {
            Response::error('Please check your input.', 422, $v->errors());
        }

        $id = User::create(input($data, 'name'), input($data, 'email'), input($data, 'password'));
        $user = User::find($id);
        Auth::login($user);

        // The CSRF token stays in the session, the new session id doesn't change it.
        Response::json(['user' => $user], 201);
    }

    /**
     * POST /api/login
     */
    public function login(): void
    {
        $data = Request::body();

        $v = (new Validator($data))
            ->required('email', 'Email')
            ->required('password', 'Password');

        if ($v->fails()) {
            Response::error('Please check your input.', 422, $v->errors());
        }

        $user = User::findByEmail(input($data, 'email'));

        // Same answer for "unknown email" and "wrong password", so nobody can find out which emails have an account.
        if ($user === null || !password_verify(input($data, 'password'), $user['password_hash'])) {
            Response::error('These credentials do not match our records.', 401);
        }

        $user = User::find((int) $user['id']); // reload without the password hash
        Auth::login($user);

        Response::json(['user' => $user]);
    }

    /**
     * POST /api/logout
     * The session is cleared, including the CSRF token. The app asks for a new one afterwards.
     */
    public function logout(): void
    {
        Auth::logout();
        Response::noContent();
    }

    /**
     * GET /api/me
     * The React app calls this on start to know if someone is logged in.
     */
    public function me(): void
    {
        Auth::requireId();
        Response::json(['user' => Auth::user()]);
    }

    /**
     * PUT /api/me
     * Name and company details that are printed on the invoices.
     */
    public function updateMe(): void
    {
        $id = Auth::requireId();
        $data = Request::body();

        // People write IBANs with spaces ("DE89 3704 ..."). We store them without spaces and in capitals.
        $data['iban'] = strtoupper(str_replace(' ', '', input($data, 'iban')));

        $v = (new Validator($data))
            ->required('name', 'Name')->max('name', 100, 'Name')
            ->max('company_name', 150, 'Company name')
            ->max('company_address', 500, 'Company address')
            ->max('tax_number', 30, 'Tax number')
            // Simple format check: 2 letters (country), 2 digits (check number), then 10-30 letters/digits.
            ->pattern('iban', '/^[A-Z]{2}[0-9]{2}[A-Z0-9]{10,30}$/', 'IBAN has an invalid format.');

        if ($v->fails()) {
            Response::error('Please check your input.', 422, $v->errors());
        }

        User::updateProfile($id, [
            'name' => input($data, 'name'),
            'company_name' => input($data, 'company_name'),
            'company_address' => input($data, 'company_address'),
            'tax_number' => input($data, 'tax_number'),
            'iban' => $data['iban'],
        ]);

        Response::json(['user' => User::find($id)]);
    }
}

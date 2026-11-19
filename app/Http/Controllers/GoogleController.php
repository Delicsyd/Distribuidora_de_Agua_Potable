<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;

class GoogleController extends Controller
{
    public function login(): RedirectResponse|\Illuminate\Contracts\View\View
    {
        if (Auth::guard('cliente')->check()) {
            return redirect()->route('catalogo.index');
        }

        return view('clientes.login');
    }

    public function redirect(): RedirectResponse
    {
        if (! $this->googleConfigured()) {
            return $this->loginError('El inicio de sesión con Google no está configurado.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return $this->loginError('El inicio de sesión con Google fue cancelado.');
        }

        if (! $this->googleConfigured()) {
            return $this->loginError('El inicio de sesión con Google no está configurado.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException|IdentityProviderException|GuzzleException|RuntimeException $exception) {
            report($exception);

            return $this->loginError('Google no pudo autenticar la cuenta. Inténtalo de nuevo.');
        }

        $googleId = trim((string) $googleUser->getId());
        $email = mb_strtolower(trim((string) $googleUser->getEmail()));
        $googleProfile = $googleUser->user;
        $emailVerified = filter_var(
            data_get($googleProfile, 'email_verified', data_get($googleProfile, 'verified_email', false)),
            FILTER_VALIDATE_BOOLEAN
        );
        $fullName = trim((string) $googleUser->getName());

        if (
            $googleId === ''
            || mb_strlen($googleId) > 255
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || mb_strlen($email) > 255
            || ! $emailVerified
            || $fullName === ''
            || mb_strlen($fullName) > 255
        ) {
            return $this->loginError(
                'Google no proporcionó un identificador, nombre y correo verificado válidos.'
            );
        }

        try {
            $cliente = $this->findOrCreateCustomer(
                $googleId,
                $email,
                $fullName,
                trim((string) data_get($googleProfile, 'given_name')),
                trim((string) data_get($googleProfile, 'family_name'))
            );
        } catch (QueryException $exception) {
            $cliente = Cliente::query()
                ->where('google_id', $googleId)
                ->orWhereRaw('LOWER(correo) = ?', [$email])
                ->first();

            if ($cliente === null
                || ! hash_equals((string) $cliente->google_id, $googleId)
                || mb_strtolower(trim((string) $cliente->correo)) !== $email) {
                report($exception);

                return $this->loginError('No fue posible vincular la cuenta de Google con el cliente.');
            }
        } catch (\RuntimeException $exception) {
            return $this->loginError($exception->getMessage());
        }

        if (! $cliente->estado) {
            return $this->loginError('La cuenta de cliente está inactiva.');
        }

        Auth::guard('cliente')->login($cliente);
        $request->session()->regenerate();

        return redirect()->route('catalogo.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('cliente')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('catalogo.index');
    }

    private function findOrCreateCustomer(
        string $googleId,
        string $email,
        string $fullName,
        string $givenName,
        string $familyName
    ): Cliente {
        $cliente = Cliente::query()
            ->where('google_id', $googleId)
            ->first();

        if ($cliente !== null) {
            if (! $cliente->estado) {
                return $cliente;
            }

            $correoEnUso = Cliente::query()
                ->whereRaw('LOWER(correo) = ?', [$email])
                ->where('id', '<>', $cliente->getKey())
                ->exists();

            if ($correoEnUso) {
                throw new \RuntimeException(
                    'El correo verificado de Google ya pertenece a otro cliente.'
                );
            }

            if (mb_strtolower(trim((string) $cliente->correo)) !== $email) {
                $cliente->correo = $email;
                $cliente->save();
            }

            return $cliente;
        }

        $cliente = Cliente::query()
            ->whereRaw('LOWER(correo) = ?', [$email])
            ->first();

        if ($cliente !== null) {
            if ($cliente->google_id !== null
                && ! hash_equals((string) $cliente->google_id, $googleId)) {
                throw new \RuntimeException('Este cliente ya está vinculado a otra cuenta de Google.');
            }

            throw new \RuntimeException(
                'Ya existe una cuenta con ese correo. Inicia sesión con el método que usaste para registrarte.'
            );
        }

        $cliente = new Cliente([
            'nombres' => $givenName !== '' ? $givenName : $fullName,
            'apellidos' => $familyName,
            'correo' => $email,
            'contraseña' => Hash::make(Str::random(64)),
            'telefono' => null,
            'estado' => true,
        ]);
        $cliente->google_id = $googleId;
        $cliente->save();

        return $cliente;
    }

    private function googleConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function loginError(string $message): RedirectResponse
    {
        return redirect()->route('cliente.login')->withErrors(['google' => $message]);
    }
}

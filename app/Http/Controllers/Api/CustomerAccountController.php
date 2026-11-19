<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Services\CloudinaryImageService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class CustomerAccountController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate($this->profileRules() + ['password' => $this->passwordRules()]);

        try {
            return DB::transaction(function () use ($data) {
                $password = $data['password'];
                unset($data['password']);
                $customer = Cliente::create($data + [
                    'contraseña' => Hash::make($password),
                    'estado' => true,
                ]);

                return $this->tokenResponse($customer, 201);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['correo' => 'El correo electrónico ya está registrado.']);
        }
    }

    public function login(Request $request): JsonResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'correo' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $customer = Cliente::query()->whereRaw('LOWER(correo) = ?', [$data['correo']])->first();

        if ($customer === null || ! $customer->estado || ! Hash::check($data['password'], $customer->getAuthPassword())) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        return $this->tokenResponse($customer);
    }

    public function profile(Request $request): JsonResponse
    {
        return $this->profileResponse($request->user());
    }

    public function update(Request $request): JsonResponse
    {
        $customer = $request->user();
        $this->normalizeEmail($request);
        $data = $request->validate($this->profileRules($customer));

        try {
            $customer->update($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['correo' => 'El correo electrónico ya está registrado.']);
        }

        return $this->profileResponse($customer);
    }

    public function updateImage(Request $request, CloudinaryImageService $images): JsonResponse
    {
        $request->validate(['imagen' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048']]);

        try {
            $url = $images->subir($request->file('imagen'), 'distribuidora/clientes');
        } catch (Throwable $exception) {
            logger()->warning('Falló la carga de la foto de cliente.', ['exception_type' => $exception::class]);

            return response()->json([
                'code' => 'image_storage_unavailable',
                'message' => 'El servicio de imágenes no está disponible.',
            ], 503);
        }

        $customer = $request->user();
        $customer->update(['imagen' => $url]);

        return $this->profileResponse($customer);
    }

    public function updatePassword(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => [...$this->passwordRules(), 'different:current_password'],
        ]);
        $identity = $request->user();

        DB::transaction(function () use ($identity, $data) {
            $customer = Cliente::query()->lockForUpdate()->findOrFail($identity->getKey());
            if (! Hash::check($data['current_password'], $customer->getAuthPassword())) {
                throw ValidationException::withMessages(['current_password' => 'La contraseña actual no coincide.']);
            }

            $customer->update(['contraseña' => Hash::make($data['password'])]);
            $customer->tokens()->whereKeyNot($identity->currentAccessToken()->getKey())->delete();
        });

        return response()->noContent();
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function tokenResponse(Cliente $customer, int $status = 200): JsonResponse
    {
        $token = $customer->createToken('cliente-web', ['customer'], now()->addDay());

        return response()->json([
            'cliente' => $this->profileFields($customer),
            'token' => $token->plainTextToken,
        ], $status)->header('Cache-Control', 'no-store');
    }

    private function profileResponse(Cliente $customer): JsonResponse
    {
        return response()->json(['cliente' => $this->profileFields($customer)])
            ->header('Cache-Control', 'no-store');
    }

    private function profileFields(Cliente $customer): array
    {
        return $customer->only(['id', 'nombres', 'apellidos', 'correo', 'telefono', 'imagen']);
    }

    private function normalizeEmail(Request $request): void
    {
        $email = $request->input('correo');
        if (is_string($email)) {
            $request->merge(['correo' => mb_strtolower(trim($email))]);
        }
    }

    private function profileRules(?Cliente $customer = null): array
    {
        $uniqueEmail = Rule::unique('clientes', 'correo');
        if ($customer !== null) {
            $uniqueEmail->ignore($customer);
        }

        $presence = $customer === null ? [] : ['sometimes'];

        return [
            'nombres' => [...$presence, 'required', 'string', 'max:255'],
            'apellidos' => [...$presence, 'required', 'string', 'max:255'],
            'correo' => [...$presence, 'required', 'email', 'max:255', $uniqueEmail],
            'telefono' => [...$presence, 'nullable', 'regex:/^[0-9]{10}$/'],
        ];
    }

    private function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers(), 'max:72',
            function (string $attribute, string $value, \Closure $fail): void {
                if (strlen($value) > 72) {
                    $fail('La contraseña no puede superar 72 bytes.');
                }
            },
        ];
    }
}

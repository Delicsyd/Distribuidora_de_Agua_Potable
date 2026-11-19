<?php

namespace App\Http\Controllers;

use App\Services\ApiCustomerService;
use App\Services\CustomerSessionService;
use Illuminate\Http\Client\Response as ApiResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class CustomerController extends Controller
{
    private const PROFILE_RULES = [
        'nombres' => ['required', 'string', 'max:255'],
        'apellidos' => ['required', 'string', 'max:255'],
        'correo' => ['required', 'email', 'max:255'],
        'telefono' => ['nullable', 'regex:/^[0-9]{10}$/'],
    ];

    private const PASSWORD_RULES = ['required', 'string', 'min:8', 'max:72', 'confirmed'];

    public function __construct(
        private readonly ApiCustomerService $api,
        private readonly CustomerSessionService $customerSession,
    ) {}

    public function login(Request $request): View|RedirectResponse
    {
        return $this->customerSession->token($request) !== null
            ? to_route('cliente.profile')
            : view('cliente.login');
    }

    public function register(Request $request): View|RedirectResponse
    {
        return $this->customerSession->token($request) !== null
            ? to_route('cliente.profile')
            : view('cliente.registro');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        if ($this->customerSession->token($request) !== null) {
            return to_route('cliente.profile');
        }

        $data = $this->validateFields($request, [
            'correo' => self::PROFILE_RULES['correo'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        return $this->completeLogin(
            $request,
            $this->api->login($data),
            'Sesión iniciada.',
            'No fue posible iniciar sesión. Intenta nuevamente.',
        );
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->customerSession->token($request) !== null) {
            return to_route('cliente.profile');
        }

        $data = $this->validateFields($request, self::PROFILE_RULES + [
            'password' => self::PASSWORD_RULES,
            'password_confirmation' => ['required', 'string'],
        ]);

        return $this->completeLogin(
            $request,
            $this->api->register($data),
            'Tu cuenta se creó correctamente.',
            'No fue posible crear tu cuenta. Intenta nuevamente.',
        );
    }

    public function profile(Request $request): View|Response|RedirectResponse
    {
        $response = $this->api->profile($this->customerSession->token($request));
        if ($this->accessDenied($response)) {
            return $this->customerSession->expired($request);
        }

        $cliente = $this->profileData($response);
        if ($cliente === null) {
            $request->session()->now('error', 'La API no respondió con los datos del perfil. Se muestran los últimos datos disponibles.');

            return response()->view('cliente.perfil', ['cliente' => $request->session()->get('api_customer_profile', [])], 503);
        }

        $cliente = $this->customerSession->updateProfile($request, $cliente);

        return view('cliente.perfil', compact('cliente'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $this->validateFields($request, self::PROFILE_RULES);
        $response = $this->api->updateProfile($this->customerSession->token($request), $data);

        return $this->completeProfileUpdate($request, $response, 'datos', 'Datos del perfil actualizados.');
    }

    public function updateImage(Request $request): RedirectResponse
    {
        $this->validateFields($request, ['imagen' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048']]);
        $response = $this->api->updateImage($this->customerSession->token($request), $request->file('imagen'));

        return $this->completeProfileUpdate($request, $response, 'foto', 'Fotografía actualizada.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $this->validateFields($request, [
            'current_password' => ['required', 'string', 'max:255'],
            'password' => self::PASSWORD_RULES,
            'password_confirmation' => ['required', 'string'],
        ]);
        $response = $this->api->updatePassword($this->customerSession->token($request), $data);

        if ($this->accessDenied($response)) {
            return $this->customerSession->expired($request);
        }

        if (! $response->successful()) {
            return $this->failure($request, $response, 'No fue posible cambiar la contraseña.', 'seguridad');
        }

        return to_route('cliente.profile')->with('seguridad_success', 'Contraseña actualizada.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $token = $this->customerSession->token($request);
        try {
            $response = $token === null ? null : $this->api->logout($token);
        } finally {
            $this->customerSession->clear($request);
        }

        if ($response !== null && ! $response->successful() && ! $this->accessDenied($response)) {
            return to_route('cliente.login')->with('error', 'La sesión local se cerró. No fue posible confirmar el cierre con la API.');
        }

        return to_route('cliente.login')->with('success', 'Sesión de cliente cerrada.');
    }

    private function completeLogin(Request $request, ApiResponse $response, string $success, string $error): RedirectResponse
    {
        $token = $response->json('token');
        $customer = $this->profileData($response);

        if (! is_string($token) || trim($token) === '' || $customer === null) {
            return $this->failure($request, $response, $this->accessDenied($response) ? 'Correo o contraseña incorrectos.' : $error);
        }

        $this->customerSession->start($request, $token, $customer);

        return to_route('cliente.profile')->with('success', $success);
    }

    private function completeProfileUpdate(Request $request, ApiResponse $response, string $section, string $message): RedirectResponse
    {
        if ($this->accessDenied($response)) {
            return $this->customerSession->expired($request);
        }

        $customer = $this->profileData($response);
        if ($customer === null) {
            $message = match (true) {
                $section === 'foto' && $response->json('code') === 'image_storage_unavailable' =>
                    'No se pudo conectar con el servicio de fotografías. Tu foto anterior se conserva.',
                $section === 'foto' => 'No fue posible actualizar la fotografía.',
                default => 'No fue posible guardar los datos personales.',
            };

            return $this->failure($request, $response, $message, $section);
        }

        $this->customerSession->updateProfile($request, $customer);

        return to_route('cliente.profile')->with($section.'_success', $message);
    }

    private function validateFields(Request $request, array $rules): array
    {
        return $request->validate($rules, [
            'required' => 'El campo :attribute es obligatorio.',
            'email' => 'Escribe un correo electrónico válido.',
            'regex' => 'Escribe un teléfono de 10 dígitos.',
            'confirmed' => 'La confirmación de la contraseña no coincide.',
            'min.string' => 'El campo :attribute debe tener al menos :min caracteres.',
            'max.string' => 'El campo :attribute no puede superar :max caracteres.',
            'imagen.image' => 'Selecciona una imagen válida.',
            'imagen.mimes' => 'La imagen debe tener formato JPG, PNG o WebP.',
            'imagen.max' => 'La imagen no puede superar 2 MB.',
            'imagen.uploaded' => 'No fue posible recibir la imagen. Verifica el tamaño del archivo.',
        ], [
            'password' => 'contraseña',
            'current_password' => 'contraseña actual',
            'password_confirmation' => 'confirmación de la contraseña',
            'telefono' => 'teléfono',
        ]);
    }

    private function profileData(ApiResponse $response): ?array
    {
        $customer = $response->json('cliente');

        return $response->successful() && is_array($customer) && isset($customer['id']) ? $customer : null;
    }

    private function accessDenied(ApiResponse $response): bool
    {
        return $response->unauthorized() || $response->forbidden();
    }

    private function failure(Request $request, ApiResponse $response, string $message, ?string $section = null): RedirectResponse
    {
        $redirect = $section === null ? back() : to_route('cliente.profile');
        if ($section === null || $section === 'datos') {
            $redirect->withInput($request->only(array_keys(self::PROFILE_RULES)));
        }
        $errors = $response->json('errors');
        $errors = is_array($errors)
            ? Arr::only($errors, array_merge(array_keys(self::PROFILE_RULES), ['imagen', 'current_password', 'password', 'password_confirmation']))
            : [];
        if ($response->unprocessableEntity() && $errors !== []) {
            return $redirect->withErrors($errors);
        }

        if ($response->tooManyRequests()) {
            $message = 'Se alcanzó el límite de intentos. Intenta nuevamente más tarde.';
        }

        return $redirect->with($section === null ? 'error' : $section.'_error', $message);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Direccion;
use App\Models\MetodoPago;
use App\Models\Marca;
use App\Models\Pedido;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Services\CloudinaryImageService;
use Cloudinary\Api\Exception\ApiError;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use RuntimeException;

abstract class DemoCrudController extends Controller
{
    protected string $modulo;

    protected string $ruta;

    protected string $vista;

    protected string $modelo;

    protected array $campos = [];

    protected array $reglas = [];

    protected function validar(Request $request, array $reglas, array $mensajes = []): array
    {
        return Validator::make($request->all(), $reglas, $mensajes)->validate();
    }

    protected function datosVista(array $adicionales = []): array
    {
        $campos = $this->camposConOpciones();
        $opcionesFaltantes = collect($campos)
            ->filter(fn (array $campo) => $campo['tipo'] === 'select'
                && ! empty($campo['obligatorio'])
                && empty($campo['opciones']))
            ->pluck('etiqueta')
            ->values()
            ->all();

        return array_merge([
            'modulo' => $this->modulo,
            'ruta' => $this->ruta,
            'modelo' => class_basename($this->modelo),
            'campos' => $campos,
            'opcionesFaltantes' => $opcionesFaltantes,
        ], $adicionales);
    }

    protected function listarRegistros()
    {
        $modelo = new $this->modelo();

        return $this->ver('listado', [
            'registros' => $modelo->newQuery()->orderByDesc('id')->get()->toArray(),
        ]);
    }

    protected function mostrarFormulario()
    {
        return $this->ver('registro');
    }

    protected function mostrarEdicion(Request $request)
    {
        $registro = $this->buscarRegistro($request)->toArray();
        $campos = $this->camposConOpciones();

        if (isset($campos['password'])) {
            $campos['password']['obligatorio'] = false;
        }

        return $this->ver('edicion', [
            'campos' => $campos,
            'registro' => $registro,
        ]);
    }

    protected function mostrarRegistro(Request $request)
    {
        return $this->ver('mostrar', [
            'registro' => $this->buscarRegistro($request)->toArray(),
        ]);
    }

    protected function guardarRegistro(Request $request, bool $actualizar = false)
    {
        $registro = $actualizar ? $this->buscarRegistro($request) : new $this->modelo();
        $datos = $this->validarRegistro($request, $registro, $actualizar);

        if ($actualizar && $datos === []) {
            return redirect()->back()->with('error', 'Debes enviar al menos un campo para actualizar.');
        }

        $camposImagen = collect($this->campos)
            ->filter(fn (array $campo) => $campo['tipo'] === 'image')
            ->keys()
            ->all();
        $imagenes = $this->subirImagenes($request, $camposImagen);

        foreach ($camposImagen as $campo) {
            unset($datos[$campo]);
        }

        $datos = array_merge($datos, $imagenes);

        if (isset($datos['password']) && $datos['password'] !== '') {
            $datos['password'] = Hash::make($datos['password']);
        } elseif (array_key_exists('password', $datos)) {
            unset($datos['password']);
        }

        $registro->fill($datos);
        $registro->save();

        $mensaje = $actualizar
            ? ucfirst($this->modulo).' actualizado correctamente.'
            : ucfirst($this->modulo).' registrado correctamente.';

        return redirect()->to($this->ruta.'/listar')
            ->with('status', $mensaje)
            ->with('uploadedImages', $imagenes);
    }

    protected function eliminarRegistro(Request $request)
    {
        $registro = $this->buscarRegistro($request);

        try {
            $registro->delete();
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->to($this->ruta.'/listar')
                ->with('error', 'No fue posible eliminar el registro; puede tener información relacionada.');
        }

        return redirect()->to($this->ruta.'/listar')
            ->with('status', ucfirst($this->modulo).' eliminado correctamente.');
    }

    protected function validarRegistro(Request $request, $registro, bool $actualizar): array
    {
        if ($request->exists('estado') && $request->input('estado') !== null && $request->input('estado') !== '') {
            $request->merge(['estado' => $this->normalizarEstado($request->input('estado'))]);
        }

        if ($request->filled('hora') && strlen((string) $request->input('hora')) === 5) {
            $request->merge(['hora' => $request->input('hora').':00']);
        }

        $rules = [];

        foreach ($this->reglas as $campo => $campoRules) {
            if ($actualizar && $campo === 'password') {
                $campoRules = 'nullable|string|min:8|max:255';
            }

            $compiledRules = [];

            foreach (is_array($campoRules) ? $campoRules : explode('|', $campoRules) as $rule) {
                if (is_string($rule) && str_starts_with($rule, 'unique:')) {
                    [$tabla, $columna] = array_pad(
                        explode(',', substr($rule, strlen('unique:')), 2),
                        2,
                        $campo
                    );
                    $compiledRules[] = $actualizar
                        ? Rule::unique($tabla, $columna)->ignore($registro->getKey(), $registro->getKeyName())
                        : Rule::unique($tabla, $columna);

                    continue;
                }

                $compiledRules[] = $rule;
            }

            if ($actualizar) {
                array_unshift($compiledRules, 'sometimes');
            }

            $rules[$campo] = $compiledRules;
        }

        $data = $this->validar($request, $rules);

        if ($actualizar && isset($data['password']) && ($data['password'] === null || $data['password'] === '')) {
            unset($data['password']);
        }

        return $data;
    }

    protected function buscarRegistro(Request $request)
    {
        $id = $request->route('id') ?? $request->input('id');
        $modelo = new $this->modelo();

        return $modelo->newQuery()->findOrFail($id);
    }

    protected function ver(string $pagina, array $adicionales = [])
    {
        $vista = $this->vista.'.'.$pagina;

        return view()->exists($vista)
            ? view($vista, $this->datosVista($adicionales))
            : view('crud.'.$pagina, $this->datosVista($adicionales));
    }

    protected function subirImagenes(Request $request, array $campos): array
    {
        $reglas = array_fill_keys($campos, 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120');
        $mensajes = [];
        foreach ($campos as $campo) {
            $mensajes[$campo.'.image'] = 'El archivo debe ser una imagen válida.';
            $mensajes[$campo.'.mimes'] = 'La imagen debe estar en formato JPG, JPEG, PNG o WEBP.';
            $mensajes[$campo.'.max'] = 'La imagen no debe superar los 5 MB.';
        }
        $this->validar($request, $reglas, $mensajes);

        $imagenes = [];
        $servicio = app(CloudinaryImageService::class);

        foreach ($campos as $campo) {
            if ($request->hasFile($campo)) {
                try {
                    $imagenes[$campo] = $servicio->subir(
                        $request->file($campo),
                        'distribuidora/'.$this->modulo
                    );
                } catch (RuntimeException|ApiError|GuzzleException $exception) {
                    report($exception);

                    throw ValidationException::withMessages([
                        $campo => 'No fue posible subir la imagen. Inténtalo de nuevo o elige otro archivo.',
                    ]);
                }
            }
        }

        return $imagenes;
    }

    protected function normalizarEstado(mixed $estado, int $predeterminado = 1): int
    {
        if ($estado === null || $estado === '') {
            return $predeterminado;
        }

        return in_array(strtolower((string) $estado), ['1', 'activo', 'true', 'on'], true) ? 1 : 0;
    }

    protected function actualizarImagenes(Request $request, array $datos, array $campos): array
    {
        $imagenes = $this->subirImagenes($request, $campos);

        foreach ($campos as $campo) {
            if (! array_key_exists($campo, $imagenes)) {
                unset($datos[$campo]);
            }
        }

        return array_merge($datos, $imagenes);
    }

    protected function camposConOpciones(): array
    {
        $campos = $this->campos;

        foreach ($campos as $nombre => &$campo) {
            if ($campo['tipo'] !== 'select' || isset($campo['opciones'])) {
                continue;
            }

            $campo['opciones'] = $this->opcionesPara($nombre);

        }

        return $campos;
    }

    protected function opcionesPara(string $nombre): array
    {
        if ($nombre === 'estado') {
            return [1 => 'Activo', 0 => 'Inactivo'];
        }

        return match ($nombre) {
            'categoria_id' => Categoria::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'presentacion_id' => Presentacion::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'marca_id' => Marca::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'cliente_id' => Cliente::query()->orderBy('nombres')->get()
                ->mapWithKeys(fn (Cliente $cliente) => [$cliente->id => trim($cliente->nombres.' '.$cliente->apellidos)])
                ->all(),
            'metodo_pago_id' => MetodoPago::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'pedido_id' => Pedido::query()->orderByDesc('id')->get()
                ->mapWithKeys(fn (Pedido $pedido) => [$pedido->id => 'Pedido #'.$pedido->id])
                ->all(),
            'repartidor_id' => Repartidor::query()->orderBy('nombres')->get()
                ->mapWithKeys(fn (Repartidor $repartidor) => [
                    $repartidor->id => trim($repartidor->nombres.' '.$repartidor->apellidos),
                ])
                ->all(),
            'direccion_id' => Direccion::query()->orderBy('id')->get()
                ->mapWithKeys(fn (Direccion $direccion) => [
                    $direccion->id => trim($direccion->calle.' '.$direccion->numero.', '.$direccion->colonia),
                ])
                ->all(),
            'producto_id' => Producto::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            default => [],
        };
    }
}

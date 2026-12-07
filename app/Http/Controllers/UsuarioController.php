<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RF-02. Cuentas de acceso. No se eliminan: se desactivan. Siempre debe quedar un administrador activo. */
class UsuarioController extends CatalogoController
{
    protected function modelo(): string
    {
        return Usuario::class;
    }

    protected function columnasBusqueda(): array
    {
        return ['Usuario'];
    }

    protected function consultaBase(Request $request): Builder
    {
        return Usuario::query()
            ->when($request->filled('rol'), fn ($q) => $q->where('rol', $request->input('rol')))
            ->when($request->filled('activo'), fn ($q) => $q->where('activo', $request->boolean('activo')))
            ->when($request->boolean('sin_maestro'), fn ($q) => $q->where('rol', 'maestro')->whereDoesntHave('maestro'));
    }

    protected function ordenar(\Illuminate\Database\Eloquent\Builder $consulta): \Illuminate\Database\Eloquent\Builder
    {
        return $consulta->orderBy('Usuario');
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'Usuario' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('usuarios', 'Usuario')->ignore($registro?->idUsuarios, 'idUsuarios')],
            'rol' => ['required', Rule::in(['administrador', 'maestro'])],
            'activo' => ['sometimes', 'boolean'],
            'password' => [$registro ? 'prohibited' : 'required', 'string', 'min:8', 'max:100'],
        ];
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas($request, null));
        $usuario = Usuario::create([
            'Usuario' => $datos['Usuario'],
            'Contrasena' => $datos['password'],
            'rol' => $datos['rol'],
            'activo' => $datos['activo'] ?? true,
        ]);

        return $this->creado($usuario->refresh());
    }

    public function update(Request $request, int $id)
    {
        $usuario = Usuario::findOrFail($id);
        $datos = $request->validate($this->reglas($request, $usuario));
        $activo = $datos['activo'] ?? $usuario->activo;

        if ($this->esUltimoAdministradorActivo($usuario) && (! $activo || $datos['rol'] !== 'administrador')) {
            return $this->error('Debe existir al menos un administrador activo.', 409);
        }
        if ($datos['rol'] === 'administrador' && $usuario->maestro()->exists()) {
            return $this->error('Esta cuenta está vinculada a un maestro; no puede ser administrador.', 422, ['rol' => ['Cuenta vinculada a maestro.']]);
        }

        $usuario->update(['Usuario' => $datos['Usuario'], 'rol' => $datos['rol'], 'activo' => $activo]);

        return $this->ok($usuario->refresh(), 'Cuenta actualizada');
    }

    /** El administrador restablece la contraseña de una cuenta. */
    public function restablecerContrasena(Request $request, int $id)
    {
        $datos = $request->validate(['password' => ['required', 'string', 'min:8', 'max:100']]);
        Usuario::findOrFail($id)->update(['Contrasena' => $datos['password']]);

        return $this->ok(null, 'Contraseña restablecida');
    }

    private function esUltimoAdministradorActivo(Usuario $usuario): bool
    {
        return $usuario->rol === 'administrador' && $usuario->activo
            && ! Usuario::where('rol', 'administrador')->where('activo', 1)->whereKeyNot($usuario->idUsuarios)->exists();
    }
}

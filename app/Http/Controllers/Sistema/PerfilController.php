<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Cada usuario puede cambiar su nombre, correo y contraseña. */
class PerfilController extends Controller
{
    public function index()
    {
        return view('backend.admin.perfil.vistaperfil', ['u' => Auth::user()]);
    }

    public function actualizar(Request $request)
    {
        $u = Auth::user();
        $datos = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($u->id)],
            'actual' => 'nullable|required_with:password|string',
            'password' => 'nullable|string|min:8|max:72|confirmed',
        ], [], ['name' => 'nombre', 'email' => 'correo', 'actual' => 'contraseña actual', 'password' => 'nueva contraseña']);

        if (! empty($datos['password'])) {
            if (! Hash::check($datos['actual'], $u->password)) {
                return response()->json(['message' => 'La contraseña actual no es correcta'], 422);
            }
            $u->password = $datos['password'];
        }

        $u->name = $datos['name'];
        $u->email = filled($datos['email'] ?? null) ? mb_strtolower(trim($datos['email'])) : null;
        $u->save();

        return ['success' => 1, 'mensaje' => 'Perfil actualizado'];
    }
}

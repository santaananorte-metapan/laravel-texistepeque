<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as ReglaClave;
use Illuminate\Validation\ValidationException;

/** Acceso por usuario y contraseña, salida y recuperación de contraseña por correo. */
class LoginController extends Controller
{
    public function vistaLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.inicio');
        }

        return view('frontend.login.vistalogin');
    }

    public function login(Request $request)
    {
        $request->validate(['usuario' => 'required|string', 'password' => 'required|string'], [], ['usuario' => 'usuario', 'password' => 'contraseña']);

        $usuario = mb_strtolower(trim($request->input('usuario')));
        $llave = 'login:'.$usuario.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($llave, 5)) {
            throw ValidationException::withMessages([
                'usuario' => 'Demasiados intentos. Intente de nuevo en '.RateLimiter::availableIn($llave).' segundos.',
            ]);
        }

        if (! Auth::attempt(['usuario' => $usuario, 'password' => $request->input('password'), 'activo' => true])) {
            RateLimiter::hit($llave, 60);
            throw ValidationException::withMessages(['usuario' => 'Usuario o contraseña incorrectos.']);
        }

        RateLimiter::clear($llave);
        $request->session()->regenerate();

        // El formulario envía con axios: se responde a dónde ir
        return response()->json(['success' => 1, 'redirigir' => redirect()->intended(route('admin.inicio'))->getTargetUrl()]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // ---------------------------------------------------------------- recuperación de contraseña

    public function vistaRecuperar()
    {
        return view('frontend.login.recuperar');
    }

    public function enviarEnlace(Request $request)
    {
        $request->validate(['email' => 'required|email'], [], ['email' => 'correo']);

        $estado = Password::sendResetLink(['email' => mb_strtolower(trim($request->input('email'))), 'activo' => true]);

        if ($estado === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => 'Ya se envió un enlace hace poco. Espere un momento e intente de nuevo.']);
        }

        // Mismo mensaje exista o no el correo, para no revelar qué correos están registrados.
        return response()->json(['success' => 1, 'mensaje' => 'Si el correo está registrado, recibirá un enlace para crear una nueva contraseña. Revise también la carpeta de spam.']);
    }

    public function vistaRestablecer(Request $request, string $token)
    {
        return view('frontend.login.restablecer', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function restablecer(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', ReglaClave::min(8)->max(72)],
            'password_confirmation' => 'required',
        ], [], ['email' => 'correo', 'password' => 'contraseña', 'password_confirmation' => 'confirmación de contraseña']);

        $estado = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            }
        );

        if ($estado !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'El enlace no es válido o ya venció. Solicite uno nuevo.']);
        }

        session()->flash('estado', 'Su contraseña fue cambiada. Ya puede iniciar sesión.');

        return response()->json(['success' => 1, 'redirigir' => route('login')]);
    }
}

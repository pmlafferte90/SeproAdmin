<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SoloPersonalSeproMovil;
use App\Models\CiUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Login para aplicación móvil
     */
    public function login(Request $request)
    {
        $request->validate([
            'usuario'  => 'required|string',
            'password' => 'required|string',
        ]);

        $user = CiUser::where('usuario', $request->usuario)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => trans('auth.failed')
            ], 401);
        }

        if ($user->estado != 1) {
            return response()->json([
                'message' => 'Tu cuenta está inactiva.'
            ], 403);
        }

        if (!$user->hasAnyRole(SoloPersonalSeproMovil::ROLES)) {
            return response()->json([
                'message' => 'Solo técnicos y revisores de Sepro pueden usar la app.'
            ], 403);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'         => $user->id,
                'usuario'    => $user->usuario,
                'nombre'     => $user->nombre,
                'apellido'   => $user->apellido,
                'email'      => $user->email,
                'rol'        => $user->roles->first()?->name,
                'id_cliente' => $user->id_cliente,
            ]
        ]);
    }

    /**
     * Logout (revoca token actual)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.'
        ]);
    }
}

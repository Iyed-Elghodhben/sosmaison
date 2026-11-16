<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Requests\LoginRequest;
use App\Modules\Common\Requests\RegisterRequest;
use App\Modules\Common\Services\AuthService;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService)
    {
    }

    public function register(RegisterRequest $request)
    {
        $result = $this->authService->register($request->validated());

        return $this->success([
            'user' => $result['user'],
            'token' => $result['token'],
        ], 'Account created.', 201);
    }

    public function login(LoginRequest $request)
    {
        $result = $this->authService->login($request->email, $request->password);

        if (! $result) {
            return $this->error('Invalid credentials.', [], 401);
        }

        return $this->success($result, 'Logged in.');
    }

    public function logout()
    {
        $this->authService->logout();

        return $this->success([], 'Logged out.');
    }

    public function refresh()
    {
        return $this->success($this->authService->refresh(), 'Token refreshed.');
    }

    public function me()
    {
        return $this->success(auth('api')->user());
    }

    public function switchRole()
    {
        $result = $this->authService->switchRole(auth('api')->user());

        return $this->success($result, 'Rôle mis à jour.');
    }
}

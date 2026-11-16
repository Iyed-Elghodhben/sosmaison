<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\ArtisanProfile;
use App\Modules\Common\Models\ParticulierProfile;
use App\Modules\Common\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthService
{
    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'phone' => $data['phone'] ?? null,
        ]);

        if ($user->role === 'artisan') {
            ArtisanProfile::create(['user_id' => $user->id, 'phone' => $data['phone'] ?? null]);
        } else {
            ParticulierProfile::create(['user_id' => $user->id, 'phone' => $data['phone'] ?? null]);
        }

        $token = JWTAuth::fromUser($user);

        return ['user' => $user, 'token' => $token];
    }

    public function login(string $email, string $password): ?array
    {
        $credentials = ['email' => $email, 'password' => $password];

        if (! $token = JWTAuth::attempt($credentials)) {
            return null;
        }

        return ['user' => auth('api')->user(), 'token' => $token];
    }

    public function logout(): void
    {
        JWTAuth::invalidate(JWTAuth::getToken());
    }

    public function switchRole(User $user): array
    {
        $newRole = $user->role === 'artisan' ? 'particulier' : 'artisan';
        $user->role = $newRole;
        $user->save();

        if ($newRole === 'artisan') {
            ArtisanProfile::firstOrCreate(['user_id' => $user->id], ['phone' => $user->phone]);
        } else {
            ParticulierProfile::firstOrCreate(['user_id' => $user->id], ['phone' => $user->phone]);
        }

        JWTAuth::invalidate(JWTAuth::getToken());
        $token = JWTAuth::fromUser($user);

        return ['user' => $user, 'token' => $token];
    }

    public function refresh(): array
    {
        $token = JWTAuth::refresh(JWTAuth::getToken());
        $user = JWTAuth::setToken($token)->toUser();

        return ['user' => $user, 'token' => $token];
    }
}

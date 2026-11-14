<?php

namespace Tests;

use App\Modules\Common\Models\ServiceCategory;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * tymon/jwt-auth caches the parsed token on TWO separate long-lived objects
     * that otherwise survive across requests within a single test method (the
     * container isn't rebuilt per HTTP test call): JWTGuard::$user (cleared by
     * forgetGuards()) AND the `tymon.jwt` JWT manager singleton's own $token
     * property (JWT::getToken() only re-parses when $token === null — it is
     * never reset by forgetGuards()). Without unsetToken() too, every request
     * after the first authenticated one keeps resolving to whichever user
     * authenticated first, regardless of the bearer token actually sent.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app['auth']->forgetGuards();
        $this->app['tymon.jwt']->unsetToken();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    protected function registerAndLogin(string $role, array $overrides = []): array
    {
        $payload = array_merge([
            'name' => ucfirst($role).' '.uniqid(),
            'email' => $role.'_'.uniqid().'@test.com',
            'password' => 'secret123',
            'role' => $role,
        ], $overrides);

        $response = $this->postJson('/api/v1/auth/register', $payload);
        $response->assertCreated();

        $token = $response->json('data.token');
        $user = $response->json('data.user');

        return [
            'token' => $token,
            'user' => $user,
            'headers' => ['Authorization' => "Bearer {$token}"],
        ];
    }

    protected function seedCategory(string $slug = 'plomberie'): ServiceCategory
    {
        return ServiceCategory::create([
            'slug' => $slug,
            'name' => ucfirst($slug),
            'is_active' => true,
        ]);
    }
}

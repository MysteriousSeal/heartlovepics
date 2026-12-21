<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

class AdminApiTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_api_route_refuses_unknown_ids_without_a_token(): void
    {
        config(['services.admin_api.token' => 'test-admin-token']);

        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/admin/'));
        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $uri = '/'.preg_replace('/\{[^}]+\}/', '999999', $route->uri());
            $status = $this->json($route->methods()[0], $uri)->status();
            $this->assertSame(401, $status, "{$route->methods()[0]} {$uri}");
        }
    }

    public function test_an_unknown_id_is_a_404_with_the_token(): void
    {
        config(['services.admin_api.token' => 'test-admin-token']);

        $this->withToken('test-admin-token')->deleteJson('/api/admin/comments/999999')->assertNotFound();
    }
}

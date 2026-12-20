<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_opens_with_the_demo_data(): void
    {
        Storage::fake('public');
        $this->seed();

        $pages = [
            '' => ['/', '/listings?q=phone&min_price=1000', '/listings/1', '/sellers/2', '/impacts', '/login', '/register', '/password/reset'],
            'buyer' => ['/home', '/listings/1', '/saved-listings', '/comparisons', '/cart-items', '/orders', '/conversations', '/conversations/1', '/profiles/edit'],
            'seller' => ['/home', '/listings/mine', '/listings/create', '/listings/1/edit', '/orders/sales', '/orders/2'],
            'admin' => ['/home', '/admin', '/admin/users', '/admin/listings', '/admin/categories', '/admin/categories/create', '/admin/categories/1/edit',
                '/admin/reference-profiles', '/admin/reference-profiles/create', '/admin/reference-profiles/1/edit', '/admin/reports'],
        ];

        foreach ($pages as $username => $urls) {
            if ($username) {
                $this->actingAs(User::where('username', $username)->first());
            }
            foreach ($urls as $url) {
                $this->assertSame(200, $this->get($url)->status(), "$url as ".($username ?: 'guest'));
            }
        }
    }
}

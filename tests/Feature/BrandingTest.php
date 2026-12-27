<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tên hệ thống thống nhất và không tự nhận là kênh chính thức của tổ chức nào. */
class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_use_the_product_name(): void
    {
        foreach (['home', 'jobs.index', 'login', 'register'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSee('Auto Career Bridge')
                ->assertDontSee('Cổng việc làm')
                ->assertDontSee('HUMG');
        }
    }
}

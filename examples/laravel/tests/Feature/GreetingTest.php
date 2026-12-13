<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase;

final class GreetingTest extends TestCase
{
    public function test_it_greets_by_name(): void
    {
        $this->getJson('/greeting?name=Ana')
            ->assertOk()
            ->assertExactJson(['message' => 'Hello, Ana!']);
    }
}

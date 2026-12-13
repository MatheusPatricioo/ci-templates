<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GreetingController
{
    public function __invoke(Request $request): JsonResponse
    {
        return new JsonResponse(['message' => 'Hello, '.$request->string('name', 'world').'!']);
    }
}

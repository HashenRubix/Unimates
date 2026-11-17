<?php

namespace App\Http\Controllers;

use App\Models\AllowedDomain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DomainCheckController extends Controller
{
    // UI hint only: the server re-checks the domain during registration.
    public function __invoke(Request $request): JsonResponse
    {
        $email = (string) $request->query('email', '');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['allowed' => false, 'university' => null]);
        }

        $match = AllowedDomain::matchEmail($email);
        $name = is_object($match) ? ($match->university_name ?? $match->name ?? null) : null;

        return response()->json(['allowed' => (bool) $match, 'university' => $name]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\AllowedDomain;
use App\Models\StudentVerification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $domain = AllowedDomain::matchEmail($request->email);

        DB::transaction(function () use ($request, $domain) {
            // Only name/email/password  (see User::$fillable).
            $user = new User($request->safe()->only(['name', 'email', 'password']));

            
            $user->university = $domain ? $domain->university_name : $request->university;
            $user->role = 'student';
            $user->status = $domain ? 'approved' : 'pending';
            $user->save();

            if (! $domain) {
                
                // store() generates a random file name.
                $path = $request->file('proof_document')->store('proofs', 'local');

                StudentVerification::create([
                    'user_id'       => $user->id,
                    'document_path' => $path,
                ]);
            }
        });

        return response()->json([
            'message' => $domain
                ? 'Account created. Please verify your email, then log in.'
                : 'Account created. An admin will review your document. You can log in once you are approved and your email is verified.',
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        
        
        if (! Auth::guard('web')->attempt($request->only('email', 'password'))) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        $user = Auth::guard('web')->user();

        // Password was correct, so it is safe to explain WHY login is blocked.
        $blocked = match (true) {
            $user->email_verified_at === null => ['email_unverified', 'Please verify your email address before logging in.'],
            $user->status === 'pending'       => ['pending', 'Your account is waiting for admin approval.'],
            $user->status === 'rejected'      => ['rejected', 'Your registration was not approved.'],
            default                           => null,
        };

        if ($blocked) {
            Auth::guard('web')->logout();

            return response()->json(['message' => $blocked[1], 'code' => $blocked[0]], 403);
        }

        // New session id after login prevents session-fixation attacks.
        $request->session()->regenerate();

        return (new UserResource($user))->response();
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();       
        $request->session()->regenerateToken(); 

        return response()->noContent();
    }
}
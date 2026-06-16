<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\User;

class AuthController extends Controller
{
    use ApiResponses;

    public function login(LoginRequest $request, AuditService $audit)
    {
        $key = 'api-login:'.$request->ip().':'.strtolower($request->email);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->fail('Too many login attempts.', 429);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            RateLimiter::hit($key, 60);
            $audit->log('api.auth.failed', null, [], ['email' => $request->email], $request);
            return $this->fail('Invalid login credentials.', 422);
        }

        RateLimiter::clear($key);
        $token = $user->createToken($request->input('device_name', 'mobile'))->plainTextToken;
        $audit->log('api.login', $user, [], ['token_name' => $request->input('device_name', 'mobile')], $request);

        return $this->ok(['token_type' => 'Bearer', 'access_token' => $token, 'user' => $user->only('id', 'name', 'email', 'business_id')], 'Login successful');
    }

    public function me(Request $request)
    {
        return $this->ok($request->user()->load('business'));
    }

    public function logout(Request $request, AuditService $audit)
    {
        $request->user()->currentAccessToken()?->delete();
        $audit->log('api.logout', $request->user(), [], [], $request);

        return $this->ok(null, 'Logged out');
    }
}

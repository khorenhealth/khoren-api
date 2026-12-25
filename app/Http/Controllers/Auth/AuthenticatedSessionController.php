<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

#[Group('Authentication', weight: 1)]
class AuthenticatedSessionController extends Controller
{
    /**
     * Sign in with email and password and return an API token.
     */
    #[Endpoint(
        title: 'Sign in',
        description: 'Authenticates with email and password, then returns a Sanctum personal access token. completed_steps lists saved onboarding steps, such as [1, 2, 5]. Missing numbers have not been saved. The list is empty before personal information is saved. A provider can sign in while status is pending, approved, or rejected. An account for the other app is rejected.',
    )]
    #[Response(
        200,
        description: 'Authenticated. Store the token and send it as `Authorization: Bearer {token}`.',
        type: 'array{token: string, user: App\Http\Resources\UserResource, completed_steps: list<int>}',
    )]
    #[Response(403, description: 'The password is correct, but the email address is not verified, or the account belongs to the other app.')]
    #[Response(422, description: 'Invalid credentials or validation failed.')]
    public function store(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email')->toString())->first();

        if (! $user instanceof User || $user->password === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        $accountType = UserType::tryFrom((string) $request->route('account_type')) ?? UserType::Patient;

        if ($user->type !== $accountType) {
            return response()->json([
                'message' => 'This account cannot sign in to this app.',
            ], 403);
        }

        if ($user->email_verified_at === null) {
            return response()->json([
                'message' => 'Email address is not verified.',
                'email' => $user->email,
            ], 403);
        }

        if ($user->type === UserType::Patient) {
            $user->loadPatientProfile();
        }

        return response()->json([
            'token' => $user->createToken('auth')->plainTextToken,
            'user' => UserResource::make($user),
            'completed_steps' => $user->type === UserType::Patient
                ? $user->patientProfile?->completedSteps() ?? []
                : [],
        ]);
    }

    /**
     * Revoke the current Sanctum token.
     */
    #[Endpoint(
        title: 'Sign out',
        description: 'Revokes the Bearer token used for this request.',
    )]
    #[Response(204, description: 'Token revoked.')]
    public function destroy(Request $request): HttpResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }
}

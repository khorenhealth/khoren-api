<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ProviderStatus;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListProvidersRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Providers', weight: 4)]
class ProviderController extends Controller
{
    /**
     * List provider accounts for admin review.
     */
    #[Endpoint(
        title: 'List providers',
        description: 'Requires a Sanctum Bearer token for a verified admin. Returns provider accounts, newest first. Filter with `status=pending`, `approved`, or `rejected`.',
    )]
    #[Response(200, description: 'A paginated list of provider accounts.')]
    #[Response(401, description: 'Missing or invalid token.')]
    #[Response(403, description: 'The account is not an admin, or the email address is not verified.')]
    #[Response(422, description: 'The status filter is not pending, approved, or rejected.')]
    public function index(ListProvidersRequest $request): AnonymousResourceCollection
    {
        $status = $request->validated('status');

        $providers = User::query()
            ->where('type', UserType::Provider)
            ->when(
                is_string($status) && $status !== '',
                fn ($query) => $query->where('status', $status),
            )
            ->latest()
            ->orderByDesc('id')
            ->paginate();

        return UserResource::collection($providers);
    }

    /**
     * Show one provider account.
     */
    #[Endpoint(
        title: 'Show provider',
        description: 'Requires a Sanctum Bearer token for a verified admin. Returns 404 when the id is not a provider.',
    )]
    #[Response(200, description: 'The provider account.')]
    #[Response(401, description: 'Missing or invalid token.')]
    #[Response(403, description: 'The account is not an admin, or the email address is not verified.')]
    #[Response(404, description: 'No provider exists for that id.')]
    public function show(Request $request, User $provider): UserResource
    {
        $this->verifiedAdmin($request);

        return UserResource::make($this->providerAccount($provider));
    }

    /**
     * Approve a provider account.
     */
    #[Endpoint(
        title: 'Approve provider',
        description: 'Requires a Sanctum Bearer token for a verified admin. Sets the provider status to approved. A rejected provider can be approved later.',
    )]
    #[Response(200, description: 'The provider is approved.')]
    #[Response(401, description: 'Missing or invalid token.')]
    #[Response(403, description: 'The account is not an admin, or the email address is not verified.')]
    #[Response(404, description: 'No provider exists for that id.')]
    public function approve(Request $request, User $provider): JsonResponse
    {
        $this->verifiedAdmin($request);

        $provider = $this->providerAccount($provider);
        $provider->forceFill([
            'status' => ProviderStatus::Approved,
        ])->save();

        return UserResource::make($provider)->response();
    }

    /**
     * Reject a provider account.
     */
    #[Endpoint(
        title: 'Reject provider',
        description: 'Requires a Sanctum Bearer token for a verified admin. Sets the provider status to rejected. The provider can still sign in and see that status.',
    )]
    #[Response(200, description: 'The provider is rejected.')]
    #[Response(401, description: 'Missing or invalid token.')]
    #[Response(403, description: 'The account is not an admin, or the email address is not verified.')]
    #[Response(404, description: 'No provider exists for that id.')]
    public function reject(Request $request, User $provider): JsonResponse
    {
        $this->verifiedAdmin($request);

        $provider = $this->providerAccount($provider);
        $provider->forceFill([
            'status' => ProviderStatus::Rejected,
        ])->save();

        return UserResource::make($provider)->response();
    }

    private function verifiedAdmin(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        if (! $user->hasVerifiedEmail()) {
            throw new AuthorizationException('Email address is not verified.');
        }

        return $user;
    }

    private function providerAccount(User $provider): User
    {
        abort_unless($provider->type === UserType::Provider, 404);

        return $provider;
    }
}

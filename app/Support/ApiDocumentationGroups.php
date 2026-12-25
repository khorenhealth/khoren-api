<?php

namespace App\Support;

use Dedoc\Scramble\OpenApiContext;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Tag;
use Dedoc\Scramble\Support\RouteInfo;

class ApiDocumentationGroups
{
    public const PATIENTS = 'Patients';

    public const PROVIDERS = 'Providers';

    public const PATIENT_AUTHS = 'Auths';

    public const PROFILE = 'Profile';

    public const USERS = 'Users';

    /**
     * Tag names have to be unique. The extra character is invisible, so this section still reads as Auths.
     */
    public const PROVIDER_AUTHS = "Auths\u{200B}";

    /**
     * Tag names have to be unique. The extra character is invisible, so this section still reads as Users.
     */
    public const PROVIDER_USERS = "Users\u{200B}";

    public const ADMIN = 'Admin';

    /**
     * Tag names have to be unique. The extra character is invisible, so this section still reads as Auths.
     */
    public const ADMIN_AUTHS = "Auths\u{200C}";

    /**
     * Tag names have to be unique. The extra character is invisible, so this section still reads as Users.
     */
    public const ADMIN_USERS = "Users\u{200C}";

    public const ADMIN_PROVIDERS = 'Providers';

    /**
     * @return list<Tag>
     */
    public static function tags(): array
    {
        $patients = new Tag(self::PATIENTS);
        $patients->setAttribute('weight', 1);

        $providers = new Tag(self::PROVIDERS);
        $providers->setAttribute('weight', 2);

        $admin = new Tag(self::ADMIN);
        $admin->setAttribute('weight', 3);

        $patientAuths = new Tag(self::PATIENT_AUTHS);
        $patientAuths->setParent(self::PATIENTS);
        $patientAuths->setAttribute('weight', 10);

        $profile = new Tag(self::PROFILE);
        $profile->setParent(self::PATIENTS);
        $profile->setAttribute('weight', 20);

        $users = new Tag(self::USERS);
        $users->setParent(self::PATIENTS);
        $users->setAttribute('weight', 30);

        $providerAuths = new Tag(self::PROVIDER_AUTHS);
        $providerAuths->setParent(self::PROVIDERS);
        $providerAuths->setAttribute('weight', 11);

        $providerUsers = new Tag(self::PROVIDER_USERS);
        $providerUsers->setParent(self::PROVIDERS);
        $providerUsers->setAttribute('weight', 12);

        $adminAuths = new Tag(self::ADMIN_AUTHS);
        $adminAuths->setParent(self::ADMIN);
        $adminAuths->setAttribute('weight', 13);

        $adminUsers = new Tag(self::ADMIN_USERS);
        $adminUsers->setParent(self::ADMIN);
        $adminUsers->setAttribute('weight', 14);

        $adminProviders = new Tag(self::ADMIN_PROVIDERS);
        $adminProviders->setParent(self::ADMIN);
        $adminProviders->setAttribute('weight', 15);

        return [
            $patients,
            $providers,
            $admin,
            $patientAuths,
            $profile,
            $users,
            $providerAuths,
            $providerUsers,
            $adminAuths,
            $adminUsers,
            $adminProviders,
        ];
    }

    public static function apply(Operation $operation, RouteInfo $routeInfo): void
    {
        $operation->setTags(self::tagsFor($routeInfo));
    }

    public static function keepAudienceFolders(OpenApi $openApi, OpenApiContext $context): void
    {
        $allowed = [
            self::PATIENTS,
            self::PROVIDERS,
            self::PATIENT_AUTHS,
            self::PROFILE,
            self::USERS,
            self::PROVIDER_AUTHS,
            self::PROVIDER_USERS,
            self::ADMIN,
            self::ADMIN_AUTHS,
            self::ADMIN_USERS,
            self::ADMIN_PROVIDERS,
        ];

        $openApi->tags = array_values(array_filter(
            $openApi->tags,
            fn (Tag $tag): bool => in_array($tag->name, $allowed, true),
        ));
    }

    /**
     * @return list<string>
     */
    private static function tagsFor(RouteInfo $routeInfo): array
    {
        $uri = $routeInfo->route->uri();
        $accountType = $routeInfo->route->defaults['account_type'] ?? null;

        if ($uri === 'api/logout') {
            return [self::PATIENT_AUTHS, self::PROVIDER_AUTHS, self::ADMIN_AUTHS];
        }

        if ($uri === 'api/user') {
            return [self::USERS, self::PROVIDER_USERS, self::ADMIN_USERS];
        }

        if ($accountType === 'admin' || str_starts_with($uri, 'api/admin/providers')) {
            if (str_starts_with($uri, 'api/admin/providers')) {
                return [self::ADMIN_PROVIDERS];
            }

            return [self::ADMIN_AUTHS];
        }

        if ($accountType === 'provider' || str_contains($uri, 'provider/')) {
            return [self::PROVIDER_AUTHS];
        }

        if (str_starts_with($uri, 'api/profile')) {
            return [self::PROFILE];
        }

        return [self::PATIENT_AUTHS];
    }
}

<?php

use App\Support\ApiDocumentationGroups;
use Illuminate\Support\Facades\Cache;

test('endpoints are grouped into patient and provider folders', function () {
    Cache::store('file')->forget('scramble.openapi');

    $document = $this->getJson('/docs/api.json')->assertOk()->json();
    $groups = collect($document['x-tagGroups'] ?? [])->keyBy('name');

    expect($groups->keys()->all())->toBe(['Patients', 'Providers', 'Admin'])
        ->and($groups['Patients']['tags'])->toBe([
            ApiDocumentationGroups::PATIENT_AUTHS,
            ApiDocumentationGroups::PROFILE,
            ApiDocumentationGroups::USERS,
        ])
        ->and($groups['Providers']['tags'])->toBe([
            ApiDocumentationGroups::PROVIDER_AUTHS,
            ApiDocumentationGroups::PROVIDER_USERS,
        ])
        ->and($groups['Admin']['tags'])->toBe([
            ApiDocumentationGroups::ADMIN_AUTHS,
            ApiDocumentationGroups::ADMIN_USERS,
            ApiDocumentationGroups::ADMIN_PROVIDERS,
        ])
        ->and(preg_replace('/\p{Cf}/u', '', ApiDocumentationGroups::PATIENT_AUTHS))->toBe('Auths')
        ->and(preg_replace('/\p{Cf}/u', '', ApiDocumentationGroups::PROVIDER_AUTHS))->toBe('Auths')
        ->and(preg_replace('/\p{Cf}/u', '', ApiDocumentationGroups::ADMIN_AUTHS))->toBe('Auths')
        ->and($document['paths']['/api/sign-up']['post']['tags'])->toBe([ApiDocumentationGroups::PATIENT_AUTHS])
        ->and($document['paths']['/api/sign-in']['post']['tags'])->toBe([ApiDocumentationGroups::PATIENT_AUTHS])
        ->and($document['paths']['/api/email/verify']['post']['tags'])->toBe([ApiDocumentationGroups::PATIENT_AUTHS])
        ->and($document['paths']['/auth/google/callback']['get']['tags'])->toBe([ApiDocumentationGroups::PATIENT_AUTHS])
        ->and($document['paths']['/api/profile']['get']['tags'])->toBe([ApiDocumentationGroups::PROFILE])
        ->and($document['paths']['/api/user']['get']['tags'])->toBe([
            ApiDocumentationGroups::USERS,
            ApiDocumentationGroups::PROVIDER_USERS,
            ApiDocumentationGroups::ADMIN_USERS,
        ])
        ->and($document['paths']['/api/provider/sign-up']['post']['tags'])->toBe([ApiDocumentationGroups::PROVIDER_AUTHS])
        ->and($document['paths']['/api/provider/sign-in']['post']['tags'])->toBe([ApiDocumentationGroups::PROVIDER_AUTHS])
        ->and($document['paths']['/api/provider/email/verify']['post']['tags'])->toBe([ApiDocumentationGroups::PROVIDER_AUTHS])
        ->and($document['paths']['/api/admin/sign-in']['post']['tags'])->toBe([ApiDocumentationGroups::ADMIN_AUTHS])
        ->and($document['paths']['/api/admin/providers']['get']['tags'])->toBe([ApiDocumentationGroups::ADMIN_PROVIDERS])
        ->and($document['paths']['/api/admin/providers/{provider}/approve']['post']['tags'])->toBe([ApiDocumentationGroups::ADMIN_PROVIDERS])
        ->and($document['paths']['/api/logout']['post']['tags'])->toBe([
            ApiDocumentationGroups::PATIENT_AUTHS,
            ApiDocumentationGroups::PROVIDER_AUTHS,
            ApiDocumentationGroups::ADMIN_AUTHS,
        ]);
});

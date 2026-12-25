<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\ProviderStatus;
use App\Enums\UserType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'type', 'status'])]
#[Hidden(['password', 'remember_token', 'email_verification_code'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => UserType::class,
            'status' => ProviderStatus::class,
            'email_verified_at' => 'datetime',
            'email_verification_expires_at' => 'datetime',
            'email_verification_sent_at' => 'datetime',
            'email_verification_attempts' => 'integer',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasOne<PatientProfile, $this>
     */
    public function patientProfile(): HasOne
    {
        return $this->hasOne(PatientProfile::class);
    }

    /**
     * Load the patient profile and every onboarding step.
     */
    public function loadPatientProfile(): self
    {
        $this->load([
            'patientProfile.homeVisit',
            'patientProfile.medicalInformation',
            'patientProfile.medications',
            'patientProfile.supportingRecords',
            'patientProfile.emergencyContact',
            'patientProfile.notificationPreference',
            'patientProfile.privacyConsent',
            'patientProfile.profileCompletion',
        ]);

        return $this;
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }
}

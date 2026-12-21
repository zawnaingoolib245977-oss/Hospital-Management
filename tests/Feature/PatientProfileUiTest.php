<?php

namespace Tests\Feature;

use App\Mail\VerificationCodeMail;
use App\Models\Address;
use App\Models\Country;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PatientProfileUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_displays_only_the_linked_patient_and_read_only_account_details(): void
    {
        [$user, $patient] = $this->patientAccount('Own Patient', 'PT-OWN-001');
        [, $otherPatient] = $this->patientAccount('Other Patient', 'PT-OTHER-001');
        $gender = $this->gender('female', 'Female');
        $patient->update([
            'phone' => '09123456789',
            'email' => $user->email,
            'date_of_birth' => '1990-05-12',
            'gender_option_id' => $gender->id,
            'emergency_contact_name' => 'Example Relative',
            'emergency_contact_phone' => '09987654321',
            'emergency_contact_relationship' => 'Sibling',
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('PT-OWN-001')
            ->assertSee('Active')
            ->assertSee('Patient')
            ->assertSee('Personal Information')
            ->assertSee('09123456789')
            ->assertSee('Female')
            ->assertSee('Emergency Contact')
            ->assertSee('Example Relative')
            ->assertSee('Address Information')
            ->assertSee('Not provided')
            ->assertSee('Edit Profile')
            ->assertSee('Add Address')
            ->assertSee('Medical History')
            ->assertSee('Prescriptions')
            ->assertSee('Appointment History')
            ->assertSee('sm:grid-cols-2')
            ->assertSee('lg:grid-cols-2')
            ->assertSee('sm:grid-cols-3')
            ->assertDontSee($otherPatient->full_name)
            ->assertDontSee($otherPatient->patient_code)
            ->assertDontSee('name="patient_code"', false)
            ->assertDontSee('name="residential_address_id"', false);
    }

    public function test_patient_can_update_owned_profile_fields_and_email_change_stays_pending_until_verified(): void
    {
        Mail::fake();
        [$user, $patient] = $this->patientAccount('Before Update', 'PT-UPDATE-001');
        $gender = $this->gender('male', 'Male');
        $user->forceFill(['email_verified_at' => now()])->save();
        $patient->update(['email' => $user->email]);
        $originalEmail = $user->email;
        $newEmail = 'updated-patient@example.test';

        $this->actingAs($user)
            ->patch(route('profile.patient.update'), [
                'full_name' => 'Updated Patient',
                'phone' => '09111222333',
                'email' => $newEmail,
                'date_of_birth' => '1988-03-09',
                'gender_option_id' => $gender->id,
                'emergency_contact_name' => 'Updated Relative',
                'emergency_contact_phone' => '09999999999',
                'emergency_contact_relationship' => 'Parent',
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'profile']))
            ->assertSessionHas('success', 'A verification code has been sent to your new email address. Please verify it to complete the change.');

        Mail::assertSent(VerificationCodeMail::class, fn (VerificationCodeMail $mail) => $mail
            ->hasTo($newEmail) && preg_match('/^\d{6}$/', $mail->verificationCode) === 1);

        $patient->refresh();
        $user->refresh();
        $this->assertSame('Updated Patient', $patient->full_name);
        $this->assertSame('Updated Patient', $user->name);
        $this->assertSame('09111222333', $patient->phone);
        $this->assertSame($originalEmail, $patient->email);
        $this->assertSame($originalEmail, $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame($gender->id, $patient->gender_option_id);
        $this->assertSame('Updated Relative', $patient->emergency_contact_name);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Verify your new email')
            ->assertSee($newEmail);
    }

    public function test_patient_profile_update_validates_fields_and_does_not_allow_unlinked_accounts(): void
    {
        [$user, $patient] = $this->patientAccount('Unchanged Patient', 'PT-VALIDATE-001');
        $otherCategoryGender = $this->gender('invalid-gender', 'Invalid Gender', 'other');

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.patient.update'), [
                'full_name' => '',
                'email' => 'bad-email',
                'date_of_birth' => now()->addDay()->toDateString(),
                'gender_option_id' => $otherCategoryGender->id,
                'phone' => str_repeat('1', 31),
            ])
            ->assertSessionHasErrors(['full_name', 'email', 'date_of_birth', 'gender_option_id', 'phone']);

        $this->assertSame('Unchanged Patient', $patient->fresh()->full_name);

        $unlinked = User::factory()->create();
        $unlinked->assignRole(Role::query()->firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']));
        $this->actingAs($unlinked)
            ->patch(route('profile.patient.update'), [
                'full_name' => 'Someone Else',
                'email' => $unlinked->email,
            ])
            ->assertForbidden();
    }

    public function test_booking_tab_shows_only_missing_patient_demographics_and_uses_guest_form_design(): void
    {
        $gender = $this->gender('female', 'Female');
        $cases = [
            ['PT-BOOK-BOTH', '1985-04-03', $gender->id, false, false],
            ['PT-BOOK-MISSING', null, null, true, true],
            ['PT-BOOK-GENDER', '1985-04-03', null, false, true],
            ['PT-BOOK-DOB', null, $gender->id, true, false],
        ];

        foreach ($cases as [$code, $dob, $genderId, $showDob, $showGender]) {
            [$user, $patient] = $this->patientAccount($code, $code);
            $patient->update(['date_of_birth' => $dob, 'gender_option_id' => $genderId]);

            $response = $this->actingAs($user)->get(route('profile.edit', ['tab' => 'booking']))->assertOk();
            $html = $response->getContent();
            preg_match('/<form id="profileBookingForm".*?<\/form>/s', $html, $formMatch);
            $this->assertNotEmpty($formMatch, 'The active booking partial must render its booking form.');
            $form = $formMatch[0];

            $this->assertSame($showDob, str_contains($form, 'id="profileDateOfBirth"'), $code.' DOB visibility');
            $this->assertSame($showGender, str_contains($form, 'id="profileGender"'), $code.' Gender visibility');
            $this->assertStringContainsString('rounded-3xl border border-neutral-200 bg-white', $form);
            $this->assertStringContainsString('rounded-full bg-[#0e0e0e]', $form);
            $this->assertStringContainsString('sm:grid-cols-2', $form);
        }
    }

    public function test_new_patient_address_is_saved_to_the_owned_patient_record(): void
    {
        [$user, $patient] = $this->patientAccount('Address Patient', 'PT-ADDRESS-001');
        $country = Country::query()->create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);

        $this->actingAs($user)
            ->post(route('addresses.store'), [
                'country_id' => $country->id,
                'address_line_1' => '12 Clinic Road',
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'profile']))
            ->assertSessionHas('success', 'Address saved.');

        $patient->refresh()->load('residentialAddress');
        $this->assertNotNull($patient->residentialAddress);
        $this->assertSame('12 Clinic Road', $patient->residentialAddress->address_line_1);
        $this->assertSame(User::class, $patient->residentialAddress->addressable_type);
        $this->assertSame($user->id, $patient->residentialAddress->addressable_id);
        $this->assertDatabaseHas('addresses', ['id' => $patient->residential_address_id]);
    }

    private function patientAccount(string $name, string $code): array
    {
        $role = Role::query()->firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        $patient = Patient::query()->create([
            'user_id' => $user->id,
            'patient_code' => $code,
            'full_name' => $name,
        ]);

        return [$user, $patient];
    }

    private function gender(string $key, string $label, string $categoryKey = 'gender'): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey],
            ['name' => $categoryKey, 'sort_order' => 1, 'is_active' => true]
        );

        return MasterDataItem::query()->create([
            'master_data_category_id' => $category->id,
            'key' => $key,
            'value' => $label,
            'label' => $label,
            'is_active' => true,
        ]);
    }
}

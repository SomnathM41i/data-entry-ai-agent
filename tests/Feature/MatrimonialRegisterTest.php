<?php

namespace Tests\Feature;

use App\Models\DataEntryJob;
use App\Models\Profile;
use App\Models\User;
use App\Services\MatrimonialRegister;
use Database\Seeders\LookupSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Runs against a throwaway in-memory copy of the register tables,
 * never the live matrimonial database.
 */
class MatrimonialRegisterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.matrimonial' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'host' => 'in-memory'],
            'agent.matrimonial.sync' => true,
        ]);
        DB::purge('matrimonial');

        $schema = Schema::connection('matrimonial');
        $schema->create('register', function (Blueprint $t) {
            $t->increments('ID');
            foreach ($this->registerColumns() as $column) {
                $t->text($column)->nullable();
            }
        });
        $schema->create('emailverify', function (Blueprint $t) {
            $t->increments('id');
            $t->string('MatriID');
            $t->string('code');
            $t->string('verification');
            $t->string('date');
        });

        $this->user = User::factory()->create();
    }

    public function test_saved_profile_becomes_an_unapproved_member(): void
    {
        $profile = $this->profile([
            'first_name' => 'Rahul', 'last_name' => 'Patil', 'gender' => 'Male', 'dob' => '1996-08-14',
            'height_cm' => 173, 'religion' => 'Hindu', 'caste' => 'Maratha', 'income' => '5 - 10 Lakh',
            'mobile' => '9876543210', 'details' => ['income_text' => '9 LPA', 'father_name' => 'Suresh Patil', 'sisters' => '1 (married)'],
        ]);

        app(MatrimonialRegister::class)->sync($profile);

        $member = DB::connection('matrimonial')->table('register')->first();
        $this->assertSame('SV' . $member->ID, $profile->fresh()->matri_id);
        $this->assertSame('SV' . $member->ID, $member->MatriID);
        $this->assertSame('No', $member->profile_approve);
        $this->assertSame('Active', $member->Status);
        $this->assertSame('21', (string) $member->Height);          // 5'8" = 68 inches - 47
        $this->assertSame('900000', (string) $member->Annualincome); // from "9 LPA"
        $this->assertSame('1', (string) $member->noofsisters);
        $this->assertSame('Suresh Patil', $member->Fathername);
        $this->assertSame(1, DB::connection('matrimonial')->table('emailverify')->where('MatriID', $member->MatriID)->count());
    }

    public function test_existing_member_with_same_mobile_is_linked_not_duplicated(): void
    {
        DB::connection('matrimonial')->table('register')->insert(['MatriID' => 'SV100', 'Mobile' => '+91 98765 43210', 'Name' => 'Rahul']);
        $profile = $this->profile(['first_name' => 'Rahul', 'gender' => 'Male', 'mobile' => '9876543210']);

        app(MatrimonialRegister::class)->sync($profile);

        $this->assertSame('SV100', $profile->fresh()->matri_id);
        $this->assertTrue($profile->fresh()->matched_existing);
        $this->assertSame(1, DB::connection('matrimonial')->table('register')->count());
    }

    public function test_devanagari_is_transliterated_for_the_latin1_table(): void
    {
        $profile = $this->profile(['first_name' => 'राहुल', 'gender' => 'Male']);

        app(MatrimonialRegister::class)->sync($profile);

        $name = DB::connection('matrimonial')->table('register')->value('Name');
        $this->assertMatchesRegularExpression('/^[\x20-\x7E]+$/', $name);
        $this->assertNotSame('', $name);
    }

    public function test_failure_keeps_the_profile_and_shows_try_again(): void
    {
        Schema::connection('matrimonial')->drop('register');
        $profile = $this->profile(['first_name' => 'Rahul', 'gender' => 'Male']);

        app(MatrimonialRegister::class)->sync($profile);

        $this->assertNull($profile->fresh()->matri_id);
        $this->assertNotNull($profile->fresh()->sync_error);
        $this->actingAs($this->user)->get(route('profiles.show', $profile))->assertSee('Try again');
    }

    public function test_saving_a_review_adds_the_member(): void
    {
        $this->seed(LookupSeeder::class);
        $job = DataEntryJob::create([
            'user_id' => $this->user->id, 'original_name' => 'b.png', 'file_path' => 'x', 'mime_type' => 'image/png',
            'file_size' => 1, 'status' => DataEntryJob::EXTRACTED, 'extracted_data' => ['income' => '9 LPA'],
            'mapped_data' => ['first_name' => ['value' => 'Rahul', 'status' => 'matched']],
        ]);

        $this->actingAs($this->user)->post(route('entries.confirm', $job), ['first_name' => 'Rahul', 'gender' => 'Male'])
            ->assertRedirect(route('entries.done', $job));

        $this->actingAs($this->user)->get(route('entries.done', $job))->assertSee('Added to the matrimonial website as SV1');
    }

    private function profile(array $attributes): Profile
    {
        return Profile::create($attributes + ['created_by' => $this->user->id]);
    }

    private function registerColumns(): array
    {
        return [
            'MatriID', 'Relation_id', 'Prefix', 'Termsofservice', 'Profilecreatedby', 'Status', 'memtype', 'reg_step',
            'Regdate', 'IP', 'profile_approve', 'Photo1Approve', 'HorosApprove', 'auto_approve', 'visibility',
            'photo_visibility', 'phone_visibility', 'follow', 'theme', 'ConfirmPassword', 'Name', 'middlename',
            'lastname', 'Gender', 'DOB', 'Age', 'TOB', 'POB', 'Maritalstatus', 'Height', 'Religion', 'Caste',
            'Subcaste', 'sub_caste', 'Gothram', 'mother_tounge', 'Moonsign', 'Star', 'Manglik', 'Education',
            'EducationDetails', 'Occupation', 'occu_details', 'Annualincome', 'income_in', 'City', 'Dist', 'State',
            'Country', 'Mobile', 'ConfirmEmail', 'Address', 'Fathername', 'Fathersoccupation', 'Mothersname',
            'Mothersoccupation', 'noofbrothers', 'noofsisters', 'FamilyDetails', 'Profile', 'PartnerExpectations',
            'PartnerExpectations_new',
        ];
    }
}

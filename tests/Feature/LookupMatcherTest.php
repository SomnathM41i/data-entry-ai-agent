<?php

namespace Tests\Feature;

use App\Services\LookupMatcher;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupMatcherTest extends TestCase
{
    use RefreshDatabase;

    private array $result;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LookupSeeder::class);

        $this->result = (new LookupMatcher())->map([
            'first_name' => 'Rahul',
            'gender' => 'Male',
            'dob' => '1996-08-14',
            'height' => "5' 8\"",
            'religion' => 'Hindu',
            'caste' => '96 Kuli Maratha',
            'education' => 'B.E. Computer',
            'occupation' => 'Software Developer',
            'income' => '9 LPA',
            'state' => 'Maharashtra',
            'district' => 'Dist. Sangli',
            'marital_status' => 'Something odd',
        ]);
    }

    public function test_exact_and_alias_matches(): void
    {
        $this->assertSame(['Hindu', 'matched'], [$this->result['religion']['value'], $this->result['religion']['status']]);
        $this->assertSame(['Maratha', 'matched'], [$this->result['caste']['value'], $this->result['caste']['status']]);
        $this->assertSame(['Software Engineer', 'matched'], [$this->result['occupation']['value'], $this->result['occupation']['status']]);
    }

    public function test_close_matches_are_marked_unsure(): void
    {
        $this->assertSame(['B.E. / B.Tech', 'unsure'], [$this->result['education']['value'], $this->result['education']['status']]);
        $this->assertSame('Sangli', $this->result['district']['value']);
    }

    public function test_unknown_values_are_left_for_the_user(): void
    {
        $this->assertNull($this->result['marital_status']['value']);
        $this->assertSame('Something odd', $this->result['marital_status']['found']);
        $this->assertSame('missing', $this->result['mother_name']['status']);
    }

    public function test_height_income_and_date_are_converted(): void
    {
        $this->assertSame('173', $this->result['height_cm']['value']);
        $this->assertSame('5 - 10 Lakh', $this->result['income']['value']);
        $this->assertSame('1996-08-14', $this->result['dob']['value']);
    }

    public function test_monthly_income_is_converted_and_flagged(): void
    {
        $income = (new LookupMatcher())->map(['income' => '75,000 per month'])['income'];

        $this->assertSame(['5 - 10 Lakh', 'unsure'], [$income['value'], $income['status']]);
    }
}

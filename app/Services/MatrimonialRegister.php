<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Adds a saved profile as a new member of the matrimonial website, the way
 * its own registration does: a `register` row, MatriID = SV + ID, and an
 * `emailverify` row. New members start unapproved (profile_approve = No),
 * so they appear on the site only after an admin approves them there.
 *
 * Existing members are never changed. If someone with the same mobile or
 * email is already registered, that member is linked instead.
 */
class MatrimonialRegister
{
    // Column sizes in `register`, so values are cut to fit instead of failing
    private const LENGTHS = [
        'Name' => 50, 'middlename' => 150, 'lastname' => 150, 'Gender' => 6, 'TOB' => 50, 'POB' => 50,
        'Maritalstatus' => 30, 'Education' => 200, 'EducationDetails' => 500, 'Occupation' => 50,
        'occu_details' => 400, 'Annualincome' => 50, 'Religion' => 200, 'Caste' => 200, 'Subcaste' => 200,
        'sub_caste' => 200, 'Gothram' => 50, 'mother_tounge' => 100, 'Star' => 25, 'Moonsign' => 20,
        'Manglik' => 20, 'City' => 35, 'Dist' => 50, 'Country' => 30, 'Mobile' => 30, 'Address' => 150,
        'Fathername' => 50, 'Mothersname' => 50, 'Fathersoccupation' => 50, 'Mothersoccupation' => 50,
        'FamilyDetails' => 450, 'PartnerExpectations' => 150, 'noofbrothers' => 4, 'noofsisters' => 4,
        'ConfirmPassword' => 30,
    ];

    public function enabled(): bool
    {
        return config('agent.matrimonial.sync') && filled(config('database.connections.matrimonial.host'));
    }

    /**
     * Creates (or links) the member and records the MatriID on the profile.
     * Errors are saved on the profile instead of thrown, so a problem on the
     * matrimonial site never loses the profile itself.
     */
    public function sync(Profile $profile): Profile
    {
        try {
            $existing = $this->findExisting($profile);

            if ($existing) {
                $profile->update([
                    'matri_id' => $existing->MatriID, 'register_id' => $existing->ID,
                    'matched_existing' => true, 'synced_at' => now(), 'sync_error' => null,
                ]);

                return $profile;
            }

            [$id, $matriId] = $this->db()->transaction(function () use ($profile) {
                $id = $this->db()->table('register')->insertGetId($this->row($profile));
                $matriId = config('agent.matrimonial.prefix') . $id;

                $this->db()->table('register')->where('ID', $id)->update(['MatriID' => $matriId]);
                $this->db()->table('emailverify')->insert([
                    'MatriID' => $matriId,
                    'code' => (string) random_int(100000, 999999),
                    'verification' => 'No',
                    'date' => now()->format('d-m-Y'),
                ]);

                return [$id, $matriId];
            });

            $profile->update([
                'matri_id' => $matriId, 'register_id' => $id,
                'matched_existing' => false, 'synced_at' => now(), 'sync_error' => null,
            ]);
        } catch (\Throwable $e) {
            report($e);
            $profile->update(['sync_error' => Str::limit($this->explain($e), 290)]);
        }

        return $profile;
    }

    /**
     * Someone already registered with the same mobile number or email.
     */
    private function findExisting(Profile $profile): ?object
    {
        $mobile = substr(preg_replace('/\D/', '', (string) $profile->mobile), -10);
        $email = strtolower(trim((string) $profile->email));

        if (strlen($mobile) < 10 && $email === '') {
            return null;
        }

        return $this->db()->table('register')
            ->where(function ($q) use ($mobile, $email) {
                if (strlen($mobile) === 10) {
                    $q->orWhereRaw("replace(replace(replace(Mobile, ' ', ''), '-', ''), '+', '') like ?", ["%$mobile"]);
                }
                if ($email !== '') {
                    $q->orWhereRaw('lower(ConfirmEmail) = ?', [$email]);
                }
            })
            ->whereNotNull('MatriID')
            ->first(['ID', 'MatriID']);
    }

    private function row(Profile $p): array
    {
        $d = $p->details ?? [];
        $income = $this->incomeInRupees($d['income_text'] ?? null, $p->income);

        $row = [
            // Required columns without a default on that table
            'Relation_id' => 0,

            'Prefix' => 'PV',
            'Termsofservice' => 'I Agree T&c',
            'Profilecreatedby' => 'Others',
            'Status' => 'Active',
            'memtype' => 'Free',
            'reg_step' => '9',
            'Regdate' => now()->toDateString(),
            'IP' => request()->ip(),
            'profile_approve' => 'No',
            'Photo1Approve' => 'No',
            'HorosApprove' => 'No',
            'auto_approve' => 0,
            'visibility' => 'Yes',
            'photo_visibility' => 'allphoto',
            'phone_visibility' => 'paidphone',
            'follow' => 'visible',
            'theme' => 9,
            // Members reset this with "forgot password"; the site stores it as text
            'ConfirmPassword' => Str::password(10, symbols: false),

            'Name' => $p->first_name,
            'middlename' => $p->middle_name,
            'lastname' => $p->last_name,
            'Gender' => $p->gender,
            'DOB' => $p->dob?->toDateString(),
            'Age' => $p->dob ? (string) $p->dob->age : null,
            'TOB' => $d['birth_time'] ?? null,
            'POB' => $d['birth_place'] ?? null,
            'Maritalstatus' => $p->marital_status,
            'Height' => $p->height_cm ? $this->heightCode($p->height_cm) : null,
            'Religion' => $p->religion,
            'Caste' => $p->caste,
            'Subcaste' => $d['sub_caste'] ?? null,
            'sub_caste' => $d['sub_caste'] ?? '',
            'Gothram' => $d['gotra'] ?? null,
            'mother_tounge' => $d['mother_tongue'] ?? '',
            'Moonsign' => $d['rashi'] ?? null,
            'Star' => $d['nakshatra'] ?? null,
            'Manglik' => $d['manglik'] ?? null,
            'Education' => $p->education,
            'EducationDetails' => $d['education_details'] ?? null,
            'Occupation' => $p->occupation,
            'occu_details' => $d['occupation_details'] ?? null,
            'Annualincome' => $income ? (string) $income : null,
            'income_in' => $income ? 'Rs' : '',
            'City' => $p->city,
            'Dist' => $p->district ?? '',
            'State' => $p->state,
            'Country' => 'India',
            'Mobile' => $p->mobile,
            'ConfirmEmail' => $p->email ?? '',
            'Address' => $d['address'] ?? null,
            'Fathername' => $d['father_name'] ?? null,
            'Fathersoccupation' => $d['father_occupation'] ?? null,
            'Mothersname' => $d['mother_name'] ?? null,
            'Mothersoccupation' => $d['mother_occupation'] ?? null,
            'noofbrothers' => $this->count($d['brothers'] ?? null),
            'noofsisters' => $this->count($d['sisters'] ?? null),
            'FamilyDetails' => $d['family_details'] ?? null,
            'Profile' => $d['about'] ?? null,
            'PartnerExpectations' => $d['partner_expectations'] ?? null,
            'PartnerExpectations_new' => $d['partner_expectations'] ?? '',
        ];

        if (blank($row['Name']) || blank($row['Gender'])) {
            throw new RuntimeException('First name and gender are needed to add a member.');
        }

        return array_map(fn ($value) => is_string($value) ? $this->latin1($value) : $value, $this->fit($row));
    }

    private function fit(array $row): array
    {
        foreach (self::LENGTHS as $column => $length) {
            if (is_string($row[$column] ?? null)) {
                $row[$column] = mb_substr($row[$column], 0, $length);
            }
        }

        return $row;
    }

    /**
     * The register table can only store Latin characters. Devanagari would
     * turn into "????", so it is transliterated (or dropped) instead.
     */
    private function latin1(string $value): string
    {
        if (mb_check_encoding($value, 'ASCII')) {
            return $value;
        }

        $ascii = function_exists('transliterator_transliterate')
            ? transliterator_transliterate('Any-Latin; Latin-ASCII', $value)
            : iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        return trim((string) $ascii);
    }

    private function heightCode(int $cm): int
    {
        $inches = (int) round($cm / 2.54);

        return max(1, min(37, $inches - config('agent.matrimonial.height_code_offset')));
    }

    /** "1 (married)" → "1"; text without a number → "". */
    private function count(?string $text): string
    {
        return preg_match('/\d+/', (string) $text, $m) ? $m[0] : '';
    }

    /**
     * Recent members store income in rupees. Use the amount from the biodata
     * when there is one, otherwise the lower end of the chosen range.
     */
    private function incomeInRupees(?string $text, ?string $bracket): ?int
    {
        foreach ([$text, $bracket] as $candidate) {
            $s = strtolower(str_replace(',', '', (string) $candidate));
            if (! preg_match('/(\d+(?:\.\d+)?)/', $s, $m) || str_contains($s, 'not')) {
                continue;
            }

            $n = (float) $m[1];
            $rupees = match (true) {
                (bool) preg_match('/crore|cr\b/', $s) => $n * 10_000_000,
                (bool) preg_match('/lakh|lac|lpa|\bl\b/', $s) => $n * 100_000,
                (bool) preg_match('/\bk\b|thousand/', $s) => $n * 1_000,
                default => $n,
            };
            if (preg_match('/month|pm\b|p\.m/', $s)) {
                $rupees *= 12;
            }

            return $rupees >= 1000 ? (int) round($rupees) : null;
        }

        return null;
    }

    private function explain(\Throwable $e): string
    {
        return $e instanceof RuntimeException && ! $e instanceof \Illuminate\Database\QueryException
            ? $e->getMessage()
            : 'Could not reach the matrimonial website database. The profile is saved here; try again later.';
    }

    private function db(): ConnectionInterface
    {
        return DB::connection('matrimonial');
    }
}

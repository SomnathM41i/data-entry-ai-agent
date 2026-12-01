<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Support\Collection;

/**
 * Finds saved profiles that may be the same person.
 *
 * - Same mobile or email: almost certainly the same person.
 * - Same name and date of birth: probably the same person.
 */
class DuplicateChecker
{
    /**
     * @param  array  $data  Field values (first_name, last_name, dob, mobile, email...)
     * @return Collection<int, array{profile: Profile, reasons: string[], strong: bool}>
     */
    public function find(array $data): Collection
    {
        $matches = collect();

        $mobile = $this->lastTenDigits($data['mobile'] ?? null);
        if ($mobile) {
            // Saved numbers may contain spaces, dashes or +91
            Profile::whereRaw("replace(replace(replace(mobile, ' ', ''), '-', ''), '+', '') like ?", ["%$mobile"])->limit(5)->get()
                ->filter(fn (Profile $p) => $this->lastTenDigits($p->mobile) === $mobile)
                ->each(fn ($p) => $this->add($matches, $p, 'Same mobile number', true));
        }

        $email = strtolower(trim($data['email'] ?? ''));
        if ($email !== '') {
            Profile::whereRaw('lower(email) = ?', [$email])->limit(5)->get()
                ->each(fn ($p) => $this->add($matches, $p, 'Same email', true));
        }

        $first = trim($data['first_name'] ?? '');
        if ($first !== '' && filled($data['dob'] ?? null)) {
            Profile::whereRaw('lower(first_name) = ?', [strtolower($first)])
                ->whereDate('dob', $data['dob'])
                ->when(filled($data['last_name'] ?? null), fn ($q) => $q->whereRaw('lower(last_name) = ?', [strtolower(trim($data['last_name']))]))
                ->limit(5)->get()
                ->each(fn ($p) => $this->add($matches, $p, 'Same name and date of birth', false));
        }

        return $matches->values();
    }

    private function add(Collection $matches, Profile $profile, string $reason, bool $strong): void
    {
        $existing = $matches->get($profile->id, ['profile' => $profile, 'reasons' => [], 'strong' => false]);
        $existing['reasons'][] = $reason;
        $existing['strong'] = $existing['strong'] || $strong;
        $matches->put($profile->id, $existing);
    }

    private function lastTenDigits(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return strlen($digits) >= 10 ? substr($digits, -10) : null;
    }
}

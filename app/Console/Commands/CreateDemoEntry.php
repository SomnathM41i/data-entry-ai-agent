<?php

namespace App\Console\Commands;

use App\Models\DataEntryJob;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Creates a sample biodata image and a job that is ready for review, so the
 * review screen can be tried before the AI step is connected.
 */
class CreateDemoEntry extends Command
{
    protected $signature = 'agent:demo {email=admin@example.com : Owner of the demo entry}';

    protected $description = 'Create a sample biodata entry that is ready for review (local only)';

    private const SAMPLE = [
        'Name' => 'Rahul Suresh Patil',
        'Date of Birth' => '14/08/1996',
        'Height' => "5' 8\"",
        'Religion / Caste' => 'Hindu - 96 Kuli Maratha',
        'Education' => 'B.E. Computer, COEP Pune',
        'Job' => 'Software Developer, Infosys Pune',
        'Income' => '9 LPA',
        'Father' => 'Suresh Patil (Retd. Teacher)',
        'Mother' => 'Sunita Patil (Homemaker)',
        'Siblings' => '1 sister (married)',
        'Native' => 'Miraj, Dist. Sangli',
        'Rashi / Nakshatra' => 'Kanya / Hasta',
        'Contact' => '98XXXXXX21',
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Demo entries are only for local use.');

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('No user with that email.');

            return self::FAILURE;
        }

        $path = config('agent.upload.folder') . '/demo-' . now()->timestamp . '.png';
        Storage::disk(config('agent.upload.disk'))->put($path, $this->drawBiodata());

        $job = DataEntryJob::create([
            'user_id' => $user->id,
            'original_name' => 'Rahul Patil biodata.png',
            'file_path' => $path,
            'mime_type' => 'image/png',
            'file_size' => Storage::disk(config('agent.upload.disk'))->size($path),
            'status' => DataEntryJob::EXTRACTED,
            'mapped_data' => $this->mappedData(),
            'processed_at' => now(),
        ]);

        $this->info('Demo entry ready: ' . route('entries.review', $job));

        return self::SUCCESS;
    }

    /**
     * What the matcher would produce for the sample biodata.
     */
    private function mappedData(): array
    {
        $matched = fn ($value, $found = null) => ['value' => $value, 'status' => 'matched', 'found' => $found ?? $value];
        $unsure = fn ($value, $found) => ['value' => $value, 'status' => 'unsure', 'found' => $found];

        return [
            'first_name' => $matched('Rahul'),
            'middle_name' => $matched('Suresh'),
            'last_name' => $matched('Patil'),
            'gender' => $matched('Male'),
            'dob' => $matched('1996-08-14', '14/08/1996'),
            'height_cm' => $matched('173', "5' 8\""),
            'religion' => $matched('Hindu'),
            'caste' => $matched('Maratha', '96 Kuli Maratha'),
            'education' => $unsure('B.E. / B.Tech', 'B.E. Computer'),
            'education_details' => $matched('B.E. Computer, COEP Pune'),
            'occupation' => $matched('Software Engineer', 'Software Developer'),
            'occupation_details' => $matched('Infosys, Pune'),
            'income' => $unsure('5 - 10 Lakh', '9 LPA'),
            'father_name' => $matched('Suresh Patil'),
            'father_occupation' => $matched('Retired Teacher'),
            'mother_name' => $matched('Sunita Patil'),
            'mother_occupation' => $matched('Homemaker'),
            'sisters' => $matched('1 (married)'),
            'state' => $matched('Maharashtra'),
            'district' => $matched('Sangli'),
            'city' => $matched('Miraj'),
            'rashi' => $matched('Kanya'),
            'nakshatra' => $matched('Hasta'),
        ];
    }

    private function drawBiodata(): string
    {
        $img = imagecreatetruecolor(800, 1000);
        $bg = imagecolorallocate($img, 255, 251, 240);
        $ink = imagecolorallocate($img, 40, 40, 60);
        $accent = imagecolorallocate($img, 140, 30, 40);
        imagefill($img, 0, 0, $bg);
        imagerectangle($img, 20, 20, 779, 979, $accent);

        imagestring($img, 5, 340, 60, 'BIODATA', $accent);
        $y = 140;
        foreach (self::SAMPLE as $label => $value) {
            imagestring($img, 4, 70, $y, $label, $accent);
            imagestring($img, 4, 300, $y, ': ' . $value, $ink);
            $y += 50;
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return ob_get_clean();
    }
}

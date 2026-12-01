<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Services\MatrimonialRegister;
use App\Support\ProfileForm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function index(Request $request, ProfileForm $form)
    {
        return view('profiles.index', [
            'profiles' => $this->filtered($request)->latest()->paginate(20)->withQueryString(),
            'options' => $form->options(),
            'isAdmin' => $request->user()->role === 'admin',
        ]);
    }

    public function show(Request $request, Profile $profile, ProfileForm $form)
    {
        abort_unless($profile->canBeViewedBy($request->user()), 404);

        $values = $profile->only(array_keys($form->fields())) + ($profile->details ?? []);
        $values['dob'] = $profile->dob?->format('d M Y');

        // Height is stored in cm; show it the way the dropdown does
        if ($profile->height_cm) {
            $values['height_cm'] = $form->options()->get('height')?->firstWhere('value', (string) $profile->height_cm)['label']
                ?? $profile->height_cm . ' cm';
        }

        return view('profiles.show', [
            'profile' => $profile->load(['creator:id,name', 'entry']),
            'sections' => $form->sections(),
            'values' => $values,
        ]);
    }

    /**
     * "Try again" after the matrimonial website couldn't be reached.
     */
    public function sync(Request $request, Profile $profile, MatrimonialRegister $register)
    {
        abort_unless($profile->canBeViewedBy($request->user()), 404);
        abort_unless($register->enabled() && ! $profile->matri_id, 404);

        $register->sync($profile);

        return back()->with('status', $profile->matri_id
            ? "Added to the matrimonial website as {$profile->matri_id}."
            : $profile->sync_error);
    }

    /**
     * Downloads the profiles matching the current search as CSV or JSON.
     */
    public function export(Request $request, ProfileForm $form): StreamedResponse
    {
        $format = $request->query('format') === 'json' ? 'json' : 'csv';
        $fields = array_keys($form->fields());
        $filename = 'profiles-' . now()->format('Y-m-d') . ".$format";
        $query = $this->filtered($request)->oldest('id');

        $row = function (Profile $p) use ($fields) {
            $values = $p->only($fields) + ($p->details ?? []);
            $values['dob'] = $p->dob?->toDateString();

            return ['id' => $p->id] + array_merge(array_fill_keys($fields, null), array_intersect_key($values, array_flip($fields)))
                + ['created_at' => $p->created_at->toDateTimeString()];
        };

        return response()->streamDownload(function () use ($query, $row, $format, $fields) {
            $out = fopen('php://output', 'w');

            if ($format === 'csv') {
                fwrite($out, "\xEF\xBB\xBF"); // so Excel opens Marathi/Hindi text correctly
                fputcsv($out, ['id', ...$fields, 'created_at']);
                $query->chunk(200, fn ($chunk) => $chunk->each(fn ($p) => fputcsv($out, $row($p))));
            } else {
                fwrite($out, '[');
                $first = true;
                $query->chunk(200, function ($chunk) use ($out, $row, &$first) {
                    foreach ($chunk as $p) {
                        fwrite($out, ($first ? '' : ',') . "\n" . json_encode($row($p), JSON_UNESCAPED_UNICODE));
                        $first = false;
                    }
                });
                fwrite($out, "\n]\n");
            }

            fclose($out);
        }, $filename, ['Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/json']);
    }

    private function filtered(Request $request): Builder
    {
        return Profile::query()
            ->visibleTo($request->user())
            ->when($request->query('q'), function (Builder $q, string $term) {
                $q->where(fn ($w) => $w
                    ->where('first_name', 'like', "%$term%")
                    ->orWhere('last_name', 'like', "%$term%")
                    ->orWhere('mobile', 'like', "%$term%")
                    ->orWhere('city', 'like', "%$term%"));
            })
            ->when($request->query('gender'), fn ($q, $v) => $q->where('gender', $v))
            ->when($request->query('religion'), fn ($q, $v) => $q->where('religion', $v));
    }
}

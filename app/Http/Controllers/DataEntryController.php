<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmProfileRequest;
use App\Http\Requests\UploadBiodataRequest;
use App\Jobs\ProcessBiodataJob;
use App\Models\DataEntryJob;
use App\Models\Profile;
use App\Services\DuplicateChecker;
use App\Support\ProfileForm;
use App\Support\UsageLimit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DataEntryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status');

        // One row per upload; people found inside a file are opened from its group page
        $jobs = DataEntryJob::query()
            ->whereNull('parent_id')
            ->with(['user:id,name', 'profile:id,first_name,middle_name,last_name'])
            ->withCount('children')
            ->when($user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id))
            ->when(in_array($status, DataEntryJob::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($request->query('q'), fn ($q, $term) => $q->where('original_name', 'like', "%{$term}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $isAdmin = $user->role === 'admin';

        return view('entries.index', [
            'jobs' => $jobs,
            'isAdmin' => $isAdmin,
            // Admins see today's AI usage so cost stays visible
            'today' => $isAdmin ? DataEntryJob::whereNull('parent_id')->where('created_at', '>=', today())
                ->selectRaw('count(*) as uploads, sum(reused) as reused, coalesce(sum(input_tokens), 0) as input, coalesce(sum(output_tokens), 0) as output, coalesce(sum(cost_usd), 0) as cost')
                ->first() : null,
            'monthCost' => $isAdmin ? (float) DataEntryJob::where('created_at', '>=', now()->startOfMonth())->sum('cost_usd') : null,
        ]);
    }

    public function create(Request $request, UsageLimit $limits)
    {
        $models = $this->modelOptions();

        return view('entries.create', [
            'remaining' => $limits->remaining($request->user()),
            'limit' => $limits->limitFor($request->user()),
            'blocked' => $limits->blockReason($request->user()),
            'models' => $models,
            // Read by upload.js to estimate the cost of the chosen file
            'estimate' => [
                'models' => collect($models)->mapWithKeys(fn ($m) => [$m['id'] => ['name' => $m['name'], 'prices' => $m['prices']]]),
                'tokens' => config('agent.estimate'),
                'effort' => config('agent.anthropic.effort'),
                'inr' => config('agent.usd_to_inr'),
            ],
        ]);
    }

    public function store(UploadBiodataRequest $request)
    {
        $file = $request->file('biodata');

        $path = $file->store(config('agent.upload.folder'), config('agent.upload.disk'));

        $job = DataEntryJob::create([
            'user_id' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'file_hash' => hash_file('sha256', $file->getRealPath()),
            'model' => $request->validated('model') ?? config('agent.anthropic.model'),
        ]);

        ProcessBiodataJob::dispatch($job);

        return redirect()->route('entries.show', $job);
    }

    public function show(Request $request, DataEntryJob $job)
    {
        $this->authorizeJob($request, $job);

        return match ($job->status) {
            DataEntryJob::EXTRACTED => redirect()->route('entries.review', $job),
            DataEntryJob::CONFIRMED => redirect()->route('entries.done', $job),
            DataEntryJob::SPLIT => view('entries.group', [
                'job' => $job,
                'people' => $job->children()->with('profile')->get(),
            ]),
            default => view('entries.show', ['job' => $job]),
        };
    }

    /**
     * Polled by the processing screen every few seconds.
     */
    public function status(Request $request, DataEntryJob $job)
    {
        $this->authorizeJob($request, $job);

        return response()->json([
            'status' => $job->status,
            'done' => $job->isDone(),
            'error' => $job->status === DataEntryJob::FAILED ? $job->error : null,
            'review_url' => match ($job->status) {
                DataEntryJob::EXTRACTED => route('entries.review', $job),
                DataEntryJob::SPLIT => route('entries.show', $job),
                default => null,
            },
        ]);
    }

    public function review(Request $request, DataEntryJob $job, ProfileForm $form, DuplicateChecker $duplicates)
    {
        $this->authorizeJob($request, $job);
        abort_unless($job->status === DataEntryJob::EXTRACTED, 404);

        $mapped = $job->mapped_data ?? [];

        // Check what the user last submitted, or else what the AI read
        $values = $request->old() ?: array_map(fn ($field) => $field['value'] ?? null, $mapped);

        return view('entries.review', [
            'job' => $job,
            'sections' => $form->sections(),
            'options' => $form->options(),
            'mapped' => $mapped,
            'duplicates' => $duplicates->find($values),
        ]);
    }

    public function confirm(ConfirmProfileRequest $request, DataEntryJob $job, ProfileForm $form, DuplicateChecker $duplicates)
    {
        abort_unless($job->status === DataEntryJob::EXTRACTED, 404);

        $data = $request->validated();

        // Possible duplicate: stop and let the user decide, unless they already chose "save anyway"
        if (! $request->boolean('save_anyway') && $duplicates->find($data)->isNotEmpty()) {
            return back()->withInput()->with('duplicate_check', true);
        }

        [$columns, $details] = $form->split($data);

        DB::transaction(function () use ($job, $request, $data, $columns, $details) {
            $profile = Profile::create($columns + [
                'details' => $details ?: null,
                'created_by' => $request->user()->id,
            ]);

            $job->update([
                'status' => DataEntryJob::CONFIRMED,
                'final_data' => $data,
                'profile_id' => $profile->id,
            ]);
        });

        return redirect()->route('entries.done', $job);
    }

    /**
     * The person already has a profile, so this entry is closed without saving.
     */
    public function discard(Request $request, DataEntryJob $job)
    {
        $this->authorizeJob($request, $job);
        abort_unless($job->status === DataEntryJob::EXTRACTED, 404);

        $existing = $request->integer('profile_id') ?: null;
        $job->update([
            'status' => DataEntryJob::DUPLICATE,
            'profile_id' => Profile::whereKey($existing)->exists() ? $existing : null,
        ]);

        return $job->parent_id
            ? redirect()->route('entries.show', $job->parent_id)
            : redirect()->route('entries.index')->with('status', 'Not saved: this person already has a profile.');
    }

    public function done(Request $request, DataEntryJob $job)
    {
        $this->authorizeJob($request, $job);
        abort_unless($job->status === DataEntryJob::CONFIRMED && $job->profile, 404);

        return view('entries.done', ['job' => $job, 'profile' => $job->profile]);
    }

    /**
     * Streams the original biodata for the preview panel. Files are never public.
     */
    public function file(Request $request, DataEntryJob $job)
    {
        $this->authorizeJob($request, $job);

        $disk = Storage::disk(config('agent.upload.disk'));
        abort_unless($disk->exists($job->file_path), 404);

        return $disk->response($job->file_path, $job->original_name, [
            'Content-Type' => $job->mime_type,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Models for the upload screen, with typical cost per file type so
     * people can see what a choice means before uploading.
     */
    private function modelOptions(): array
    {
        $est = config('agent.estimate');
        [$outLow, $outHigh] = $est['output'][config('agent.anthropic.effort')] ?? $est['output']['low'];

        $range = fn (string $model, int $input) => [
            DataEntryJob::priceOf($model, $est['prompt'] + $input, $outLow),
            DataEntryJob::priceOf($model, $est['prompt'] + $input, $outHigh),
        ];

        return collect(config('agent.models'))->map(fn ($m, $id) => $m + [
            'id' => $id,
            'prices' => config("agent.prices.$id"),
            'typical' => [
                'Photo' => $range($id, $est['image']),
                'PDF, 1 page' => $range($id, $est['pdf_page']),
                'PDF, 3 pages' => $range($id, $est['pdf_page'] * 3),
                'Word file' => $range($id, $est['docx']),
            ],
        ])->values()->all();
    }

    private function authorizeJob(Request $request, DataEntryJob $job): void
    {
        // 404 rather than 403, so other people's job IDs aren't confirmed to exist
        abort_unless($job->canBeViewedBy($request->user()), 404);
    }
}

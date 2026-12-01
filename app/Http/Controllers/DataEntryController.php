<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadBiodataRequest;
use App\Models\DataEntryJob;
use Illuminate\Http\Request;

class DataEntryController extends Controller
{
    public function create()
    {
        return view('entries.create');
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
        ]);

        return redirect()->route('entries.show', $job);
    }

    public function show(Request $request, DataEntryJob $job)
    {
        abort_unless($job->canBeViewedBy($request->user()), 404);

        return view('entries.show', ['job' => $job]);
    }

    /**
     * Polled by the processing screen every few seconds.
     */
    public function status(Request $request, DataEntryJob $job)
    {
        abort_unless($job->canBeViewedBy($request->user()), 404);

        return response()->json([
            'status' => $job->status,
            'done' => $job->isDone(),
            'error' => $job->status === DataEntryJob::FAILED ? $job->error : null,
        ]);
    }
}

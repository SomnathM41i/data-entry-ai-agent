<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadBiodataRequest;
use App\Models\DataEntryJob;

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

        DataEntryJob::create([
            'user_id' => $request->user()?->id,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);

        // The processing screen is the next step to build. Until then we
        // confirm the upload on the same page.
        return back()->with('uploaded', $file->getClientOriginalName());
    }
}

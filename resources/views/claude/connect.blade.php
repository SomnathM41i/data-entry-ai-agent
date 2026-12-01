<x-layouts.app title="Connect Claude">
    <div class="mx-auto max-w-2xl">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-orange-50 px-3 py-1 text-xs font-medium text-orange-700">
            Admins only
        </span>
        <h1 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Add biodatas from your Claude chat</h1>
        <p class="mt-2 text-slate-600">
            Connect this app to your own Claude account (Pro plan or higher). Then attach a biodata in Claude, say
            <span class="font-medium text-slate-800">“Add this biodata”</span>, and it arrives here as a draft for you to review.
            It uses your Claude plan, so there is no extra AI cost.
        </p>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700" role="status">{{ session('status') }}</div>
        @endif

        @if ($isLocal)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
                <p class="font-medium">This only works once the site is online.</p>
                <p class="mt-1">The app is running on this computer ({{ config('app.url') }}), which Claude can't reach.
                    Create the link on your live site (e.g. on Hostinger) instead.</p>
            </div>
        @endif

        {{-- Step 1: the link --}}
        <section class="card mt-8 p-6">
            <div class="flex items-center gap-3">
                <span class="grid h-7 w-7 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">1</span>
                <h2 class="font-semibold">Your private connector link</h2>
                @if ($user->mcp_token_hash)
                    <span class="ml-auto rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">Connected</span>
                @endif
            </div>

            @if ($link)
                <p class="mt-4 text-sm text-slate-600">Copy it now. For your safety it is shown only once.</p>
                <div class="mt-2 flex gap-2">
                    <input type="text" readonly value="{{ $link }}" class="input font-mono text-xs" id="connector-link" aria-label="Connector link" onclick="this.select()">
                    <button type="button" class="btn-primary shrink-0" data-copy="#connector-link">Copy</button>
                </div>
                <p class="mt-2 text-xs text-slate-500">Anyone with this link can add drafts as you. Don't share it.</p>
            @elseif ($user->mcp_token_hash)
                <p class="mt-4 text-sm text-slate-600">
                    Link created {{ $user->mcp_token_created_at?->diffForHumans() }}. If you lost it, make a new one; the old link stops working.
                </p>
            @else
                <p class="mt-4 text-sm text-slate-600">Create a link, then add it to Claude in step 2.</p>
            @endif

            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('claude.connect.create') }}">
                    @csrf
                    <button type="submit" @class(['btn-primary' => ! $user->mcp_token_hash, 'btn-secondary' => $user->mcp_token_hash])>
                        {{ $user->mcp_token_hash ? 'Make a new link' : 'Create link' }}
                    </button>
                </form>
                @if ($user->mcp_token_hash)
                    <form method="POST" action="{{ route('claude.connect.remove') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-secondary text-red-700">Disconnect</button>
                    </form>
                @endif
            </div>
        </section>

        {{-- Step 2: add to Claude --}}
        <section class="card mt-4 p-6">
            <div class="flex items-center gap-3">
                <span class="grid h-7 w-7 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">2</span>
                <h2 class="font-semibold">Add it to Claude</h2>
            </div>
            <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm text-slate-700">
                <li>Open <span class="font-medium">claude.ai</span> and go to <span class="font-medium">Settings → Connectors</span>.</li>
                <li>Click <span class="font-medium">Add custom connector</span>.</li>
                <li>Name it <span class="font-medium">Data Entry AI Agent</span> and paste your link as the URL.</li>
                <li>Click <span class="font-medium">Add</span>. It now shows in the tools menu of every new chat.</li>
            </ol>
        </section>

        {{-- Step 3: use it --}}
        <section class="card mt-4 p-6">
            <div class="flex items-center gap-3">
                <span class="grid h-7 w-7 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">3</span>
                <h2 class="font-semibold">Add a biodata</h2>
            </div>
            <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm text-slate-700">
                <li>In a new Claude chat, attach the biodata (PDF, photo or Word). One file can have up to 5 people.</li>
                <li>Type <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs">Add this biodata</span> and allow the tool when Claude asks.</li>
                <li>Claude replies with a review link for each person. Open it, check the details and save.</li>
            </ol>
            <p class="mt-4 text-sm text-slate-500">
                Drafts from Claude appear in <a href="{{ route('entries.index') }}" class="font-medium text-brand-600 hover:text-brand-700">History</a>
                marked “via Claude”. Nothing is saved as a profile until you review it.
            </p>
        </section>
    </div>
</x-layouts.app>

<x-layouts.app title="Deployment">
    <div class="mx-auto max-w-sm pt-4 sm:pt-10">
        <div class="text-center">
            <h1 class="text-2xl font-semibold tracking-tight">Deployment</h1>
            <p class="mt-2 text-sm text-slate-600">Enter the <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">DEPLOY_KEY</code> from your <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">.env</code> file.</p>
        </div>

        <form method="POST" action="{{ route('deploy.unlock') }}" class="card mt-8 space-y-5 p-6 sm:p-8">
            @csrf
            <div>
                <label for="key" class="label">Deploy key</label>
                <input id="key" name="key" type="password" class="input font-mono" autocomplete="off" required autofocus>
                @error('key')
                    <p class="mt-2 text-sm text-missing">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-primary w-full py-3">Continue</button>
        </form>
    </div>
</x-layouts.app>

<x-layouts.app title="Sign in">
    <div class="mx-auto max-w-sm pt-4 sm:pt-10">
        <div class="text-center">
            <h1 class="text-2xl font-semibold tracking-tight">Sign in</h1>
            <p class="mt-2 text-sm text-slate-600">Use the account your admin gave you.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="card mt-8 space-y-5 p-6 sm:p-8">
            @csrf

            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       class="input" autocomplete="username" required autofocus>
                @error('email')
                    <p class="mt-2 text-sm text-missing">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password"
                       class="input" autocomplete="current-password" required>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1"
                       class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                Keep me signed in
            </label>

            <button type="submit" class="btn-primary w-full py-3">Sign in</button>
        </form>
    </div>
</x-layouts.app>

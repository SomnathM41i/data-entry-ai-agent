<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessBiodataJob;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Throwable;

/**
 * Browser-based setup for hosts without SSH. Every action here is also
 * available as an artisan command; see DEPLOY.md.
 */
class DeployController extends Controller
{
    private const ACTIONS = [
        'migrate' => 'Create / update database tables',
        'seed' => 'Load dropdown lists',
        'lists' => 'Copy lists from the matrimonial website',
        'optimize' => 'Speed up (cache config, routes, views)',
        'clear' => 'Clear caches',
        'queue' => 'Process waiting uploads now',
    ];

    public function login()
    {
        return view('deploy.login');
    }

    public function unlock(Request $request)
    {
        $request->validate(['key' => ['required', 'string']]);
        $limiter = 'deploy|' . $request->ip();

        if (RateLimiter::tooManyAttempts($limiter, 5)) {
            return back()->withErrors(['key' => 'Too many attempts. Try again in ' . RateLimiter::availableIn($limiter) . ' seconds.']);
        }

        if (! hash_equals((string) config('agent.deploy_key'), $request->input('key'))) {
            RateLimiter::hit($limiter, 300);

            return back()->withErrors(['key' => 'That key is not correct.']);
        }

        RateLimiter::clear($limiter);
        $request->session()->regenerate();
        $request->session()->put('deploy_unlocked', true);

        return redirect()->route('deploy.index');
    }

    public function index()
    {
        return view('deploy.index', [
            'checks' => $this->checks(),
            'actions' => self::ACTIONS,
            'hasAdmin' => $this->databaseReady() && User::where('role', 'admin')->exists(),
        ]);
    }

    public function run(Request $request, string $action)
    {
        abort_unless(isset(self::ACTIONS[$action]), 404);

        try {
            $output = match ($action) {
                'migrate' => $this->artisan('migrate', ['--force' => true]),
                'seed' => $this->artisan('db:seed', ['--class' => LookupSeeder::class, '--force' => true]),
                'lists' => $this->artisan('matrimonial:sync-lists'),
                'optimize' => $this->artisan('optimize'),
                'clear' => $this->artisan('optimize:clear'),
                'queue' => $this->artisan('queue:work', ['--stop-when-empty' => true, '--tries' => 3, '--max-time' => 50]),
            };

            return back()->with('result', ['ok' => true, 'title' => self::ACTIONS[$action], 'output' => $output ?: 'Done.']);
        } catch (Throwable $e) {
            report($e);

            return back()->with('result', ['ok' => false, 'title' => self::ACTIONS[$action], 'output' => $e->getMessage()]);
        }
    }

    public function createAdmin(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);

        User::create($data + ['role' => 'admin']);

        return back()->with('result', ['ok' => true, 'title' => 'Admin account', 'output' => "Created {$data['email']}. You can sign in now."]);
    }

    public function lock(Request $request)
    {
        $request->session()->forget('deploy_unlocked');

        return redirect()->route('login');
    }

    private function artisan(string $command, array $options = []): string
    {
        Artisan::call($command, $options);

        return trim(preg_replace('/\e\[[\d;]*m/', '', Artisan::output()));
    }

    /**
     * @return array<int, array{label: string, ok: bool, detail: string}>
     */
    private function checks(): array
    {
        $extensions = ['pdo_mysql', 'mbstring', 'fileinfo', 'zip', 'gd', 'openssl'];
        $missing = array_values(array_filter($extensions, fn ($ext) => ! extension_loaded($ext)));
        $uploadMb = min($this->toMb(ini_get('upload_max_filesize')), $this->toMb(ini_get('post_max_size')));
        $lastCron = Cache::get('agent:cron_last_run');

        return [
            ['label' => 'PHP version', 'ok' => version_compare(PHP_VERSION, '8.2.0', '>='), 'detail' => PHP_VERSION . ' (needs 8.2+)'],
            ['label' => 'PHP extensions', 'ok' => ! $missing, 'detail' => $missing ? 'Missing: ' . implode(', ', $missing) : 'All installed'],
            ['label' => 'Upload limit', 'ok' => $uploadMb >= config('agent.upload.max_mb'), 'detail' => "{$uploadMb} MB (needs " . config('agent.upload.max_mb') . ' MB)'],
            ['label' => 'Storage folder writable', 'ok' => is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')), 'detail' => 'storage/ and bootstrap/cache/'],
            ['label' => 'App key', 'ok' => filled(config('app.key')), 'detail' => filled(config('app.key')) ? 'Set' : 'Run php artisan key:generate'],
            ['label' => 'Debug mode off', 'ok' => ! config('app.debug'), 'detail' => config('app.debug') ? 'Set APP_DEBUG=false in .env' : 'Off'],
            ['label' => 'Database connection', 'ok' => $this->databaseConnects(), 'detail' => config('database.connections.mysql.database') ?: 'Not set'],
            ['label' => 'Database tables', 'ok' => $this->databaseReady(), 'detail' => $this->databaseReady() ? 'Created' : 'Run "Create / update database tables"'],
            $this->pendingMigrationsCheck(),
            $this->listsCheck(),
            $this->matrimonialCheck(),
            ['label' => 'Anthropic API key (optional)', 'ok' => true, 'detail' => filled(config('agent.anthropic.key')) ? 'Set' : 'Not set: uploads need it, the Claude chat connector does not'],
            $this->cronCheck($lastCron),
        ];
    }

    /**
     * Cron runs the worker for website uploads (which need the API key) and
     * the daily file cleanup. The Claude chat connector works without it.
     */
    private function cronCheck($lastCron): array
    {
        $running = $lastCron && now()->diffInMinutes($lastCron, true) < 5;

        if ($running) {
            return ['label' => 'Cron job', 'ok' => true, 'detail' => 'Last run ' . $lastCron->diffForHumans()];
        }

        return blank(config('agent.anthropic.key'))
            ? ['label' => 'Cron job (optional)', 'ok' => true, 'detail' => 'Not set up. Only needed for website uploads with an API key']
            : ['label' => 'Cron job', 'ok' => false, 'detail' => 'Not running, so uploads stay on "Reading". See DEPLOY.md step 8'];
    }

    /** Updates pulled with git but not yet applied break saving (e.g. new columns). */
    private function pendingMigrationsCheck(): array
    {
        if (! $this->databaseReady()) {
            return ['label' => 'Database up to date', 'ok' => false, 'detail' => 'Create the tables first'];
        }

        $migrator = app('migrator');
        $ran = $migrator->getRepository()->getRan();
        $pending = collect($migrator->getMigrationFiles(database_path('migrations')))->keys()->diff($ran)->count();

        return [
            'label' => 'Database up to date',
            'ok' => $pending === 0,
            'detail' => $pending ? "$pending update(s) waiting. Run \"Create / update database tables\"" : 'Yes',
        ];
    }

    private function listsCheck(): array
    {
        $count = $this->databaseReady() ? \App\Models\Lookup::count() : 0;

        return [
            'label' => 'Dropdown lists',
            'ok' => $count > 0,
            'detail' => $count ? number_format($count) . ' values' : 'Empty. Run "Copy lists from the matrimonial website" or "Load dropdown lists"',
        ];
    }

    private function matrimonialCheck(): array
    {
        if (! config('agent.matrimonial.sync')) {
            return ['label' => 'Matrimonial website', 'ok' => true, 'detail' => 'Not connected (MATRIMONIAL_SYNC=false)'];
        }

        try {
            $members = DB::connection('matrimonial')->table('register')->count();

            return ['label' => 'Matrimonial website', 'ok' => true, 'detail' => 'Connected, ' . number_format($members) . ' members'];
        } catch (Throwable $e) {
            return ['label' => 'Matrimonial website', 'ok' => false, 'detail' => 'Cannot connect. Check MATRIMONIAL_DB_* in .env (try host "localhost")'];
        }
    }

    private function databaseConnects(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function databaseReady(): bool
    {
        return $this->databaseConnects() && Schema::hasTable('lookups') && Schema::hasTable('jobs');
    }

    private function toMb(string $value): int
    {
        $number = (int) $value;

        return match (strtoupper(substr(trim($value), -1))) {
            'G' => $number * 1024,
            'K' => intdiv($number, 1024),
            'M' => $number,
            default => intdiv($number, 1024 * 1024),
        };
    }
}

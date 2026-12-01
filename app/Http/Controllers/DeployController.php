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
            ['label' => 'Anthropic API key', 'ok' => filled(config('agent.anthropic.key')), 'detail' => filled(config('agent.anthropic.key')) ? 'Set' : 'Add ANTHROPIC_API_KEY to .env'],
            ['label' => 'Cron job', 'ok' => $lastCron && now()->diffInMinutes($lastCron, true) < 5, 'detail' => $lastCron ? 'Last run ' . $lastCron->diffForHumans() : 'Never ran. See DEPLOY.md step 8'],
        ];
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

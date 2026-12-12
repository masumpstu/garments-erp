<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\SetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Web installer for cPanel hosting without Terminal.
 */
class InstallController extends Controller
{
    public function index()
    {
        $checks = [
            'PHP >= 8.3' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'PDO MySQL' => extension_loaded('pdo_mysql'),
            'mbstring' => extension_loaded('mbstring'),
            'OpenSSL' => extension_loaded('openssl'),
            'GD' => extension_loaded('gd'),
            'ZIP' => extension_loaded('zip'),
            'XML' => extension_loaded('xml'),
            'storage/ writable' => is_writable(storage_path()),
            'bootstrap/cache writable' => is_writable(base_path('bootstrap/cache')),
            '.env writable' => is_writable(base_path('.env')) || is_writable(base_path()),
        ];

        return view('install.index', ['checks' => $checks, 'step' => session('install_step', 1)]);
    }

    public function database(Request $r)
    {
        $data = $r->validate([
            'app_url' => 'required|url',
            'db_host' => 'required',
            'db_port' => 'required|numeric',
            'db_database' => 'required',
            'db_username' => 'required',
            'db_password' => 'nullable',
        ]);
        try {
            $pdo = new \PDO("mysql:host={$data['db_host']};port={$data['db_port']};dbname={$data['db_database']}", $data['db_username'], $data['db_password'] ?? '', [\PDO::ATTR_TIMEOUT => 5]);
            $pdo->query('SELECT 1');
        } catch (\Throwable $e) {
            return back()->withInput()->with('err', __('Could not connect to the database: ').$e->getMessage());
        }
        $this->writeEnv([
            'APP_URL' => rtrim($data['app_url'], '/'),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => $data['db_password'] ?? '',
        ]);
        session(['install_step' => 2]);

        return redirect('/install')->with('ok', __('Database connected. Now create the company and admin account.'));
    }

    public function run(Request $r)
    {
        $data = $r->validate([
            'company_name' => 'required|max:190',
            'company_name_bn' => 'nullable|max:190',
            'admin_name' => 'required|max:190',
            'admin_email' => 'required|email',
            'admin_password' => ['required', 'min:8', 'confirmed'],
            'demo' => 'nullable|boolean',
        ]);
        @set_time_limit(600);
        @ini_set('memory_limit', '512M');
        try {
            Artisan::call('migrate', ['--force' => true]);
            SetupService::seedRoles();
            $company = Company::create(['name' => $data['company_name'], 'name_bn' => $data['company_name_bn'] ?? null, 'short_code' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $data['company_name']), 0, 3))]);
            SetupService::seedCompany($company);
            User::create([
                'name' => $data['admin_name'], 'email' => $data['admin_email'], 'username' => 'admin',
                'password' => $data['admin_password'], 'role_id' => Role::where('slug', 'super-admin')->value('id'),
                'locale' => 'bn', 'is_active' => true, 'password_changed_at' => now(),
            ]);
            if ($r->boolean('demo')) {
                (new \Database\Seeders\DemoSeeder)->runFor($company);
            }
            try {
                Artisan::call('storage:link');
            } catch (\Throwable $e) {
                // shared hosts that block symlinks are served by the /storage fallback route
            }
            file_put_contents(storage_path('app/installed'), now()->toDateTimeString());
            Artisan::call('optimize:clear');
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('err', __('Installation failed: ').$e->getMessage());
        }
        session()->forget('install_step');

        return redirect('/login')->with('ok', __('Installation complete. Please log in.'));
    }

    protected function writeEnv(array $values): void
    {
        $path = base_path('.env');
        $env = file_exists($path) ? file_get_contents($path) : file_get_contents(base_path('.env.example'));
        foreach ($values as $k => $v) {
            $v = preg_match('/[\s#"\'=]/', (string) $v) ? '"'.str_replace('"', '\"', $v).'"' : $v;
            if (preg_match("/^{$k}=.*$/m", $env)) {
                $env = preg_replace("/^{$k}=.*$/m", "{$k}=".str_replace('$', '\$', $v), $env);
            } else {
                $env .= "\n{$k}={$v}";
            }
        }
        file_put_contents($path, $env);
        Artisan::call('config:clear');
    }
}

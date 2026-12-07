<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class Install extends Command
{
    protected $signature = 'courtside:install
        {--estate= : Your estate or club name}
        {--name= : The first admin\'s name}
        {--email= : The first admin\'s email}
        {--password= : The first admin\'s password (generated if left out)}';

    protected $description = 'Set up an empty Courtside for your estate or club and create the first admin';

    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);

        if (User::where('role', 'admin')->exists()) {
            $this->components->info('Courtside is already installed: an admin account exists. Log in and carry on under Admin.');

            return self::SUCCESS;
        }

        $interactive = $this->input->isInteractive();

        $estate = $this->option('estate') ?: ($interactive
            ? text('Estate or club name', placeholder: 'Willow Park Estate', required: true)
            : config('courtside.site_name'));

        $name = $this->option('name') ?: ($interactive ? text('Your name', default: 'Estate office', required: true) : 'Estate office');

        $email = $this->option('email') ?: ($interactive
            ? text('Your email', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.')
            : null);

        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('An admin email is needed: pass --email=you@example.com.');

            return self::FAILURE;
        }

        $generated = false;
        $secret = $this->option('password') ?: ($interactive
            ? password('Choose a password', hint: 'At least 10 characters. Leave empty to generate one.')
            : '');

        if ($secret === '') {
            $secret = Str::password(16, symbols: false);
            $generated = true;
        } elseif (strlen($secret) < 10) {
            $this->components->error('Use at least 10 characters for the admin password.');

            return self::FAILURE;
        }

        Settings::put(['estate_name' => $estate]);

        User::create(['name' => $name, 'email' => strtolower($email), 'password' => $secret, 'role' => 'admin']);

        $this->components->info("{$estate} is ready.");
        $this->components->twoColumnDetail('Log in at', url('/login'));
        $this->components->twoColumnDetail('Email', strtolower($email));
        if ($generated) {
            $this->components->twoColumnDetail('Password', $secret);
            $this->components->warn('Write that password down: it is not shown again. You can change it with "Forgot password" once mail is set up.');
        }
        $this->newLine();
        $this->line('  Next: open Admin > Facilities to add your courts or pool, then Admin > Members to invite residents.');

        return self::SUCCESS;
    }
}

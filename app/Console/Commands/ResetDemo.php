<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ResetDemo extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Wipe the database and reload the demo estate';

    public function handle(): int
    {
        if (! config('app.demo')) {
            $this->error('DEMO_MODE is off. Refusing to wipe the database.');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);

        return self::SUCCESS;
    }
}

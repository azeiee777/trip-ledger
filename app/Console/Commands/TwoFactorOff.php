<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** For support: someone lost both their phone and their recovery codes. */
class TwoFactorOff extends Command
{
    protected $signature = 'ledger:two-factor-off {user : Account number}';

    protected $description = 'Turn off two-step sign-in for an account';

    public function handle(): int
    {
        $user = User::find($this->argument('user'));

        if (! $user) {
            $this->components->error('There is no account with that number.');

            return self::FAILURE;
        }

        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        $this->components->info('Two-step sign-in is off for account '.$user->id.'.');

        return self::SUCCESS;
    }
}

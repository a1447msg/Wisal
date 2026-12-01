<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\SetPasswordNotification;
use App\Services\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;

/**
 * Creates (or promotes) the first technical owner WITHOUT any hard-coded password.
 * Prints a single-use, expiring link where the owner sets their own password.
 */
class CreateAdmin extends Command
{
    protected $signature = 'wisal:create-admin {--email=} {--name=} {--locale=ar}';

    protected $description = 'Create the technical owner (super admin) and print a one-time set-password link';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('E-mail');
        $name = $this->option('name') ?: ($this->input->isInteractive() ? $this->ask('Name', 'المالك التقني') : 'المالك التقني');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid e-mail.');

            return self::FAILURE;
        }
        if (! Role::query()->where('name', User::SUPER_ADMIN)->exists()) {
            $this->call('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder', '--force' => true]);
        }
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->fill(['name' => $user->name ?: $name, 'locale' => $this->option('locale'), 'is_active' => true])->save();
        $user->assignRole(User::SUPER_ADMIN);
        Audit::log('user.super_admin_created_cli', $user);

        $token = Password::broker('invites')->createToken($user);
        $this->info('Super admin ready: ' . $email);
        $this->line('Set-password link (single use, expires in ' . config('auth.passwords.invites.expire') . ' minutes):');
        $this->line(SetPasswordNotification::url($user, $token, true));
        $this->warn('Two-factor authentication will be required at first login when WISAL_MFA_REQUIRED=true.');

        return self::SUCCESS;
    }
}

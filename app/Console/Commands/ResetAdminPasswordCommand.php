<?php

namespace App\Console\Commands;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class ResetAdminPasswordCommand extends Command
{
    protected $signature = 'admin:reset-password
        {email? : Admin email (defaults to config auth.admin_email)}
        {--password= : New password (defaults to config auth.admin_pass)}
        {--name=Admin : Name when creating a new user}
        {--role=super_admin : Admin role to assign}';

    protected $description = 'Create or reset an admin user password and ensure the configured admin role is assigned';

    public function handle(): int
    {
        $email = trim((string) ($this->argument('email') ?: config('auth.admin_email', '')));
        $password = (string) ($this->option('password') ?: config('auth.admin_pass', ''));
        $name = trim((string) ($this->option('name') ?: 'Admin'));
        $roleName = (string) $this->option('role');

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid admin email must be provided via argument or ADMIN_EMAIL config.');

            return self::FAILURE;
        }

        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters via --password or ADMIN_PASS config.');

            return self::FAILURE;
        }

        if (! in_array($roleName, (array) config('auth.admin_roles', []), true)) {
            $this->error(sprintf(
                'Role [%s] is not a configured admin panel role. Allowed: %s',
                $roleName,
                implode(', ', (array) config('auth.admin_roles', [])),
            ));

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => null,
            ])->save();
        } else {
            $user = User::create([
                'name' => $name !== '' ? $name : 'Admin',
                'email' => $email,
                'password' => Hash::make($password),
            ]);
        }

        $role = Role::findOrCreate($roleName, 'web');
        $user->assignRole($role);

        $panel = Filament::getPanel('admin');

        $this->info(sprintf(
            'Admin password reset for [%s]. Role [%s] assigned. Panel access: %s',
            $user->email,
            $roleName,
            $user->fresh()->canAccessPanel($panel) ? 'GRANTED' : 'DENIED',
        ));

        return self::SUCCESS;
    }
}

<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAccount(
            [
                'name' => 'DMW Super Administrator',
                'username' => 'superadmin',
                'email' => 'superadmin@dmw.gov.ph',
                'contact_number' => '(072) 607-0000',
                'role' => 'super_admin',
                'status' => 'active',
            ],
            'SEED_SUPERADMIN_PASSWORD'
        );

        $this->seedAccount(
            [
                'name' => 'DMW Front Desk Admin',
                'username' => 'admin',
                'email' => 'admin@dmw.gov.ph',
                'contact_number' => '(072) 607-0000',
                'role' => 'admin',
                'status' => 'active',
            ],
            'SEED_ADMIN_PASSWORD'
        );

        $settings = [
            'office_name' => 'Department of Migrant Workers',
            'office_address' => 'DMW Regional Office I, San Fernando City, La Union',
            'office_contact' => config('privacy.office_contact', '(072) 607-1234'),
            'office_email' => config('privacy.office_email', 'info@dmw.gov.ph'),
            'system_name' => 'DMW Digital Logbook',
            'system_subtitle' => 'San Fernando City, La Union',
            'system_description' => 'Official digital logbook for DMW Region I clients and personnel.',
            'logo_path' => 'ui/logo/dmw-logo.png',
            'reference_format' => 'DMW-SFLU-{Y}{m}{d}-{seq}',
            'privacy_version' => config('privacy.version', '1.2'),
            'privacy_notice' => config('privacy.notice'),
            'kiosk_return_seconds' => '30',
            'password_min_length' => '10',
            'theme_accent' => '#0038A8',
            'notifications_enabled' => '1',
        ];

        foreach ($settings as $key => $value) {
            SystemSetting::updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        }

        SystemSetting::flushCache();

        if (app()->environment('local')) {
            $this->call(DemoDataSeeder::class);
        }
    }

    /**
     * Create an administrator without ever storing a shared default password
     * in source control. Existing accounts keep their current password.
     */
    private function seedAccount(array $attributes, string $passwordKey): void
    {
        $user = User::firstOrNew(['username' => $attributes['username']]);
        $created = ! $user->exists;
        $configuredPassword = $created ? env($passwordKey) : null;
        $generatedPassword = $created ? ($configuredPassword ?: Str::password(20)) : null;

        $user->fill($attributes);

        if ($created) {
            $user->password = $generatedPassword;
        }

        $user->save();

        if ($created) {
            $this->command?->warn(
                $configuredPassword
                    ? "Created {$user->username} using {$passwordKey}."
                    : "Created {$user->username}. Temporary password: {$generatedPassword}"
            );
        }
    }
}

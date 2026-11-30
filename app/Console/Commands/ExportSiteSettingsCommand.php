<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportSiteSettingsCommand extends Command
{
    protected $signature = 'app:export-site-settings
                            {--dir= : Target directory for site-settings.php (defaults to database/seed-data)}';

    protected $description = 'Export current site settings from the database into database/seed-data/site-settings.php';

    public function handle(): int
    {
        $settings = SiteSetting::current();

        $data = [
            'company_name' => $settings->company_name,
            'logo_path' => $settings->logo_path,
            'favicon_path' => $settings->favicon_path,
            'whatsapp_number' => $settings->whatsapp_number,
            'contact_phone' => $settings->contact_phone,
            'contact_email' => $settings->contact_email,
            'address_primary' => $settings->address_primary,
            'address_secondary' => $settings->address_secondary,
            'instagram_url' => $settings->instagram_url,
            'facebook_url' => $settings->facebook_url,
            'linkedin_url' => $settings->linkedin_url,
            'default_social_image' => $settings->default_social_image,
            'about_tagline' => $settings->about_tagline,
            'about_description' => $settings->about_description,
            'vision_text' => $settings->vision_text,
            'mission_items' => $settings->mission_items ?? [],
        ];

        $targetDir = rtrim((string) ($this->option('dir') ?: database_path('seed-data')), '/\\');
        File::ensureDirectoryExists($targetDir);

        $export = "<?php\n\ndeclare(strict_types=1);\n\nreturn ".var_export($data, true).";\n";

        file_put_contents($targetDir.DIRECTORY_SEPARATOR.'site-settings.php', $export);

        $this->components->info('Site settings successfully exported to site-settings.php.');

        return self::SUCCESS;
    }
}

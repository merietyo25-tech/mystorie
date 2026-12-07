<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Nouvelle marque : Mydirek. Le nom et les logos (clair / sombre) sont lus dans site_contacts
     * par le header, le footer, les e-mails, les PDF et les favicons. Les fichiers sources sont
     * versionnés dans public/images/brand/ et copiés sur le disque public.
     *
     * Seules les anciennes marques sont remplacées : un nom saisi par l'administrateur est préservé.
     */
    private const LEGACY_NAMES = ['Santander Bank', 'Mysatander', 'Solberg Grupo', 'Mellenthin Financial'];

    private const EMAIL = 'info@mydirek.com';

    private const LEGACY_EMAILS = ['info@mysatander.com'];

    private const LOGOS = [
        'logo_light_path' => 'mydirek-logo-light.png',
        'logo_dark_path'  => 'mydirek-logo-dark.png',
    ];

    public function up(): void
    {
        $row = DB::table('site_contacts')->first();

        if (! $row) {
            DB::table('site_contacts')->insert(['name' => 'Mydirek', 'email' => self::EMAIL] + $this->logoPaths() + ['created_at' => now(), 'updated_at' => now()]);

            return;
        }

        if (blank($row->name) || in_array($row->name, self::LEGACY_NAMES, true)) {
            DB::table('site_contacts')->where('id', $row->id)
                ->update(['name' => 'Mydirek'] + $this->logoPaths() + ['updated_at' => now()]);
        }

        // E-mail de contact de l'ancienne marque (pied de page, e-mails, PDF).
        if (blank($row->email) || in_array($row->email, self::LEGACY_EMAILS, true)) {
            DB::table('site_contacts')->where('id', $row->id)
                ->update(['email' => self::EMAIL, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Données de configuration : pas de retour en arrière.
    }

    /** Copie les logos sur le disque public et renvoie les chemins à enregistrer. */
    private function logoPaths(): array
    {
        $disk  = Storage::disk('public');
        $paths = [];

        foreach (self::LOGOS as $column => $file) {
            $source = public_path('images/brand/' . $file);

            if (is_file($source)) {
                $disk->put('site-branding/' . $file, file_get_contents($source));
                $paths[$column] = 'site-branding/' . $file;
            }
        }

        return $paths;
    }
};

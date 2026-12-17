<?php

namespace Database\Seeders;

use BlazingSun\Gdpr\Models\Policy;
use Illuminate\Database\Seeder;

/**
 * Version 1 of the terms, privacy policy and cookie policy (data/legal/*.txt). Safe in production
 * (php artisan db:seed --class=LegalSeeder --force): a document that already has a version is left alone; later
 * versions are published in Admin → GDPR → Policies.
 */
class LegalSeeder extends Seeder
{
    private const DOCUMENTS = ['terms' => 'Terms and Conditions', 'privacy' => 'Privacy Policy', 'cookies' => 'Cookie Policy'];

    public function run(): void
    {
        foreach (self::DOCUMENTS as $document => $title) {
            if (! Policy::where('document', $document)->exists()) {
                Policy::publish(['document' => $document, 'title' => $title, 'body' => $this->body($document), 'requires_reconsent' => false]);
            }
        }
    }

    private function body(string $document): string
    {
        $body = file_get_contents(__DIR__."/data/legal/{$document}.txt");
        if ($body === false) {
            throw new \RuntimeException("Policy text database/seeders/data/legal/{$document}.txt is missing");
        }

        return trim($body);
    }
}

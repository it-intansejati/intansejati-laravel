<?php

namespace App\Support;

/**
 * The settings the CMS knows about (04: "Grouped forms"; O13: list to be completed by the owner).
 *
 * Values are never secrets (23 §4.31, 18:757): credentials stay in .env. Every value starts empty;
 * company facts are entered by the owner, never invented.
 *
 * input: text | textarea | email | url | email_list | bool. Stored value_type follows 23 §4.31 (string | bool).
 */
final class SettingsCatalog
{
    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function groups(): array
    {
        return [
            'general' => ['label' => 'Umum', 'description' => 'Nama dan deskripsi website.'],
            'company' => ['label' => 'Perusahaan', 'description' => 'Identitas dan kontak yang tampil di website. Isi hanya data resmi.'],
            'social' => ['label' => 'Media sosial', 'description' => 'Tautan akun resmi perusahaan.'],
            'notifications' => ['label' => 'Notifikasi', 'description' => 'Penerima email internal. Tidak ditampilkan di website.'],
            'seo' => ['label' => 'SEO default', 'description' => 'Nilai cadangan bila konten tidak memiliki SEO sendiri.'],
        ];
    }

    /**
     * @return array<string, array{group: string, label: string, input: string, public: bool, max?: int, help?: string}>
     */
    public static function settings(): array
    {
        return [
            'site_name' => ['group' => 'general', 'label' => 'Nama website', 'input' => 'text', 'public' => true, 'max' => 191],
            'site_tagline' => ['group' => 'general', 'label' => 'Tagline', 'input' => 'text', 'public' => true, 'max' => 255],

            'company_legal_name' => ['group' => 'company', 'label' => 'Nama resmi perusahaan', 'input' => 'text', 'public' => true, 'max' => 191],
            'company_address' => ['group' => 'company', 'label' => 'Alamat', 'input' => 'textarea', 'public' => true, 'max' => 1000],
            'company_phone' => ['group' => 'company', 'label' => 'Telepon', 'input' => 'text', 'public' => true, 'max' => 50],
            'company_whatsapp' => ['group' => 'company', 'label' => 'WhatsApp', 'input' => 'text', 'public' => true, 'max' => 50, 'help' => 'Nomor dengan kode negara, misalnya +62…'],
            'company_email' => ['group' => 'company', 'label' => 'Email umum', 'input' => 'email', 'public' => true],
            'company_business_hours' => ['group' => 'company', 'label' => 'Jam operasional', 'input' => 'textarea', 'public' => true, 'max' => 500],
            'company_map_url' => ['group' => 'company', 'label' => 'Tautan peta', 'input' => 'url', 'public' => true],

            'social_facebook' => ['group' => 'social', 'label' => 'Facebook', 'input' => 'url', 'public' => true],
            'social_instagram' => ['group' => 'social', 'label' => 'Instagram', 'input' => 'url', 'public' => true],
            'social_linkedin' => ['group' => 'social', 'label' => 'LinkedIn', 'input' => 'url', 'public' => true],
            'social_youtube' => ['group' => 'social', 'label' => 'YouTube', 'input' => 'url', 'public' => true],

            'notify_rfq_emails' => ['group' => 'notifications', 'label' => 'Penerima notifikasi RFQ', 'input' => 'email_list', 'public' => false, 'help' => 'Pisahkan dengan koma. Kosong = notifikasi hanya ke PIC/Sales Manager (O13).'],
            'notify_contact_emails' => ['group' => 'notifications', 'label' => 'Penerima notifikasi pesan kontak', 'input' => 'email_list', 'public' => false, 'help' => 'Pisahkan dengan koma.'],

            'seo_default_description' => ['group' => 'seo', 'label' => 'Meta description default', 'input' => 'textarea', 'public' => true, 'max' => 500],
            'seo_google_site_verification' => ['group' => 'seo', 'label' => 'Kode verifikasi Google Search Console', 'input' => 'text', 'public' => true, 'max' => 191, 'help' => 'Hanya nilai content dari tag meta verifikasi.'],
            'seo_allow_indexing' => ['group' => 'seo', 'label' => 'Izinkan mesin pencari mengindeks website', 'input' => 'bool', 'public' => true, 'help' => 'Biarkan mati sampai website resmi diluncurkan (cutover memerlukan persetujuan owner).'],
        ];
    }

    /**
     * @return list<mixed>
     */
    public static function rules(string $key): array
    {
        $definition = self::settings()[$key];

        return match ($definition['input']) {
            'bool' => ['boolean'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:191'],
            'url' => ['nullable', 'string', 'url:http,https', 'max:2048'],
            'email_list' => ['nullable', 'string', 'max:1000', function (string $attribute, mixed $value, \Closure $fail): void {
                foreach (self::splitEmails((string) $value) as $email) {
                    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        $fail("\"{$email}\" bukan alamat email yang valid.");
                    }
                }
            }],
            default => ['nullable', 'string', 'max:'.($definition['max'] ?? 255)],
        };
    }

    /**
     * @return list<string>
     */
    public static function splitEmails(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $value) ?: [])));
    }
}

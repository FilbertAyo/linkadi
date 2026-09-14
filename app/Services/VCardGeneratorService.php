<?php

namespace App\Services;

use App\Models\Profile;

class VCardGeneratorService
{
    /**
     * Generate vCard 3.0 format for a profile.
     *
     * @param Profile $profile
     * @return string vCard content
     */
    public function generate(Profile $profile): string
    {
        $vcard = [];
        $isCompany = $profile->displaysCompanyOnly() || $profile->isBusinessProfile();

        // vCard header
        $vcard[] = "BEGIN:VCARD";
        $vcard[] = "VERSION:3.0";

        if ($isCompany) {
            $vcard[] = $this->formatLine("FN", $profile->business_name ?: $profile->user->name);
            $vcard[] = $this->formatLine("ORG", $profile->business_name ?: $profile->user->name);

            $names = $this->parseName($profile->user->name);
            $vcard[] = "N:" . $names['last'] . ";" . $names['first'] . ";;;";

            if ($profile->industry) {
                $vcard[] = $this->formatLine("TITLE", $profile->industry);
            } elseif ($profile->title) {
                $vcard[] = $this->formatLine("TITLE", $profile->title);
            }
        } else {
            $vcard[] = $this->formatLine("FN", $profile->user->name);

            $names = $this->parseName($profile->user->name);
            $vcard[] = "N:" . $names['last'] . ";" . $names['first'] . ";;;";

            if ($profile->title) {
                $vcard[] = $this->formatLine("TITLE", $profile->title);
            }

            if ($profile->company) {
                $vcard[] = $this->formatLine("ORG", $profile->company);
            }
        }

        $phones = $profile->contacts()->phones()->public()->get();
        foreach ($phones as $phone) {
            $vcard[] = "TEL;TYPE=" . $phone->vcard_type . ":" . $phone->value;
        }

        if ($isCompany && $profile->company_phone) {
            $vcard[] = "TEL;TYPE=WORK:" . $profile->company_phone;
        }

        $emails = $profile->contacts()->emails()->public()->get();
        foreach ($emails as $email) {
            $vcard[] = "EMAIL;TYPE=" . $email->vcard_type . ":" . $email->value;
        }

        if ($isCompany && $profile->company_email) {
            $vcard[] = "EMAIL;TYPE=WORK:" . $profile->company_email;
        }

        $website = $isCompany
            ? ($profile->company_website ?: $profile->website)
            : $profile->website;
        if ($website) {
            $vcard[] = $this->formatLine("URL", $website);
        }

        $vcard[] = $this->formatLine("URL", $profile->public_url);

        $address = $isCompany
            ? ($profile->company_address ?: $profile->address)
            : $profile->address;
        if ($address) {
            $vcard[] = "ADR;TYPE=WORK:;;" . $this->escape($address) . ";;;;";
        }

        $imageRelativePath = $isCompany
            ? ($profile->company_logo ?: $profile->profile_image)
            : $profile->profile_image;
        if ($imageRelativePath) {
            $imagePath = storage_path('app/public/' . $imageRelativePath);
            if (file_exists($imagePath)) {
                $imageData = base64_encode(file_get_contents($imagePath));
                $imageType = pathinfo($imagePath, PATHINFO_EXTENSION);
                $mimeType = $imageType === 'png' ? 'PNG' : 'JPEG';

                $vcard[] = "PHOTO;ENCODING=b;TYPE=" . $mimeType . ":" . $imageData;
            }
        }

        $note = $isCompany
            ? ($profile->company_bio ?: $profile->bio)
            : ($profile->personal_bio ?: $profile->bio);
        if ($note) {
            $vcard[] = $this->formatLine("NOTE", $note);
        }

        if ($isCompany && $profile->tax_id) {
            $vcard[] = $this->formatLine("X-TAX-ID", $profile->tax_id);
        }

        $vcard[] = "REV:" . now()->format('Y-m-d\TH:i:s\Z');
        $vcard[] = "END:VCARD";

        return implode("\r\n", $vcard);
    }

    /**
     * Parse full name into first and last name.
     */
    private function parseName(string $fullName): array
    {
        $parts = explode(' ', trim($fullName), 2);

        return [
            'first' => $parts[0] ?? '',
            'last' => $parts[1] ?? '',
        ];
    }

    /**
     * Format a vCard line with proper escaping.
     */
    private function formatLine(string $property, string $value): string
    {
        return $property . ":" . $this->escape($value);
    }

    /**
     * Escape special characters for vCard format.
     */
    private function escape(string $value): string
    {
        $value = str_replace('\\', '\\\\', $value);
        $value = str_replace(',', '\\,', $value);
        $value = str_replace(';', '\\;', $value);
        $value = str_replace("\n", '\\n', $value);
        $value = str_replace("\r", '', $value);

        return $value;
    }

    /**
     * Get the filename for the vCard download.
     */
    public function getFilename(Profile $profile): string
    {
        $name = ($profile->displaysCompanyOnly() || $profile->isBusinessProfile()) && $profile->business_name
            ? $profile->business_name
            : $profile->user->name;

        $filename = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $name);

        return $filename . '.vcf';
    }
}

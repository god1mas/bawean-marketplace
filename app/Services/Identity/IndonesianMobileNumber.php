<?php

namespace App\Services\Identity;

final class IndonesianMobileNumber
{
    /**
     * Normalize supported Indonesian mobile syntax; this does not verify ownership.
     */
    public static function normalize(string $input): ?string
    {
        if (strlen($input) > 64) {
            return null;
        }

        $input = trim($input);

        // Only allow spaces/hyphens between digit groups, not arbitrary characters.
        if (! preg_match('/\A\+?[0-9]+(?:[ -][0-9]+)*\z/', $input)) {
            return null;
        }

        $phone = str_replace([' ', '-'], '', $input);

        if (str_starts_with($phone, '0')) {
            $phone = '+62'.substr($phone, 1);
        } elseif (str_starts_with($phone, '62')) {
            $phone = '+'.$phone;
        }

        // Supported local form: 08 followed by a nonzero digit and 7–10 digits.
        return preg_match('/\A\+628[1-9][0-9]{7,10}\z/', $phone) ? $phone : null;
    }
}

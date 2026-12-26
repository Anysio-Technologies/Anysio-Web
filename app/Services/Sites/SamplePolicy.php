<?php

namespace App\Services\Sites;

/**
 * Designs start with the made-up sample business's details. Contact details must not go live by mistake,
 * so publishing asks the customer to confirm when any are unchanged.
 */
class SamplePolicy
{
    public const CONTACT_FIELDS = ['phones', 'emails', 'locations', 'facebook'];

    public const LABELS = ['phones' => 'phone numbers', 'emails' => 'email addresses', 'locations' => 'addresses', 'facebook' => 'Facebook page'];

    /**
     * @param  array<string, mixed>  $settings  the website's business details
     * @return list<string> contact fields still equal to the design's sample (and not empty)
     */
    public function unchangedFields(Template $template, array $settings): array
    {
        $defaults = $template->defaults();
        $unchanged = [];
        foreach (self::CONTACT_FIELDS as $field) {
            $sample = $defaults[$field] ?? null;
            if (! empty($sample) && ($settings[$field] ?? $sample) == $sample) {
                $unchanged[] = $field;
            }
        }

        return $unchanged;
    }
}

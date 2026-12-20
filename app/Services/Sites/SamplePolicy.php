<?php

namespace App\Services\Sites;

/**
 * Designs start with the sample business's details. Contact details must not go live by mistake,
 * so publishing asks the customer to confirm when any are unchanged.
 */
class SamplePolicy
{
    public const CONTACT_FIELDS = ['phones', 'emails', 'locations', 'facebook'];

    /** @return list<string> contact fields still equal to the design's sample (and not empty) */
    public function unchangedFields(Template $template, array $content): array
    {
        $defaults = $template->defaults();
        $unchanged = [];
        foreach (self::CONTACT_FIELDS as $field) {
            $sample = $defaults[$field] ?? null;
            if (! empty($sample) && ($content[$field] ?? $sample) == $sample) {
                $unchanged[] = $field;
            }
        }

        return $unchanged;
    }
}

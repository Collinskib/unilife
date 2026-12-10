<?php

namespace App\Support;

use Illuminate\Support\Str;

class UniversitySlugs
{
    private const PREFERRED = [
        'university of nairobi' => 'uon',
        'uon' => 'uon',
        'kenyatta university' => 'ku',
        'ku' => 'ku',
        'jomo kenyatta university of agriculture and technology' => 'jkuat',
        'jkuat' => 'jkuat',
        'moi university' => 'moi',
        'egerton university' => 'egerton',
        'maseno university' => 'maseno',
        'mount kenya university' => 'mku',
        'mku' => 'mku',
        'strathmore university' => 'strathmore',
        'united states international university-africa' => 'usiu-africa',
        'united states international university africa' => 'usiu-africa',
        'usiu-africa' => 'usiu-africa',
        'usiu africa' => 'usiu-africa',
        'kisii university' => 'kisii',
        'university of eldoret' => 'uoe',
        'uoe' => 'uoe',
        'technical university of kenya' => 'tuk',
        'tuk' => 'tuk',
    ];

    public static function base(string $name, ?string $shortName = null): string
    {
        foreach ([$shortName, $name] as $value) {
            $key = Str::lower(trim((string) $value));
            if (isset(self::PREFERRED[$key])) {
                return self::PREFERRED[$key];
            }
        }

        return Str::slug($shortName ?: $name) ?: 'university';
    }
}

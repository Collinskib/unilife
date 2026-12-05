<?php

namespace App\Support;

use Carbon\CarbonInterface;

class GoogleCalendar
{
    /**
     * Build a Google Calendar "Add to calendar" template URL.
     */
    public static function url(
        string $title,
        CarbonInterface $start,
        CarbonInterface $end,
        ?string $details = null,
        ?string $location = null,
    ): string {
        $params = [
            'action' => 'TEMPLATE',
            'text' => $title,
            'dates' => self::formatDate($start).'/'.self::formatDate($end),
        ];

        if ($details) {
            $params['details'] = $details;
        }
        if ($location) {
            $params['location'] = $location;
        }

        return 'https://calendar.google.com/calendar/render?'.http_build_query($params);
    }

    private static function formatDate(CarbonInterface $date): string
    {
        return $date->copy()->utc()->format('Ymd\THis\Z');
    }
}

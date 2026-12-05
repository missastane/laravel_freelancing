<?php

namespace App\Http\Services\Notification;

use App\Models\User\UserNotificationSetting;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

class QuietHoursService
{
    /**
     * Return the next allowed email delivery time.
     * Returns null if the user is not currently in quiet hours.
     */
    public function getNextAllowedEmailAt(
        UserNotificationSetting $settings
    ): ?CarbonImmutable {
        if (!$settings->quiet_hours_enabled) {
            return null;
        }

        $timezone = $settings->timezone ?: config('app.timezone', 'UTC');

        $start = $this->getMinutes($settings->quiet_hours_start);
        $end = $this->getMinutes($settings->quiet_hours_end);

        if ($start === $end) {
            throw new InvalidArgumentException(
                'Quiet hours start and end times must be different.'
            );
        }

        $now = CarbonImmutable::now($timezone);

        $current = ($now->hour * 60) + $now->minute;

        // Quiet hours within the same day, e.g. 13:00 - 17:00.
        if ($start < $end) {
            if ($current < $start || $current >= $end) {
                return null;
            }

            $nextAllowedAt = $now->setTimeFromTimeString(
                $settings->quiet_hours_end
            );
        } else {
            // Quiet hours crossing midnight, e.g. 22:00 - 08:00.
            if ($current >= $start) {
                $nextAllowedAt = $now->addDay()
                    ->setTimeFromTimeString(
                        $settings->quiet_hours_end
                    );
            } elseif ($current < $end) {
                $nextAllowedAt = $now->setTimeFromTimeString(
                    $settings->quiet_hours_end
                );
            } else {
                return null;
            }
        }

        return $nextAllowedAt->setTimezone(
            config('app.timezone', 'UTC')
        );
    }

    protected function getMinutes(string $time): int
    {
        $parsed = CarbonImmutable::createFromFormat('!H:i:s', $time);

        return ($parsed->hour * 60) + $parsed->minute;
    }
}

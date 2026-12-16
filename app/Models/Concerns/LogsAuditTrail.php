<?php

namespace App\Models\Concerns;

use App\Support\Phone;
use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

trait LogsAuditTrail
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept(['updated_at', 'location_url', 'address_note', 'original_path', 'promotion_note'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function beforeActivityLogged(Activity $activity, string $eventName): void
    {
        $changes = collect($activity->attribute_changes)->toArray();

        // Never store a full phone number in the log.
        foreach (['attributes', 'old'] as $bucket) {
            foreach (['whatsapp', 'phone'] as $field) {
                if (isset($changes[$bucket][$field])) {
                    $changes[$bucket][$field] = Phone::mask((string) $changes[$bucket][$field]);
                }
            }
        }

        $activity->attribute_changes = collect($changes);

        if ($eventName === 'updated') {
            $changed = array_keys($changes['attributes'] ?? []);

            if (in_array('status', $changed, true)) {
                $activity->description = 'status_changed';
            } elseif (in_array('promotion', $changed, true)) {
                $activity->description = 'promotion_changed';
            }
        }
    }
}
<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

final class IdNumber
{
    /**
     * Allocate the next number for a type. Each type has its own locked row,
     * so student and teacher sequences never share a counter.
     *
     * @return array{id: string, sequence: int}
     */
    public static function allocate(IdType $type): array
    {
        return DB::transaction(function () use ($type) {
            DB::table('id_counters')->insertOrIgnore([
                'type' => $type->value,
                'last_sequence' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = DB::table('id_counters')
                ->where('type', $type->value)
                ->lockForUpdate()
                ->firstOrFail();

            $sequence = (int) $counter->last_sequence + 1;

            DB::table('id_counters')
                ->where('type', $type->value)
                ->update(['last_sequence' => $sequence, 'updated_at' => now()]);

            $prefix = Setting::get('student_id_prefix')
                ?: IdPrefix::fromSchoolName(Setting::get('school_name'));

            return [
                'id' => sprintf('%s-%s-%02d', $prefix, $type->value, $sequence),
                'sequence' => $sequence,
            ];
        });
    }
}

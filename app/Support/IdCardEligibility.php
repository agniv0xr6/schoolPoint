<?php

namespace App\Support;

use App\Models\Student;
use App\Models\Teacher;

final class IdCardEligibility
{
    /** @return array<int, string> */
    public static function studentMissing(Student $student): array
    {
        $missing = [];

        if (! $student->name) {
            $missing[] = __('messages.card_need_name');
        }
        if (! $student->student_id) {
            $missing[] = __('messages.card_need_id');
        }
        if (! $student->schoolClass) {
            $missing[] = __('messages.card_need_class');
        }
        if (! $student->photo_path) {
            $missing[] = __('messages.card_need_photo');
        }
        if (! $student->date_of_birth) {
            $missing[] = __('messages.card_need_dob');
        }
        if (! $student->guardian_name) {
            $missing[] = __('messages.card_need_guardian_name');
        }
        if (! $student->guardian_phone) {
            $missing[] = __('messages.card_need_guardian_phone');
        }

        return $missing;
    }

    /** @return array<int, string> */
    public static function teacherMissing(Teacher $teacher): array
    {
        $missing = [];

        if (! $teacher->user?->name) {
            $missing[] = __('messages.card_need_name');
        }
        if (! $teacher->teacher_id) {
            $missing[] = __('messages.card_need_id');
        }
        if (! $teacher->photo_path) {
            $missing[] = __('messages.card_need_photo');
        }
        if (! $teacher->phone) {
            $missing[] = __('messages.card_need_phone');
        }

        return $missing;
    }

    public static function subjects(Teacher $teacher): string
    {
        return $teacher->classSubjects
            ->pluck('subject.name')
            ->filter()
            ->unique()
            ->implode(', ');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Support\Audit;
use App\Support\IdCardEligibility;
use App\Support\IdCardQr;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class IdCardController extends Controller
{
    public function student(Student $student)
    {
        $this->authorize('viewIdCard', $student);

        if ($missing = IdCardEligibility::studentMissing($student)) {
            return redirect()->route('students.show', $student)
                ->with('error', __('messages.card_incomplete'));
        }

        Audit::record('id_cards.printed', 'Student ID card printed.', [
            'type' => 'student', 'id' => $student->student_id,
        ]);

        $expiry = $this->expiryIso();

        return view('id-cards.student', $this->cardData([
            'student' => $student,
            'contact' => $student->guardian_phone,
            'qrCode' => $this->qr('student', $student->student_id, $student->name, $student->schoolClass?->name ?? '-', $expiry),
        ]));
    }

    public function teacher(Teacher $teacher)
    {
        $this->authorize('viewIdCard', $teacher);

        if ($missing = IdCardEligibility::teacherMissing($teacher)) {
            return redirect()->route('teachers.show', $teacher)
                ->with('error', __('messages.card_incomplete'));
        }

        Audit::record('id_cards.printed', 'Teacher ID card printed.', [
            'type' => 'teacher', 'id' => $teacher->teacher_id,
        ]);

        $expiry = $this->expiryIso();

        return view('id-cards.teacher', $this->cardData([
            'teacher' => $teacher,
            'subjects' => IdCardEligibility::subjects($teacher),
            'contact' => $teacher->phone,
            'qrCode' => $this->qr('teacher', $teacher->teacher_id, $teacher->user?->name ?? '-', IdCardEligibility::subjects($teacher) ?: '-', $expiry),
        ]));
    }

    public function classSheet(SchoolClass $class)
    {
        $this->authorize('viewAny', Student::class);

        $students = $class->students()->with('schoolClass')->orderBy('first_name')->get();
        $ready = $students->filter(fn (Student $student) => IdCardEligibility::studentMissing($student) === []);
        $skipped = $students->filter(fn (Student $student) => IdCardEligibility::studentMissing($student) !== []);

        foreach ($ready as $student) {
            Audit::record('id_cards.printed', 'Student ID card printed in class sheet.', [
                'type' => 'student', 'id' => $student->student_id,
            ]);
        }

        $expiry = $this->expiryIso();
        $qrs = $ready->mapWithKeys(fn (Student $student) => [$student->id => $this->qr(
            'student', $student->student_id, $student->name, $student->schoolClass?->name ?? '-', $expiry
        )]);

        return view('id-cards.sheet-students', $this->cardData([
            'class' => $class, 'ready' => $ready, 'skipped' => $skipped, 'qrs' => $qrs,
        ]));
    }

    public function teacherSheet()
    {
        $this->authorize('viewAny', Teacher::class);

        $teachers = Teacher::with('user', 'classSubjects.subject')->orderBy('id')->get();
        $ready = $teachers->filter(fn (Teacher $teacher) => IdCardEligibility::teacherMissing($teacher) === []);
        $skipped = $teachers->filter(fn (Teacher $teacher) => IdCardEligibility::teacherMissing($teacher) !== []);

        foreach ($ready as $teacher) {
            Audit::record('id_cards.printed', 'Teacher ID card printed in staff sheet.', [
                'type' => 'teacher', 'id' => $teacher->teacher_id,
            ]);
        }

        $expiry = $this->expiryIso();
        $qrs = $ready->mapWithKeys(fn (Teacher $teacher) => [$teacher->id => $this->qr(
            'teacher', $teacher->teacher_id, $teacher->user?->name ?? '-', IdCardEligibility::subjects($teacher) ?: '-', $expiry
        )]);

        return view('id-cards.sheet-teachers', $this->cardData([
            'ready' => $ready, 'skipped' => $skipped, 'qrs' => $qrs,
        ]));
    }

    /** @return array<string, mixed> */
    private function cardData(array $data): array
    {
        $expiry = \Illuminate\Support\Carbon::parse($this->expiryIso());

        return array_merge([
            'schoolName' => Setting::get('school_name', config('app.name')),
            'schoolPhone' => Setting::get('school_phone'),
            'schoolAddress' => Setting::get('school_address'),
            'issued' => now()->format('j M Y'),
            'expires' => $expiry->format('j M Y'),
            'expiryIso' => $expiry->toDateString(),
        ], $data);
    }

    private function expiryIso(): string
    {
        return \Illuminate\Support\Carbon::parse(
            Setting::get('id_card_valid_until') ?: now()->addYear()->toDateString()
        )->toDateString();
    }

    /**
     * QR code carrying the signed verification URL: name, class/subjects,
     * ID number and expiry, HMAC-signed so a reprint cannot alter them.
     */
    private function qr(string $type, string $id, string $name, string $group, ?string $expiry = null): string
    {
        $url = IdCardQr::url($type, $id, $name, $group, $expiry ?? $this->expiryIso());

        $renderer = new ImageRenderer(new RendererStyle(160, 2), new SvgImageBackEnd());

        $svg = (new Writer($renderer))->writeString(
            $url,
            \BaconQrCode\Encoder\Encoder::DEFAULT_BYTE_MODE_ENCODING,
            ErrorCorrectionLevel::Q()
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}

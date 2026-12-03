<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\Fee;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_the_demo_school(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(3, SchoolClass::count());
        $this->assertSame(5, Subject::count());
        $this->assertSame(4, Teacher::count());
        $this->assertSame(30, Student::count());
        $this->assertSame(15, ClassSubject::count());
        $this->assertSame(30, Student::distinct()->count('student_id'));
        $this->assertSame(9, FeeStructure::count());
        $this->assertSame(60, Fee::count());
    }

    #[Test]
    public function it_seeds_attendance_and_payment_history(): void
    {
        $this->seed(DemoDataSeeder::class);

        $today = now()->toDateString();

        // Four school weeks of attendance, ending yesterday — today stays open
        // so the demo can run the take-attendance flow live.
        $this->assertGreaterThanOrEqual(600, Attendance::count());
        $this->assertLessThan($today, Attendance::max('date'));
        $this->assertGreaterThanOrEqual(now()->subDays(29)->toDateString(), Attendance::min('date'));
        $this->assertSame(3, Attendance::distinct()->count('status'));

        // Every third fee collected, every third half paid, the rest unpaid.
        $this->assertSame(40, FeePayment::count());
        $statuses = Fee::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $this->assertSame(20, $statuses['paid']);
        $this->assertSame(20, $statuses['partial']);
        $this->assertSame(20, $statuses['unpaid']);

        $this->assertSame(
            0,
            FeePayment::whereDate('paid_at', '>', $today)->count(),
            'Payments must be dated in the past.'
        );
    }

    #[Test]
    public function it_refuses_to_run_in_production(): void
    {
        app()->detectEnvironment(fn () => 'production');

        $this->expectException(\RuntimeException::class);

        app(DemoDataSeeder::class)->run();
    }
}

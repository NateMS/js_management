<?php

namespace Tests\Feature;

use App\Mail\CourseEndNotification;
use App\Mail\CourseReminderNotification;
use App\Models\Course;
use App\Models\CourseType;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotifyCourseParticipantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_those_registered_for_a_course_ending_today_are_asked_whether_they_took_part(): void
    {
        Mail::fake();
        $course = $this->course(now()->subDays(2), now());
        $registered = User::factory()->create();
        $signedUp = User::factory()->create();
        $course->users()->attach($registered, ['status' => 'registered']);
        $course->users()->attach($signedUp, ['status' => 'signed_up']);

        $this->artisan('courses:notify')->expectsOutput('1 Notifications sent')->assertSuccessful();

        $token = DB::table('course_user')->where('user_id', $registered->id)->value('confirmation_token');
        $this->assertNotNull($token);
        Mail::assertSent(CourseEndNotification::class, 1);
        Mail::assertSent(
            CourseEndNotification::class,
            fn (CourseEndNotification $mail) => $mail->hasTo($registered->email)
                && $mail->confirmUrl === route('email.confirm', ['token' => $token]),
        );
    }

    public function test_those_registered_for_a_course_starting_in_a_week_are_reminded(): void
    {
        Mail::fake();
        $course = $this->course(now()->addWeek(), now()->addWeek()->addDay());
        $first = User::factory()->create();
        $second = User::factory()->create();
        $course->users()->attach($first, ['status' => 'registered']);
        $course->users()->attach($second, ['status' => 'registered']);

        $this->artisan('courses:notify')->expectsOutput('2 Notifications sent')->assertSuccessful();

        Mail::assertSent(CourseReminderNotification::class, 2);
        Mail::assertNotSent(CourseEndNotification::class);
    }

    public function test_the_mails_go_out_each_afternoon_in_switzerland(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command, 'courses:notify'));

        $this->assertCount(1, $events);
        $this->assertSame('0 16 * * *', $events->first()->expression);
        $this->assertSame('Europe/Zurich', $events->first()->timezone);
    }

    public function test_no_one_can_send_them_from_outside(): void
    {
        $this->get('/notify-courses?key=')->assertNotFound();
    }

    private function course($start, $end): Course
    {
        $type = CourseType::create(['name' => 'Grundkurs', 'order' => 1]);

        return Course::create([
            'name' => 'Grundkurs Getu',
            'course_type_id' => $type->id,
            'location' => 'Widnau',
            'date_start' => $start->toDateString(),
            'date_end' => $end->toDateString(),
            'registration_deadline' => $start->copy()->subMonth()->toDateString(),
        ]);
    }
}

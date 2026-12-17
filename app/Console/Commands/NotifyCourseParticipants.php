<?php

namespace App\Console\Commands;

use App\Mail\CourseEndNotification;
use App\Mail\CourseReminderNotification;
use App\Models\Course;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * The course mails, once a day (routes/console.php): to everyone registered
 * for a course that ends today, a link to confirm they took part or say they
 * did not; to everyone registered for a course that starts in a week, a
 * reminder with who else goes.
 *
 * Run it twice on one day and the first course-end mail's links stop working:
 * each run gives every participant a new token.
 */
class NotifyCourseParticipants extends Command
{
    protected $signature = 'courses:notify';

    protected $description = 'Mail the participants of courses that end today or start in a week';

    public function handle(): int
    {
        $counter = 0;

        $courses = Course::whereDate('date_end', now()->toDateString())->get();

        foreach ($courses as $course) {
            $users = $course->users()->where('status', 'registered')->get();

            foreach ($users as $user) {
                $token = Str::random(32);
                DB::table('course_user')
                    ->where('user_id', $user->id)
                    ->where('course_id', $course->id)
                    ->update(['confirmation_token' => $token]);
                try {
                    Mail::to($user->email)->send(new CourseEndNotification($course, $token));
                    $counter++;
                } catch (\Exception $e) {
                    Log::error('Failed to send email to '.$user->email.': '.$e->getMessage());
                }
            }
        }

        $coursesInFuture = Course::whereDate('date_start', now()->addWeek()->toDateString())->get();

        foreach ($coursesInFuture as $course) {
            $users = $course->users()->where('status', 'registered')->get();

            foreach ($users as $user) {
                $otherUsers = $users->reject(fn ($item) => $item->id === $user->id);
                try {
                    Mail::to($user->email)->send(new CourseReminderNotification($course, $otherUsers));
                    $counter++;
                } catch (\Exception $e) {
                    Log::error('Failed to send email to '.$user->email.': '.$e->getMessage());
                }
            }
        }

        $this->info($counter.' Notifications sent');

        return self::SUCCESS;
    }
}

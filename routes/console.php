<?php

use Illuminate\Support\Facades\Schedule;

// The course mails, each afternoon (app/Console/Commands/NotifyCourseParticipants.php).
// In production the scheduler container runs `php artisan schedule:work`.
Schedule::command('courses:notify')->dailyAt('16:00')->timezone('Europe/Zurich');

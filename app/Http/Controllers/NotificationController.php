<?php

namespace App\Http\Controllers;

use DB;

/**
 * The links in the course-end mail (php artisan courses:notify): the
 * participant took part, or did not.
 */
class NotificationController extends Controller
{
    public function confirm($token)
    {
        $record = DB::table('course_user')->where('confirmation_token', $token)->first();

        if (!$record) {
            return view('courses.confirm', ['message' => 'Die Bestätigung konnte nicht erfolgreich gespeichert werden. Bitte überprüfe den Link oder melde dich an, um die Kursteilnahme zu bestätigen.']);
        }

        DB::table('course_user')
            ->where('id', $record->id)
            ->update(['status' => 'attended', 'completed_at' => now(), 'confirmation_token' => null]);

        return view('courses.confirm', ['message' => 'Du hast deine Teilnahme an diesem Kurs bestätigt. Besten Dank.']);

    }

    public function cancel($token)
    {

        $record = DB::table('course_user')->where('confirmation_token', $token)->first();

        if (!$record) {
            return view('courses.confirm', ['message' => 'Die Bestätigung konnte nicht erfolgreich gespeichert werden. Bitte überprüfe den Link oder melde dich an, um die Kursteilnahme zu bestätigen.']);
        }

        DB::table('course_user')
            ->where('id', $record->id)
            ->update(['status' => 'cancelled', 'cancelled_at' => now(), 'confirmation_token' => null]);

        return  view('courses.confirm', ['message' => 'Danke für deine Bestätigung. Du hast an diesem Kurs nicht teilgenommen.']);
    }
}

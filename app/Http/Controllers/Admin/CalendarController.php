<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ContentCalendar;

/**
 * 🗓️ Content Calendar — agle 7 din: Instagram / YouTube / Facebook par kab kya jaayega,
 * kaunse slot khaali hain, aur content kitne din ka bacha hai. Har user ko apna.
 */
class CalendarController extends Controller
{
    public function index()
    {
        return view('admin.calendar.index', ContentCalendar::build(auth()->id()));
    }
}

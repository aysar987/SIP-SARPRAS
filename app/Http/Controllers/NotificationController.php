<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** F-07 Notifikasi in-app. */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->appNotifications()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function readAll(Request $request)
    {
        \App\Models\AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}

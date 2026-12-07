<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\BroadcastNotificationRequest;
use App\Models\SmsNotification;
use App\Services\NotificationService;
use App\Services\SchoolClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $service,
        private readonly SchoolClassService $classService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $notifications = $this->service->paginateForUser(
            $user,
            $request->only(['is_read', 'type']),
        );
        $unreadCount = $this->service->unreadCount($user);
        $classes = $this->classService->scopedQuery($user)->with('academicYear')->orderBy('code')->get();

        return view('pages.notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'classes' => $classes,
            'isAdmin' => $user->role === UserRole::ADMIN,
        ]);
    }

    public function markRead(Request $request, SmsNotification $notification): RedirectResponse
    {
        $this->service->markAsRead($request->user(), $notification);

        return back()->with('success', 'បានសម្គាល់ថាបានអាន');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $count = $this->service->markAllAsRead($request->user());

        return back()->with('success', "បានសម្គាល់សារចំនួន {$count} ថាបានអានទាំងអស់");
    }

    public function broadcast(BroadcastNotificationRequest $request): RedirectResponse
    {
        $sent = $this->service->broadcast($request->user(), $request->validated());

        return redirect()
            ->route('notifications.index')
            ->with('success', "បានផ្ញើសារជូនដំណឹងទៅអ្នកទទួលចំនួន {$sent} នាក់ដោយជោគជ័យ");
    }
}

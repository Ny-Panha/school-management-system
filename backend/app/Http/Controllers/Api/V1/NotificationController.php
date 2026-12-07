<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BroadcastNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Models\SmsNotification;
use App\Services\NotificationService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $service) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $filters = [
            'is_read' => $request->input('is_read') ?? $request->input('isRead'),
            'type' => $request->input('type'),
        ];

        $paginator = $this->service->paginateForUser(
            $user,
            $filters,
            ApiPagination::limit($request),
        );
        $unreadCount = $this->service->unreadCount($user);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => NotificationResource::collection($paginator->items())->resolve($request),
            'meta' => [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'total' => $paginator->total(),
                'totalPages' => $paginator->lastPage(),
                'unreadCount' => $unreadCount,
            ],
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markRead(Request $request, SmsNotification $notification): JsonResponse
    {
        $updated = $this->service->markAsRead($request->user(), $notification);

        return ApiResponse::success(
            (new NotificationResource($updated))->resolve($request),
            'បានសម្គាល់ថាបានអាន',
        );
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $count = $this->service->markAllAsRead($request->user());

        return ApiResponse::success(
            ['updatedCount' => $count],
            "បានសម្គាល់សារចំនួន {$count} ថាបានអានទាំងអស់",
        );
    }

    public function broadcast(BroadcastNotificationRequest $request): JsonResponse
    {
        $sent = $this->service->broadcast($request->user(), $request->validated());

        return ApiResponse::success(
            ['sentCount' => $sent],
            "បានផ្ញើសារជូនដំណឹងទៅអ្នកទទួលចំនួន {$sent} នាក់ដោយជោគជ័យ",
            201,
        );
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\MessageServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(
        private readonly MessageServiceInterface $messageService
    ) {}

    /**
     * Get paginated list of sent messages
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->integer('per_page', 15);
        $messages = $this->messageService->getSentMessages($perPage);

        return MessageResource::collection($messages)
            ->response()
            ->setStatusCode(200);
    }
}

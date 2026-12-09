<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreLeadRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class LeadController extends Controller
{
    /**
     * Приём заявки с подключённого сайта.
     */
    public function store(StoreLeadRequest $request): JsonResponse
    {
        $lead = $request->site()->leads()->create([
            ...$request->safe()->only(['name', 'email', 'phone']),
            // Весь входящий JSON, включая дополнительные поля формы
            'payload' => $request->isJson() ? $request->json()->all() : $request->post(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent() ? Str::limit($request->userAgent(), 255, '') : null,
        ]);

        return response()->json([
            'status' => 'ok',
            'id' => $lead->id,
        ], JsonResponse::HTTP_CREATED);
    }
}

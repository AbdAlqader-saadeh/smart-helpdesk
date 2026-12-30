<?php

use App\Http\Controllers\AiAutomationController;
use App\Http\Controllers\AiUsageController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AssistantConversationController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\CustomRoleController;
use App\Http\Controllers\InboundController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\KnowledgeArticleController;
use App\Http\Controllers\McpTokenController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TicketAgentController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketReplyController;
use App\Http\Controllers\TranscriptionController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WidgetController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require __DIR__.'/features.php';

// Called by mail providers, Telegram and WhatsApp; authenticated by the secret URL.
Route::middleware('throttle:inbound')->group(function (): void {
    Route::get('/inbound/{token}', [InboundController::class, 'verify']);
    Route::post('/inbound/{token}', [InboundController::class, 'receive']);
});

// Anonymous visitors of the embedded widget.
Route::middleware('throttle:widget')->group(function (): void {
    Route::post('/widget/{key}/ask', [WidgetController::class, 'ask']);
    Route::post('/widget/{key}/messages', [WidgetController::class, 'message']);
});

Route::middleware(['throttle:api', 'mcp.reject'])->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:register');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');

    Route::middleware('throttle:register')->group(function (): void {
        Route::post('/invitations/accept', [InvitationController::class, 'accept']);
        Route::post('/forgot-password', [PasswordResetController::class, 'request']);
        Route::post('/reset-password', [PasswordResetController::class, 'reset']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/user', function (Request $request) {
            $user = $request->user();

            return $user->load('organization:id,name,slug')->toArray() + ['permissions' => $user->permissions()];
        });

        Route::get('/assistant/conversation', [AssistantConversationController::class, 'latest']);
        Route::post('/assistant/stream', [AssistantConversationController::class, 'stream'])
            ->middleware('throttle:assistant');

        Route::post('/assistant/ask', [AssistantController::class, 'ask'])
            ->middleware('throttle:assistant')
            ->name('assistant.ask');

        Route::apiResource('knowledge-articles', KnowledgeArticleController::class);

        Route::get('/tickets/{ticket}/similar', [TicketController::class, 'similar'])
            ->name('tickets.similar');

        Route::post('/tickets/{ticket}/summarize', [TicketController::class, 'summarize'])
            ->middleware('throttle:summarize')
            ->name('tickets.summarize');

        Route::scopeBindings()->group(function (): void {
            Route::get('/tickets/{ticket}/attachments', [TicketAttachmentController::class, 'index']);
            Route::post('/tickets/{ticket}/attachments', [TicketAttachmentController::class, 'store']);
            Route::get('/tickets/{ticket}/attachments/{attachment}', [TicketAttachmentController::class, 'show']);
            Route::delete('/tickets/{ticket}/attachments/{attachment}', [TicketAttachmentController::class, 'destroy']);
            Route::get('/tickets/{ticket}/replies', [TicketReplyController::class, 'index'])
                ->name('tickets.replies.index');
            Route::post('/tickets/{ticket}/replies', [TicketReplyController::class, 'store'])
                ->name('tickets.replies.store');
            Route::delete('/tickets/{ticket}/replies/{reply}', [TicketReplyController::class, 'destroy'])
                ->name('tickets.replies.destroy');
        });

        Route::get('/tickets/{ticket}/agent', [TicketAgentController::class, 'show']);
        Route::post('/tickets/{ticket}/agent', [TicketAgentController::class, 'store'])->middleware('throttle:summarize');
        Route::post('/tickets/{ticket}/agent/actions/{action}/approve', [TicketAgentController::class, 'approve'])->whereNumber('action');
        Route::post('/tickets/{ticket}/agent/actions/{action}/reject', [TicketAgentController::class, 'reject'])->whereNumber('action');

        Route::post('/tickets/{ticket}/rating', [TicketController::class, 'rate']);

        Route::get('/ai-automation', [AiAutomationController::class, 'show']);
        Route::put('/ai-automation', [AiAutomationController::class, 'update']);
        Route::post('/tickets/{ticket}/auto-reply', [AiAutomationController::class, 'feedback']);
        Route::get('/tickets/{ticket}/quality-score', [AiAutomationController::class, 'qualityScore']);

        Route::get('/tickets/stats', [TicketController::class, 'stats']);
        Route::apiResource('tickets', TicketController::class);

        Route::middleware('throttle:register')->group(function (): void {
            Route::post('/two-factor', [TwoFactorController::class, 'store']);
            Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm']);
            Route::delete('/two-factor', [TwoFactorController::class, 'destroy']);
        });

        Route::apiResource('webhooks', WebhookController::class)->only(['index', 'store', 'destroy'])->whereNumber('webhook');

        Route::get('/channels', [ChannelController::class, 'index']);
        Route::put('/channels/{type}', [ChannelController::class, 'update']);
        Route::delete('/channels/{type}', [ChannelController::class, 'destroy']);

        Route::post('/transcribe', [TranscriptionController::class, 'store'])->middleware('throttle:assistant');

        Route::get('/analytics', [AnalyticsController::class, 'index']);
        Route::get('/custom-roles', [CustomRoleController::class, 'index']);
        Route::post('/custom-roles', [CustomRoleController::class, 'store']);
        Route::delete('/custom-roles/{role}', [CustomRoleController::class, 'destroy']);
        Route::put('/users/{user}/custom-role', [CustomRoleController::class, 'assign']);

        Route::get('/sso', [SsoController::class, 'show']);
        Route::put('/sso', [SsoController::class, 'update']);
        Route::delete('/sso', [SsoController::class, 'destroy']);

        Route::get('/ai-usage', [AiUsageController::class, 'index']);
        Route::post('/mcp-tokens', [McpTokenController::class, 'store'])->middleware('throttle:register');
        Route::delete('/mcp-tokens', [McpTokenController::class, 'destroy']);

        Route::get('/users', [UserController::class, 'index']);
        Route::patch('/users/{user}', [UserController::class, 'update'])->whereNumber('user');
        Route::apiResource('invitations', InvitationController::class)->only(['index', 'store', 'destroy'])->whereNumber('invitation');

        require __DIR__.'/api_staff_tools.php';

        Route::get('/staff', [TeamController::class, 'staff']);
        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::get('/tickets/{ticket}/history', [AuditLogController::class, 'ticket']);
        Route::apiResource('teams', TeamController::class)->only(['index', 'store', 'destroy']);
        Route::post('/teams/{team}/members', [TeamController::class, 'addMember']);
        Route::delete('/teams/{team}/members/{user}', [TeamController::class, 'removeMember'])->whereNumber('user');
    });
});

require __DIR__.'/admin_ops.php';

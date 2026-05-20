<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ticket\ListAuditLogsRequest;
use App\Http\Requests\Ticket\ListTicketsRequest;
use App\Http\Requests\Ticket\ResolveTicketRequest;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketStatusRequest;
use App\Models\SystemRecord;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(
        private TicketService $ticketService,
    ) {
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $this->ticketService->create($request->user(), $request->validated());

        return $this->created([
            'ticket' => $ticket,
        ], 'Ticket created successfully.');
    }

    public function index(ListTicketsRequest $request): JsonResponse
    {
        $tickets = $this->ticketService->list($request->user(), $request->validated());

        return $this->success([
            'items' => $tickets->items(),
            'pagination' => [
                'current_page' => $tickets->currentPage(),
                'per_page' => $tickets->perPage(),
                'total' => $tickets->total(),
                'last_page' => $tickets->lastPage(),
            ],
        ], 'Tickets loaded successfully.');
    }

    public function show(Request $request, SystemRecord $ticket): JsonResponse
    {
        $ticket = $this->ticketService->show($request->user(), $ticket);

        return $this->success([
            'ticket' => $ticket,
        ], 'Ticket loaded successfully.');
    }

    public function updateStatus(UpdateTicketStatusRequest $request, SystemRecord $ticket): JsonResponse
    {
        $ticket = $this->ticketService->updateStatus(
            $request->user(),
            $ticket,
            $request->validated('status'),
        );

        return $this->success([
            'ticket' => $ticket,
        ], 'Ticket status updated successfully.');
    }

    public function resolve(ResolveTicketRequest $request, SystemRecord $ticket): JsonResponse
    {
        $ticket = $this->ticketService->resolve($request->user(), $ticket, $request->validated());

        return $this->success([
            'ticket' => $ticket,
        ], 'Ticket resolved successfully.');
    }

    public function auditLogs(ListAuditLogsRequest $request): JsonResponse
    {
        $logs = $this->ticketService->listAuditLogs($request->user(), $request->validated());

        return $this->success([
            'items' => $logs->items(),
            'pagination' => [
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
                'last_page' => $logs->lastPage(),
            ],
        ], 'Audit logs loaded successfully.');
    }
}

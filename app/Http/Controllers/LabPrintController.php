<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLabPrintRequest;
use App\Models\LabPrint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class LabPrintController extends Controller
{
    public function create(): Response
    {
        return response()->view('lab-prints.create', [
            'requestId' => (string) Str::uuid(),
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * A double click or a retry from the same browser should produce one ticket.
     * The database enforces uniqueness even if both requests arrive together.
     */
    public function store(StoreLabPrintRequest $request): RedirectResponse
    {
        $session = $request->session();
        $requestKey = hash('sha256', $session->getId().'|'.$request->validated('request_id'));

        $ticket = LabPrint::query()->firstOrCreate(
            ['request_key' => $requestKey],
            [
                ...$request->safe()->only(['name', 'report', 'copies']),
                'code' => LabPrint::newCode(),
                'discount_percent' => config('lab_prints.discount_percent'),
                'expires_at' => now()->addDays(config('lab_prints.valid_days')),
            ],
        );

        $session->put('lab_print_id', $ticket->id);

        return to_route('lab-prints.ticket');
    }

    /** Get the latest ticket from this session only. No student details go in the URL. */
    public function show(Request $request): Response|RedirectResponse
    {
        $ticket = LabPrint::query()->find($request->session()->get('lab_print_id'));

        if (! $ticket) {
            $request->session()->forget('lab_print_id');

            return to_route('lab-prints.create');
        }

        return response()->view('lab-prints.ticket', [
            'ticket' => $ticket,
            'status' => $ticket->status(),
        ])->header('Cache-Control', 'private, no-store');
    }
}

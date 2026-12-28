<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckLabPrintRequest;
use App\Http\Requests\ImportLabPrintRequest;
use App\Models\LabPrint;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrintDeskController extends Controller
{
    public function index(Request $request): View
    {
        $filters = ['active' => 'Active', 'ready' => 'Ready', 'paid' => 'Paid', 'expired' => 'Expired'];
        $filter = $request->query('filter');
        if (! is_string($filter) || ! isset($filters[$filter])) {
            $filter = 'active';
        }
        $term = $request->query('q');
        $search = is_string($term) ? mb_substr(trim($term), 0, 100) : '';

        $bookings = match ($filter) {
            'ready' => $this->activeBookings()->whereNotNull('ready_at')->latest('ready_at'),
            'paid' => LabPrint::query()->whereNotNull('redeemed_at')->latest('redeemed_at'),
            'expired' => LabPrint::query()->whereNull('redeemed_at')->where('expires_at', '<=', now())->latest('expires_at'),
            default => $this->activeBookings(),
        };

        if ($search !== '') {
            $bookings->whereAny(['name', 'report'], 'like', '%'.$search.'%');
        }

        $tickets = $bookings->latest('id')->paginate(10)
            ->appends(['filter' => $filter, 'q' => $search])->fragment('bookings');

        return view('lab-prints.desk', [
            'filters' => $filters,
            'filter' => $filter,
            'search' => $search,
            'tickets' => $tickets,
            'summary' => $this->summary(),
        ]);
    }

    /** @return Builder<LabPrint> */
    private function activeBookings(): Builder
    {
        return LabPrint::query()->whereNull('redeemed_at')->where('expires_at', '>', now());
    }

    /**
     * A school day starts at midnight in Nepal. The database stores UTC times.
     * Sum each order in paisa using the discount that was issued on its ticket.
     *
     * @return array{active: int, copies: int, paid: int, collected: string}
     */
    private function summary(): array
    {
        $active = $this->activeBookings()->toBase()
            ->selectRaw('COUNT(*) AS orders, SUM(CASE WHEN ready_at IS NULL THEN copies ELSE 0 END) AS remaining')
            ->first();

        $start = now('Asia/Kathmandu')->startOfDay()->utc();
        $paid = LabPrint::query()->where('redeemed_at', '>=', $start)
            ->where('redeemed_at', '<', $start->copy()->addDay())
            ->toBase()
            ->selectRaw('COUNT(*) AS orders, SUM(price_rupees * (100 - discount_percent)) AS paisa')
            ->first();

        return [
            'active' => (int) $active->orders,
            'copies' => (int) $active->remaining,
            'paid' => (int) $paid->orders,
            'collected' => number_format((int) $paid->paisa / 100, 2),
        ];
    }

    /**
     * Import a walk-in ticket or an earlier manual request into this desk.
     * Reusing a code must never replace an existing booking or payment.
     */
    public function import(ImportLabPrintRequest $request): RedirectResponse
    {
        $walkIn = $request->input('source') === 'in-person';
        $code = $request->validated('code');
        $ticket = LabPrint::query()->firstOrCreate(
            ['code' => $code],
            [
                ...$request->safe()->only(['name', 'report', 'copies']),
                'request_key' => hash('sha256', 'import|'.$code),
                'discount_percent' => config('lab_prints.discount_percent'),
                'expires_at' => $request->validated('expires_at') ?? now()->addDays(config('lab_prints.valid_days')),
            ],
        );

        if (! $ticket->wasRecentlyCreated) {
            return to_route('lab-prints.desk')->withErrors([
                $walkIn ? 'code' : 'message' => 'That code is already on file. The original booking has not changed.',
            ], $walkIn ? 'walkIn' : 'import')->withInput();
        }

        if ($walkIn) {
            return to_route('lab-prints.desk')
                ->with('success', "Added {$ticket->name}. Check the name and code before taking payment.")
                ->withInput(['code' => $ticket->displayCode(), 'name' => $ticket->name]);
        }

        return to_route('lab-prints.desk')
            ->with('success', "Added {$ticket->name} to the queue. Reply to confirm their pickup.");
    }

    /** The signed-in browser opens this private snapshot with a separate password. */
    public function records(): JsonResponse
    {
        $snapshot = Storage::disk('local')->get('lab-prints/print-lab.enc');
        if (! is_string($snapshot) || ! str_starts_with($snapshot, 'PL1.')) {
            return response()->json(['error' => 'No private snapshot is configured.'], 404);
        }

        return response()->json(['snapshot' => $snapshot]);
    }

    /** Printing is separate from collecting the payment at pickup. */
    public function markReady(int $id): RedirectResponse
    {
        $updated = $this->activeBookings()->whereKey($id)->whereNull('ready_at')->update(['ready_at' => now()]);

        return $this->readinessResult($updated, 'Print marked ready for pickup.');
    }

    public function undoReady(int $id): RedirectResponse
    {
        $updated = $this->activeBookings()->whereKey($id)->whereNotNull('ready_at')->update(['ready_at' => null]);

        return $this->readinessResult($updated, 'Print moved back to the queue.');
    }

    private function readinessResult(int $updated, string $message): RedirectResponse
    {
        if ($updated !== 1) {
            return to_route('lab-prints.desk')->withErrors(['booking' => 'This booking changed or expired. Check the updated list.']);
        }

        return back(fallback: route('lab-prints.desk'))->with('success', $message);
    }

    /** Owners may reprint a receipt only after the ticket has been redeemed. */
    public function receipt(int $id): View
    {
        $ticket = LabPrint::query()->whereNotNull('redeemed_at')->findOrFail($id);

        return view('lab-prints.ticket', [
            'ticket' => $ticket,
            'status' => $ticket->status(),
            'owner' => true,
        ]);
    }

    /** Match the complete pair. Ignore differences in case and spacing, never a partial name. */
    private function matchingTicket(CheckLabPrintRequest $request): ?LabPrint
    {
        $ticket = LabPrint::query()->where('code', $request->validated('code'))->first();
        if (! $ticket || Str::lower(Str::squish($ticket->name)) !== Str::lower(Str::squish($request->validated('name')))) {
            return null;
        }

        return $ticket;
    }

    /** Checking a ticket does not reserve it or collect payment. */
    public function verify(CheckLabPrintRequest $request): View|RedirectResponse
    {
        $ticket = $this->matchingTicket($request);

        if (! $ticket || $ticket->status() !== 'Active') {
            $message = match ($ticket?->status()) {
                'Expired' => 'This ticket has expired. Ask the student to book again.',
                'Redeemed' => 'This ticket has already been redeemed.',
                default => 'No matching ticket. Check the full name and code.',
            };

            return to_route('lab-prints.desk')->withErrors(['code' => $message])->withInput();
        }

        $price = $request->filled('price') ? $request->integer('price') : null;

        return view('lab-prints.verify', [
            'ticket' => $ticket,
            'price' => $price,
            'totals' => $price === null ? null : $ticket->totals($price),
        ]);
    }

    /**
     * Check eligibility and mark the ticket used in one database update.
     * If two devices confirm at once, only the first can succeed.
     */
    public function redeem(CheckLabPrintRequest $request): RedirectResponse
    {
        $price = $request->integer('price');
        $ticket = $this->matchingTicket($request);
        if (! $ticket) {
            return to_route('lab-prints.desk')->withErrors(['code' => 'No matching ticket. Check the full name and code.']);
        }

        $now = now();
        $updated = $this->activeBookings()
            ->whereKey($ticket->id)
            ->where('code', $ticket->code)
            ->where('name', $ticket->name)
            ->update(['price_rupees' => $price, 'redeemed_at' => $now]);

        if ($updated !== 1) {
            return to_route('lab-prints.desk')->withErrors(['code' => 'Ticket missing, expired or already redeemed.']);
        }

        $due = $ticket->totals($price)['due'];

        return to_route('lab-prints.desk')
            ->with('success', "Ticket redeemed for {$ticket->name}. Paid Rs. {$due}.")
            ->with('receipt_id', $ticket->id);
    }
}

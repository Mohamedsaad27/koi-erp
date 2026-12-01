<?php

namespace App\Modules\Finance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Models\JournalLine;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Read-only ledger views. Journals are created only by PostJournal.
 */
class JournalEntryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', JournalEntry::class);

        // Whitelisted filters only (number search, business date range).
        $search = Str::limit(trim((string) $request->query('q', '')), 30, '');
        $from = $this->parseDate($request->query('from'));
        $to = $this->parseDate($request->query('to'));

        $entries = JournalEntry::query()
            ->select(['id', 'number', 'source_type', 'posting_purpose', 'business_date', 'status', 'reversal_of_id', 'description', 'posted_at'])
            ->withSum('lines as total_debit', 'debit')
            ->withExists('reversedBy')
            ->when($search !== '', fn ($query) => $query->where('number', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($from, fn ($query) => $query->whereDate('business_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('business_date', '<=', $to))
            ->orderByDesc('business_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('finance::journals.index', [
            'entries' => $entries,
            'search' => $search,
            'from' => $from,
            'to' => $to,
            'filtered' => $search !== '' || $from !== null || $to !== null,
        ]);
    }

    public function show(JournalEntry $journalEntry): View
    {
        Gate::authorize('view', $journalEntry);

        $journalEntry->load([
            'lines.account:id,code,name_ar',
            'reversalOf:id,number',
            'reversedBy:id,number,reversal_of_id',
            'actor:id,name',
        ]);

        return view('finance::journals.show', [
            'entry' => $journalEntry,
            'totalDebit' => Decimal::money(Decimal::sum($journalEntry->lines->map(fn (JournalLine $line) => $line->debit))),
            'totalCredit' => Decimal::money(Decimal::sum($journalEntry->lines->map(fn (JournalLine $line) => $line->credit))),
        ]);
    }

    private function parseDate(mixed $value): ?string
    {
        return CalendarDate::isValid($value) ? $value : null;
    }
}

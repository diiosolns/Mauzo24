<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Platform\PaymentStatement;
use App\Models\Platform\PaymentStatementLine as Line;
use App\Services\Payments\StatementReconciler;
use App\Services\Platform\PlatformAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Platform → Payments → Statements: reconcile recorded payments against provider statements. */
class PaymentStatementController extends Controller
{
    public function __construct(private StatementReconciler $reconciler, private PlatformAccess $access) {}

    public function index(Request $request)
    {
        return view('platform.payments.statements.index', [
            'statements' => PaymentStatement::with('uploader')->latest('id')->paginate(20),
            'canVerify' => $this->access->can($request->user(), 'payments.verify'),
        ]);
    }

    public function template()
    {
        return response(StatementReconciler::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="mauzo24-payment-statement-template.csv"',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'provider' => ['required', Rule::in(array_keys(config('platform.payment_providers')))],
            'file' => ['required', 'file', 'max:2048', 'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel,text/x-csv,application/octet-stream'],
        ]);
        try {
            $statement = $this->reconciler->import($request->file('file'), $data['provider'], $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('platform.payments.statements.show', $statement)
            ->with('success', __('Statement imported: :v1 line(s) checked against recorded payments.', ['v1' => $statement->line_count]));
    }

    public function show(Request $request, PaymentStatement $statement)
    {
        $filter = $request->query('status');
        $lines = $statement->lines()->with('payment.business', 'payment.invoice')
            ->when(array_key_exists((string) $filter, Line::STATUSES), fn ($q) => $q->where('status', $filter))
            ->paginate(50)->withQueryString();

        return view('platform.payments.statements.show', [
            'statement' => $statement->load('uploader', 'confirmer'),
            'lines' => $lines,
            'counts' => $statement->counts(),
            'filter' => $filter,
            'pendingMatched' => $statement->lines()->where('status', Line::MATCHED)->whereHas('payment', fn ($q) => $q->where('status', 'pending'))->count(),
            'missing' => $this->reconciler->missingFromStatement($statement),
            'canVerify' => $this->access->can($request->user(), 'payments.verify'),
            'canRecord' => $this->access->can($request->user(), 'payments.record'),
        ]);
    }

    public function confirm(Request $request, PaymentStatement $statement)
    {
        try {
            $r = $this->reconciler->confirm($statement, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        $msg = __('Statement confirmed: :v1 payment(s) verified, :v2 applied to invoices, :v3 were already verified.', ['v1' => $r['verified'], 'v2' => $r['allocated'], 'v3' => $r['already_verified']]);

        return back()->with($r['failed'] ? 'error' : 'success', $r['failed'] ? $msg.' '.__('Not completed:').' '.implode('; ', $r['failed']) : $msg);
    }

    public function rematch(PaymentStatement $statement)
    {
        try {
            $n = $this->reconciler->rematch($statement);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Matching re-run: :v1 line(s) changed.', ['v1' => $n]));
    }

    public function link(Request $request, PaymentStatement $statement, Line $line)
    {
        abort_unless($line->payment_statement_id === $statement->id, 404);
        $data = $request->validate(['payment_reference' => 'required|string|max:100']);
        try {
            $this->reconciler->linkManually($line, $data['payment_reference'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Line :v1 linked: :v2.', ['v1' => $line->line_no, 'v2' => $line->statusLabel()]));
    }

    public function ignore(Request $request, PaymentStatement $statement, Line $line)
    {
        abort_unless($line->payment_statement_id === $statement->id, 404);
        $data = $request->validate(['reason' => 'required|string|max:255']);
        try {
            $this->reconciler->ignore($line, $data['reason'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Line :v1 ignored.', ['v1' => $line->line_no]));
    }
}

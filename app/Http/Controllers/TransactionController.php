<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LedgerDirection;
use App\Models\LedgerTransaction;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Displays filterable account ledger statements (Mutasi Rekening) and exports CSV statements.
 */
final class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $accounts = $user->bankAccounts()->get();

        $filters = [
            'account_id' => $request->query('account_id'),
            'direction' => (string) $request->query('direction', 'all'),
            'search' => trim((string) $request->query('search', '')),
        ];

        $query = $this->filteredQuery($user, $filters);

        $filteredCredits = (int) (clone $query)->where('direction', LedgerDirection::Credit)->sum('amount');
        $filteredDebits = (int) (clone $query)->where('direction', LedgerDirection::Debit)->sum('amount');

        $transactions = $query
            ->with(['bankAccount', 'transfer'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('banking.transactions', [
            'user' => $user,
            'accounts' => $accounts,
            'transactions' => $transactions,
            'filters' => $filters,
            'filteredCredits' => $filteredCredits,
            'filteredDebits' => $filteredDebits,
            'masked' => $user->privacy_shield,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = [
            'account_id' => $request->query('account_id'),
            'direction' => (string) $request->query('direction', 'all'),
            'search' => trim((string) $request->query('search', '')),
        ];

        $rows = $this->filteredQuery($user, $filters)
            ->with('bankAccount')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();

        $filename = 'bank-soniczk-ledger-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Occurred At',
                'Reference',
                'Account Number',
                'Direction',
                'Category',
                'Counterparty',
                'Counterparty Bank',
                'Counterparty Account',
                'Amount (IDR)',
                'Balance After (IDR)',
                'Description',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->occurred_at?->toIso8601String(),
                    $row->reference_code,
                    $row->bankAccount?->account_number,
                    $row->direction->value,
                    $row->category->value,
                    $row->counterparty_name,
                    $row->counterparty_bank,
                    $row->counterparty_account,
                    $row->amount,
                    $row->balance_after,
                    $row->description,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array{account_id: mixed, direction: string, search: string}  $filters
     * @return Builder<LedgerTransaction>
     */
    private function filteredQuery(User $user, array $filters): Builder
    {
        $accountIds = $user->bankAccounts()->pluck('id');

        $query = LedgerTransaction::query()->whereIn('bank_account_id', $accountIds);

        if (filled($filters['account_id']) && $accountIds->contains((int) $filters['account_id'])) {
            $query->where('bank_account_id', (int) $filters['account_id']);
        }

        if (in_array($filters['direction'], [LedgerDirection::Credit->value, LedgerDirection::Debit->value], true)) {
            $query->where('direction', $filters['direction']);
        }

        if ($filters['search'] !== '') {
            $term = '%'.$filters['search'].'%';
            $query->where(function (Builder $sub) use ($term): void {
                $sub->where('counterparty_name', 'like', $term)
                    ->orWhere('reference_code', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('counterparty_account', 'like', $term);
            });
        }

        return $query;
    }
}

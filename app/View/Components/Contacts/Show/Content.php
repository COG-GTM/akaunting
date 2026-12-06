<?php

namespace App\View\Components\Contacts\Show;

use App\Utilities\Date;
use App\Abstracts\View\Components\Contacts\Show as Component;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\Paginator;
use Illuminate\Pagination\LengthAwarePaginator;

class Content extends Component
{
    public $counts;

    public $summary_amounts;

    public $transactions;

    public $documents;

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|string
     */
    public function render()
    {
        $totals = [
            'paid' => 0,
            'open' => 0,
            'overdue' => 0,
        ];

        $this->counts = [];

        // Handle documents
        $docs = $this->contact->isCustomer() ? 'invoices' : 'bills';

        // The summary below needs every document's transactions. Items and totals are only
        // rendered for the current page, so they are eager loaded for that page only.
        // last_history stays on the full query: it orders by created_at alone, and which of two
        // histories with the same created_at wins depends on the query's id list.
        $this->documents = $this->contact->$docs()
            ->with(['transactions', 'transactions.currency', 'contact', 'last_history'])
            ->get();

        $documents_page = $this->paginate($this->documents->sortByDesc('issued_at'));
        $documents_page->getCollection()->load(['items', 'totals']);

        $this->counts['documents'] = $this->documents->count();

        $today = Date::today()->toDateString();

        foreach ($this->documents as $item) {
            // Already in transactions
            if ($item->status == 'paid' || $item->status == 'cancelled') {
                continue;
            }

            $transactions = 0;

            foreach ($item->transactions as $transaction) {
                $transactions += $transaction->getAmountConvertedToDefault();
            }

            // Check if it's open or overdue invoice
            if ($item->due_at > $today) {
                $totals['open'] += $item->getAmountConvertedToDefault() - $transactions;
            } else {
                $totals['overdue'] += $item->getAmountConvertedToDefault() - $transactions;
            }
        }

        // Handle payments - the paid total needs every transaction; the rendered relations
        // are eager loaded for the current page only.
        // Loads run in the same order as eager loading all of them on the query.
        $this->transactions = $this->contact->transactions()->get();

        $transactions_page = $this->paginate($this->transactions->sortByDesc('paid_at'));
        $transactions_page->getCollection()->load(['account', 'category']);
        $this->transactions->load('currency');
        $transactions_page->getCollection()->load(['contact', 'document', 'recurring']);

        $this->counts['transactions'] = $this->transactions->count();

        // Prepare data
        $this->transactions->each(function ($item) use (&$totals) {
            $totals['paid'] += $item->getAmountConvertedToDefault();
        });

        $open_amount = money($totals['open']);
        $overdue_amount = money($totals['overdue']);
        $paid_amount = money($totals['paid']);

        $summary_amounts = [
            'open_exact'            => $open_amount->format(),
            'open_for_humans'       => $open_amount->formatForHumans(),
            'overdue_exact'         => $overdue_amount->format(),
            'overdue_for_humans'    => $overdue_amount->formatForHumans(),
            'paid_exact'            => $paid_amount->format(),
            'paid_for_humans'       => $paid_amount->formatForHumans(),
        ];

        $this->summary_amounts = $summary_amounts;

        $this->transactions = $transactions_page;
        $this->documents = $documents_page;

        return view('components.contacts.show.content');
    }

    /**
     * Generate a pagination collection.
     *
     * @param array|Collection $items
     * @param int $perPage
     * @param int $page
     * @param array $options
     *
     * @return LengthAwarePaginator
     */
    public function paginate($items, $perPage = null, $page = null, $options = [])
    {
        $perPage = $perPage ?: (int) request('limit', setting('default.list_limit', '25'));

        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);

        $items = $items instanceof Collection ? $items : Collection::make($items);

        return new LengthAwarePaginator($items->forPage($page, $perPage), $items->count(), $perPage, $page, $options);
    }
}

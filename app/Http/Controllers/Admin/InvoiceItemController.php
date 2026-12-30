<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInvoiceItemRequest;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\Billing\InvoiceService;
use Illuminate\Support\Facades\Auth;

class InvoiceItemController extends Controller
{
    public function store(
        StoreInvoiceItemRequest $request,
        Invoice $invoice,
        InvoiceService $invoiceService,
    ) {
        $this->authorize('update', $invoice);

        abort_unless($invoice->isEditable(), 403);

        $invoiceService->addItem(
            $invoice,
            $request->validated(),
        );

        activity()
            ->causedBy(Auth::user())
            ->performedOn($invoice)
            ->event('item_added')
            ->log('Invoice item added');

        return back()->with(
            'success',
            'Invoice item added successfully.'
        );
    }

    public function destroy(
        InvoiceItem $invoiceItem,
        InvoiceService $invoiceService,
    ) {
        $invoice = $invoiceItem->invoice;

        $this->authorize('update', $invoice);

        abort_unless($invoice->isEditable(), 403);

        $invoiceService->removeItem(
            $invoice,
            $invoiceItem->id,
        );

        activity()
            ->causedBy(Auth::user())
            ->performedOn($invoice)
            ->event('item_deleted')
            ->log('Invoice item deleted');

        return back()->with(
            'success',
            'Invoice item deleted successfully.'
        );
    }
}

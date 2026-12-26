{{-- edit one period's bill: total (a discount or a change), pay-by date, note. Buttons: [data-edit-bill="update url"] --}}
<div class="modal fade" id="billModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content" id="billForm">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-receipt text-gold me-2"></i>{{ __('Edit bill') }} · <span data-bill-title></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                @include('partials.field', ['name' => 'amount', 'label' => __('Bill total'), 'type' => 'money', 'required' => true, 'col' => 'col-md-6', 'id' => 'bc_amount'])
                @include('partials.field', ['name' => 'due_date', 'label' => __('Pay by'), 'type' => 'date', 'col' => 'col-md-6', 'id' => 'bc_due'])
                @include('partials.field', ['name' => 'note', 'label' => __('Note on the bill'), 'col' => 'col-12', 'id' => 'bc_note', 'placeholder' => __('e.g. 10% discount for early payment')])
                <div class="col-12 small text-muted" data-bill-paid></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save bill') }}</button></div>
        </form>
    </div>
</div>
@push('scripts')
<script>
(() => {
    const paidText = @json(__('Already collected: :amount. The total cannot be less than that.'));
    const fmt = n => '{{ config('crm.currency') }} ' + (+n).toLocaleString('en-IN');
    document.addEventListener('click', e => {
        const eb = e.target.closest('[data-edit-bill]');
        if (!eb) return;
        const m = document.getElementById('billModal'), f = document.getElementById('billForm');
        f.action = eb.dataset.editBill;
        m.querySelector('[data-bill-title]').textContent = eb.dataset.title;
        f.amount.value = +eb.dataset.amount; f.amount.min = +eb.dataset.paid || 0;
        f.querySelector('[name=due_date]').value = eb.dataset.dueDate || '';
        const dp = document.getElementById('bc_due_dp');
        if (dp && window.jQuery) eb.dataset.dueDate ? $(dp).datepicker('update', new Date(eb.dataset.dueDate + 'T00:00:00')) : $(dp).datepicker('clearDates');
        f.note.value = eb.dataset.note || '';
        m.querySelector('[data-bill-paid]').textContent = +eb.dataset.paid > 0 ? paidText.replace(':amount', fmt(eb.dataset.paid)) : '';
        bootstrap.Modal.getOrCreateInstance(m).show();
    });
})();
</script>
@endpush

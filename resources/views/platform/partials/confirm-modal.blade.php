{{--
  Confirmation modal for any <form data-confirm="Message">.
  Optional: data-confirm-reason="Label" adds a required textarea copied into a hidden "reason" input;
            data-confirm-tone="danger|primary".
--}}
<div class="m24-modal-backdrop" id="m24Confirm" role="dialog" aria-modal="true" aria-labelledby="m24ConfirmTitle">
    <div class="card m24-modal shadow">
        <div class="card-body">
            <h5 class="mb-2" id="m24ConfirmTitle">{{ __('Please confirm') }}</h5>
            <p class="mb-3" id="m24ConfirmText"></p>
            <div class="mb-3 d-none" id="m24ConfirmReasonWrap">
                <label class="form-label" for="m24ConfirmReason" id="m24ConfirmReasonLabel">{{ __('Reason') }}</label>
                <textarea class="form-control" id="m24ConfirmReason" rows="3" maxlength="500"></textarea>
                <div class="invalid-feedback">{{ __('A reason is required.') }}</div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light" id="m24ConfirmCancel">{{ __('Cancel') }}</button>
                <button type="button" class="btn btn-danger" id="m24ConfirmOk">{{ __('Confirm') }}</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var modal = document.getElementById('m24Confirm'), pending = null;
    var reasonWrap = document.getElementById('m24ConfirmReasonWrap'), reason = document.getElementById('m24ConfirmReason');
    function close() { modal.classList.remove('show'); pending = null; }
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;
        e.preventDefault();
        pending = form;
        document.getElementById('m24ConfirmText').textContent = form.dataset.confirm;
        var ok = document.getElementById('m24ConfirmOk');
        ok.className = 'btn btn-' + (form.dataset.confirmTone || 'danger');
        ok.textContent = form.dataset.confirmButton || @json(__('Confirm'));
        var needReason = form.hasAttribute('data-confirm-reason');
        reasonWrap.classList.toggle('d-none', !needReason);
        reason.value = ''; reason.classList.remove('is-invalid');
        document.getElementById('m24ConfirmReasonLabel').textContent = form.dataset.confirmReason || @json(__('Reason'));
        modal.classList.add('show');
        (needReason ? reason : ok).focus();
    }, true);
    document.getElementById('m24ConfirmCancel').onclick = close;
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    document.getElementById('m24ConfirmOk').onclick = function () {
        if (!pending) return;
        if (pending.hasAttribute('data-confirm-reason')) {
            if (!reason.value.trim()) { reason.classList.add('is-invalid'); return; }
            var hidden = pending.querySelector('input[name="reason"]') || Object.assign(document.createElement('input'), {type: 'hidden', name: 'reason'});
            hidden.value = reason.value.trim(); pending.appendChild(hidden);
        }
        pending.dataset.confirmed = '1';
        var f = pending; close();
        // requestSubmit fires the submit event again (skipped above) so loading indicators run.
        if (f.requestSubmit) { f.requestSubmit(); } else { f.submit(); }
    };
})();
</script>

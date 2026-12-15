{{-- Invoice dialog: shows the invoice in-page (no new tab), prints only the invoice,
     and returns to the sale create screen right after printing. --}}
<style>
    #invoiceModal { position: fixed; inset: 0; z-index: 60; display: none; align-items: flex-start; justify-content: center; overflow-y: auto; background: rgba(11,31,58,.55); backdrop-filter: blur(3px); padding: 24px 12px; }
    #invoiceModal.open { display: flex; }
    .sm-inv-dialog { width: 100%; max-width: 440px; }
    .sm-inv-dialog-actions { display: flex; gap: 10px; margin-top: 14px; }
    .sm-inv-btn { flex: 1; padding: 13px 16px; border-radius: 12px; font-weight: 800; font-size: 15px; border: none; cursor: pointer; transition: transform .08s ease, box-shadow .15s ease; }
    .sm-inv-btn:active { transform: scale(.98); }
    .sm-inv-btn-print { background: linear-gradient(135deg,#10B981,#059669); color: #fff; box-shadow: 0 8px 20px rgba(16,185,129,.35); }
    .sm-inv-btn-close { background: #fff; color: #0B1F3A; border: 2px solid #e5e7eb; }
    .sm-inv-dialog-note { text-align: center; color: rgba(255,255,255,.85); font-size: 12px; margin-top: 10px; }
    @media print {
        body.sm-printing-invoice * { visibility: hidden !important; }
        body.sm-printing-invoice #invoicePrintArea, body.sm-printing-invoice #invoicePrintArea * { visibility: visible !important; }
        body.sm-printing-invoice #invoicePrintArea { position: absolute; left: 0; top: 0; width: 100%; }
        body.sm-printing-invoice #invoiceModal { position: static; background: none; padding: 0; overflow: visible; }
        .sm-inv-dialog-actions, .sm-inv-dialog-note { display: none !important; }
        @page { margin: 6mm; }
    }
</style>

<div id="invoiceModal" role="dialog" aria-modal="true" aria-label="Sales Invoice">
    <div class="sm-inv-dialog">
        <div id="invoicePrintArea">
            <div id="invoiceContent">
                <div style="background:#fff;border-radius:14px;padding:28px;text-align:center;color:#6b7280;">Invoice load ho rahi hai…</div>
            </div>
        </div>
        <div class="sm-inv-dialog-actions">
            <button type="button" class="sm-inv-btn sm-inv-btn-close" onclick="closeInvoiceDialog()">Close</button>
            <button type="button" class="sm-inv-btn sm-inv-btn-print" id="invoicePrintBtn" onclick="printInvoice()">🖨️ Print Invoice</button>
        </div>
        <div class="sm-inv-dialog-note">Print ke baad aap foran sale create page par wapas aa jayenge.</div>
    </div>
</div>

<script>
    window.__invoicePrinted = false;

    function openInvoiceDialog(orderId, opts) {
        opts = opts || {};
        const modal = document.getElementById('invoiceModal');
        const content = document.getElementById('invoiceContent');
        if (!modal || !content) return;
        window.__invoicePrinted = false;
        content.innerHTML = '<div style="background:#fff;border-radius:14px;padding:28px;text-align:center;color:#6b7280;">Invoice load ho rahi hai…</div>';
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';

        fetch('/pos/invoice/' + orderId, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => { if (!r.ok) throw new Error('invoice fetch failed'); return r.text(); })
            .then(html => {
                content.innerHTML = html;
                // Fresh sale: show the actual cash tendered and change (wapas).
                const change = parseFloat(opts.change) || 0;
                if (change > 0) {
                    const receivedEl = content.querySelector('[data-invoice-received]');
                    const changeRow = content.querySelector('[data-invoice-change-row]');
                    const changeEl = content.querySelector('[data-invoice-change]');
                    if (receivedEl) {
                        const paid = parseFloat(receivedEl.textContent.replace(/[^0-9.]/g, '')) || 0;
                        receivedEl.textContent = 'Rs ' + (paid + change).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                    if (changeRow) changeRow.style.display = 'flex';
                    if (changeEl) changeEl.textContent = 'Rs ' + change.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
                const btn = document.getElementById('invoicePrintBtn');
                if (btn) btn.focus();
            })
            .catch(() => {
                content.innerHTML = '<div style="background:#fff;border-radius:14px;padding:28px;text-align:center;color:#dc2626;">Invoice load nahi ho saki. Close karke history se print kar lein.</div>';
            });
    }

    function printInvoice() {
        window.__invoicePrinted = true;
        document.body.classList.add('sm-printing-invoice');
        window.print();
    }

    function closeInvoiceDialog() {
        const modal = document.getElementById('invoiceModal');
        if (modal) modal.classList.remove('open');
        document.body.style.overflow = '';
        document.body.classList.remove('sm-printing-invoice');
        // Back on the sale create screen, ready for the next sale.
        const search = document.getElementById('productSearchInput')
            || document.querySelector('input[placeholder*="barcode"]')
            || document.querySelector('input[placeholder*="Search"]');
        if (search) search.focus();
        document.dispatchEvent(new CustomEvent('pos-invoice-closed', { detail: { printed: window.__invoicePrinted } }));
    }

    window.addEventListener('afterprint', function () {
        if (document.body.classList.contains('sm-printing-invoice')) {
            closeInvoiceDialog();
        }
    });

    document.addEventListener('click', function (e) {
        const modal = document.getElementById('invoiceModal');
        if (modal && modal.classList.contains('open') && e.target === modal) {
            closeInvoiceDialog();
        }
    });

    document.addEventListener('keydown', function (e) {
        const modal = document.getElementById('invoiceModal');
        if (e.key === 'Escape' && modal && modal.classList.contains('open')) {
            closeInvoiceDialog();
        }
    });
</script>

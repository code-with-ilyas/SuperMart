{{-- Invoice dialog: shows the invoice in-page (no new tab), scroll-free,
     prints only the invoice, and returns to the sale create screen right after printing. --}}
<style>
    #invoiceModal { position: fixed; inset: 0; z-index: 60; display: none; align-items: center; justify-content: center; overflow: hidden; background: rgba(11,31,58,.55); backdrop-filter: blur(3px); padding: 12px; }
    #invoiceModal.open { display: flex; }
    .sm-inv-dialog { width: 100%; max-width: 430px; max-height: calc(100dvh - 24px); display: flex; flex-direction: column; }
    #invoicePrintArea { overflow: hidden; flex-shrink: 1; min-height: 0; }
    #invoiceContent { transform-origin: top center; }
    .sm-inv-dialog-actions { display: flex; gap: 10px; margin-top: 10px; flex-shrink: 0; }
    .sm-inv-btn { flex: 1; padding: 11px 16px; border-radius: 12px; font-weight: 800; font-size: 14px; border: none; cursor: pointer; transition: transform .08s ease, box-shadow .15s ease; }
    .sm-inv-btn:active { transform: scale(.98); }
    .sm-inv-btn-print { background: linear-gradient(135deg,#10B981,#059669); color: #fff; box-shadow: 0 8px 20px rgba(16,185,129,.35); }
    .sm-inv-btn-close { background: #fff; color: #0B1F3A; border: 2px solid #e5e7eb; }
    .sm-inv-dialog-note { text-align: center; color: rgba(255,255,255,.85); font-size: 12px; margin-top: 8px; flex-shrink: 0; }

    /* Screen-only compaction so the whole invoice fits without scrolling.
       Print keeps the original invoice sizes (see @media print below). */
    @media screen {
        #invoiceModal .sm-inv-head { padding: 12px 16px 10px; }
        #invoiceModal .sm-inv-logo { width: 38px; height: 38px; font-size: 14px; margin-bottom: 5px; border-radius: 9px; }
        #invoiceModal .sm-inv-store { font-size: 17px; }
        #invoiceModal .sm-inv-contact { margin-top: 3px; }
        #invoiceModal .sm-inv-badge { margin-top: 6px; padding: 3px 12px; }
        #invoiceModal .sm-inv-meta { padding: 9px 16px 7px; font-size: 12px; gap: 3px 12px; }
        #invoiceModal .sm-inv-items { padding: 7px 16px 2px; }
        #invoiceModal .sm-inv-items td { padding: 4px 0; }
        #invoiceModal .sm-inv-totals { padding: 7px 16px 2px; }
        #invoiceModal .sm-inv-grand { margin-top: 5px; padding-top: 7px; font-size: 16px; }
        #invoiceModal .sm-inv-pay { margin: 8px 16px 2px; padding: 8px 12px; }
        #invoiceModal .sm-inv-foot { padding: 9px 16px 11px; }
        #invoiceModal .sm-inv-foot-meta { margin-top: 5px; padding-top: 5px; }
    }

    @media print {
        body.sm-printing-invoice * { visibility: hidden !important; }
        body.sm-printing-invoice #invoicePrintArea, body.sm-printing-invoice #invoicePrintArea * { visibility: visible !important; }
        body.sm-printing-invoice #invoicePrintArea { position: absolute; left: 0; top: 0; width: 100%; height: auto !important; overflow: visible; }
        body.sm-printing-invoice #invoiceContent { transform: none !important; }
        body.sm-printing-invoice #invoiceModal { position: static; background: none; padding: 0; overflow: visible; }
        .sm-inv-dialog-actions, .sm-inv-dialog-note { display: none !important; }
        @page { margin: 6mm; }
    }
</style>

<div id="invoiceModal" role="dialog" aria-modal="true" aria-label="Sales Invoice">
    <div class="sm-inv-dialog">
        <div id="invoicePrintArea">
            <div id="invoiceContent">
                <div style="background:#fff;border-radius:14px;padding:24px;text-align:center;color:#6b7280;">Invoice load ho rahi hai…</div>
            </div>
        </div>
        <div class="sm-inv-dialog-actions">
            <button type="button" class="sm-inv-btn sm-inv-btn-close" onclick="closeInvoiceDialog()">Close</button>
            <button type="button" class="sm-inv-btn sm-inv-btn-print" id="invoicePrintBtn" onclick="printInvoice()">Print Invoice</button>
        </div>
        <div class="sm-inv-dialog-note">Print ke baad aap foran sale create page par wapas aa jayenge.</div>
    </div>
</div>

<script>
    window.__invoicePrinted = false;

    // Scale the invoice down (screen only) so the whole invoice + buttons
    // fit the viewport with no scrollbar, even for many-item invoices.
    function fitInvoiceDialog() {
        const modal = document.getElementById('invoiceModal');
        const area = document.getElementById('invoicePrintArea');
        const content = document.getElementById('invoiceContent');
        if (!modal || !area || !content || !modal.classList.contains('open')) return;

        content.style.transform = 'none';
        area.style.height = 'auto';

        const actions = modal.querySelector('.sm-inv-dialog-actions');
        const note = modal.querySelector('.sm-inv-dialog-note');
        const reserved = (actions ? actions.offsetHeight + 10 : 0) + (note ? note.offsetHeight + 8 : 0) + 24;
        const available = window.innerHeight - reserved;
        const natural = content.scrollHeight;

        if (natural > available && natural > 0) {
            const scale = Math.max(available / natural, 0.4);
            content.style.transform = 'scale(' + scale + ')';
            area.style.height = Math.ceil(natural * scale) + 'px';
        }
    }

    function openInvoiceDialog(orderId, opts) {
        opts = opts || {};
        const modal = document.getElementById('invoiceModal');
        const content = document.getElementById('invoiceContent');
        if (!modal || !content) return;
        window.__invoicePrinted = false;
        content.innerHTML = '<div style="background:#fff;border-radius:14px;padding:24px;text-align:center;color:#6b7280;">Invoice load ho rahi hai…</div>';
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
        fitInvoiceDialog();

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
                fitInvoiceDialog();
                const btn = document.getElementById('invoicePrintBtn');
                if (btn) btn.focus();
            })
            .catch(() => {
                content.innerHTML = '<div style="background:#fff;border-radius:14px;padding:24px;text-align:center;color:#dc2626;">Invoice load nahi ho saki. Close karke history se print kar lein.</div>';
                fitInvoiceDialog();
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
        const content = document.getElementById('invoiceContent');
        const area = document.getElementById('invoicePrintArea');
        if (content) content.style.transform = 'none';
        if (area) area.style.height = 'auto';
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

    window.addEventListener('resize', fitInvoiceDialog);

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

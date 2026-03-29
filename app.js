/* ================================================================
   ReimburseApp — Premium Frontend v5
   ================================================================ */

document.addEventListener('DOMContentLoaded', () => {

    // ── Dark Mode ────────────────────────────────────────────
    const html        = document.documentElement;
    const themeToggle = document.getElementById('themeToggle');
    const savedTheme  = localStorage.getItem('theme') || 'light';
    html.setAttribute('data-theme', savedTheme);

    themeToggle?.addEventListener('click', () => {
        const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
    });

    // ── Toast System ─────────────────────────────────────────
    window.showToast = (msg, type = 'success', duration = 4000) => {
        const icons = { success: 'check-circle-fill', error: 'x-circle-fill', warning: 'exclamation-triangle-fill', info: 'info-circle-fill' };
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <div class="toast-icon"><i class="bi bi-${icons[type] || icons.info}"></i></div>
            <div style="flex:1;font-size:.845rem;">${msg}</div>
            <button class="toast-close"><i class="bi bi-x"></i></button>
        `;
        container.appendChild(toast);

        const remove = () => {
            toast.classList.add('removing');
            setTimeout(() => toast.remove(), 300);
        };
        toast.querySelector('.toast-close').addEventListener('click', remove);
        setTimeout(remove, duration);
    };

    // Show flash messages as toasts
    document.querySelectorAll('.alert-success').forEach(el => {
        const msg = el.querySelector('i')?.nextSibling?.textContent?.trim() || el.textContent.trim();
        if (msg) showToast(msg, 'success');
        el.remove();
    });
    document.querySelectorAll('.alert-danger').forEach(el => {
        const msg = el.textContent.trim().replace(/×/g,'').trim();
        if (msg) showToast(msg, 'error', 6000);
        el.remove();
    });

    // ── Mobile Sidebar ────────────────────────────────────────
    const sidebar  = document.getElementById('appSidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    const toggler  = document.getElementById('sidebarToggler');

    const openSidebar  = () => { sidebar?.classList.add('open'); overlay?.classList.add('open'); };
    const closeSidebar = () => { sidebar?.classList.remove('open'); overlay?.classList.remove('open'); };

    toggler?.addEventListener('click', openSidebar);
    overlay?.addEventListener('click', closeSidebar);
    sidebar?.querySelectorAll('.nav-link').forEach(l => l.addEventListener('click', () => { if (window.innerWidth < 768) closeSidebar(); }));

    // ── Confirm dialogs ───────────────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', e => { if (!confirm(el.dataset.confirm)) e.preventDefault(); });
    });

    // ── Animated counters ─────────────────────────────────────
    const animateCounter = (el) => {
        const raw    = el.textContent.replace(/[^0-9.]/g, '');
        const target = parseFloat(raw) || 0;
        if (target === 0) return;
        const isDecimal = el.textContent.includes('.');
        const duration  = 1000;
        const start     = performance.now();
        const tick = (now) => {
            const p = Math.min((now - start) / duration, 1);
            const e = 1 - Math.pow(1 - p, 3);
            el.textContent = isDecimal
                ? (target * e).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                : Math.round(target * e).toLocaleString('en-US');
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => { if (entry.isIntersecting) { animateCounter(entry.target); observer.unobserve(entry.target); } });
    }, { threshold: .3 });
    document.querySelectorAll('.stat-value').forEach(el => observer.observe(el));

    // ── Currency converter ────────────────────────────────────
    const amountInput  = document.getElementById('amount');
    const currencySelect = document.getElementById('currency');
    const convertedBox = document.getElementById('convertedAmount');

    if (amountInput && currencySelect && convertedBox) {
        let debounce;
        const convert = async () => {
            const amount   = parseFloat(amountInput.value) || 0;
            const currency = currencySelect.value;
            const base     = document.body.dataset.baseCurrency || 'USD';
            if (!amount || currency === base) { convertedBox.textContent = ''; return; }
            convertedBox.innerHTML = '<span style="opacity:.5;font-size:.78rem;">Converting...</span>';
            try {
                const res  = await fetch(`/reimbursement/api/convert.php?amount=${amount}&from=${currency}&to=${base}`);
                const data = await res.json();
                if (data.converted !== undefined) {
                    convertedBox.innerHTML = `<i class="bi bi-arrow-right-circle me-1" style="color:var(--primary)"></i><strong>${base} ${parseFloat(data.converted).toLocaleString('en-US',{minimumFractionDigits:2})}</strong><span style="opacity:.5;font-size:.72rem;margin-left:.3rem">@ ${data.rate}</span>`;
                } else { convertedBox.textContent = ''; }
            } catch { convertedBox.textContent = ''; }
        };
        amountInput.addEventListener('input', () => { clearTimeout(debounce); debounce = setTimeout(convert, 400); });
        currencySelect.addEventListener('change', convert);
    }

    // ── Chart.js — Monthly ────────────────────────────────────
    const monthlyCanvas = document.getElementById('monthlyChart');
    if (monthlyCanvas && typeof Chart !== 'undefined') {
        const labels  = JSON.parse(monthlyCanvas.dataset.labels  || '[]');
        const amounts = JSON.parse(monthlyCanvas.dataset.amounts || '[]');
        const counts  = JSON.parse(monthlyCanvas.dataset.counts  || '[]');
        const isDark  = html.getAttribute('data-theme') === 'dark';
        const gridColor = isDark ? 'rgba(255,255,255,.06)' : 'rgba(226,232,240,.6)';
        const tickColor = isDark ? '#64748b' : '#94a3b8';

        new Chart(monthlyCanvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Total Amount',
                        data: amounts,
                        backgroundColor: ctx => {
                            const g = ctx.chart.ctx.createLinearGradient(0,0,0,300);
                            g.addColorStop(0,'rgba(99,102,241,.85)');
                            g.addColorStop(1,'rgba(99,102,241,.15)');
                            return g;
                        },
                        borderRadius: 8, borderSkipped: false, yAxisID: 'y',
                    },
                    {
                        label: 'Submissions', data: counts, type: 'line',
                        borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.08)',
                        pointBackgroundColor: '#10b981', pointBorderColor: '#fff',
                        pointBorderWidth: 2, pointRadius: 5, tension: .45, fill: true, yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', labels: { font: { size: 12, weight: '600', family: 'Poppins' }, usePointStyle: true, padding: 16 } },
                    tooltip: { backgroundColor: 'rgba(15,23,42,.92)', titleFont: { size: 12, weight: '700' }, bodyFont: { size: 12 }, padding: 12, cornerRadius: 10 }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 11, family: 'Poppins' }, color: tickColor } },
                    y: { type: 'linear', position: 'left', grid: { color: gridColor, drawBorder: false }, ticks: { font: { size: 11 }, color: tickColor, callback: v => '$' + v.toLocaleString() } },
                    y1: { type: 'linear', position: 'right', grid: { drawOnChartArea: false }, ticks: { font: { size: 11 }, color: tickColor } }
                }
            }
        });
    }

    // ── Table row click ───────────────────────────────────────
    document.querySelectorAll('tr[data-href]').forEach(row => {
        row.style.cursor = 'pointer';
        row.addEventListener('click', () => window.location = row.dataset.href);
    });

    // ── Drag & Drop upload ────────────────────────────────────
    const uploadZone = document.querySelector('.upload-zone');
    if (uploadZone) {
        ['dragenter','dragover'].forEach(e => uploadZone.addEventListener(e, ev => { ev.preventDefault(); uploadZone.classList.add('drag-over'); }));
        ['dragleave','drop'].forEach(e => uploadZone.addEventListener(e, ev => { ev.preventDefault(); uploadZone.classList.remove('drag-over'); }));
        uploadZone.addEventListener('drop', ev => {
            const file = ev.dataTransfer?.files[0];
            if (file) {
                const input = uploadZone.querySelector('input[type=file]');
                if (input) {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    input.files = dt.files;
                    input.dispatchEvent(new Event('change'));
                }
            }
        });

        // Preview on file select
        const fileInput = uploadZone.querySelector('input[type=file]');
        fileInput?.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;
            const preview = document.getElementById('receiptPreview');
            if (!preview) return;
            preview.style.display = 'block';
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = e => { preview.innerHTML = `<img src="${e.target.result}" alt="Receipt preview">`; };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = `<div class="upload-preview-pdf"><i class="bi bi-file-pdf fs-4"></i><span>${file.name}</span></div>`;
            }
            // Update zone text
            const zoneText = uploadZone.querySelector('.upload-zone-text');
            if (zoneText) zoneText.textContent = file.name;
        });
    }

    // ── Global search (basic filter) ─────────────────────────
    const globalSearch = document.getElementById('globalSearch');
    globalSearch?.addEventListener('input', function() {
        const q = this.value.toLowerCase();
        if (!q) return;
        document.querySelectorAll('tr[data-search]').forEach(row => {
            row.style.display = row.dataset.search.includes(q) ? '' : 'none';
        });
    });

    // ── Bootstrap tooltips ────────────────────────────────────
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el, { trigger: 'hover' }));

    // ── Welcome banner auto-dismiss ───────────────────────────
    const wb = document.querySelector('.welcome-banner');
    if (wb) {
        setTimeout(() => {
            wb.style.transition = 'opacity .6s, transform .6s';
            wb.style.opacity = '0'; wb.style.transform = 'translateY(-10px)';
            setTimeout(() => wb.remove(), 600);
        }, 8000);
    }

    // ── Submit button loading state ───────────────────────────
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            const btn = this.querySelector('[type=submit]');
            if (btn && !btn.dataset.noLoading) {
                btn.dataset.originalText = btn.innerHTML;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
                btn.disabled = true;
            }
        });
    });

    // ── Password strength ─────────────────────────────────────
    document.querySelectorAll('input[type=password][id*=pwd], input[type=password][id*=Pwd], #newPwd').forEach(input => {
        const bar = input.closest('.auth-input-wrap, .mb-3')?.querySelector('.pwd-strength-bar');
        if (!bar) return;
        input.addEventListener('input', function() {
            const v = this.value;
            let s = 0;
            if (v.length >= 8) s++;
            if (/[A-Z]/.test(v)) s++;
            if (/[0-9]/.test(v)) s++;
            if (/[^A-Za-z0-9]/.test(v)) s++;
            const colors = ['','#ef4444','#f59e0b','#3b82f6','#10b981'];
            const pcts   = [0, 25, 50, 75, 100];
            bar.style.width = pcts[s] + '%';
            bar.style.background = colors[s] || '#e2e8f0';
        });
    });

});

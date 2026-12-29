<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<script>
    window.pangrangoRenderQrisSvg = function (qrText) {
        if (!qrText || typeof window.qrcode !== 'function') {
            return '';
        }
        try {
            const qr = window.qrcode(0, 'M');
            qr.addData(String(qrText));
            qr.make();
            return qr.createSvgTag({ cellSize: 6, margin: 3, scalable: true })
                .replace('<svg ', '<svg class="w-full h-full block rounded-xl" ')
                .replace(/fill="#000000"/g, 'fill="#1B3800"');
        } catch (e) {
            return '';
        }
    };

    window.pangrangoQrisModalMixin = function () {
        return {
            qrisModal: {
                open: false,
                paid: false,
                busy: false,
                kode_transaksi: '',
                order_id: '',
                total_bayar: 0,
                qr_string: '',
                qr_image_url: '',
                qrHtml: '',
                status_url: '',
                simulate_url: '',
                cancel_url: '',
                receipt_url: '',
                expiresAtMs: 0,
                countdownText: '15:00',
                statusText: 'Menunggu pelanggan memindai & membayar QRIS...',
                error: '',
                pollTimer: null,
                tickTimer: null,
            },
            openQrisModal(payload) {
                this.stopQrisTimers();
                const q = payload.qris || {};
                const qrString = q.qr_string || '';
                const expiresAtMs = q.expiry_time ? new Date(q.expiry_time).getTime() : (Date.now() + 15 * 60 * 1000);

                this.qrisModal = {
                    open: true,
                    paid: false,
                    busy: false,
                    kode_transaksi: payload.kode_transaksi || '',
                    order_id: q.order_id || '',
                    total_bayar: Number(payload.total_bayar || 0),
                    qr_string: qrString,
                    qr_image_url: q.qr_image_url || '',
                    qrHtml: window.pangrangoRenderQrisSvg(qrString),
                    status_url: payload.status_url || '',
                    simulate_url: payload.simulate_url || '',
                    cancel_url: payload.cancel_url || '',
                    receipt_url: payload.receipt_url || '',
                    expiresAtMs: expiresAtMs,
                    countdownText: '15:00',
                    statusText: 'QRIS aktif dan langsung tampil di Device QR Display.',
                    error: '',
                    pollTimer: null,
                    tickTimer: null,
                };

                this.updateQrisCountdown();
                this.qrisModal.tickTimer = setInterval(() => this.updateQrisCountdown(), 1000);
                this.qrisModal.pollTimer = setInterval(() => this.checkQrisStatus(false), 2500);
            },
            stopQrisTimers() {
                if (this.qrisModal?.pollTimer) clearInterval(this.qrisModal.pollTimer);
                if (this.qrisModal?.tickTimer) clearInterval(this.qrisModal.tickTimer);
                if (this.qrisModal) {
                    this.qrisModal.pollTimer = null;
                    this.qrisModal.tickTimer = null;
                }
            },
            updateQrisCountdown() {
                if (!this.qrisModal.open || !this.qrisModal.expiresAtMs) return;
                const diff = Math.max(0, Math.floor((this.qrisModal.expiresAtMs - Date.now()) / 1000));
                const mm = String(Math.floor(diff / 60)).padStart(2, '0');
                const ss = String(diff % 60).padStart(2, '0');
                this.qrisModal.countdownText = `${mm}:${ss}`;
            },
            handleQrisPaid(receiptUrl) {
                if (this.qrisModal.paid) return;
                this.qrisModal.paid = true;
                this.stopQrisTimers();
                this.qrisModal.error = '';
                this.qrisModal.statusText = 'Pembayaran lunas terkonfirmasi! Membuka struk otomatis...';
                const targetUrl = receiptUrl || this.qrisModal.receipt_url;
                setTimeout(() => {
                    window.location.href = targetUrl;
                }, 600);
            },
            async checkQrisStatusNow() {
                await this.checkQrisStatus(true);
            },
            async checkQrisStatus(manual) {
                if (!this.qrisModal.open || !this.qrisModal.status_url || this.qrisModal.paid) return;
                if (manual) {
                    this.qrisModal.busy = true;
                    this.qrisModal.error = '';
                }
                try {
                    const res = await fetch(this.qrisModal.status_url, {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store'
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ok) {
                        if (data.paid) {
                            this.handleQrisPaid(data.receipt_url);
                            return;
                        }
                        if (data.status_transaksi === 'dibatalkan' || data.status_transaksi === 'kedaluwarsa') {
                            this.stopQrisTimers();
                            this.qrisModal.error = 'Tagihan QRIS telah dibatalkan atau kedaluwarsa.';
                            this.qrisModal.statusText = '';
                        } else if (manual) {
                            this.qrisModal.statusText = 'Status Midtrans: masih menunggu pembayaran pelanggan.';
                        }
                    }
                } catch (e) {
                    if (manual) this.qrisModal.error = 'Gagal memeriksa status Midtrans.';
                } finally {
                    if (manual) this.qrisModal.busy = false;
                }
            },
            async simulateQrisPayment() {
                if (!this.qrisModal.simulate_url || this.qrisModal.busy || this.qrisModal.paid) return;
                this.qrisModal.busy = true;
                this.qrisModal.error = '';
                try {
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const res = await fetch(this.qrisModal.simulate_url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.paid) {
                        this.handleQrisPaid(data.receipt_url);
                        return;
                    }
                    this.qrisModal.error = data.message || 'Gagal mensimulasikan pembayaran QRIS.';
                } catch (e) {
                    this.qrisModal.error = 'Terjadi gangguan jaringan saat simulasi QRIS.';
                } finally {
                    this.qrisModal.busy = false;
                }
            },
            async cancelQrisPayment() {
                if (!this.qrisModal.cancel_url || this.qrisModal.busy || this.qrisModal.paid) return;
                this.qrisModal.busy = true;
                this.qrisModal.error = '';
                try {
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const res = await fetch(this.qrisModal.cancel_url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        this.qrisModal.error = data.message || 'Gagal membatalkan tagihan QRIS.';
                        return;
                    }
                    this.stopQrisTimers();
                    this.qrisModal.open = false;
                    this.idempotencyKey = this.generateIdempotencyKey();
                    this.submitting = false;
                } catch (e) {
                    this.qrisModal.error = 'Gagal menghubungi server untuk pembatalan.';
                } finally {
                    this.qrisModal.busy = false;
                }
            }
        };
    };
</script>

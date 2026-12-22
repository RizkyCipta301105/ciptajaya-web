import Alpine from 'alpinejs';

// pdf.js cukup besar, jadi baru dimuat saat pelanggan memilih file PDF di halaman print dokumen.
async function countPdfPages(file) {
    const [{ getDocument, GlobalWorkerOptions }, { default: workerUrl }] = await Promise.all([
        import('pdfjs-dist'),
        import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
    ]);
    GlobalWorkerOptions.workerSrc = workerUrl;

    const pdf = await getDocument({ data: new Uint8Array(await file.arrayBuffer()), isEvalSupported: false }).promise;
    const pages = pdf.numPages;
    await pdf.destroy();

    return pages;
}

function isPdfFile(file) {
    return file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
}

Alpine.data('printCalculator', (config, initialUploadMode = 'later') => ({
    config,
    uploadMode: initialUploadMode,
    selectedVariantId: config.defaultVariantId ?? (config.variants[0]?.id ?? null),
    selectedFinishings: Object.fromEntries(
        (config.finishingGroups ?? []).map((group) => [
            group.group_name,
            group.default_id ?? (group.options[0]?.id ?? null),
        ])
    ),
    qty: Number(config.minOrder || 1),
    length: Math.max(1, Number(config.minLength || 1)),
    width: Math.max(1, Number(config.minWidth || 1)),
    activeTab: 'description',

    // Hitung halaman PDF: idle, counting, done, error (PDF tidak terbaca), not_pdf (file bukan PDF).
    pdfStatus: 'idle',
    pdfPages: null,
    copies: 1,
    pdfRequestId: 0,

    async onDesignFileChange(event) {
        const file = event.target.files?.[0] ?? null;
        const requestId = ++this.pdfRequestId;
        this.pdfPages = null;

        if (!this.config.countsPdfPages || !file) {
            this.pdfStatus = 'idle';
            return;
        }

        if (!isPdfFile(file)) {
            this.pdfStatus = 'not_pdf';
            return;
        }

        this.pdfStatus = 'counting';
        try {
            const pages = await countPdfPages(file);
            // Pelanggan bisa mengganti file sebelum hitungan selesai; hasil file lama diabaikan.
            if (requestId !== this.pdfRequestId) {
                return;
            }
            this.pdfPages = pages;
            this.pdfStatus = 'done';
            this.applyPdfQty();
        } catch {
            if (requestId === this.pdfRequestId) {
                this.pdfStatus = 'error';
            }
        }
    },

    get hasPdfCount() {
        return this.uploadMode === 'now' && this.pdfStatus === 'done' && this.pdfPages > 0;
    },

    get pdfSheets() {
        return this.hasPdfCount ? this.pdfPages * this.copies : null;
    },

    get qtyMatchesPdf() {
        return !this.hasPdfCount || this.qty === this.pdfSheets;
    },

    applyPdfQty() {
        if (this.hasPdfCount) {
            this.qty = Math.max(this.config.minOrder, this.pdfSheets);
        }
    },

    incrementCopies() {
        this.copies = Number(this.copies || 1) + 1;
        this.applyPdfQty();
    },

    decrementCopies() {
        this.copies = Math.max(1, Number(this.copies || 1) - 1);
        this.applyPdfQty();
    },

    normalizeCopies() {
        const parsed = parseInt(this.copies, 10);
        this.copies = Number.isNaN(parsed) || parsed < 1 ? 1 : Math.min(parsed, 1000);
        this.applyPdfQty();
    },

    get isMeteran() {
        return this.config.pricingType === 'meteran';
    },

    get selectedVariant() {
        return (this.config.variants ?? []).find((v) => v.id === this.selectedVariantId) ?? null;
    },

    get variantDelta() {
        return Number(this.selectedVariant?.price_delta ?? 0);
    },

    get effectiveAreaPerUnit() {
        if (!this.isMeteran) {
            return 1;
        }
        const minArea = Number(this.config.minArea || 0);
        const l = Math.max(Number(this.config.minLength || 0.1), Number(this.length || 0));
        const w = Math.max(Number(this.config.minWidth || 0.1), Number(this.width || 0));
        return Number(Math.max(minArea, l * w).toFixed(2));
    },

    get totalArea() {
        if (!this.isMeteran) {
            return this.qty;
        }
        return Number((this.effectiveAreaPerUnit * this.qty).toFixed(2));
    },

    get tierMatchValue() {
        return this.isMeteran ? Math.ceil(this.totalArea) : this.qty;
    },

    get sortedTiers() {
        return [...(this.config.priceTiers ?? [])].sort((a, b) => a.min_qty - b.min_qty);
    },

    get activeTier() {
        const tiers = this.sortedTiers;
        if (tiers.length === 0) {
            return { id: null, min_qty: 1, max_qty: null, unit_price: Number(this.config.basePrice || 0) };
        }
        const matchVal = this.tierMatchValue;
        const found = tiers.find(
            (tier) => matchVal >= tier.min_qty && (tier.max_qty === null || matchVal <= tier.max_qty)
        );
        return found ?? tiers[tiers.length - 1];
    },

    tierUnitPrice(tier) {
        return Math.max(0, Number(tier.unit_price) + this.variantDelta);
    },

    get activeUnitPrice() {
        return this.tierUnitPrice(this.activeTier);
    },

    get firstTierUnitPrice() {
        const first = this.sortedTiers[0];
        if (!first) {
            return this.activeUnitPrice;
        }
        return this.tierUnitPrice(first);
    },

    get printSubtotal() {
        const multiplier = this.isMeteran ? this.totalArea : this.qty;
        return Math.round(this.activeUnitPrice * multiplier);
    },

    get finishingBreakdown() {
        const items = [];
        for (const group of this.config.finishingGroups ?? []) {
            const chosenId = this.selectedFinishings[group.group_name];
            const option = group.options.find((opt) => opt.id === chosenId);
            if (!option) {
                continue;
            }
            let cost = 0;
            if (option.price_type === 'per_area') {
                cost = option.price * (this.isMeteran ? this.totalArea : this.qty);
            } else if (option.price_type === 'per_unit') {
                cost = option.price * this.qty;
            } else {
                cost = option.price;
            }
            items.push({
                group: group.group_name,
                name: option.name,
                cost: Math.round(cost),
            });
        }
        return items;
    },

    get finishingTotal() {
        return this.finishingBreakdown.reduce((sum, item) => sum + item.cost, 0);
    },

    get grandTotal() {
        return this.printSubtotal + this.finishingTotal;
    },

    get wholesaleSavings() {
        const multiplier = this.isMeteran ? this.totalArea : this.qty;
        return Math.max(0, Math.round((this.firstTierUnitPrice - this.activeUnitPrice) * multiplier));
    },

    incrementQty() {
        this.qty = Math.max(this.config.minOrder, Number(this.qty || 1) + 1);
    },

    decrementQty() {
        this.qty = Math.max(this.config.minOrder, Number(this.qty || 1) - 1);
    },

    normalizeQty() {
        const parsed = parseInt(this.qty, 10);
        this.qty = Number.isNaN(parsed) || parsed < this.config.minOrder ? this.config.minOrder : parsed;
    },

    formatRp(value) {
        return 'Rp ' + Number(Math.round(value || 0)).toLocaleString('id-ID');
    },
}));

window.Alpine = Alpine;
Alpine.start();

function initCarousels() {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('[data-carousel]').forEach((carousel) => {
        const track = carousel.querySelector('.carousel-track');
        const slides = Array.from(track?.children ?? []);
        const prevBtn = carousel.querySelector('[data-direction="previous"]');
        const nextBtn = carousel.querySelector('[data-direction="next"]');
        const markersWrap = carousel.querySelector('.carousel-markers');
        const statusEl = carousel.querySelector('[role="status"]');

        if (!track || slides.length === 0) {
            return;
        }

        let settledIndex = 0;
        let pendingTarget = null;
        let rafPending = false;
        const markers = [];

        if (markersWrap) {
            markersWrap.innerHTML = '';
            slides.forEach((slide, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('aria-label', slide.dataset.markerName || `Pilih slide ${idx + 1}`);
                btn.setAttribute('aria-current', idx === 0 ? 'true' : 'false');
                btn.className = 'inline-flex h-11 min-w-11 items-center justify-center rounded-full';
                btn.innerHTML = '<span class="block h-2 w-2 rounded-full transition-all"></span>';
                btn.addEventListener('click', () => goToSlide(idx, true));
                markersWrap.appendChild(btn);
                markers.push(btn);
            });
        }

        function nearestSlideIndex() {
            const center = track.scrollLeft + track.clientWidth / 2;
            let bestIdx = 0;
            let bestDist = Infinity;
            slides.forEach((slide, idx) => {
                const slideCenter = slide.offsetLeft + slide.clientWidth / 2;
                const dist = Math.abs(center - slideCenter);
                if (dist < bestDist) {
                    bestDist = dist;
                    bestIdx = idx;
                }
            });
            return bestIdx;
        }

        function syncMarkers(activeIdx) {
            markers.forEach((btn, idx) => {
                const active = idx === activeIdx;
                btn.setAttribute('aria-current', active ? 'true' : 'false');
                const dot = btn.querySelector('span');
                if (dot) {
                    dot.className = active
                        ? 'block h-2.5 w-6 rounded-full bg-ink transition-all'
                        : 'block h-2.5 w-2.5 rounded-full bg-stone-400 hover:bg-stone-600 transition-all';
                }
            });
        }

        function goToSlide(index, userTriggered = false) {
            const wrapped = ((index % slides.length) + slides.length) % slides.length;
            pendingTarget = wrapped;
            syncMarkers(wrapped);
            const targetLeft = slides[wrapped].offsetLeft;
            track.scrollTo({
                left: targetLeft,
                behavior: !reducedMotion && userTriggered ? 'smooth' : 'auto',
            });
            if (reducedMotion) {
                handleSettle();
            }
        }

        function handleSettle() {
            const current = pendingTarget !== null ? pendingTarget : nearestSlideIndex();
            pendingTarget = null;
            syncMarkers(current);
            if (current !== settledIndex) {
                settledIndex = current;
                if (statusEl) {
                    statusEl.textContent = `Slide ${current + 1} dari ${slides.length}`;
                }
            }
        }

        prevBtn?.addEventListener('click', () => {
            const base = pendingTarget !== null ? pendingTarget : nearestSlideIndex();
            goToSlide(base - 1, true);
        });

        nextBtn?.addEventListener('click', () => {
            const base = pendingTarget !== null ? pendingTarget : nearestSlideIndex();
            goToSlide(base + 1, true);
        });

        track.addEventListener('scroll', () => {
            if (pendingTarget !== null || rafPending) {
                return;
            }
            rafPending = true;
            requestAnimationFrame(() => {
                rafPending = false;
                syncMarkers(nearestSlideIndex());
            });
        }, { passive: true });

        if ('onscrollend' in window) {
            track.addEventListener('scrollend', handleSettle);
        } else {
            let debounceTimer;
            track.addEventListener('scroll', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(handleSettle, 120);
            }, { passive: true });
        }

        syncMarkers(0);
    });
}

function initDialogLightDismissFallback() {
    if ('closedBy' in HTMLDialogElement.prototype) {
        return;
    }

    const outside = (e, dialog) => {
        const rect = dialog.getBoundingClientRect();
        return e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom;
    };

    document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
            pressedOutside = outside(e, dialog);
        });
        dialog.addEventListener('pointerup', (e) => {
            if (pressedOutside && outside(e, dialog)) {
                dialog.close();
            }
        });
    });
}

function initAdminDrawer() {
    const drawer = document.getElementById('admin-drawer');
    const openBtn = document.getElementById('admin-drawer-open');
    const closeBtn = document.getElementById('admin-drawer-close');
    const scroller = drawer?.querySelector('.Drawer-scroller');
    const sheet = drawer?.querySelector('.Drawer-sheet');

    if (!drawer || !openBtn || !closeBtn || !scroller || !sheet) {
        return;
    }

    let wasOpened = false;

    async function openDrawer() {
        wasOpened = true;
        drawer.showModal();

        if (!CSS.supports('scroll-initial-target', 'nearest')) {
            scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'instant' });
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        }

        scroller.scrollTo({ left: 0, behavior: 'auto' });
    }

    function closeDrawer() {
        scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'auto' });
    }

    function onDrawerOpened() {
        openBtn.setAttribute('aria-expanded', 'true');
    }

    function onDrawerClosed() {
        if (drawer.open) {
            drawer.close();
        }
        openBtn.setAttribute('aria-expanded', 'false');
        if (wasOpened) {
            wasOpened = false;
            openBtn.focus();
        }
    }

    const visibleThreshold = 1 / Math.max(1, window.innerWidth);
    const observer = new IntersectionObserver(
        (entries) => {
            const entry = entries.at(-1);
            if (!entry) {
                return;
            }
            if (entry.intersectionRatio < visibleThreshold) {
                onDrawerClosed();
            }
            if (entry.intersectionRatio === 1) {
                onDrawerOpened();
            }
        },
        { root: drawer, threshold: [visibleThreshold, 1] }
    );
    observer.observe(sheet);

    if (!CSS.supports('animation-timeline: scroll()')) {
        scroller.addEventListener('scroll', () => {
            const ratio = Math.max(0, Math.min(1, 1 - scroller.scrollLeft / Math.max(1, sheet.offsetWidth)));
            drawer.style.setProperty('--drawer-backdrop', String(ratio));
        }, { passive: true });
    }

    openBtn.addEventListener('click', openDrawer);
    closeBtn.addEventListener('click', closeDrawer);
    drawer.addEventListener('click', (event) => {
        if (!sheet.contains(event.target)) {
            closeDrawer();
        }
    });
    drawer.addEventListener('cancel', (event) => {
        if (event.cancelable) {
            event.preventDefault();
            closeDrawer();
        }
    });
}

function initXenditCheckout() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    document.querySelectorAll('[data-pay-order]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const payEndpoint = btn.getAttribute('data-pay-order');
            const targetScope = btn.closest('[data-payment-actions]') || btn.parentElement;
            const errorBox = targetScope?.querySelector('[data-pay-error]') || document.querySelector('[data-pay-error]');
            const spinner = btn.querySelector('.loading-spinner');

            if (errorBox) {
                errorBox.hidden = true;
                errorBox.textContent = '';
            }

            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            if (spinner) {
                spinner.hidden = false;
            }

            const resetButton = () => {
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
                if (spinner) {
                    spinner.hidden = true;
                }
            };

            const showError = (msg) => {
                if (errorBox) {
                    errorBox.textContent = msg;
                    errorBox.hidden = false;
                }
            };

            try {
                const response = await fetch(payEndpoint, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok || !payload.payment_url) {
                    showError(payload.message || 'Gagal memulai pembayaran. Silakan coba kembali.');
                    resetButton();
                    return;
                }

                let parsedUrl;
                try {
                    parsedUrl = new URL(payload.payment_url);
                } catch {
                    showError('URL pembayaran Xendit tidak valid.');
                    resetButton();
                    return;
                }

                // Mode simulasi mengarah ke halaman di web ini sendiri, jadi boleh http selama satu origin.
                const isSameOrigin = parsedUrl.origin === window.location.origin;
                if (parsedUrl.protocol !== 'https:' && !isSameOrigin) {
                    showError('URL pembayaran Xendit wajib menggunakan HTTPS.');
                    resetButton();
                    return;
                }

                window.location.assign(parsedUrl.toString());
            } catch {
                showError('Koneksi ke server terputus. Silakan coba lagi.');
                resetButton();
            }
        });
    });

    const pollContainer = document.querySelector('[data-payment-poll-url]');
    const urlParams = new URLSearchParams(window.location.search);
    if (pollContainer && urlParams.get('payment') === 'finish') {
        const pollUrl = pollContainer.getAttribute('data-payment-poll-url');
        const cleanUrl = pollContainer.getAttribute('data-clean-url') || window.location.pathname;
        const initialPaymentStatus = pollContainer.getAttribute('data-payment-status') || 'unpaid';
        const pollMessageEl = pollContainer.querySelector('[data-poll-message]');

        if (['unpaid', 'partial'].includes(initialPaymentStatus) && pollUrl) {
            pollContainer.hidden = false;
            let attempts = 0;

            const checkStatus = async () => {
                attempts += 1;
                try {
                    const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) {
                        return;
                    }
                    const statusData = await res.json();
                    if (statusData.payment_status && statusData.payment_status !== initialPaymentStatus) {
                        window.location.replace(cleanUrl);
                        return;
                    }
                } catch {
                    // Ignore transient network failures during short polling
                }

                if (attempts < 10) {
                    setTimeout(checkStatus, 3000);
                } else if (pollMessageEl) {
                    pollMessageEl.textContent = 'Pembayaran sedang diproses. Muat ulang halaman ini beberapa saat lagi untuk memeriksa status terbaru.';
                }
            };

            setTimeout(checkStatus, 2500);
        }
    }
}

function initAdminConfirmDialogs() {
    const dialog = document.getElementById('admin-confirm-dialog');
    if (!dialog) {
        return;
    }

    const titleEl = dialog.querySelector('[data-confirm-dialog-title]');
    const messageEl = dialog.querySelector('[data-confirm-dialog-message]');
    const acceptBtn = dialog.querySelector('[data-confirm-dialog-accept]');
    const cancelBtn = dialog.querySelector('[data-confirm-dialog-cancel]');

    let pendingForm = null;
    let activeTrigger = null;

    const baseAcceptClasses = 'inline-flex h-11 items-center justify-center rounded-lg px-4 text-sm font-bold text-white cursor-pointer';

    function closeDialog() {
        if (dialog.open) {
            dialog.close();
        }
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
            return;
        }

        if (form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        pendingForm = form;
        activeTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;

        if (titleEl) {
            titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
        }
        if (messageEl) {
            messageEl.textContent = form.dataset.confirm || '';
        }
        if (acceptBtn) {
            acceptBtn.textContent = form.dataset.confirmButton || 'Ya, lanjutkan';
            const toneClass = form.dataset.confirmTone === 'danger'
                ? 'bg-magenta hover:bg-magenta-deep'
                : 'bg-ink hover:bg-ink-deep';
            acceptBtn.className = `${baseAcceptClasses} ${toneClass}`;
        }

        dialog.showModal();
    }, true);

    acceptBtn?.addEventListener('click', () => {
        const form = pendingForm;
        pendingForm = null;
        activeTrigger = null;
        if (!form) {
            closeDialog();
            return;
        }

        form.dataset.confirmed = 'true';
        closeDialog();
        form.requestSubmit();
    });

    cancelBtn?.addEventListener('click', () => {
        pendingForm = null;
        closeDialog();
    });

    dialog.addEventListener('close', () => {
        pendingForm = null;
        if (activeTrigger) {
            const trigger = activeTrigger;
            activeTrigger = null;
            trigger.focus();
        }
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-confirm][data-confirmed="true"]').forEach((form) => {
            delete form.dataset.confirmed;
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCarousels();
    initDialogLightDismissFallback();
    initAdminDrawer();
    initAdminConfirmDialogs();
    initXenditCheckout();
});

document.addEventListener('DOMContentLoaded', () => {
    const widget = document.getElementById('webpushWidget');
    if (!widget) return;

    const toggleBtn = document.getElementById('webpushToggleBtn');
    const statusText = document.getElementById('webpushStatusText');
    const deviceMeta = document.getElementById('webpushDeviceMeta');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const statusUrl = widget.dataset.statusUrl;
    const subscribeUrl = widget.dataset.subscribeUrl;
    const unsubscribeUrl = widget.dataset.unsubscribeUrl;

    let currentState = {
        configured: false,
        vapidPublicKey: '',
        subscribed: false,
    };

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function setUi(message, btnLabel, disabled = false, meta = '') {
        if (statusText) statusText.textContent = message;
        if (deviceMeta) deviceMeta.textContent = meta;
        if (toggleBtn) {
            toggleBtn.textContent = btnLabel;
            toggleBtn.disabled = disabled;
        }
    }

    async function getRegistration() {
        if (!('serviceWorker' in navigator)) return null;
        await navigator.serviceWorker.register('/sw.js', { scope: '/' });
        return navigator.serviceWorker.ready;
    }

    async function refreshStatus() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            setUi('Browser ini belum mendukung Web Push Notification.', 'Tidak Didukung', true);
            return;
        }

        try {
            const res = await fetch(statusUrl, { headers: { Accept: 'application/json' } });
            const data = await res.json();

            currentState.configured = Boolean(data.configured);
            currentState.vapidPublicKey = data.vapid_public_key || '';

            if (!currentState.configured) {
                setUi('Web Push belum dikonfigurasi oleh admin (VAPID key belum diisi).', 'Belum Dikonfigurasi', true);
                return;
            }

            if (Notification.permission === 'denied') {
                setUi('Izin notifikasi diblokir di browser. Aktifkan lewat pengaturan situs browser.', 'Izin Diblokir', true);
                return;
            }

            const reg = await getRegistration();
            const sub = reg ? await reg.pushManager.getSubscription() : null;
            currentState.subscribed = Boolean(sub) && Number(data.active_count || 0) > 0;

            const activeDevices = Number(data.active_count || 0);
            const metaText = activeDevices > 0 ? `${activeDevices} perangkat aktif terdaftar pada akun Anda.` : 'Belum ada perangkat aktif.';

            if (currentState.subscribed) {
                setUi('Notifikasi push aktif pada perangkat ini.', 'Nonaktifkan Notifikasi', false, metaText);
            } else {
                setUi('Aktifkan notifikasi untuk menerima update status secara real-time.', 'Aktifkan Notifikasi', false, metaText);
            }
        } catch (_) {
            setUi('Gagal memeriksa status notifikasi push.', 'Coba Lagi', false);
        }
    }

    toggleBtn?.addEventListener('click', async () => {
        if (!currentState.configured) return;
        toggleBtn.disabled = true;

        try {
            const reg = await getRegistration();
            if (!reg) {
                setUi('Service Worker tidak tersedia.', 'Tidak Didukung', true);
                return;
            }

            if (currentState.subscribed) {
                const sub = await reg.pushManager.getSubscription();
                await fetch(unsubscribeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ endpoint: sub ? sub.endpoint : null }),
                });

                if (sub) {
                    await sub.unsubscribe().catch(() => {});
                }
                await refreshStatus();
                return;
            }

            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                await refreshStatus();
                return;
            }

            const subscription = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(currentState.vapidPublicKey),
            });

            const json = subscription.toJSON();
            const saveRes = await fetch(subscribeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    endpoint: json.endpoint,
                    keys: json.keys,
                    content_encoding: 'aes128gcm',
                }),
            });

            if (!saveRes.ok) {
                const err = await saveRes.json().catch(() => ({}));
                setUi(err.message || 'Gagal menyimpan subscription notifikasi.', 'Aktifkan Notifikasi', false);
                return;
            }

            await refreshStatus();
        } catch (_) {
            setUi('Terjadi kendala saat mengatur izin notifikasi.', 'Coba Lagi', false);
        }
    });

    refreshStatus();
});

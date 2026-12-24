<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Push Notification Tester</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f6f8; padding: 30px; }
        .card { max-width: 650px; margin: auto; background: #fff; padding: 25px; border: 1px solid #ddd; border-radius: 12px; }
        button { padding: 10px 16px; border: none; border-radius: 6px; background: #2563eb; color: white; cursor: pointer; }
        textarea { width: 100%; padding: 12px; margin-bottom: 10px; border: 1px solid #ddd; border-radius: 6px; resize: vertical; }
        #status { padding: 12px; background: #f1f5f9; border-radius: 6px; }
        pre { background: #f1f5f9; padding: 15px; border-radius: 6px; white-space: pre-wrap; overflow-wrap: anywhere; }
    </style>
</head>
<body>
    <div class="card">
        <h2>DDK Push Notification Tester</h2>
        <p id="status">Notifikasi belum diaktifkan.</p>
        <button id="enableNotification">Aktifkan Notifikasi</button>

        <h4>Firebase Installation ID</h4>
        <textarea id="registrationId" rows="3" readonly></textarea>
        <button id="copyId">Salin ID</button>

        <h4>Notifikasi Terakhir</h4>
        <pre id="result">Belum ada notifikasi.</pre>
    </div>

    <script src="/js/firebase-config.js"></script>
    <script type="module">
        import { initializeApp } from 'https://www.gstatic.com/firebasejs/13.0.0/firebase-app.js';
        import {
            getMessaging,
            register,
            onRegistered,
            onMessage,
            isSupported
        } from 'https://www.gstatic.com/firebasejs/13.0.0/firebase-messaging.js';

        const status = document.getElementById('status');
        const registrationId = document.getElementById('registrationId');
        const enableButton = document.getElementById('enableNotification');

        if (!(await isSupported())) {
            status.textContent = 'Browser tidak mendukung Firebase Messaging.';
            enableButton.disabled = true;
        } else {
            const app = initializeApp(window.firebaseWebConfig);
            const messaging = getMessaging(app);

            // Menerima Firebase Installation ID
            onRegistered(messaging, (fid) => {
                registrationId.value = fid;
                status.textContent = 'Firebase berhasil terhubung.';
                status.style.background = '#dcfce7';
                status.style.color = '#166534';
            });

            // Mengaktifkan notifikasi
            enableButton.addEventListener('click', async () => {
                try {
                    status.textContent = 'Meminta izin notifikasi...';

                    const permission = await Notification.requestPermission();

                    if (permission !== 'granted') {
                        throw new Error('Izin notifikasi tidak diberikan.');
                    }

                    status.textContent = 'Mendaftarkan perangkat...';

                    await register(messaging, {
                        vapidKey: window.firebaseVapidKey
                    });
                } catch (error) {
                    status.textContent = error.message;
                    status.style.background = '#fee2e2';
                    console.error(error);
                }
            });

            // Menerima notifikasi saat halaman aktif
            onMessage(messaging, async (payload) => {
                document.getElementById('result').textContent =
                    JSON.stringify(payload, null, 2);

                const notification = payload.notification || {};
                const registrations = await navigator.serviceWorker.getRegistrations();
                const registration = registrations.find(item =>
                    item.active &&
                    new URL(item.active.scriptURL).pathname === '/firebase-messaging-sw.js'
                );

                if (registration) {
                    await registration.showNotification(
                        notification.title || 'DDK Notification',
                        { body: notification.body || '' }
                    );
                }
            });
        }

        // Salin Firebase Installation ID
        document.getElementById('copyId').addEventListener('click', async () => {
            if (!registrationId.value) return;

            try {
                await navigator.clipboard.writeText(registrationId.value);
                alert('Firebase Installation ID berhasil disalin.');
            } catch (error) {
                console.error(error);
                alert('Gagal menyalin ID.');
            }
        });
    </script>
</body>
</html>
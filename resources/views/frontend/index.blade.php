<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Antrian Online - Display</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body {
                background: linear-gradient(135deg, #1a1c20 0%, #2d3436 100%);
                min-height: 100vh;
                color: #fff;
                overflow: hidden
            }

            .current-queue {
                font-size: 12rem;
                font-weight: 700;
                color: #ffc107;
                text-shadow: 0 0 50px rgba(255, 193, 7, .5);
                line-height: 1
            }

            .counter-name {
                font-size: 3rem;
                color: #17a2b8
            }

            .service-name {
                font-size: 1.5rem;
                color: #6dd5ed
            }

            .header-text {
                color: #adb5bd;
                font-size: 2rem;
                letter-spacing: 5px
            }

            .next-queue-item {
                background: rgba(255, 255, 255, .15);
                border-radius: 1rem;
                padding: 1.5rem;
                margin: .5rem 0
            }

            .next-number {
                font-size: 2.5rem;
                font-weight: 700;
                color: #fff
            }

            .next-category {
                color: #6dd5ed;
                font-size: 1rem
            }

            .running-text {
                background: rgba(0, 0, 0, .7);
                padding: 1rem 0;
                overflow: hidden;
                white-space: nowrap;
                color: #ffc107
            }

            .running-text span {
                display: inline-block;
                animation: scroll 20s linear infinite
            }

            @keyframes scroll {
                0% {
                    transform: translateX(100vw)
                }

                100% {
                    transform: translateX(-100%)
                }
            }

            .blink {
                animation: blink 1s ease-in-out infinite
            }

            @keyframes blink {

                0%,
                100% {
                    opacity: 1
                }

                50% {
                    opacity: .6
                }
            }

            .no-queue-text {
                color: #6c757d;
                font-size: 1.2rem
            }

            .sidebar-title {
                color: #ffc107;
                font-weight: 600
            }
        </style>
    </head>

    <body>
        <div class="container-fluid py-3">
            <div class="row">
                <div class="col-md-8">
                    <div class="text-center">
                        <h2 class="mb-0 header-text">NOMOR ANTRIAN</h2>
                        <div id="current-number" class="current-queue blink">---</div>
                        <div id="counter-name" class="counter-name">-</div>
                        <div id="service-name" class="service-name mt-3">-</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bg-dark bg-opacity-50 rounded-3 p-4 h-100">
                        <h4 class="sidebar-title mb-4 text-center">ANTRIAN BERIKUTNYA</h4>
                        <div id="next-queues"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="running-text position-fixed bottom-0 w-100">
            <span id="running-text-content">Selamat datang di Layanan Antrian Online. Harap menunggu nomor antrian Anda
                dipanggil.</span>
        </div>

        <audio id="notification-sound" preload="auto">
            <source src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3" type="audio/mpeg">
        </audio>

        <script>
            let lastQueueNumber = null;

            function fetchQueueStatus() {
                fetch('/api/queue-status')
                    .then(r => r.json())
                    .then(res => {
                        const data = res.data;

                        if (data.current_queue) {
                            const newNumber = data.current_queue.queue_number;
                            document.getElementById('current-number').textContent = newNumber;
                            document.getElementById('counter-name').textContent = data.current_queue.counter || '-';
                            document.getElementById('service-name').textContent = data.current_queue.service_category ||
                                '-';

                            if (lastQueueNumber && lastQueueNumber !== newNumber) {
                                try {
                                    document.getElementById('notification-sound').play();
                                } catch (e) {}
                            }
                            lastQueueNumber = newNumber;
                        } else {
                            document.getElementById('current-number').textContent = '---';
                            document.getElementById('counter-name').textContent = '-';
                            document.getElementById('service-name').textContent = 'Tidak ada antrian aktif';
                        }

                        const nextContainer = document.getElementById('next-queues');
                        if (data.waiting_queues && data.waiting_queues.length > 0) {
                            nextContainer.innerHTML = data.waiting_queues.map(q => `
                                <div class="next-queue-item d-flex justify-content-between align-items-center">
                                    <span class="next-number">${q.queue_number}</span>
                                    <span class="next-category">${q.service_category || '-'}</span>
                                </div>
                            `).join('');
                        } else {
                            nextContainer.innerHTML = '<p class="text-center no-queue-text">Tidak ada antrian menunggu</p>';
                        }
                    })
                    .catch(e => console.error('Error:', e));
            }

            fetchQueueStatus();
            setInterval(fetchQueueStatus, 3000);
        </script>
    </body>

</html>

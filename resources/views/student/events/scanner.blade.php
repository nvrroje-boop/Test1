@extends('layouts.app')

@section('title', 'Scan Event QR')
@section('page_title', 'Scan Event QR')
@section('page_subtitle', 'Use your camera to scan event QR codes for mobile-friendly self check-in.')

@push('page-css')
<style>
    .scanner-wrap { max-width: 760px; margin: 0 auto; display: grid; gap: 1rem; }
    .scanner-video { width: 100%; border-radius: 16px; background: #111; min-height: 260px; object-fit: cover; }
    .scanner-toolbar { display: flex; gap: 0.6rem; flex-wrap: wrap; }
    .scanner-status { padding: 0.8rem; border-radius: 12px; background: #f3f6f4; }
</style>
@endpush

@section('content')
    <div class="scanner-wrap">
        <x-card title="Camera Scanner" subtitle="Point your camera at the event QR code.">
            <video id="qrVideo" class="scanner-video" playsinline muted></video>
            <div class="scanner-toolbar" style="margin-top:0.8rem;">
                <x-button type="button" id="startScanBtn">Start Camera</x-button>
                <x-button type="button" id="stopScanBtn" variant="secondary">Stop Camera</x-button>
                <x-button :href="route('student.events.index')" variant="ghost">Back to Events</x-button>
            </div>
            <p class="scanner-status" id="scanStatus">Scanner idle.</p>
        </x-card>

        <x-card title="Manual Fallback" subtitle="Paste the event self-check link if camera scan is not supported.">
            <form id="manualScanForm" class="portal-form-stack">
                <label for="scanUrl">Event Self Check-In URL</label>
                <input id="scanUrl" type="url" class="form-input" placeholder="https://.../student/events/{id}/self-scan?token=...">
                <x-button type="submit">Open Check-In Link</x-button>
            </form>
        </x-card>
    </div>
@endsection

@push('page-js')
<script>
(() => {
    const video = document.getElementById('qrVideo');
    const status = document.getElementById('scanStatus');
    const startBtn = document.getElementById('startScanBtn');
    const stopBtn = document.getElementById('stopScanBtn');
    const manualForm = document.getElementById('manualScanForm');
    const manualUrlInput = document.getElementById('scanUrl');
    let stream = null;
    let timer = null;

    const isSelfScanUrl = (raw) => {
        try {
            const url = new URL(raw, window.location.origin);
            return /\/student\/events\/\d+\/self-scan/.test(url.pathname);
        } catch (_) {
            return false;
        }
    };

    const openIfValid = (raw) => {
        if (!isSelfScanUrl(raw)) {
            status.textContent = 'Scanned code is not a valid student self-check URL.';
            return;
        }
        window.location.href = raw;
    };

    const stop = () => {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
        if (stream) {
            stream.getTracks().forEach((t) => t.stop());
            stream = null;
        }
        video.srcObject = null;
        status.textContent = 'Scanner stopped.';
    };

    const start = async () => {
        if (!('BarcodeDetector' in window)) {
            status.textContent = 'BarcodeDetector is not supported on this browser. Use manual fallback.';
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();
            status.textContent = 'Camera running. Point at QR code.';

            const detector = new BarcodeDetector({ formats: ['qr_code'] });
            timer = setInterval(async () => {
                if (!video.videoWidth || !video.videoHeight) return;
                try {
                    const barcodes = await detector.detect(video);
                    if (barcodes.length) {
                        const value = barcodes[0].rawValue || '';
                        status.textContent = 'QR detected. Opening...';
                        stop();
                        openIfValid(value);
                    }
                } catch (_) {}
            }, 500);
        } catch (_) {
            status.textContent = 'Unable to open camera. Check browser permission.';
        }
    };

    startBtn?.addEventListener('click', start);
    stopBtn?.addEventListener('click', stop);
    manualForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        openIfValid(manualUrlInput.value);
    });
})();
</script>
@endpush


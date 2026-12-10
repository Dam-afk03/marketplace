<div id="webpushWidget"
     class="checkout-panel mb-4"
     style="padding: 1.15rem 1.25rem;"
     data-status-url="{{ route('push.status') }}"
     data-subscribe-url="{{ route('push.subscribe') }}"
     data-unsubscribe-url="{{ route('push.unsubscribe') }}">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <strong class="d-block mb-1">Notifikasi Push Perangkat</strong>
            <p id="webpushStatusText" class="mb-1" style="font-size: 0.92rem; opacity: 0.85;">
                Memeriksa dukungan notifikasi perangkat...
            </p>
            <small id="webpushDeviceMeta" style="opacity: 0.7;"></small>
        </div>
        <button type="button" id="webpushToggleBtn" class="catalog-buy" style="border: none; cursor: pointer;" disabled>
            Memuat...
        </button>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/webpush.js') }}"></script>
@endpush

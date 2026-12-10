<footer class="footer" id="kontak">
    <div class="footer-container">
        <div class="footer-brand">
            <h2>{{ config('app.name') }}</h2>
            <p>{{ config('app.name') }} adalah marketplace akun game yang menyediakan akun berkualitas dengan informasi yang jelas untuk para gamers Indonesia.</p>
        </div>
        <div class="footer-links">
            <h3>Menu</h3>
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('accounts') }}">Akun</a>
            <a href="{{ route('how-to-buy') }}">Cara Beli</a>
            <a href="{{ route('testimonials') }}">Testimoni</a>
            <a href="{{ route('contact') }}">Kontak</a>
        </div>
        <div class="footer-links">
            <h3>Sosial Media</h3>
            <a href="{{ config('store.instagram') ?: '#' }}" target="_blank" rel="noopener">Instagram</a>
            <a href="{{ config('store.tiktok') ?: '#' }}" target="_blank" rel="noopener">TikTok</a>
            <a href="https://wa.me/{{ config('store.whatsapp') }}" target="_blank" rel="noopener">WhatsApp</a>
        </div>
        <div class="footer-links">
            <h3>Kontak</h3>
            <p>Email: {{ config('store.email') }}</p>
            <p>WhatsApp: {{ config('store.whatsapp_display') }}</p>
        </div>
    </div>
    <div class="footer-bottom"><p>© {{ date('Y') }} {{ config('app.name') }}. All Rights Reserved.</p></div>
</footer>

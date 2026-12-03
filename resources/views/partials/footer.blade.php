<footer class="footer-rb">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="brand-mark"><i class="bi bi-basket2-fill"></i></span>
                    <div>
                        <div class="brand-name text-white bengali">রান্নাবাড়ি</div>
                        <div class="brand-sub" style="color: rgba(255,255,255,.5)">Ranna Bari</div>
                    </div>
                </div>
                <p class="small mb-3" style="max-width: 22rem">
                    Ghar-er ranna, delivered with care. We help neighbourhood home cooks share
                    the food they love with families nearby.
                </p>
                <div class="d-flex gap-2">
                    <a href="#" class="btn-icon" style="background: rgba(255,255,255,.08); border-color: rgba(255,255,255,.15); color:#fff" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="btn-icon" style="background: rgba(255,255,255,.08); border-color: rgba(255,255,255,.15); color:#fff" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="btn-icon" style="background: rgba(255,255,255,.08); border-color: rgba(255,255,255,.15); color:#fff" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="mb-3">Explore</h6>
                <div class="d-flex flex-column gap-2">
                    <a href="{{ route('browse') }}">Browse kitchens</a>
                    <a href="{{ route('how') }}">How it works</a>
                    <a href="{{ route('faq') }}">FAQ</a>
                    <a href="{{ route('about') }}">Our story</a>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="mb-3">For you</h6>
                <div class="d-flex flex-column gap-2">
                    <a href="{{ route('register') }}">Create an account</a>
                    <a href="{{ route('login') }}">Sign in</a>
                    <a href="{{ route('register') }}">Become a home cook</a>
                    <a href="{{ route('register') }}">Deliver with us</a>
                </div>
            </div>
            <div class="col-lg-4">
                <h6 class="mb-3">Get in touch</h6>
                <div class="d-flex flex-column gap-2 small">
                    <span><i class="bi bi-telephone me-2"></i>{{ $supportPhone ?? '+91 98300 00000' }}</span>
                    <span><i class="bi bi-envelope me-2"></i>{{ $supportEmail ?? 'hello@rannabari.in' }}</span>
                    <span><i class="bi bi-geo-alt me-2"></i>Salt Lake, Kolkata, West Bengal</span>
                </div>
                <div class="mt-3 small" style="color: rgba(255,255,255,.45)">
                    Payments by cash or UPI. UPI references are verified manually by our team.
                </div>
            </div>
        </div>
        <hr style="border-color: rgba(255,255,255,.12); margin: 2rem 0 1rem">
        <div class="d-flex flex-wrap justify-content-between gap-2 small" style="color: rgba(255,255,255,.45)">
            <span>© {{ date('Y') }} Ranna Bari. Made with care in Kolkata.</span>
            <span>Home-style food, neighbourhood love.</span>
        </div>
    </div>
</footer>

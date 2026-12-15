<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PT Indo Aero Semesta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
    <div class="topbar">
        <div class="container topbar-content">
            <span>📍 Jl. Peta Barat No.88F, Kalideres, Jakarta Barat</span>
            <span>✉ marketing@indoaerosemesta.com</span>
            <span>🕒 09:00 AM - 18:00 PM</span>
        </div>
    </div>

    {{-- Navbar + hero memakai satu gradasi supaya warnanya menyatu --}}
    <div class="site-head">
        <nav>
            <div class="container navbar">
                <img src="{{ asset('images/logo.png') }}" class="logo" alt="Indo Aero Semesta">
                <ul>
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="#parts">Parts</a></li>
                    <li><a href="#" id="contactBtn">Contact</a></li>
                    <li class="phone">📞 +62-21 5456557</li>
                </ul>
            </div>
        </nav>
        @yield('hero')
    </div>

    <div id="contactModal" class="modal">
        <div class="modal-content">
            <span class="close-contact">&times;</span>
            <img src="{{ asset('images/logo.png') }}" class="modal-logo" alt="">
            <h2>PT Indo Aero Semesta</h2>
            <hr>
            <p>📍 Jl. Peta Barat No.88F, Kalideres, Jakarta Barat</p>
            <p>✉ <a href="mailto:marketing@indoaerosemesta.com">marketing@indoaerosemesta.com</a></p>
            <p>📞 <a href="tel:+62215456557">+62 21-5456557</a></p>
            <p>🕒 Monday - Friday<br>09.00 AM - 18.00 PM</p>
            <button class="close-contact-btn">Close</button>
        </div>
    </div>

    @yield('content')

    <footer>© {{ date('Y') }} PT Indo Aero Semesta</footer>

    <script src="{{ asset('js/customer.js') }}"></script>
</body>
</html>

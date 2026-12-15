<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin - PT Indo Aero Semesta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="adm">

    <header class="topbar">
        <button id="menuBtn" class="menu-btn" aria-expanded="false" aria-controls="side">Menu</button>
        <h1 class="welcome">Welcome Back, <span id="userName">{{ $user->name }}</span></h1>

        <div class="avatar-wrap">
            <button id="avatarBtn" class="avatar" aria-label="Akun">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</button>
            <div id="userMenu" class="user-menu">
                <a href="#/settings">Settings</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <div class="shell" id="shell">
        <aside class="side" id="side">
            <div class="side-bg"></div>
            <nav class="side-nav">
                <a href="#/home" class="item" data-nav="home" style="--i:0">Beranda</a>

                <button class="item item-toggle" id="detailToggle" data-nav="detail" style="--i:1" aria-expanded="false">
                    <span>Detail Barang</span><span class="chev">⌄</span>
                </button>
                <div class="sub" id="sub">
                    <div class="sub-inner">
                        <input type="search" id="nameFilter" class="name-filter" placeholder="Cari nama part...">
                        <div class="sub-list" id="nameList"></div>
                    </div>
                </div>

                <a href="#/catalog" class="item" data-nav="catalog" style="--i:2">Catalog</a>
                <a href="#/reports" class="item" data-nav="reports" style="--i:3">Reports</a>
                <a href="#/settings" class="item" data-nav="settings" style="--i:4">Settings</a>
            </nav>
        </aside>

        <main class="main" id="main">
            <div id="view" class="view"></div>
        </main>
    </div>

    <div id="backdrop" class="backdrop"></div>
    <div id="toast" class="toast" role="status"></div>

    <div id="dialog" class="dialog" aria-hidden="true">
        <div class="dialog-box" role="dialog" aria-modal="true">
            <div id="dialogBody"></div>
        </div>
    </div>

    <script>window.ADMIN = { exportUrl: @json(route('admin.export')), customerUrl: @json(route('home')), username: @json($user->username) };</script>
    <script src="{{ asset('js/admin.js') }}"></script>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PT Indo Aero Semesta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Poppins, Arial, sans-serif; }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            background: #eef6fb;
            color: #14213d;
        }

        .top-line { width: 100%; height: 8px; background: linear-gradient(90deg, #0a5cc0, #4ba0f5); }

        main { width: 90%; max-width: 460px; text-align: center; padding: 40px 0; }

        .logo { width: 170px; height: auto; margin-bottom: 28px; }

        h1 { font-size: 26px; font-weight: 600; margin-bottom: 8px; }

        .subtitle { color: #5b6b7d; font-size: 15px; line-height: 1.6; margin-bottom: 32px; }

        .btn-customer {
            display: block;
            width: 100%;
            padding: 14px;
            border-radius: 8px;
            background: #0c73d8;
            color: #fff;
            text-decoration: none;
            font-weight: 500;
            transition: background .2s;
        }
        .btn-customer:hover { background: #0a5cc0; }

        footer { width: 100%; padding: 18px; text-align: center; font-size: 12px; color: #8a97a6; }

        /* Tombol admin sengaja kecil dan tidak mencolok */
        .admin-link {
            display: inline-block;
            margin-left: 10px;
            padding: 3px 10px;
            border: 1px solid #c3d3e3;
            border-radius: 4px;
            color: #6b7c8f;
            font-size: 11px;
            text-decoration: none;
            transition: all .2s;
        }
        .admin-link:hover { background: #0c73d8; border-color: #0c73d8; color: #fff; }
    </style>
</head>
<body>
    <div class="top-line"></div>

    <main>
        <img src="{{ asset('images/logo.png') }}" alt="Indo Aero Semesta" class="logo">
        <h1>Welcome to Indo Aero Warehouse</h1>
        <p class="subtitle">Browse the aircraft parts available in our warehouse.<br>No account needed.</p>
        <a href="{{ route('home') }}" class="btn-customer">Continue as Customer</a>
    </main>

    <footer>
        © {{ date('Y') }} PT Indo Aero Semesta
        <a href="{{ route('admin.login') }}" class="admin-link">Login as Admin</a>
    </footer>
</body>
</html>

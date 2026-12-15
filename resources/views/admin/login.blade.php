<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Indo Aero Semesta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Poppins, Arial, sans-serif; }
        body { min-height: 100vh; display: flex; justify-content: center; align-items: center; background: #eef6fb; color: #14213d; }
        .login-box { width: 90%; max-width: 400px; background: #fff; padding: 36px; border-radius: 12px; box-shadow: 0 6px 24px rgba(10, 92, 192, .1); border-top: 5px solid #0c73d8; }
        h1 { font-size: 22px; text-align: center; margin-bottom: 6px; }
        .subtitle { text-align: center; color: #6b7280; font-size: 14px; margin-bottom: 26px; }
        label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 500; }
        input[type=text], input[type=password] { width: 100%; padding: 12px; margin-bottom: 18px; border: 1px solid #cdd7e1; border-radius: 8px; outline: none; font-size: 14px; transition: border-color .2s, box-shadow .2s; }
        input:focus { border-color: #0c73d8; box-shadow: 0 0 0 3px rgba(12, 115, 216, .15); }
        .remember { display: flex; align-items: center; gap: 8px; font-size: 13px; margin-bottom: 20px; color: #4b5563; }
        button { width: 100%; padding: 12px; border: none; border-radius: 8px; background: #0c73d8; color: #fff; font-weight: 600; font-size: 15px; cursor: pointer; transition: background .2s; }
        button:hover { background: #0a5cc0; }
        .error { background: #fdecec; color: #b42318; border-radius: 8px; padding: 10px 12px; font-size: 13px; margin-bottom: 18px; }
        .back { display: block; text-align: center; margin-top: 18px; color: #6b7280; font-size: 13px; text-decoration: none; }
        .back:hover { color: #0c73d8; }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>Admin Login</h1>
        <p class="subtitle">Masuk untuk mengelola data part</p>

        @if($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}">
            @csrf
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" autofocus required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>

            <label class="remember"><input type="checkbox" name="remember" value="1"> Ingat saya</label>

            <button type="submit">Login</button>
        </form>

        <a href="{{ route('access') }}" class="back">← Kembali</a>
    </div>
</body>
</html>

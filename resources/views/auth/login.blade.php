<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk — OVI CAFE POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                colors: { espresso: '#4B2E20', deep: '#2A1810', cream: '#F5EBDD', caramel: '#C68E3F', warm: '#FFFBF5' }
            } }
        }
    </script>
</head>
<body class="bg-espresso font-sans min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-sm">
        <div class="text-center mb-6">
            <div class="text-5xl mb-2">☕</div>
            <h1 class="text-3xl font-bold text-cream">OVI CAFE</h1>
            <p class="text-caramel text-sm tracking-widest">POS</p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="bg-warm rounded-2xl p-6 shadow-xl space-y-4">
            @csrf

            @if ($errors->any())
                <div class="bg-red-100 text-red-800 text-sm rounded-lg p-3">{{ $errors->first() }}</div>
            @endif

            <div>
                <label class="block text-sm font-medium text-deep mb-1" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       class="w-full rounded-lg border border-cream bg-white px-3 py-3 focus:outline-none focus:ring-2 focus:ring-caramel">
            </div>

            <div>
                <label class="block text-sm font-medium text-deep mb-1" for="password">Password</label>
                <input id="password" name="password" type="password" required
                       class="w-full rounded-lg border border-cream bg-white px-3 py-3 focus:outline-none focus:ring-2 focus:ring-caramel">
            </div>

            <label class="flex items-center gap-2 text-sm text-deep">
                <input type="checkbox" name="remember" class="rounded"> Ingat saya
            </label>

            <button type="submit"
                    class="w-full bg-caramel hover:bg-yellow-700 text-white font-semibold rounded-lg py-3">
                Masuk
            </button>
        </form>
    </div>
</body>
</html>

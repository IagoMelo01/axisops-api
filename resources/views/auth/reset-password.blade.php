{{-- resources/views/auth/reset-password.blade.php --}}
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Redefinir senha</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
  <div class="w-full max-w-md bg-white rounded-2xl shadow-lg p-6">
    <h1 class="text-2xl font-semibold text-gray-900 mb-1">Redefinir senha</h1>
    <p class="text-sm text-gray-500 mb-6">Defina uma nova senha para sua conta.</p>

    @if (session('status'))
      <div class="mb-4 rounded-lg border border-green-300 bg-green-50 p-3 text-green-800 text-sm">
        {{ session('status') }}
      </div>
    @endif

    @if ($errors->any())
      <div class="mb-4 rounded-lg border border-red-300 bg-red-50 p-3 text-red-800 text-sm">
        <ul class="list-disc pl-5 space-y-1">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('password.update.web') }}" class="space-y-4" id="resetForm" autocomplete="off">
      @csrf

      <input type="hidden" name="token" value="{{ $token }}">
      <input type="hidden" name="email" value="{{ $email }}">

      <div>
        <label class="text-sm text-gray-700 mb-1 block">Nova senha</label>
        <div class="relative">
          <input
            id="password"
            type="password"
            name="password"
            minlength="8"
            class="w-full rounded-xl border border-gray-300 pr-12 px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500"
            placeholder="Mínimo 8 caracteres"
            required
            autocomplete="new-password"
          >
          <button type="button" id="togglePwd" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-600">👁️</button>
        </div>
        <div class="h-1.5 mt-2 w-full bg-gray-200 rounded-full overflow-hidden">
          <div id="strengthBar" class="h-full" style="width:0%"></div>
        </div>
      </div>

      <div>
        <label class="text-sm text-gray-700 mb-1 block">Confirmar nova senha</label>
        <div class="relative">
          <input
            id="password_confirmation"
            type="password"
            name="password_confirmation"
            class="w-full rounded-xl border border-gray-300 pr-12 px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500"
            placeholder="Repita a nova senha"
            required
            autocomplete="new-password"
          >
          <button type="button" id="toggleConfirm" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-600">👁️</button>
        </div>
      </div>

      <button type="submit" class="w-full rounded-xl bg-emerald-600 text-white py-2.5 font-medium shadow hover:bg-emerald-700" id="submitBtn">
        Salvar nova senha
      </button>

      <p class="text-xs text-gray-500 text-center">O link de redefinição expira após algum tempo. Caso não funcione, solicite um novo.</p>
    </form>
  </div>

  <script>
    const pwd = document.getElementById('password');
    const confirmPwd = document.getElementById('password_confirmation');
    const togglePwd = document.getElementById('togglePwd');
    const toggleConfirm = document.getElementById('toggleConfirm');
    const submitBtn = document.getElementById('submitBtn');
    const bar = document.getElementById('strengthBar');

    function scorePassword(p) {
      let s = 0;
      if (!p) return 0;
      if (p.length >= 8) s++;
      if (/[A-Z]/.test(p)) s++;
      if (/[a-z]/.test(p)) s++;
      if (/\d/.test(p)) s++;
      if (/[^A-Za-z0-9]/.test(p)) s++;
      return Math.min(s, 5);
    }

    function updateStrength() {
      const s = scorePassword(pwd.value);
      const pct = (s / 5) * 100;
      bar.style.width = pct + '%';
      bar.className = 'h-full ' + (s <= 2 ? 'bg-red-400' : (s === 3 ? 'bg-yellow-400' : 'bg-green-500'));
      submitBtn.disabled = !pwd.value || pwd.value !== confirmPwd.value;
    }

    togglePwd.addEventListener('click', () => {
      pwd.type = pwd.type === 'password' ? 'text' : 'password';
    });
    toggleConfirm.addEventListener('click', () => {
      confirmPwd.type = confirmPwd.type === 'password' ? 'text' : 'password';
    });

    pwd.addEventListener('input', updateStrength);
    confirmPwd.addEventListener('input', updateStrength);
    updateStrength();
  </script>
</body>
</html>

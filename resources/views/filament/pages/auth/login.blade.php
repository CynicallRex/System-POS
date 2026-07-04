{{-- resources/views/filament/pages/auth/login.blade.php --}}
<x-filament-panels::page.simple>

    <style>
        :root {
            --espresso: #1C1008;
            --bark:     #3D2B1A;
            --wood:     #6B4226;
            --caramel:  #A0622A;
            --honey:    #C8893F;
            --cream:    #F5EDD8;
            --parchment:#E8D9BC;
            --forest:   #2D4A2F;
            --white:    #FDFAF5;
        }

        /* Ocultar el card por defecto de Filament y el header */
        .fi-simple-main-ctn { padding: 0 !important; }
        .fi-simple-header   { display: none !important; }
        .fi-simple-main     { padding: 0 !important; max-width: 100vw !important; width: 100vw !important; }

        /* Layout split screen */
        .login-wrap {
            display: flex;
            min-height: 100vh;
            font-family: 'DM Sans', sans-serif;
        }

        /* Panel izquierdo */
        .login-left {
            flex: 0 0 55%;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background:
                radial-gradient(ellipse at 30% 20%, rgba(45,74,47,0.8) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 80%, rgba(107,66,38,0.6) 0%, transparent 55%),
                linear-gradient(160deg, #0d1a0e 0%, #1C1008 40%, #2D4A2F 100%);
        }

        .particles { position: absolute; inset: 0; overflow: hidden; pointer-events: none; }
        .particle  { position: absolute; border-radius: 50%; opacity: 0; animation: float-particle linear infinite; }

        @keyframes float-particle {
            0%   { opacity: 0; transform: translateY(100vh) rotate(0deg); }
            10%  { opacity: 0.6; }
            90%  { opacity: 0.3; }
            100% { opacity: 0; transform: translateY(-20px) rotate(360deg); }
        }

        .left-content {
            position: relative;
            z-index: 2;
            text-align: center;
            padding: 2rem;
            animation: fadeInLeft 1s ease 0.3s both;
        }

        @keyframes fadeInLeft {
            from { opacity: 0; transform: translateX(-30px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        .brand-name {
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.8rem, 3vw, 2.8rem);
            font-weight: 700;
            color: var(--cream);
            line-height: 1.2;
            margin-top: 1.5rem;
        }

        .brand-tagline {
            font-size: 0.9rem;
            color: rgba(245,237,216,0.6);
            margin-top: 0.5rem;
            letter-spacing: 0.15em;
            text-transform: uppercase;
        }

        .gold-line {
            width: 60px; height: 2px;
            background: linear-gradient(90deg, transparent, var(--honey), transparent);
            margin: 1rem auto;
        }

        /* Taza SVG */
        .cup-container { width: 180px; height: 180px; margin: 0 auto; filter: drop-shadow(0 8px 24px rgba(200,137,63,0.3)); }
        .steam-line    { opacity: 0; transition: opacity 0.5s ease; }
        .steam-visible { opacity: 1 !important; animation: steam 2s ease-in-out infinite; }

        @keyframes steam {
            0%,100% { transform: translateY(0) scaleX(1); opacity: 0.7; }
            50%      { transform: translateY(-8px) scaleX(0.8); opacity: 0.3; }
        }

        /* Panel derecho */
        .login-right {
            flex: 0 0 45%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: var(--espresso);
        }

        .login-card {
            width: 100%;
            max-width: 400px;
            background: var(--white);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 30px 80px rgba(0,0,0,0.4), 0 0 0 1px rgba(200,137,63,0.15);
            animation: fadeInUp 0.7s ease 0.2s both;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        .shake { animation: shake 0.4s ease; }
        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20% { transform: translateX(-8px); }
            40% { transform: translateX(8px); }
            60% { transform: translateX(-5px); }
            80% { transform: translateX(5px); }
        }

        .card-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--espresso);
            margin-bottom: 0.25rem;
        }

        .card-subtitle { font-size: 0.85rem; color: var(--caramel); margin-bottom: 1.5rem; }

        /* Sobrescribir estilos de Filament dentro del card */
        .login-card .fi-fo-field-wrp-label label {
            font-size: 0.75rem !important;
            font-weight: 600 !important;
            color: var(--wood) !important;
            text-transform: uppercase !important;
            letter-spacing: 0.06em !important;
        }

        .login-card input[type="text"],
        .login-card input[type="email"],
        .login-card input[type="password"] {
            background: var(--cream) !important;
            border: 1.5px solid var(--parchment) !important;
            border-radius: 10px !important;
            color: var(--espresso) !important;
            font-family: 'DM Sans', sans-serif !important;
            transition: all 0.25s ease !important;
        }

        .login-card input:focus {
            border-color: var(--honey) !important;
            background: var(--white) !important;
            box-shadow: 0 0 0 3px rgba(200,137,63,0.12) !important;
            outline: none !important;
        }

        /* Botón primario de Filament */
        .login-card .fi-btn-primary {
            background: linear-gradient(135deg, var(--caramel), var(--wood)) !important;
            color: var(--cream) !important;
            border-radius: 10px !important;
            width: 100% !important;
            font-size: 0.95rem !important;
            font-weight: 600 !important;
            box-shadow: 0 4px 15px rgba(107,66,38,0.35) !important;
            transition: all 0.25s ease !important;
        }

        .login-card .fi-btn-primary:hover {
            background: linear-gradient(135deg, var(--honey), var(--caramel)) !important;
            color: var(--espresso) !important;
            transform: translateY(-1px) !important;
        }

        /* Link olvidé contraseña */
        .login-card a {
            color: var(--caramel) !important;
            transition: color 0.2s !important;
        }
        .login-card a:hover { color: var(--honey) !important; }

        /* Checkbox recordarme */
        .login-card input[type="checkbox"] { accent-color: var(--honey) !important; }

        /* Divider Google */
        .divider {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin: 1.25rem 0;
            color: var(--parchment);
            font-size: 0.78rem;
            font-family: 'DM Sans', sans-serif;
        }
        .divider::before, .divider::after {
            content: ''; flex: 1; height: 1px; background: var(--parchment);
        }

        .btn-google {
            width: 100%;
            background: var(--white);
            color: var(--bark);
            border: 1.5px solid var(--parchment);
            border-radius: 10px;
            padding: 0.75rem;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            margin-top: 0;
        }
        .btn-google:hover { border-color: var(--honey); background: var(--cream); }

        /* Responsive */
        @media (max-width: 768px) {
            .login-left { display: none; }
            .login-right {
                flex: 1;
                background: linear-gradient(180deg, #1a2e1b 0%, var(--espresso) 40%);
                min-height: 100vh;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; }
        }
    </style>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

    <div class="login-wrap">

        {{-- Panel izquierdo: ambiente --}}
        <div class="login-left">
            <div class="particles" id="particles"></div>
            <div class="left-content">
                <div class="cup-container">
                    <svg width="180" height="180" viewBox="0 0 180 180" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path class="steam-line" id="steam1" d="M72 38 Q76 28 72 18" stroke="#E8D9BC" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                        <path class="steam-line" id="steam2" d="M90 34 Q94 22 90 12" stroke="#E8D9BC" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                        <path class="steam-line" id="steam3" d="M108 38 Q112 28 108 18" stroke="#E8D9BC" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                        <ellipse cx="90" cy="155" rx="55" ry="10" fill="#6B4226" opacity="0.8"/>
                        <ellipse cx="90" cy="153" rx="52" ry="8" fill="#A0622A"/>
                        <path d="M48 80 L58 148 Q58 155 68 155 L112 155 Q122 155 122 148 L132 80 Z" fill="#3D2B1A"/>
                        <clipPath id="coffee-clip">
                            <rect id="coffee-level" x="48" y="148" width="84" height="0"/>
                        </clipPath>
                        <path d="M48 80 L58 148 Q58 155 68 155 L112 155 Q122 155 122 148 L132 80 Z" fill="#C8893F" clip-path="url(#coffee-clip)"/>
                        <path id="coffee-surface" d="" stroke="#E2C47A" stroke-width="1.5" fill="none" opacity="0.6"/>
                        <ellipse cx="90" cy="80" rx="42" ry="10" fill="#6B4226"/>
                        <ellipse cx="90" cy="78" rx="40" ry="9" fill="#4A3728"/>
                        <ellipse cx="90" cy="80" rx="38" ry="8" fill="#1C1008"/>
                        <path d="M132 95 Q158 95 158 115 Q158 135 132 135" stroke="#6B4226" stroke-width="8" fill="none" stroke-linecap="round"/>
                        <path d="M132 100 Q150 100 150 115 Q150 130 132 130" stroke="#3D2B1A" stroke-width="4" fill="none" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="gold-line"></div>
                <div class="brand-name">El Rincón del Bosque</div>
                <div class="brand-tagline">Cafetería & Cabañas</div>
            </div>
        </div>

        {{-- Panel derecho: formulario Filament nativo --}}
        <div class="login-right">
            <div class="login-card" id="login-card">

                <h1 class="card-title">Bienvenido</h1>
                <p class="card-subtitle">Inicia sesión para continuar</p>

                {{-- Formulario Livewire de Filament — maneja el POST internamente --}}
                <x-filament-panels::form wire:submit="authenticate">
                    {{ $this->form }}

                    <x-filament-panels::form.actions
                        :actions="$this->getCachedFormActions()"
                        :full-width="$this->hasFullWidthFormActions()"
                    />
                </x-filament-panels::form>

                <div class="divider">o continúa con</div>

                <button type="button" class="btn-google" onclick="window.location.href='/auth/google'">
                    <svg width="18" height="18" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    Continuar con Google
                </button>

            </div>
        </div>
    </div>

    <script>
    // Animación taza — escucha el input de contraseña de Filament
    const coffeeLevel   = document.getElementById('coffee-level');
    const coffeeSurface = document.getElementById('coffee-surface');
    const steams        = ['steam1','steam2','steam3'].map(id => document.getElementById(id));
    const MAX_CHARS = 8;
    const CUP_HEIGHT = 68;

    function updateCup(len) {
        const ratio      = Math.min(len / MAX_CHARS, 1);
        const fillHeight = Math.round(CUP_HEIGHT * ratio);
        const yStart     = 148 - fillHeight;
        coffeeLevel.setAttribute('y', yStart);
        coffeeLevel.setAttribute('height', fillHeight);
        if (fillHeight > 2) {
            coffeeSurface.setAttribute('d',
                `M${48 + (CUP_HEIGHT - fillHeight) * 0.5} ${yStart} Q90 ${yStart - 3} ${132 - (CUP_HEIGHT - fillHeight) * 0.5} ${yStart}`
            );
        }
        steams.forEach(s => ratio >= 0.9
            ? s.classList.add('steam-visible')
            : s.classList.remove('steam-visible')
        );
    }

    // Filament renderiza el input de contraseña — lo buscamos después de que Livewire lo monte
    function attachPasswordListener() {
        const pwdInput = document.querySelector('input[type="password"]');
        if (pwdInput) {
            pwdInput.addEventListener('input', () => updateCup(pwdInput.value.length));
        } else {
            setTimeout(attachPasswordListener, 200);
        }
    }
    attachPasswordListener();

    // Partículas flotantes
    const pc = document.getElementById('particles');
    for (let i = 0; i < 18; i++) {
        const p = document.createElement('div');
        p.className = 'particle';
        const size = Math.random() * 5 + 2;
        p.style.cssText = `width:${size}px;height:${size}px;left:${Math.random()*100}%;` +
            `background:${Math.random()>0.5?'rgba(78,122,82,0.4)':'rgba(200,137,63,0.25)'};` +
            `animation-duration:${Math.random()*10+8}s;animation-delay:${Math.random()*12}s;`;
        pc.appendChild(p);
    }

    // Shake en error de autenticación
    document.addEventListener('livewire:navigated', () => {});
    window.addEventListener('load', () => {
        // Si Livewire reporta error de validación, agitar el card
        Livewire.on('form-validation-errors', () => {
            const card = document.getElementById('login-card');
            card.classList.add('shake');
            setTimeout(() => card.classList.remove('shake'), 500);
        });
    });
    </script>

</x-filament-panels::page.simple>
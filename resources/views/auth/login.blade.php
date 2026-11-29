@component('layouts.app', ['title' => 'Masuk - PuskesMap', 'bodyBg' => 'bg-[var(--surface)]'])
    <div class="relative flex min-h-dvh w-full items-center justify-center overflow-hidden px-4 py-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] sm:px-6 lg:px-8">
        {{-- Latar Ilustrasi Kota Bogor Full Screen --}}
        <div class="pointer-events-none fixed inset-0 z-0" aria-hidden="true">
            <img
                src="{{ asset('images/login-bg.png') }}"
                alt="Ilustrasi Tugu Kujang Kota Bogor"
                class="h-full w-full object-cover object-center"
            >
            <div class="absolute inset-0 bg-gradient-to-br from-[#F4F7F6]/70 via-[#FFFFFF]/55 to-[#E8F4F2]/75 backdrop-blur-[2px]"></div>
        </div>

        {{-- Panel Form Login --}}
        <main id="main-content" tabindex="-1" class="relative z-10 flex w-full max-w-[400px] flex-col items-center justify-center">
            <div class="w-full max-w-[400px] rounded-[20px] border border-[var(--border)] bg-[var(--base)]/95 p-6 shadow-[var(--shadow)] backdrop-blur-md sm:p-8">
                <header>
                    <a href="{{ route('home') }}"
                       aria-label="Kembali ke Beranda PuskesMap"
                       class="inline-flex min-h-11 items-center gap-2.5 rounded-full pr-2 text-base font-semibold text-[var(--accent)] transition-colors duration-150 motion-reduce:transition-none hover:underline focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2">
                        <img
                            src="{{ asset('images/logo-sm.png') }}"
                            alt="Logo PuskesMap"
                            class="h-9 w-auto object-contain"
                        >
                        <span>PuskesMap</span>
                    </a>

                    <h1 class="mt-6 text-[28px] font-semibold leading-[1.25] tracking-tight text-[var(--text)] [text-wrap:balance]">
                        Masuk ke Dashboard
                    </h1>
                    <p class="mt-2 max-w-[65ch] text-sm text-[var(--text-muted)] [text-wrap:pretty]">
                        Gunakan akun internal Dinas Kesehatan atau Administrator Kota Bogor.
                    </p>
                </header>

                @if (session('status'))
                    <p role="alert" class="mt-6 text-sm font-medium text-[var(--success)]">
                        {{ session('status') }}
                    </p>
                @endif

                <form
                    action="{{ route('login.attempt') }}"
                    method="POST"
                    x-data="{ submitting: false }"
                    x-init="$nextTick(() => {
                        const firstInvalid = $el.querySelector('[aria-invalid=\'true\']');
                        if (firstInvalid) {
                            firstInvalid.focus();
                        }
                    })"
                    @submit="submitting = true"
                    class="mt-8"
                >
                    @csrf

                    <div class="space-y-6">
                        <x-ui.input
                            name="email"
                            label="Email"
                            type="email"
                            autocomplete="username"
                            placeholder="nama@kotabogor.go.id"
                            :required="true"
                        />

                        <div x-data="{ showPassword: false }">
                            <x-ui.input
                                name="password"
                                label="Kata Sandi"
                                type="password"
                                x-bind:type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                :required="true"
                            >
                                <x-slot:suffix>
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                        :aria-pressed="showPassword.toString()"
                                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full text-[var(--text-muted)] transition-colors duration-150 motion-reduce:transition-none hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                                    >
                                        <x-lucide-eye x-show="!showPassword" class="size-5" aria-hidden="true" />
                                        <x-lucide-eye-off x-show="showPassword" x-cloak class="size-5" aria-hidden="true" />
                                    </button>
                                </x-slot:suffix>
                            </x-ui.input>
                        </div>
                    </div>

                    <div class="mt-8">
                        <button
                            type="submit"
                            :disabled="submitting"
                            :aria-busy="submitting.toString()"
                            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-full bg-[var(--accent)] px-5 py-2.5 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 disabled:bg-[var(--border)] disabled:text-[var(--text-muted)] disabled:cursor-not-allowed"
                        >
                            <x-lucide-loader-2 x-show="submitting" x-cloak class="size-4 shrink-0 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                            <span x-text="submitting ? 'Memproses...' : 'Masuk'">Masuk</span>
                        </button>
                    </div>
                </form>

                <div class="mt-6">
                    <x-ui.button variant="link" href="{{ route('home') }}">
                        <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                        <span>Kembali ke Beranda</span>
                    </x-ui.button>
                </div>
            </div>
        </main>
    </div>
@endcomponent

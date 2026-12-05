<x-layouts::auth title="Masuk">
    <div class="flex flex-col gap-8">
        <x-auth-header title="Masuk ke akun Anda" description="Masukkan email atau NIK dan kata sandi untuk melanjutkan." />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form
            x-data="{ submitting: false }"
            @submit="submitting = true"
            method="POST"
            action="{{ route('login.store') }}"
            class="flex flex-col gap-6"
        >
            @csrf

            <flux:field>
                <flux:label>Email atau NIK</flux:label>
                <flux:input
                    name="login"
                    :value="old('login')"
                    type="text"
                    required
                    autofocus
                    autocomplete="username"
                    inputmode="text"
                    placeholder="Masukkan email atau NIK 16 digit"
                />
                <flux:error name="login" />
            </flux:field>

            <flux:field>
                <div class="flex items-center justify-between gap-4">
                    <flux:label>Kata sandi</flux:label>
                    @if (Route::has('password.request'))
                        <flux:link class="text-sm" :href="route('password.request')">
                            Lupa kata sandi?
                        </flux:link>
                    @endif
                </div>
                <flux:input
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    viewable
                />
                <flux:error name="password" />
            </flux:field>

            <flux:checkbox name="remember" label="Ingat saya" :checked="old('remember')" />

            <div>
                <flux:button
                    variant="primary"
                    type="submit"
                    class="w-full"
                    data-test="login-button"
                    x-bind:disabled="submitting"
                >
                    <span x-show="!submitting">Masuk</span>
                    <span x-cloak x-show="submitting">Sedang masuk...</span>
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::auth>

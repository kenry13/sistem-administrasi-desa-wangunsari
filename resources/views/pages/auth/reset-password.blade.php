<x-layouts::auth title="Atur ulang kata sandi">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Atur ulang kata sandi" description="Buat kata sandi baru untuk akun Anda." />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-6">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <flux:field>
                <flux:label>Email</flux:label>
                <flux:input name="email" value="{{ request('email') }}" type="email" required autocomplete="email" />
                <flux:error name="email" />
            </flux:field>

            <flux:field>
                <flux:label>Kata sandi baru</flux:label>
                <flux:input
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Masukkan kata sandi baru"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />
                <flux:error name="password" />
            </flux:field>

            <flux:field>
                <flux:label>Konfirmasi kata sandi baru</flux:label>
                <flux:input
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi baru"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />
            </flux:field>

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="reset-password-button">
                    Simpan kata sandi baru
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::auth>

<x-layouts::auth title="Konfirmasi kata sandi">
    <div class="flex flex-col gap-6">
        <x-auth-header
            title="Konfirmasi kata sandi"
            description="Masukkan kata sandi Anda untuk melanjutkan."
        />

        <x-auth-session-status class="text-center" :status="session('status')" />


        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:field>
                <flux:label>Kata sandi</flux:label>
                <flux:input name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" viewable />
                <flux:error name="password" />
            </flux:field>

            <flux:button variant="primary" type="submit" class="w-full" data-test="confirm-password-button">
                Konfirmasi
            </flux:button>
        </form>
    </div>
</x-layouts::auth>

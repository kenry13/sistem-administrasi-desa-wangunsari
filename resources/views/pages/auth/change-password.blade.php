<x-layouts::auth title="Ganti Kata Sandi">
    <div class="flex flex-col gap-8">
        <x-auth-header
            title="Ganti kata sandi"
            description="Untuk melindungi akun Anda, buat kata sandi baru sebelum melanjutkan."
        />

        @if (session('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif

        <form method="POST" action="{{ route('password.change.update') }}" class="flex flex-col gap-6">
            @csrf

            <flux:field>
                <flux:label>Kata sandi saat ini</flux:label>
                <flux:input
                    name="current_password"
                    type="password"
                    required
                    autocomplete="current-password"
                    viewable
                />
                <flux:error name="current_password" />
            </flux:field>

            <flux:field>
                <flux:label>Kata sandi baru</flux:label>
                <flux:input
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    viewable
                />
                <flux:error name="password" />
            </flux:field>

            <flux:field>
                <flux:label>Ulangi kata sandi baru</flux:label>
                <flux:input
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    viewable
                />
            </flux:field>

            <flux:button variant="primary" type="submit" class="w-full">
                Simpan kata sandi
            </flux:button>
        </form>
    </div>
</x-layouts::auth>

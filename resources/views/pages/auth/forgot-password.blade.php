<x-layouts::auth title="Lupa kata sandi">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Lupa kata sandi" description="Masukkan email Anda untuk menerima tautan pengaturan ulang kata sandi." />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-6">
            @csrf

            <flux:field>
                <flux:label>Email</flux:label>
                <flux:input name="email" type="email" required autofocus autocomplete="email" placeholder="nama@contoh.id" />
                <flux:error name="email" />
            </flux:field>

            <flux:button variant="primary" type="submit" class="w-full" data-test="email-password-reset-link-button">
                Kirim tautan pengaturan ulang
            </flux:button>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-400">
            <span>Atau kembali ke</span>
            <flux:link :href="route('login')">halaman masuk</flux:link>
        </div>
    </div>
</x-layouts::auth>

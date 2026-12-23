@props([
    'step' => 1 // 1: Data Pesanan, 2: Pembayaran, 3: E-Tiket
])

<div class="mb-6 sm:mb-8">
    <div class="bg-white rounded-2xl border border-wukirsari-border p-4 sm:p-5 shadow-xs max-w-3xl mx-auto">
        <div class="flex items-center justify-between text-xs sm:text-sm font-medium">
            <!-- Step 1: Data Pesanan -->
            <div @if($step === 1) aria-current="step" @endif class="flex items-center gap-2 {{ $step > 1 ? 'text-wukirsari-primary font-semibold' : ($step === 1 ? 'text-wukirsari-primary font-bold' : 'text-merapiText-muted') }}">
                <span class="w-7 h-7 rounded-full {{ $step > 1 ? 'bg-wukirsari-sage text-wukirsari-primary' : ($step === 1 ? 'bg-wukirsari-primary text-white shadow-sm shadow-wukirsari-primary/30' : 'bg-wukirsari-sage text-merapiText-muted') }} flex items-center justify-center text-xs font-bold shrink-0">
                    @if($step > 1)
                        <svg class="w-4 h-4 text-wukirsari-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    @else
                        1
                    @endif
                </span>
                <span class="{{ $step === 1 ? 'inline' : 'hidden sm:inline' }}">Data Pesanan</span>
            </div>

            <div class="w-8 sm:w-16 h-0.5 {{ $step > 1 ? 'bg-wukirsari-primary' : 'bg-wukirsari-border' }}"></div>

            <!-- Step 2: Pembayaran -->
            <div @if($step === 2) aria-current="step" @endif class="flex items-center gap-2 {{ $step > 2 ? 'text-wukirsari-primary font-semibold' : ($step === 2 ? 'text-wukirsari-primary font-bold' : 'text-merapiText-muted') }}">
                <span class="w-7 h-7 rounded-full {{ $step > 2 ? 'bg-wukirsari-sage text-wukirsari-primary' : ($step === 2 ? 'bg-wukirsari-primary text-white shadow-sm shadow-wukirsari-primary/30' : 'bg-wukirsari-sage text-merapiText-muted') }} flex items-center justify-center text-xs font-bold shrink-0">
                    @if($step > 2)
                        <svg class="w-4 h-4 text-wukirsari-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    @else
                        2
                    @endif
                </span>
                <span>Pembayaran</span>
            </div>

            <div class="w-8 sm:w-16 h-0.5 {{ $step > 2 ? 'bg-wukirsari-primary' : 'bg-wukirsari-border' }}"></div>

            <!-- Step 3: E-Tiket -->
            <div @if($step === 3) aria-current="step" @endif class="flex items-center gap-2 {{ $step === 3 ? 'text-wukirsari-primary font-bold' : 'text-merapiText-muted' }}">
                <span class="w-7 h-7 rounded-full {{ $step === 3 ? 'bg-wukirsari-primary text-white shadow-sm shadow-wukirsari-primary/30' : 'bg-wukirsari-sage text-merapiText-muted' }} flex items-center justify-center text-xs font-bold shrink-0">
                    3
                </span>
                <span class="{{ $step === 3 ? 'inline' : 'hidden sm:inline' }}">E-Tiket</span>
            </div>
        </div>
    </div>
</div>

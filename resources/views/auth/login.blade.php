<x-layouts.guest :title="__('Welcome Back')">
    <div class="login-shell" data-login-page>
        <div class="login-stage">
            <div class="login-stage-bg" aria-hidden="true">
                <span class="login-blob login-blob-a"></span>
                <span class="login-blob login-blob-b"></span>
                <span class="login-blob login-blob-c"></span>
            </div>

            <div class="login-box">
                {{-- LEFT --}}
                <aside class="login-brand" aria-label="BYNNAS brand">
                    <div class="login-brand-top">
                        <div class="login-brand-lockup" aria-label="BYNNAS TCB Business Manager">
                            <img src="{{ asset('images/bynnas-tcb-mark.svg') }}" alt="" class="login-logo-mark-hd" width="56" height="56" decoding="async">
                            <span class="login-brand-lockup-copy">
                                <span class="login-brand-lockup-name">
                                    <span class="text-[#00471b]">BYNNAS</span>
                                    <span class="text-[#e11d2e]"> TCB</span>
                                </span>
                                <span class="login-brand-lockup-tag">{{ __('Business Manager') }}</span>
                            </span>
                        </div>
                    </div>

                    <div class="login-brand-body">
                        <h1 class="login-headline">
                            {{ __('Manage your business with complete clarity.') }}
                        </h1>
                        <p class="login-lead">
                            {{ __('Operations, inventory, shipments and sales — connected in one platform.') }}
                        </p>

                        <div class="login-stat-grid" aria-hidden="true">
                            <div class="login-stat">
                                <p class="login-stat-label">{{ __('Locations') }}</p>
                                <p class="login-stat-value">{{ __('Multi-branch') }}</p>
                                <span class="login-stat-spark"></span>
                            </div>
                            <div class="login-stat">
                                <p class="login-stat-label">{{ __('Inventory') }}</p>
                                <p class="login-stat-value">{{ __('Live stock') }}</p>
                                <span class="login-stat-ring"></span>
                            </div>
                            <div class="login-stat">
                                <p class="login-stat-label">{{ __('Sales') }}</p>
                                <p class="login-stat-value">{{ __('Daily sync') }}</p>
                                <span class="login-stat-bars">
                                    <span></span><span></span><span></span><span></span><span></span>
                                </span>
                            </div>
                        </div>

                        <div class="login-panel">
                            <div class="login-panel-head">
                                <p>{{ __('Operations snapshot') }}</p>
                                <span>{{ __('Today') }}</span>
                            </div>
                            <div class="login-panel-row">
                                <span>{{ __('Shipments in transit') }}</span>
                                <span class="login-tag login-tag-blue">12</span>
                            </div>
                            <div class="login-panel-row">
                                <span>{{ __('Low stock alerts') }}</span>
                                <span class="login-tag login-tag-amber">3</span>
                            </div>
                            <div class="login-panel-row">
                                <span>{{ __('Sales posted') }}</span>
                                <span class="login-tag login-tag-violet">BDT 84,250</span>
                            </div>
                        </div>
                    </div>

                    <p class="login-brand-foot">{{ __('Intelligent Business Management') }}</p>
                </aside>

                {{-- RIGHT --}}
                <section class="login-auth">
                    <div class="login-auth-inner">
                        <header class="login-mobile-brand">
                            <img src="{{ asset('images/bynnas-tcb-mark.svg') }}" alt="" class="login-logo-sm" width="40" height="40" decoding="async">
                            <span class="login-mobile-brand-copy">
                                <span class="brand-wordmark">
                                    <span class="brand-wordmark-green">BYNNAS</span>
                                    <span class="brand-wordmark-red"> TCB</span>
                                </span>
                                <span class="login-mobile-brand-tag">{{ __('Business Manager') }}</span>
                            </span>
                        </header>

                        <div class="login-copy">
                            <p class="login-kicker">{{ __('Login') }}</p>
                            <h2 class="login-title">{{ __('Welcome back') }}</h2>
                            <p class="login-subtitle">{{ __('Sign in to continue managing your business.') }}</p>
                        </div>

                        @if (session('status'))
                            <div class="login-alert" role="status">
                                <x-icon name="circle-alert" :size="13" />
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="login-alert" role="alert">
                                <x-icon name="circle-alert" :size="13" />
                                <span>{{ $errors->first() }}</span>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}" class="login-form" data-login-form>
                            @csrf

                            <div class="login-field">
                                <label for="email" class="login-label">{{ __('Email address') }}</label>
                                <div class="login-control @error('email') is-invalid @enderror">
                                    <x-icon name="mail" :size="15" class="login-ico" />
                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        value="{{ old('email') }}"
                                        autocomplete="username"
                                        required
                                        autofocus
                                        placeholder="{{ __('Enter email') }}"
                                        class="login-input"
                                    >
                                </div>
                                @error('email')
                                    <p class="login-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="login-field">
                                <label for="password" class="login-label">{{ __('Password') }}</label>
                                <div class="login-control @error('password') is-invalid @enderror">
                                    <x-icon name="lock" :size="15" class="login-ico" />
                                    <input
                                        id="password"
                                        name="password"
                                        type="password"
                                        autocomplete="current-password"
                                        required
                                        placeholder="{{ __('Enter password') }}"
                                        class="login-input"
                                        data-password-input
                                    >
                                    <button type="button" class="login-eye" data-password-toggle aria-label="{{ __('Show password') }}">
                                        <span data-eye-show><x-icon name="eye" :size="15" /></span>
                                        <span data-eye-hide class="hidden"><x-icon name="eye-off" :size="15" /></span>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="login-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="login-meta">
                                <label class="login-remember">
                                    <input type="checkbox" name="remember" value="1" class="login-checkbox" @checked(old('remember'))>
                                    <span>{{ __('Remember me') }}</span>
                                </label>
                                <span class="login-forgot" title="{{ __('Contact your administrator to reset your password') }}">
                                    {{ __('Forgot password?') }}
                                </span>
                            </div>

                            <button type="submit" class="login-submit" data-login-submit>
                                <span data-submit-label>{{ __('Sign in') }}</span>
                                <span data-submit-loading class="hidden">
                                    <span class="login-spinner" aria-hidden="true"></span>
                                    {{ __('Signing in…') }}
                                </span>
                            </button>
                        </form>

                        <p class="login-secure">{{ __('Secure business access') }}</p>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-layouts.guest>

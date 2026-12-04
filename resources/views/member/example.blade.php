@extends('layouts.shell')

@section('title', __('views.example.header'))

@section('page-header')
    <div class="page-header">
        <div class="page-header-row">
            <h1 class="page-title">{{ __('views.example.header') }}</h1>
        </div>
        <p class="page-subtitle">{{ __('views.example.intro') }}</p>
    </div>
@endsection

@section('content')
    <div class="row col-8-4">
        <div class="example-stack">
            {{-- Why this user may open the page: the three checks of the route, with their answers. --}}
            <section class="card" id="example-why">
                <div class="card-header"><h2 class="card-title">{{ __('views.example.why.title') }}</h2></div>
                <div class="card-body">
                    <p class="muted">{{ __('views.example.why.intro') }}</p>
                    <ol class="example-checks">
                        <li>
                            <span class="example-check-step" aria-hidden="true">1</span>
                            <span class="example-check-body">
                                <strong>{{ __('views.example.check.signed_in', ['name' => $user->name]) }}</strong>
                                <small class="muted">{{ __('views.example.check.signed_in_how') }}</small>
                            </span>
                            <x-status :on="true" :yes="__('views.example.passed')" no="" />
                        </li>
                        <li>
                            <span class="example-check-step" aria-hidden="true">2</span>
                            <span class="example-check-body">
                                <strong>
                                    @if($decision['reason'] === 'administrator')
                                        {{ __('views.example.check.role_admin') }}
                                    @else
                                        {{ __('views.example.check.role', ['roles' => implode(', ', $decision['roles']), 'permission' => 'members.view']) }}
                                    @endif
                                </strong>
                                <small class="muted">{{ __('views.example.check.role_how') }}</small>
                            </span>
                            <x-status :on="true" :yes="__('views.example.passed')" no="" />
                        </li>
                        <li>
                            <span class="example-check-step" aria-hidden="true">3</span>
                            <span class="example-check-body">
                                <strong>{{ __('views.example.check.plan') }}</strong>
                                <small class="muted">
                                    @if(! $status['required'])
                                        {{ __('views.example.check.plan_exempt') }}
                                    @elseif($status['expires'])
                                        {{ __('views.example.check.plan_until', ['date' => \Illuminate\Support\Carbon::parse($status['expires'])->isoFormat('LL')]) }}
                                    @endif
                                    @if($testMode)
                                        {{ __('views.example.check.plan_test_mode') }}
                                    @endif
                                </small>
                            </span>
                            <x-status :on="true" :yes="__('views.example.passed')" no="" />
                        </li>
                    </ol>
                    <p class="muted text-small mt-3">{{ __('views.example.why.refused') }}</p>
                </div>
            </section>

            {{-- How it is built: the same code that runs this page. --}}
            <section class="card" id="example-how">
                <div class="card-header"><h2 class="card-title">{{ __('views.example.how.title') }}</h2></div>
                <div class="card-body example-how">
                    <h3>{{ __('views.example.how.route') }}</h3>
                    <p class="muted">{{ __('views.example.how.route_text') }}</p>
                    <p class="example-file">routes/web.php</p>
@verbatim
<pre tabindex="0"><code>Route::get('member/example', LicensedExampleController::class)
    -&gt;middleware([
        'auth',
        'can:members.view',
        'protection:'.config('protection.membership.product_module_number')
            .',protection.membership.failed',
    ])
    -&gt;name('member.example');</code></pre>
@endverbatim

                    <h3>{{ __('views.example.how.part') }}</h3>
                    <p class="muted">{{ __('views.example.how.part_text') }}</p>
                    <p class="example-file">resources/views/member/example.blade.php</p>
@verbatim
<pre tabindex="0"><code>@protection(config('protection.membership.product_module_number'))
    Only for users with a valid plan.
@endprotection</code></pre>
@endverbatim
                    @protection(config('protection.membership.product_module_number'))
                        <div class="example-live" role="note">
                            <x-icon name="check" />
                            <span>{{ __('views.example.members_only') }}</span>
                        </div>
                    @endprotection

                    <h3>{{ __('views.example.how.feature') }}</h3>
                    <p class="muted">{{ __('views.example.how.feature_text') }}</p>
                    <p class="example-file">config/permissions.php, routes/web.php</p>
@verbatim
<pre tabindex="0"><code>'entitlements' =&gt; [
    'reports.view' =&gt; [
        'protection.pricing.product_module_number', 'REPORTS',
    ],
],

Route::get('reports', ReportController::class)
    -&gt;middleware([
        'auth',
        'can:reports.view',
        'protection:'.config('protection.pricing.product_module_number')
            .',protection.membership.failed,REPORTS',
    ]);</code></pre>
@endverbatim
                </div>
            </section>
        </div>

        {{-- Where to continue. --}}
        <section class="card" id="example-next">
            <div class="card-header"><h2 class="card-title">{{ __('views.example.next.title') }}</h2></div>
            <div class="card-body">
                <ul class="item-list example-links">
                    <li>
                        <span class="item-main">
                            <a href="{{ config('protection.guide_url') }}" target="_blank" rel="noopener">{{ __('views.example.next.guide') }}<span class="visually-hidden"> {{ __('views.common.opens_new_tab') }}</span></a>
                            <small class="muted">{{ __('views.example.next.guide_text') }}</small>
                        </span>
                    </li>
                    <li>
                        <span class="item-main">
                            <a href="{{ config('app.repository') }}/wiki/Membership-Plans-setup" target="_blank" rel="noopener">{{ __('views.example.next.wiki') }}<span class="visually-hidden"> {{ __('views.common.opens_new_tab') }}</span></a>
                            <small class="muted">{{ __('views.example.next.wiki_text') }}</small>
                        </span>
                    </li>
                    <li>
                        <span class="item-main">
                            <a href="{{ route('protection.membership') }}">{{ __('views.example.next.plan') }}</a>
                            <small class="muted">{{ __('views.example.next.plan_text') }}</small>
                        </span>
                    </li>
                    @can('roles.manage')
                        <li>
                            <span class="item-main">
                                <a href="{{ route('admin.permissions') }}">{{ __('views.example.next.permissions') }}</a>
                                <small class="muted">{{ __('views.example.next.permissions_text') }}</small>
                            </span>
                        </li>
                    @endcan
                    <li>
                        <span class="item-main">
                            <strong>{{ __('views.example.next.copy') }}</strong>
                            <small class="muted">{{ __('views.example.next.copy_text') }}</small>
                            <code class="example-path">app/Http/Controllers/LicensedExampleController.php</code>
                            <code class="example-path">resources/views/member/example.blade.php</code>
                            <code class="example-path">tests/Feature/LicensedExampleTest.php</code>
                            <code class="example-path">.claude/skills/add-licensed-feature</code>
                        </span>
                    </li>
                </ul>
            </div>
        </section>
    </div>
@endsection

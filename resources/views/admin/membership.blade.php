@extends('admin.layouts.admin')

@section('title', __('views.membership.title'))

@section('content')
    @php
        $mode = config('protection.driver') === 'fake' ? 'fake' : (config('protection.product_number') === 'LB-DEMO' ? 'demo' : 'own');
    @endphp
    <section class="card mb-4" id="licensing-connection">
        <div class="card-header"><h2 class="card-title">{{ __('views.membership.connection.title') }}</h2></div>
        <div class="card-body">
            <p>{{ __("views.membership.connection.{$mode}", ['product' => config('protection.product_number'), 'module' => config('protection.membership.product_module_number')]) }}</p>
            @if($mode !== 'own')
                <p class="mt-3">{{ __('views.membership.connection.next') }}</p>
                <ol class="steps-list">
                    @foreach([1, 2, 3, 4] as $step)
                        <li>{{ __("views.membership.connection.step_{$step}") }}</li>
                    @endforeach
                </ol>
            @endif
        </div>
    </section>

    <div class="card mb-4">
        <div class="table-responsive">
            <table class="table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>@sortablelink('email', __('views.membership.table_header_0'), ['page' => $users->currentPage()])</th>
                    <th>@sortablelink('name', __('views.membership.table_header_1'), ['page' => $users->currentPage()])</th>
                    <th>{{ __('views.membership.table_header_2') }}</th>
                    <th><span class="visually-hidden">{{ __('views.membership.table_header_6') }}</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach($users as $user)
                    @php($exempt = $user->hasRoles(config('protection.except_roles')))
                    <tr>
                        <td>{{ $user->id }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->name }}</td>
                        <td>
                            @if($exempt)
                                {{ __('views.membership.not_required') }}
                            @elseif($user->protectionValidation)
                                @foreach($user->protectionValidation->validation_result as $result)
                                    <div class="pair">
                                        <strong>{{ $result['productModuleNumber'] }}</strong>
                                        <x-status :on="$result['valid']" :yes="__('views.membership.valid')" :no="__('views.membership.not_valid')" />
                                        @isset($result['expires'])
                                            <span class="sep">{{ __('views.membership.table_header_5') }}: {{ rescue(fn () => \Illuminate\Support\Carbon::parse($result['expires'])->isoFormat('LL'), $result['expires'], false) }}</span>
                                        @endisset
                                    </div>
                                @endforeach
                            @else
                                {{ __('views.membership.not_validated') }}
                            @endif
                        </td>
                        <td>
                            @unless($exempt)
                                <div class="row-actions">
                                    <form method="POST" action="{{ route('admin.membership.repeat', $user) }}">
                                        @csrf
                                        <button class="btn btn-outline btn-sm" type="submit" title="{{ __('views.membership.repeat') }}" aria-label="{{ __('views.membership.repeat') }} {{ $user->email }}">
                                            <x-icon name="refresh" />
                                        </button>
                                    </form>
                                </div>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->appends(request()->except('page'))->links() }}
        <div class="card-note">
            <span>{{ __('views.membership.powered_by') }} <a href="https://l64.cc/nlaff/VXZPYHCTC" target="_blank" rel="noopener">Labs64 NetLicensing</a></span>
        </div>
    </div>

    <div class="card how-to">
        <div class="card-header"><h2 class="card-title">{{ __('views.membership.how_to') }}</h2></div>
        <div class="card-body">
            <ul>
                <li>{{ __('views.membership.manage_plans') }} <a href="https://ui.netlicensing.io/#/products/{{ config('protection.product_number') }}/modules/{{ config('protection.membership.product_module_number') }}/edit" target="_blank" rel="noopener">{{ __('views.membership.console_templates') }}</a></li>
                <li>{{ __('views.membership.view_users') }} <a href="https://ui.netlicensing.io/#/customers?productNumber={{ config('protection.product_number') }}" target="_blank" rel="noopener">{{ __('views.membership.console_licensees') }}</a></li>
            </ul>
        </div>
    </div>
@endsection

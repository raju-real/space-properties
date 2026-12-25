@extends('layouts.admin')
@section('title', __('Lead Board'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Lead Pipeline Board') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.leads.index') }}">{{ __('Leads') }}</a> / {{ __('Board') }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ uid_url_with(['all' => request('all') ? null : 1]) }}" class="btn btn-light">{{ request('all') ? __('Hide Sold / Lost') : __('Show Sold / Lost') }}</a>
        <a href="{{ route('admin.leads.index') }}" class="btn btn-light"><i class="bi bi-list-ul me-1"></i>{{ __('List') }}</a>
        <a href="{{ route('admin.leads.create') }}" title="{{ __('Add Lead') }}" aria-label="{{ __('Add Lead') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i></a>
    </div>
</div>

<div class="kanban">
    @foreach(config('crm.lead_stages') as $stage => $label)
        @if(! request('all') && in_array($stage, ['sold', 'lost'])) @continue @endif
        @php $items = $leads[$stage] ?? collect(); @endphp
        <div class="kanban-col">
            <h6><span>{!! badge($stage, __($label)) !!}</span><span class="text-muted">{{ $items->count() }}</span></h6>
            @foreach($items as $l)
                <div class="kanban-card">
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('admin.leads.show', $l) }}" class="fw-600 small">{{ optional($l->client)->name }}</a>
                        <span class="code-pill" style="font-size:.68rem">{{ $l->code }}</span>
                    </div>
                    @if($l->property)<div class="small text-muted text-truncate">{{ $l->property->code }} · {{ $l->property->title }}</div>@endif
                    @if($l->expected_value || $l->priority)<div class="d-flex justify-content-between align-items-center gap-2"><span class="small fw-600">{{ $l->expected_value ? money($l->expected_value) : '' }}</span>@include('partials.priority', ['key' => $l->priority])</div>@endif
                    <div class="d-flex justify-content-between align-items-center mt-2 gap-2">
                        <span class="small-xs text-muted text-truncate">{{ optional($l->assignee)->name }}</span>
                        <select class="form-select form-select-sm py-0" style="width:auto;font-size:.72rem" data-quick-status="{{ route('admin.leads.stage', $l) }}" data-field="stage" onchange="setTimeout(()=>location.reload(),700)">
                            @foreach(opts('lead_stages') as $k => $lbl)<option value="{{ $k }}" @selected($l->stage === $k)>{{ $lbl }}</option>@endforeach
                        </select>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
@endsection

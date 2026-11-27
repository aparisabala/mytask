@extends('admin.layouts.main-layout',["tabTitle" => config('i.service_name')." | ".pxLang($data['lang'],'breadCum.title') ])
@section('page')
    @section('breadCum')
        <h4 class="mb-0">{{pxLang($data['lang'],'breadCum.title')}}</h4>
        <div class="page-title-right">
            <ol class="breadcrumb m-0">
                <li class="breadcrumb-item"><a href="javascript: void(0);">{{pxLang($data['lang'],'breadCum.b1')}}</a></li>
                <li class="breadcrumb-item">{{pxLang($data['lang'],'breadCum.b2')}}</li>
            </ol>
        </div>
    @endsection
    <div class="row">
        <div class="col-md-12">
            <div class="card rounded page-block">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                        <div class="d-flex gap-4">
                            <div>
                                <div class="text-muted small">{{pxLang($data['lang'],'total')}}</div>
                                <div class="fs-4 fw-bold">{{ number_format($data['total']) }}</div>
                            </div>
                            <div>
                                <div class="text-muted small">{{pxLang($data['lang'],'this_week')}}</div>
                                <div class="fs-4 fw-bold">{{ number_format($data['thisWeek']) }}</div>
                            </div>
                        </div>
                        <form method="get" action="{{ route('admin.site.users.index') }}" class="d-flex gap-2">
                            <input type="search" name="q" value="{{ $data['q'] }}" class="form-control" placeholder="{{pxLang($data['lang'],'search')}}" aria-label="{{pxLang($data['lang'],'search')}}">
                            <button class="btn btn-primary">{{pxLang($data['lang'],'search_btn')}}</button>
                            @if($data['q'] !== '')
                                <a class="btn btn-light" href="{{ route('admin.site.users.index') }}">{{pxLang($data['lang'],'clear')}}</a>
                            @endif
                        </form>
                    </div>

                    @if($data['users']->isEmpty())
                        <p class="text-muted text-center py-4 mb-0">{{ pxLang($data['lang'], $data['q'] !== '' ? 'none_found' : 'none') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>{{pxLang($data['lang'],'col.name')}}</th>
                                        <th>{{pxLang($data['lang'],'col.email')}}</th>
                                        <th>{{pxLang($data['lang'],'col.signed_up')}}</th>
                                        <th>{{pxLang($data['lang'],'col.last_login')}}</th>
                                        <th class="text-end">{{pxLang($data['lang'],'col.debts')}}</th>
                                        <th class="text-end">{{pxLang($data['lang'],'col.entries')}}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($data['users'] as $u)
                                        <tr>
                                            <td>{{ $u->id }}</td>
                                            <td>{{ $u->name }}</td>
                                            <td>{{ $u->email }}</td>
                                            <td>{{ $u->created_at?->format('d M Y, H:i') }}</td>
                                            <td>{{ $u->last_login_at ? \Carbon\Carbon::parse($u->last_login_at)->format('d M Y, H:i') : pxLang($data['lang'],'never') }}</td>
                                            <td class="text-end">{{ $u->loans_count }}</td>
                                            <td class="text-end">{{ $u->entries_count }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $data['users']->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@extends('errors.layout')

@section('code', '419')
@section('title', __('Session Expired'))
@section('message', __('Your security token expired while this page was open. Reload the page and submit your request again.'))

@section('secondary_action')
    <button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
        {{ __('Reload Page') }}
    </button>
@endsection

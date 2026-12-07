@extends('errors.layout')

@section('code', '404')
@section('title', __('Resource Not Found'))
@section('message', __('The page, project, task, or workspace you requested could not be found or is no longer available.'))

@section('secondary_action')
    <a href="{{ url('/dashboard') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
        {{ __('Go to Dashboard') }}
    </a>
@endsection

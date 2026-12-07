@extends('errors.layout')

@section('code', '403')
@section('title', __('Access Restricted'))
@section('message', $exception->getMessage() ?: __('You do not have permission to access this workspace or resource.'))

@section('secondary_action')
    <a href="{{ url('/dashboard') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
        {{ __('Go to Dashboard') }}
    </a>
@endsection

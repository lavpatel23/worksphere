@extends('errors.layout')

@section('code', '429')
@section('title', __('Too Many Requests'))
@section('message', __('You have sent too many requests in a short period. Please pause briefly and try again.'))

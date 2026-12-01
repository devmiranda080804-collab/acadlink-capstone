@extends('errors.layout')

{{-- A request the system can't carry out yet, such as downloading an exam that isn't
     finalized or editing a template that is no longer a draft. Shows the reason given. --}}
@section('code', '422')
@section('tone', 'warning')
@section('title', 'Not Allowed Yet')
@section('icon')<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg>@endsection
@section('heading')
This can't be done yet
@endsection
@section('message')
{{ isset($exception) && $exception->getMessage() !== '' ? $exception->getMessage() : 'Something needs to be finished first. Please go back and check the item.' }}
@endsection

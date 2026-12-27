@extends('mail._layout')

@section('subject', __('builder.mail.password_changed.subject'))

@section('content')
    <p style="margin:0 0 8px;font-size:18px;font-weight:700;">{{ __('builder.mail.password_changed.title') }}</p>
    <p style="margin:0 0 16px;font-size:14px;color:#697386;">{{ __('builder.mail.password_changed.intro', ['time' => $changedAt]) }}</p>
    <p style="margin:0;font-size:13px;color:#697386;">{{ __('builder.mail.password_changed.warning') }}</p>
@endsection

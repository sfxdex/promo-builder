@extends('mail._layout')

@section('subject', __('builder.mail.password_reset_code.subject'))

@section('content')
    @include('mail._code', ['prefix' => 'builder.mail.password_reset_code', 'code' => $code, 'minutes' => $minutes])
@endsection

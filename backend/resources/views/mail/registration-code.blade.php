@extends('mail._layout')

@section('subject', __('builder.mail.registration_code.subject'))

@section('content')
    @include('mail._code', ['prefix' => 'builder.mail.registration_code', 'code' => $code, 'minutes' => $minutes])
@endsection

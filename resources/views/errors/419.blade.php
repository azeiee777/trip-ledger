@extends('errors.layout')
@section('code', '419')
@section('title', 'This page timed out')
@section('message', 'For your security the form expired. Go back, refresh the page and send it again.')
@section('action')<a href="{{ url()->previous('/') }}">Go back</a>@endsection

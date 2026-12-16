@extends('errors.layout')
@section('code', '403')
@section('title', 'You can’t open this page')
@section('message', $exception->getMessage() && ! str_contains($exception->getMessage(), 'unauthorized') ? $exception->getMessage() : 'It belongs to a trip you are not part of, or only the organiser can open it.')


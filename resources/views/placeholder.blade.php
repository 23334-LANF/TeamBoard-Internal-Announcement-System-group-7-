@extends('layouts.app')

@section('title', $name)

@section('content')
    <h1>{{ $name }}</h1>
    <p>{{ $name }} is coming soon.</p>
@endsection

@extends('layouts.app')

@section('content')
  <section class="container py-5">
    <h1>{{ gt('Page not found') }}</h1>
    <p>{{ gt('The page or product you were looking for may no longer be available.') }}</p>
    <a class="btn btn-primary" href="{{ url('/') }}">{{ gt('Back to Home') }}</a>
    <a class="btn btn-outline-secondary" href="{{ url('/sample') }}">{{ gt('Browse Samples') }}</a>
  </section>
@endsection

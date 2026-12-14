@extends('layouts.app')

@section('title', 'Generate interview challan — '.config('app.name'))
@section('heading', 'Generate interview challan')
@section('content')
    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('lms.interviews.interview-challan-form')
@endsection

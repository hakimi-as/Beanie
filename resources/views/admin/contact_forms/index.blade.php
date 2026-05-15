@extends('admin.layouts.admin')

@section('title', 'Feedback')
@section('heading', 'Customer Feedback')

@section('content')

@if(session('success'))
    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded text-sm">{{ session('success') }}</div>
@endif

@if($contactForms->isEmpty())
    <div class="bg-white rounded-xl shadow-sm p-12 text-center">
        <div class="text-5xl mb-3">💬</div>
        <p class="text-coffee-muted">No feedback yet.</p>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @foreach($contactForms as $form)
        <div class="bg-white rounded-xl shadow-sm p-5 {{ $form->is_read ? 'opacity-60' : 'border-l-4 border-coffee-primary' }}">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <div class="font-semibold text-coffee-text">{{ $form->name }}</div>
                    <div class="text-coffee-muted text-xs">{{ $form->email }}</div>
                </div>
                <div class="flex items-center gap-2 ml-3">
                    <span class="text-xs text-coffee-muted">{{ $form->created_at->format('d M Y') }}</span>
                    @if($form->is_read)
                        <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full">Read</span>
                    @else
                        <span class="text-xs bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full">Unread</span>
                    @endif
                </div>
            </div>

            <p class="text-coffee-text text-sm mb-4 leading-relaxed">{{ $form->message }}</p>

            <div class="flex items-center gap-3">
                <form method="POST" action="{{ route('admin.contact_forms.markRead', $form->id) }}">
                    @csrf
                    <button type="submit"
                            class="text-xs {{ $form->is_read ? 'text-coffee-muted hover:text-coffee-primary' : 'text-coffee-primary hover:text-coffee-accent' }} font-medium transition-colors">
                        {{ $form->is_read ? '↩ Mark Unread' : '✓ Mark as Read' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.contact_forms.destroy', $form->id) }}"
                      onsubmit="return confirm('Delete this feedback?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-medium transition-colors">Delete</button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
@endif

@endsection

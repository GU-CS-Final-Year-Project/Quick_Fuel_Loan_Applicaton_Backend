<?php

use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use function Livewire\Volt\{layout, state, title, computed};

layout('components.layouts.app');
title(__('Messages'));

state([
    'selectedUserId' => null,
    'newMessage' => '',
    'searchQuery' => '',
]);

// Get list of conversations (users with messages)
$conversations = computed(function () {
    $currentUserId = auth()->id();
    
    // Get all users who have exchanged messages with current user
    $userIds = DB::table('messages')
        ->where(function($query) use ($currentUserId) {
            $query->where('sender_id', $currentUserId)
                  ->orWhere('receiver_id', $currentUserId);
        })
        ->select(
            DB::raw('CASE 
                WHEN sender_id = ' . $currentUserId . ' THEN receiver_id 
                ELSE sender_id 
            END as user_id')
        )
        ->distinct()
        ->pluck('user_id');

    if ($userIds->isEmpty()) {
        return collect([]);
    }

    // Get user details with last message
    return User::whereIn('user_id', $userIds)
        ->get()
        ->map(function ($user) use ($currentUserId) {
            $lastMessage = SupportMessage::where(function($q) use ($user, $currentUserId) {
                $q->where('sender_id', $user->user_id)
                  ->where('receiver_id', $currentUserId);
            })->orWhere(function($q) use ($user, $currentUserId) {
                $q->where('sender_id', $currentUserId)
                  ->where('receiver_id', $user->user_id);
            })
            ->orderBy('created_at', 'desc')
            ->first();

            $unreadCount = SupportMessage::where('sender_id', $user->user_id)
                ->where('receiver_id', $currentUserId)
                ->where('status', '!=', 'read')
                ->count();

            return [
                'user' => $user,
                'last_message' => $lastMessage,
                'unread_count' => $unreadCount,
            ];
        })
        ->sortByDesc(function ($item) {
            return $item['last_message']?->created_at ?? now()->subYears(10);
        })
        ->values();
});

// Get messages for selected conversation
$messages = computed(function () {
    if (!$this->selectedUserId) {
        return collect([]);
    }

    $currentUserId = auth()->id();
    
    return SupportMessage::with(['sender', 'receiver'])
        ->where(function($q) use ($currentUserId) {
            $q->where('sender_id', $currentUserId)
              ->where('receiver_id', $this->selectedUserId);
        })
        ->orWhere(function($q) use ($currentUserId) {
            $q->where('sender_id', $this->selectedUserId)
              ->where('receiver_id', $currentUserId);
        })
        ->orderBy('created_at', 'asc')
        ->get();
});

$selectConversation = function ($userId) {
    $this->selectedUserId = $userId;
    
    // Mark messages as read
    SupportMessage::where('sender_id', $userId)
        ->where('receiver_id', auth()->id())
        ->where('status', '!=', 'read')
        ->update(['status' => 'read']);
};

$sendMessage = function () {
    if (empty($this->newMessage) || !$this->selectedUserId) {
        return;
    }

    SupportMessage::create([
        'sender_id' => auth()->id(),
        'receiver_id' => $this->selectedUserId,
        'message_text' => $this->newMessage,
        'status' => 'sent',
    ]);

    $this->newMessage = '';
    $this->dispatch('message-sent');
};

$getSelectedUser = computed(function () {
    if (!$this->selectedUserId) {
        return null;
    }
    return User::find($this->selectedUserId);
});

// end

?>

<div class="h-full w-full">
    <div class="flex h-[calc(100vh-12rem)] rounded-2xl overflow-hidden border border-neutral-200 bg-white shadow-lg dark:border-neutral-700 dark:bg-zinc-900">
        
        <!-- Left Sidebar - Conversations List -->
        <div class="w-full md:w-96 border-r border-neutral-200 dark:border-neutral-700 flex flex-col bg-white dark:bg-zinc-900">
            <!-- Header -->
            <div class="p-5 border-b border-neutral-200 dark:border-neutral-700 bg-gradient-to-r from-orange-50 to-orange-100 dark:from-zinc-800 dark:to-zinc-800">
                <h2 class="text-xl font-bold text-neutral-900 dark:text-white">Messages</h2>
                <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1">All Conversations</p>
            </div>

            <!-- Search -->
            <div class="p-4 border-b border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-zinc-800/50">
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" wire:model.live="searchQuery" 
                        placeholder="Search conversations..."
                        class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-neutral-300 dark:border-neutral-600 bg-white dark:bg-zinc-900 text-neutral-900 dark:text-white placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all" />
                </div>
            </div>

            <!-- Conversations List -->
            <div class="flex-1 overflow-y-auto">
                @forelse($this->conversations as $conversation)
                    @php
                        $user = $conversation['user'];
                        $lastMsg = $conversation['last_message'];
                        $unread = $conversation['unread_count'];
                        $isActive = $this->selectedUserId == $user->user_id;
                        $initials = strtoupper(substr($user->name, 0, 1));
                    @endphp
                    <button 
                        wire:click="selectConversation({{ $user->user_id }})"
                        class="w-full p-4 flex items-start gap-3 hover:bg-neutral-50 dark:hover:bg-zinc-800/70 transition-all duration-200 border-b border-neutral-100 dark:border-neutral-800 {{ $isActive ? 'bg-orange-50 dark:bg-orange-900/20 border-l-4 border-l-orange-500' : '' }}">
                        
                        <!-- Avatar -->
                        <div class="relative flex-shrink-0">
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-orange-400 to-orange-600 flex items-center justify-center text-white font-bold text-lg shadow-md">
                                {{ $initials }}
                            </div>
                            @if($unread > 0)
                                <div class="absolute -top-1 -right-1 min-w-[20px] h-5 px-1.5 bg-red-500 rounded-full flex items-center justify-center text-white text-xs font-bold shadow-lg">
                                    {{ $unread > 9 ? '9+' : $unread }}
                                </div>
                            @endif
                        </div>

                        <!-- Content -->
                        <div class="flex-1 min-w-0 text-left">
                            <div class="flex items-center justify-between mb-1">
                                <h3 class="font-semibold text-neutral-900 dark:text-white truncate text-sm">
                                    {{ $user->name }}
                                </h3>
                                @if($lastMsg)
                                    <span class="text-xs text-neutral-500 dark:text-neutral-400 ml-2 flex-shrink-0">
                                        {{ $lastMsg->created_at->diffForHumans(null, true) }}
                                    </span>
                                @endif
                            </div>
                            @if($lastMsg)
                                <p class="text-sm text-neutral-600 dark:text-neutral-400 truncate {{ $unread > 0 ? 'font-medium' : '' }}">
                                    {{ Str::limit($lastMsg->message_text, 45) }}
                                </p>
                            @else
                                <p class="text-sm text-neutral-400 dark:text-neutral-500 italic">No messages yet</p>
                            @endif
                        </div>
                    </button>
                @empty
                    <div class="flex flex-col items-center justify-center h-full p-8 text-center">
                        <div class="w-20 h-20 rounded-full bg-neutral-100 dark:bg-zinc-800 flex items-center justify-center mb-4">
                            <svg class="w-10 h-10 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                            </svg>
                        </div>
                        <p class="text-neutral-500 dark:text-neutral-400 font-medium">No conversations yet</p>
                        <p class="text-sm text-neutral-400 dark:text-neutral-500 mt-1">Start messaging to see conversations here</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Right Side - Chat View -->
        <div class="flex-1 flex flex-col bg-neutral-50 dark:bg-zinc-900/50">
            @if($this->selectedUserId && $this->getSelectedUser)
                @php $selectedUser = $this->getSelectedUser; @endphp
                
                <!-- Chat Header -->
                <div class="p-4 border-b border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full bg-gradient-to-br from-orange-400 to-orange-600 flex items-center justify-center text-white font-bold shadow-md">
                            {{ strtoupper(substr($selectedUser->name, 0, 1)) }}
                        </div>
                        <div>
                            <h3 class="font-bold text-neutral-900 dark:text-white">{{ $selectedUser->name }}</h3>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $selectedUser->email }}</p>
                        </div>
                    </div>
                </div>

                <!-- Messages Area -->
                <div class="flex-1 overflow-y-auto p-6 space-y-4" 
                     x-data="{ 
                         scrollToBottom() { 
                             this.$el.scrollTop = this.$el.scrollHeight; 
                         } 
                     }"
                     x-init="scrollToBottom(); $wire.on('message-sent', () => { setTimeout(() => scrollToBottom(), 100) })">
                    
                    @foreach($this->messages as $msg)
                        @php
                            $isMine = $msg->sender_id == auth()->id();
                        @endphp
                        
                        <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }} animate-fade-in">
                            <div class="flex items-end gap-2 max-w-[75%] {{ $isMine ? 'flex-row-reverse' : 'flex-row' }}">
                                <!-- Avatar -->
                                @if(!$isMine)
                                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-orange-400 to-orange-600 flex items-center justify-center text-white font-semibold text-xs flex-shrink-0 shadow-sm">
                                        {{ strtoupper(substr($msg->sender->name, 0, 1)) }}
                                    </div>
                                @endif

                                <!-- Message Bubble -->
                                <div>
                                    <div class="px-4 py-3 rounded-2xl shadow-sm {{ $isMine ? 'bg-gradient-to-br from-indigo-600 to-indigo-700 text-white rounded-br-md' : 'bg-white dark:bg-zinc-800 text-neutral-900 dark:text-white rounded-bl-md border border-neutral-200 dark:border-neutral-700' }}">
                                        <p class="text-sm leading-relaxed whitespace-pre-wrap break-words">{{ $msg->message_text }}</p>
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-1 px-2 {{ $isMine ? 'justify-end' : 'justify-start' }}">
                                        <span class="text-xs text-neutral-500 dark:text-neutral-400">
                                            {{ $msg->created_at->format('g:i A') }}
                                        </span>
                                        @if($isMine && $msg->status == 'read')
                                            <svg class="w-3.5 h-3.5 text-indigo-600" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Message Input -->
                <div class="p-4 border-t border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900">
                    <form wire:submit.prevent="sendMessage" class="flex items-end gap-3">
                        <div class="flex-1">
                            <textarea 
                                wire:model="newMessage"
                                rows="1"
                                placeholder="Type your message..."
                                class="w-full px-4 py-3 rounded-xl border border-neutral-300 dark:border-neutral-600 bg-neutral-50 dark:bg-zinc-800 text-neutral-900 dark:text-white placeholder-neutral-400 resize-none focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all"
                                style="min-height: 44px; max-height: 120px;"
                                x-data="{ resize() { $el.style.height = '44px'; $el.style.height = $el.scrollHeight + 'px'; } }"
                                x-init="resize()"
                                @input="resize()"
                                @keydown.enter.prevent="if(!$event.shiftKey) { $wire.sendMessage(); $el.style.height = '44px'; }"
                            ></textarea>
                        </div>
                        <button 
                            type="submit"
                            class="px-5 py-3 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white rounded-xl font-semibold transition-all duration-200 flex items-center gap-2 shadow-md hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:shadow-md"
                            wire:loading.attr="disabled">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"></path>
                            </svg>
                            <span wire:loading.remove>Send</span>
                            <span wire:loading>Sending...</span>
                        </button>
                    </form>
                </div>

            @else
                <!-- Empty State -->
                <div class="flex-1 flex items-center justify-center p-8">
                    <div class="text-center max-w-sm">
                        <div class="w-24 h-24 rounded-full bg-gradient-to-br from-orange-100 to-orange-200 dark:from-zinc-800 dark:to-zinc-700 flex items-center justify-center mx-auto mb-6 shadow-lg">
                            <svg class="w-12 h-12 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-neutral-900 dark:text-white mb-2">Select a conversation</h3>
                        <p class="text-neutral-500 dark:text-neutral-400">Choose a conversation from the list to start messaging</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @push('styles')
    <style>
    @keyframes fade-in {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .animate-fade-in {
        animation: fade-in 0.3s ease-out;
    }
    </style>
    @endpush
</div>

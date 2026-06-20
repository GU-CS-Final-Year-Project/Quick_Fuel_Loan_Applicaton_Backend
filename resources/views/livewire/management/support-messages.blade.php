<?php

use App\Models\SupportMessage;
use function Livewire\Volt\{layout, state, title, computed};

layout('components.layouts.app');
title(__('Support Messages'));

state([
    'search' => '',
    'showReplyModal' => false,
    'replyMessage' => '',
    'replyToMessageId' => null,
    'replyToSenderId' => null,
    'replyToSenderName' => '',
]);

$getMessages = computed(function () {
    return SupportMessage::with(['sender', 'receiver'])
        ->orderBy('created_at', 'desc')
        ->limit(50) // Limit for now
        ->get();
});

$deleteMessage = function ($id) {
    SupportMessage::destroy($id);
    session()->flash('message', 'Message deleted.');
};

$openReplyModal = function ($messageId, $senderId, $senderName) {
    $this->replyToMessageId = $messageId;
    $this->replyToSenderId = $senderId;
    $this->replyToSenderName = $senderName;
    $this->replyMessage = '';
    $this->showReplyModal = true;
};

$closeReplyModal = function () {
    $this->showReplyModal = false;
    $this->replyMessage = '';
    $this->replyToMessageId = null;
    $this->replyToSenderId = null;
    $this->replyToSenderName = '';
};

$sendReply = function () {
    if (empty($this->replyMessage)) {
        session()->flash('error', 'Reply message cannot be empty.');
        return;
    }

    SupportMessage::create([
        'sender_id' => auth()->id(),
        'receiver_id' => $this->replyToSenderId,
        'message_text' => $this->replyMessage,
        'status' => 'sent',
    ]);

    session()->flash('message', 'Reply sent successfully.');
    $this->closeReplyModal();
    $this->dispatch('$refresh');
};


// end

?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Support Messages') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">View recent system messages</p>
        </div>
        <!-- Reply or New Message button could go here -->
    </div>

    <x-flash-message />

    <!-- Search (Basic) -->
    <x-search-bar placeholder="Search functionality coming soon..." />

    <!-- Messages Table -->
    <div
        class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Sender</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Message</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Type</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Date</th>
                    <th
                        class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->getMessages as $msg)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            @if ($msg->sender)
                                <div class="font-medium text-neutral-900 dark:text-white">{{ $msg->sender->name }}</div>
                            @else
                                <span class="text-neutral-400">Unknown Sender</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div
                                class="text-sm text-neutral-900 dark:text-white whitespace-pre-wrap max-w-xs md:max-w-md">
                                {{ Str::limit($msg->message_text, 100) }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span
                                class="inline-flex rounded-lg bg-neutral-100 px-2 py-1 text-xs font-medium text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300">
                                {{ $msg->message_type ?? 'General' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-500 dark:text-neutral-400">
                                {{ $msg->created_at->diffForHumans() }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <flux:button size="sm" variant="ghost" icon="arrow-uturn-left"
                                    class="text-neutral-400 hover:text-orange-600"
                                    wire:click="openReplyModal({{ $msg->message_id }}, {{ $msg->sender_id }}, '{{ addslashes($msg->sender?->name ?? 'Unknown') }}')"
                                    title="Reply to message" />
                                <flux:button size="sm" variant="ghost" icon="trash"
                                    class="text-neutral-400 hover:text-red-600"
                                    @click.prevent="confirmAction('This message will be permanently deleted.', () => $wire.deleteMessage({{ $msg->message_id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.envelope-open class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p>No messages found.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Reply Modal -->
    <flux:modal name="reply-modal" :open="$showReplyModal" wire:model="showReplyModal">
        <form wire:submit.prevent="sendReply" class="space-y-6">
            <div>
                <flux:heading size="lg">Reply to Message</flux:heading>
                <flux:subheading>Replying to: <span class="font-semibold">{{ $replyToSenderName }}</span>
                </flux:subheading>
            </div>

            <flux:separator />

            <div class="space-y-2">
                <flux:label for="reply-message">Your Reply</flux:label>
                <flux:textarea wire:model="replyMessage" id="reply-message" rows="5"
                    placeholder="Type your reply here..." required />
                @error('replyMessage')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
            </div>

            <div class="flex gap-2 justify-end">
                <flux:button type="button" variant="ghost" wire:click="closeReplyModal">Cancel</flux:button>
                <flux:button type="submit" variant="primary">
                    <flux:icon.paper-airplane class="size-5" />
                    Send Reply
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>

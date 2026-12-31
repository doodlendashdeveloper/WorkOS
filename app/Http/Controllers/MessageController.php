<?php

namespace App\Http\Controllers;

use App\Events\ConversationChanged;
use App\Models\Messaging\Conversation;
use App\Models\Messaging\Message;
use App\Models\Messaging\MessageAttachment;
use App\Services\ConversationService;
use App\Services\MessageService;
use App\Support\MessageContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MessageController extends Controller
{
    public function __construct(
        private MessageService $messages,
        private ConversationService $conversations,
    ) {}

    public function store(Request $request)
    {
        $fileRules = [
            'file',
            'max:10240',
            'mimes:jpg,jpeg,png,gif,webp,pdf,txt,csv,doc,docx,xls,xlsx,zip,webm,ogg,mp3,m4a,wav',
            'extensions:jpg,jpeg,png,gif,webp,pdf,txt,csv,doc,docx,xls,xlsx,zip,webm,ogg,mp3,m4a,wav',
        ];
        $data = $request->validate([
            'channelId' => ['required', 'integer', 'exists:conversations,id'],
            'text' => ['nullable', 'string', 'max:50000'],
            'attachment' => ['nullable', ...$fileRules],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['bail', 'required', ...$fileRules],
        ]);

        $conversation = Conversation::findOrFail($data['channelId']);
        $this->authorize('view', $conversation);
        abort_unless($request->user()->can('messages.send'), 403);

        $content = app(MessageContent::class);
        $body = $content->sanitize((string) ($data['text'] ?? ''));
        $files = array_values($data['attachments'] ?? []);
        if (! empty($data['attachment'])) {
            $files[] = $data['attachment'];
        }
        abort_if(count($files) > 10, 422, 'You can attach up to 10 files.');
        abort_if($content->isEmpty($body) && $files === [], 422, 'Message text or an attachment is required.');
        abort_if($content->exceedsLength($body), 422, 'Messages may not exceed 5000 characters.');

        $message = $this->messages->send($conversation, $request->user(), $body, $files);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $this->messageJson($message->load('sender.user', 'attachments'))]);
        }

        return redirect('/messages?channel='.$conversation->id);
    }

    public function react(Request $request, Message $message)
    {
        $this->authorize('react', $message);
        $data = $request->validate(['emoji' => ['required', 'string', 'max:16']]);
        $reactions = $this->messages->toggleReaction($message, $request->user(), $data['emoji']);
        ConversationChanged::dispatch(
            $message->conversation_id,
            'reaction.updated',
            $request->user()->employeeProfile?->id,
            $message->id
        );

        return response()->json(['ok' => true, 'reactions' => $reactions]);
    }

    public function reply(Request $request, Message $message)
    {
        $this->authorize('reply', $message);
        $data = $request->validate(['text' => ['required', 'string', 'max:50000']]);

        $content = app(MessageContent::class);
        $body = $content->sanitize(trim($data['text']));
        abort_if($content->isEmpty($body), 422, 'Message text is required.');
        abort_if($content->exceedsLength($body), 422, 'Messages may not exceed 5000 characters.');

        $reply = $this->messages->reply($message, $request->user(), $body);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect('/messages?channel='.$message->conversation_id);
    }

    public function update(Request $request, Message $message)
    {
        $this->authorize('update', $message);
        $data = $request->validate(['text' => ['required', 'string', 'max:50000']]);
        $content = app(MessageContent::class);
        $body = $content->sanitize(trim($data['text']));
        abort_if($content->isEmpty($body), 422, 'Message text is required.');
        abort_if($content->exceedsLength($body), 422, 'Messages may not exceed 5000 characters.');

        $message->update([
            'body' => $body,
            'is_edited' => true,
            'edited_at' => now(),
        ]);
        ConversationChanged::dispatch(
            $message->conversation_id,
            'message.updated',
            $request->user()->employeeProfile?->id,
            $message->id
        );

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect('/messages?channel='.$message->conversation_id);
    }

    public function destroy(Request $request, Message $message)
    {
        $this->authorize('delete', $message);
        $conversationId = $message->conversation_id;
        $message->delete(); // soft delete — history and replies stay intact
        ConversationChanged::dispatch(
            $conversationId,
            'message.deleted',
            $request->user()->employeeProfile?->id,
            $message->id
        );

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect('/messages?channel='.$conversationId);
    }

    public function attachment(MessageAttachment $attachment)
    {
        // Membership check via the parent message's conversation.
        $conversation = $attachment->message?->conversation;
        abort_unless($conversation && $this->conversations->isMember($conversation, request()->user()), 403);

        $path = $this->messages->attachmentFile($attachment);
        abort_unless($path && is_file($path), 404);

        $headers = ['X-Content-Type-Options' => 'nosniff'];
        if ($attachment->isInlineImage()) {
            $headers['Content-Type'] = $attachment->mime_type;

            return response()->file($path, $headers);
        }
        if ($attachment->isInlineAudio()) {
            $headers['Content-Type'] = $attachment->inlineAudioMimeType();

            return response()->file($path, $headers);
        }

        return response()->download($path, $attachment->file_name, $headers);
    }

    /** Lightweight poll endpoint for live-ish updates. */
    public function poll(Request $request)
    {
        $data = $request->validate(['channel' => ['required', 'integer']]);
        $conversation = Conversation::find($data['channel']);
        abort_unless($conversation && $this->conversations->isMember($conversation, $request->user()), 403);

        return response()->json($this->messages->latestState($conversation));
    }

    private function messageJson(Message $m): array
    {
        return [
            'id' => $m->id,
            'senderId' => $m->sender_id,
            'senderName' => $m->sender?->name,
            'text' => $m->safeBody(),
            'timestamp' => optional($m->created_at)->format('g:i A'),
            'attachments' => $m->attachments->map(fn ($a) => [
                'name' => $a->file_name,
                'size' => $this->humanSize($a->size_bytes),
                'mimeType' => $a->isInlineAudio() ? $a->inlineAudioMimeType() : $a->mime_type,
                'url' => url('/api/messages/attachments/'.$a->id),
                'isImage' => $a->isInlineImage(),
                'isAudio' => $a->isInlineAudio(),
            ])->all(),
        ];
    }

    private function humanSize(?int $bytes): string
    {
        if (! $bytes) {
            return '0 KB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        return round($bytes / 1024, 1).' KB';
    }
}

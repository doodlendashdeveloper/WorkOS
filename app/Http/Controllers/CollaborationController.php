<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class CollaborationController extends Controller
{
    // ==================== FILES ====================

    public function filesIndex(Request $request, WorkOSStore $store)
    {
        $folderId = $request->query('folder', 'fold-root');
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $viewMode = $request->query('view') === 'list' ? 'list' : 'grid';

        $filteredFiles = array_values(array_filter($store->data['files'] ?? [], function ($f) use ($folderId, $q) {
            $matchFolder = $folderId === 'fold-root' || ($f['folderId'] ?? null) === $folderId;
            $matchQ = $q === '' || str_contains(mb_strtolower($f['name'] ?? ''), $q);

            return $matchFolder && $matchQ;
        }));

        return view('files.index', [
            'title' => 'File Manager',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'File Manager']],
            'folders' => $store->data['folders'] ?? [],
            'files' => $filteredFiles,
            'activeFolderId' => $folderId,
            'q' => $request->query('q', ''),
            'viewMode' => $viewMode,
        ]);
    }

    public function storeFile(Request $request, WorkOSStore $store)
    {
        $name = trim((string) $request->input('name', ''));
        if ($name !== '') {
            $folderId = $request->input('folderId');
            $ext = str_contains($name, '.') ? mb_strtolower(pathinfo($name, PATHINFO_EXTENSION)) : 'pdf';
            array_unshift($store->data['files'], [
                'id' => 'file-'.(int) (microtime(true) * 1000),
                'folderId' => ($folderId && $folderId !== 'fold-root') ? $folderId : 'fold-1',
                'name' => $name,
                'ext' => $ext,
                'size' => $request->input('size') ?: '540 KB',
                'ownerId' => $store->data['currentUserId'] ?? null,
                'modifiedAt' => $store->today(),
                'sharing' => $request->input('sharing') ?: 'Team',
                'preview' => "Uploaded document \"{$name}\" stored in WorkOS enterprise repository.",
            ]);
            $store->logActivity($store->data['currentUserId'] ?? null, "Uploaded file {$name}", 'File Manager');
            $store->save();
        }

        return redirect('/files');
    }

    // ==================== CALENDAR ====================

    public function calendarIndex(Request $request, WorkOSStore $store)
    {
        $view = $request->query('view', 'month');
        $typeFilter = $request->query('type', 'All');
        $events = array_values(array_filter(
            $store->data['calendarEvents'] ?? [],
            fn ($e) => $typeFilter === 'All' || ($e['type'] ?? null) === $typeFilter
        ));

        return view('calendar.index', [
            'title' => 'Calendar',
            'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'My Calendar']],
            'events' => $events,
            'view' => $view,
            'typeFilter' => $typeFilter,
        ]);
    }

    public function storeEvent(Request $request, WorkOSStore $store)
    {
        $title = trim((string) $request->input('title', ''));
        if ($title !== '') {
            $store->data['calendarEvents'][] = [
                'id' => 'ev-'.(int) (microtime(true) * 1000),
                'title' => $title,
                'type' => $request->input('type') ?: 'Meeting',
                'date' => $request->input('date') ?: now()->addDays(4)->toDateString(),
                'time' => $request->input('time') ?: '10:00 - 11:00',
                'location' => $request->input('location') ?: 'Zoom / Room A',
                'attendees' => [$store->data['currentUserId'] ?? null],
            ];
            $store->logActivity($store->data['currentUserId'] ?? null, "Scheduled calendar event \"{$title}\"", 'Calendar');
            $store->save();
        }

        return redirect('/calendar');
    }

    // ==================== NOTES ====================

    public function notesIndex(Request $request, WorkOSStore $store)
    {
        $category = $request->query('category', 'All');
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $activeId = $request->query('id');

        $filtered = array_values(array_filter($store->data['notes'] ?? [], function ($n) use ($category, $q) {
            $matchCat = $category === 'All' || ($n['category'] ?? null) === $category;
            $matchQ = $q === ''
                || str_contains(mb_strtolower($n['title'] ?? ''), $q)
                || str_contains(mb_strtolower($n['content'] ?? ''), $q)
                || count(array_filter($n['tags'] ?? [], fn ($t) => str_contains(mb_strtolower($t), $q))) > 0;

            return $matchCat && $matchQ;
        }));
        usort($filtered, fn ($a, $b) => (int) ($b['pinned'] ?? false) <=> (int) ($a['pinned'] ?? false));

        $selectedNote = null;
        foreach ($filtered as $n) {
            if (($n['id'] ?? null) === $activeId) {
                $selectedNote = $n;
                break;
            }
        }
        $selectedNote = $selectedNote ?: ($filtered[0] ?? null);

        return view('notes.index', [
            'title' => 'Notes',
            'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'My Notes']],
            'notes' => $filtered,
            'selectedNote' => $selectedNote,
            'category' => $category,
            'q' => $request->query('q', ''),
        ]);
    }

    public function storeNote(Request $request, WorkOSStore $store)
    {
        $title = trim((string) $request->input('title', ''));
        if ($title !== '') {
            $id = 'note-'.(int) (microtime(true) * 1000);
            array_unshift($store->data['notes'], [
                'id' => $id,
                'title' => $title,
                'category' => $request->input('category') ?: 'Personal',
                'tags' => array_values(array_filter(array_map('trim', explode(',', (string) $request->input('tags', ''))))),
                'pinned' => false,
                'authorId' => $store->data['currentUserId'] ?? null,
                'updatedAt' => now()->format('Y-m-d H:i'),
                'content' => $request->input('content') ?: '',
                'attachments' => [],
            ]);
            $store->logActivity($store->data['currentUserId'] ?? null, "Created note \"{$title}\"", 'Notes');
            $store->save();

            return redirect('/notes?id='.$id);
        }

        return redirect('/notes');
    }

    public function updateNote(Request $request, WorkOSStore $store, string $id)
    {
        $note = &$store->findRef('notes', $id);
        if ($note !== null) {
            if ($request->filled('title')) {
                $note['title'] = trim((string) $request->input('title'));
            }
            if ($request->has('content')) {
                $note['content'] = $request->input('content');
            }
            if ($request->filled('category')) {
                $note['category'] = $request->input('category');
            }
            $note['updatedAt'] = now()->format('Y-m-d H:i');
            $store->save();
        }

        return redirect('/notes?id='.$id);
    }

    public function pinNote(WorkOSStore $store, string $id)
    {
        $note = &$store->findRef('notes', $id);
        if ($note !== null) {
            $note['pinned'] = ! ($note['pinned'] ?? false);
            $store->save();
        }

        return redirect('/notes?id='.$id);
    }

    // ==================== MESSAGES ====================

    public function messagesIndex(Request $request, WorkOSStore $store)
    {
        $channels = $store->data['channels'] ?? [];
        $activeChannelId = $request->query('channel') ?: ($channels[1]['id'] ?? ($channels[0]['id'] ?? null));
        $activeChannel = null;
        foreach ($channels as $ch) {
            if (($ch['id'] ?? null) === $activeChannelId) {
                $activeChannel = $ch;
                break;
            }
        }
        $activeChannel = $activeChannel ?: ($channels[0] ?? null);

        if ($activeChannel && ($activeChannel['unread'] ?? 0) > 0) {
            $chRef = &$store->findRef('channels', $activeChannel['id']);
            $chRef['unread'] = 0;
            unset($chRef);
            $store->save();
        }

        $channelMessages = array_values(array_filter(
            $store->data['messages'] ?? [],
            fn ($m) => ($m['channelId'] ?? null) === ($activeChannel['id'] ?? null)
        ));

        return view('messages.index', [
            'title' => 'Messages',
            'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'Messages']],
            'channels' => $channels,
            'activeChannel' => $activeChannel,
            'messages' => $channelMessages,
        ]);
    }

    public function storeMessage(Request $request, WorkOSStore $store)
    {
        $channelId = $request->input('channelId') ?: 'ch-2';
        $text = trim((string) $request->input('text', ''));

        if ($text === '') {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Message text required'], 400);
            }

            return redirect('/messages');
        }

        $msg = [
            'id' => 'msg-'.(int) (microtime(true) * 1000),
            'channelId' => $channelId,
            'senderId' => $store->data['currentUserId'] ?? null,
            'text' => $text,
            'timestamp' => now()->format('g:i A'),
            'readBy' => [$store->data['currentUserId'] ?? null],
            'attachments' => [],
            'reactions' => [],
            'replies' => [],
        ];
        $store->data['messages'][] = $msg;

        $channelName = null;
        foreach ($store->data['channels'] ?? [] as $ch) {
            if (($ch['id'] ?? null) === $msg['channelId']) {
                $channelName = $ch['name'] ?? null;
                break;
            }
        }
        $store->logActivity($store->data['currentUserId'] ?? null, 'Sent message in #'.($channelName ?? 'channel'), 'Messages');
        $store->save();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $msg + ['sender' => $store->employee($msg['senderId'])]]);
        }

        return redirect('/messages?channel='.$msg['channelId']);
    }

    public function reactMessage(Request $request, WorkOSStore $store, string $id)
    {
        $emoji = $request->input('emoji') ?: '👍';
        $msg = &$store->findRef('messages', $id);
        $reactions = [];
        if ($msg !== null) {
            $found = false;
            foreach ($msg['reactions'] as &$r) {
                if (($r['emoji'] ?? null) === $emoji) {
                    $r['count'] = ($r['count'] ?? 0) + 1;
                    $found = true;
                    break;
                }
            }
            unset($r);
            if (! $found) {
                $msg['reactions'][] = ['emoji' => $emoji, 'count' => 1];
            }
            $reactions = $msg['reactions'];
            $store->save();
        }

        return response()->json(['ok' => true, 'reactions' => $reactions]);
    }

    public function replyMessage(Request $request, WorkOSStore $store, string $id)
    {
        $text = trim((string) $request->input('text', ''));
        $msg = &$store->findRef('messages', $id);
        if ($msg !== null && $text !== '') {
            $msg['replies'][] = [
                'id' => 'rep-'.(int) (microtime(true) * 1000),
                'senderId' => $store->data['currentUserId'] ?? null,
                'text' => $text,
                'timestamp' => now()->format('g:i A'),
            ];
            $store->save();

            return redirect('/messages?channel='.$msg['channelId']);
        }

        return redirect('/messages');
    }
}

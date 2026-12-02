<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Marketing\ContactMessage;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;

/** Platform → Messages: what visitors sent from the website contact form. */
class MessageController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), [ContactMessage::NEW, ContactMessage::HANDLED], true) ? $request->query('status') : null;
        $q = trim((string) $request->query('q', ''));
        $messages = ContactMessage::query()
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")->orWhere('business_name', 'like', "%{$q}%")->orWhere('message', 'like', "%{$q}%")))
            ->latest('id')->paginate(25)->withQueryString();

        return view('platform.messages.index', [
            'messages' => $messages, 'status' => $status, 'q' => $q,
            'counts' => ['new' => ContactMessage::where('status', ContactMessage::NEW)->count(), 'all' => ContactMessage::count()],
        ]);
    }

    public function show(ContactMessage $message)
    {
        return view('platform.messages.show', ['message' => $message->load('handler')]);
    }

    public function update(Request $request, ContactMessage $message, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,handled'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
        $old = $message->only(['status', 'notes']);
        $message->fill([
            'status' => $data['status'], 'notes' => $data['notes'] ?? null,
            'handled_by' => $data['status'] === ContactMessage::HANDLED ? $request->user()->id : null,
            'handled_at' => $data['status'] === ContactMessage::HANDLED ? ($message->handled_at ?? now()) : null,
        ])->save();
        $audit->log('platform.contact_message_updated', $message, old: $old, new: $message->only(['status', 'notes']), userId: $request->user()->id);

        return redirect()->route('platform.messages.show', $message)->with('success', __('Message updated.'));
    }
}

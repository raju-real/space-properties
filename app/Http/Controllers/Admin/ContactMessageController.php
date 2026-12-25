<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\FollowUp;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Website -> Contact Us messages: read, close, or turn into a client + lead */
class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $query = ContactMessage::query()->with(['lead:id,unique_id,code', 'handler:id,unique_id,name'])
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('mobile', 'like', "%$t%")
                ->orWhere('email', 'like', "%$t%")->orWhere('subject', 'like', "%$t%")->orWhere('message', 'like', "%$t%")->orWhere('code', 'like', "%$t%")))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->interest, fn ($q, $v) => $q->where('interest', $v));
        $this->applySort($query, ['code', 'name', 'status', 'created_at'], 'created_at', 'desc');

        return view('admin.messages.index', [
            'messages' => $query->paginate($this->perPage())->withQueryString(),
            'counts' => ContactMessage::selectRaw('status, COUNT(*) total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Request $request, ContactMessage $message)
    {
        $message->markRead($request->user());
        $message->load(['client', 'lead', 'handler']);

        return view('admin.messages.show', [
            'message' => $message,
            'staff' => $this->staffOptions(),
            'existing' => $message->client ?? Client::findDuplicates($message->mobile)->first(),
        ]);
    }

    public function update(Request $request, ContactMessage $message)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['read', 'closed', 'new'])],
            'admin_note' => 'nullable|string|max:500',
        ]);
        if ($message->status === 'converted') unset($data['status']); // a converted message stays linked to its lead
        $message->update($this->clean($data) + ['handled_by' => $message->handled_by ?? $request->user()->id]);

        return back()->with('success', __('Message updated.'));
    }

    /** One click: the sender becomes a client (or the existing client with that mobile) and gets a new lead */
    public function convert(Request $request, ContactMessage $message)
    {
        if ($message->lead_id) {
            if (! $message->lead?->isVisibleTo($request->user())) return redirect()->route('admin.messages.show', $message)->with('info', __('This message is already a lead.'));

            return redirect()->route('admin.leads.show', $message->lead)->with('info', __('This message is already a lead.'));
        }
        $data = $request->validate([
            'assigned_to' => 'nullable|exists:users,id',
            'priority' => ['nullable', Rule::in(array_keys(config('crm.lead_priorities_all', config('crm.lead_priorities'))))],
            'follow_up' => 'nullable|boolean',
        ]);
        $user = $request->user();
        $assignee = $data['assigned_to'] ?? $user->id;

        $lead = DB::transaction(function () use ($message, $data, $user, $assignee) {
            $client = Client::findDuplicates($message->mobile)->first() ?? Client::create([
                'name' => $message->name, 'mobile' => $message->mobile, 'email' => $message->email, 'type' => $message->clientType(),
                'source' => 'website', 'registered_at' => today(), 'assigned_to' => $assignee, 'created_by' => $user->id,
                'notes' => __('From website message :code', ['code' => $message->code]),
            ]);
            $note = trim(__('Website message :code', ['code' => $message->code]) . ($message->subject ? ' - ' . $message->subject : '') . ":\n" . $message->message);
            $lead = Lead::create([
                'client_id' => $client->id, 'stage' => 'new', 'priority' => $data['priority'] ?? null, 'source' => 'website',
                'notes' => $note, 'assigned_to' => $assignee, 'created_by' => $user->id,
            ]);
            if (! empty($data['follow_up'])) {
                FollowUp::create([
                    'client_id' => $client->id, 'lead_id' => $lead->id, 'follow_up_at' => now()->addHour()->startOfHour(), 'method' => 'call',
                    'status' => 'pending', 'note' => __('Call back website message :code', ['code' => $message->code]),
                    'assigned_to' => $assignee, 'created_by' => $user->id,
                ]);
            }
            $message->update(['status' => 'converted', 'client_id' => $client->id, 'lead_id' => $lead->id, 'converted_at' => now(),
                'handled_by' => $user->id, 'read_at' => $message->read_at ?? now()]);
            ActivityLog::record('message_converted', $lead, 'Website message ' . $message->code . ' converted to lead ' . $lead->code);

            return $lead;
        });

        return redirect()->route('admin.leads.show', $lead)->with('success', __('Lead :code created from the website message.', ['code' => $lead->code]));
    }

    public function destroy(ContactMessage $message)
    {
        $this->ensureCanDelete();
        $message->delete();

        return redirect()->route('admin.messages.index')->with('success', __('Message moved to the recycle bin.'));
    }
}

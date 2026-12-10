<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Chat\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Who is in a conversation. Everyone who can open it sees the list; people with the "manage members" permission add and remove team members. */
class ChatMemberController extends Controller
{
    public function __construct(private ChatService $chat)
    {
    }

    /** HTML for the "People in this chat" drawer. */
    public function index(Request $request, Order $order)
    {
        $this->authorize('view', $order);
        $me = $request->user();

        $people = $this->chat->participants($order);
        $memberIds = $order->chatMembers()->pluck('user_id')->map(fn ($i) => (int) $i)->all();   // always numbers, whatever the database returns
        $canManage = $me->can('manageMembers', $order);

        return view('portal.shared.chat-members', [
            'order' => $order,
            'people' => $people,
            'memberIds' => $memberIds,
            'canManage' => $canManage,
            'customerCandidates' => $canManage ? User::customers()->where('is_active', true)->whereNotIn('id', $people->pluck('id'))->orderBy('first_name')->limit(500)->get(['id', 'first_name', 'last_name', 'email']) : collect(),
            'candidates' => $canManage ? User::where('role', User::ROLE_STAFF)->where('is_active', true)->whereNotIn('id', $people->pluck('id'))->with('teamRole')->orderBy('first_name')->get() : collect(),
            'viewer' => $me,
        ]);
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $this->authorize('manageMembers', $order);
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);
        abort_unless(! empty($data['user_id']) || ! empty($data['email']), 422, 'Choose a person to add.');

        if (! empty($data['email'])) {
            // another customer of the same project: reuse their account by e-mail, or create it (they sign in with an e-mailed code)
            $member = User::findByEmail(mb_strtolower(trim($data['email'])));
            if ($member && ! $member->isCustomer()) {
                abort(422, 'That e-mail belongs to the team. Add team members from the list above.');
            }
            if (! $member) {
                abort_unless(trim((string) ($data['name'] ?? '')) !== '', 422, 'No customer has this e-mail yet. Type their name to create the account.');
                $member = app(\App\Services\Orders\RequestService::class)->customerFor($data['name'], $data['email']);
            }
            abort_unless($member && $member->is_active, 422, 'That account is switched off.');
        } else {
            $member = User::findOrFail($data['user_id']);
            abort_unless($member->isStaff() || $member->isCustomer(), 422, 'This person cannot be added to a conversation.');
        }
        abort_if($order->isOwnedBy($member), 422, 'This customer already owns the conversation.');
        abort_if($order->chatMembers()->where('user_id', $member->id)->exists(), 422, $member->name . ' is already in this conversation.');
        $this->chat->addMember($order, $member, $request->user());

        return response()->json(['ok' => true, 'count' => $this->chat->participants($order)->count()]);
    }

    public function destroy(Request $request, Order $order, User $user): JsonResponse
    {
        // anyone can leave a chat they were added to; removing others needs the permission
        if ((int) $user->id !== (int) $request->user()->id) {
            $this->authorize('manageMembers', $order);
        } else {
            $this->authorize('view', $order);
        }
        $this->chat->removeMember($order, $user, $request->user());

        return response()->json(['ok' => true, 'count' => $this->chat->participants($order)->count()]);
    }
}

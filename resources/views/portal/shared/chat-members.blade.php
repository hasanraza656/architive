{{-- "People in this chat" drawer. Props: $order, $people, $memberIds, $canManage, $candidates, $viewer --}}
<div class="cmembers" data-members data-order="{{ $order->number }}"
     data-add-url="{{ route('portal.chat.members.store', $order) }}" data-remove-template="{{ route('portal.chat.members.destroy', ['order' => $order, 'user' => '__ID__']) }}">
    <p class="cmembers__lead">{{ $viewer->isCustomer() ? 'The people you are talking with in this conversation.' : 'Everyone here can read and write in this conversation and can be tagged with @.' }}</p>

    <ul class="cmembers__list">
        @foreach ($people as $p)
            @php $isMember = in_array((int) $p->id, $memberIds, true); @endphp
            <li data-member="{{ $p->id }}">
                <span class="pavatar">@if ($p->avatarUrl())<img src="{{ $p->avatarUrl() }}" alt="">@else{{ $p->initials }}@endif</span>
                <div class="cmembers__who">
                    <b>{{ $p->name ?: $p->email }}@if ((int) $p->id === (int) $viewer->id) <small>(you)</small>@endif</b>
                    <small>
                        @if ($p->isCustomer()){{ (int) $p->id === (int) $order->customer_id ? 'Customer' : 'Customer · added to this chat' }}
                        @elseif ($p->isAdmin()){{ $p->job_title ?: 'Super admin' }} · always in every chat
                        @else{{ $p->job_title ?: ($p->teamRole?->name ?? 'Team') }}@if (! $isMember) · can open every chat @endif
                        @endif
                    </small>
                </div>
                @if ($isMember && ($canManage || (int) $p->id === (int) $viewer->id))
                    <button class="pbtn pbtn--ghost pbtn--sm" type="button" data-remove="{{ $p->id }}">{{ (int) $p->id === (int) $viewer->id ? 'Leave' : 'Remove' }}</button>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($canManage)
        <div class="cmembers__add cmembers__add--customer">
            <h3>Add another customer</h3>
            <p class="muted" style="margin:0 0 .6rem;font-size:.84rem;line-height:1.45">For a project with more than one customer. They can read and write here, but do not see prices or pay.</p>
            <div class="cpick" data-cpick>
                <div class="cpick__search"><x-icon name="search" /><input class="pinput" type="search" data-cpick-q placeholder="Search your customers by name or e-mail" autocomplete="off"></div>
                <div class="cpick__list" data-cpick-list>
                    @forelse ($customerCandidates as $cc)
                        <button type="button" class="cmembers__cand" data-add="{{ $cc->id }}" data-search="{{ mb_strtolower(trim($cc->first_name . ' ' . $cc->last_name) . ' ' . $cc->email) }}">
                            <span class="pavatar pavatar--sm">{{ mb_strtoupper(mb_substr($cc->first_name ?: $cc->email, 0, 1) . mb_substr($cc->last_name, 0, 1)) }}</span>
                            <span><b>{{ trim($cc->first_name . ' ' . $cc->last_name) ?: $cc->email }}</b><small>{{ $cc->email }}</small></span>
                            <x-icon name="plus" />
                        </button>
                    @empty
                        <p class="cpick__none">No other customers yet. Use "New customer" below.</p>
                    @endforelse
                    <p class="cpick__none" data-cpick-none hidden>No customer matches. You can add them as a new customer below.</p>
                </div>
            </div>
            <details class="cpick__new" data-cpick-new>
                <summary><x-icon name="plus" /> New customer (not in the list)</summary>
                <form data-add-customer autocomplete="off">
                    <input class="pinput" type="text" name="name" placeholder="Full name" maxlength="120">
                    <input class="pinput" type="email" name="email" placeholder="E-mail" required maxlength="190">
                    <button class="pbtn pbtn--primary pbtn--sm" type="submit"><x-icon name="plus" /> Create and add</button>
                    <small>They get an e-mail and sign in with a code sent to this address.</small>
                </form>
            </details>
        </div>
        <div class="cmembers__add">
            <h3>Add a team member</h3>
            @if ($candidates->isEmpty())
                <p class="muted" style="margin:0;font-size:.88rem">Everyone on the team is already here.</p>
            @else
                <div class="cmembers__pick">
                    @foreach ($candidates as $c)
                        <button type="button" class="cmembers__cand" data-add="{{ $c->id }}">
                            <span class="pavatar pavatar--sm">@if ($c->avatarUrl())<img src="{{ $c->avatarUrl() }}" alt="">@else{{ $c->initials }}@endif</span>
                            <span><b>{{ $c->name }}</b><small>{{ $c->job_title ?: $c->teamRole?->name }}</small></span>
                            <x-icon name="plus" />
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>

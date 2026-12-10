<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An order is also the invoice: line items + totals, then the shared workspace (chat, deliveries, timeline) once it is paid. */
class Order extends Model
{
    public const SOURCE_DIRECT = 'direct';

    protected $guarded = ['id'];

    /** Deleting an order also removes its uploaded files from the private disk (database rows go via cascade). */
    protected static function booted(): void
    {
        static::deleting(function (Order $order) {
            try {
                app(\App\Services\Drive\DriveSync::class)->queueOrderDeletion($order);      // the Google Drive copies are removed later by the background job
            } catch (\Throwable $e) {
                report($e);
            }
            \Illuminate\Support\Facades\Storage::disk(config('portal.uploads.disk'))->deleteDirectory('orders/' . $order->id);
        });
    }

    protected $casts = [
        'status' => OrderStatus::class,
        'customer_id' => 'integer',          // always a number, so ids compare correctly whatever the database driver returns
        'tax_rate' => 'decimal:2',
        'requested_deadline' => 'date',
        'attribution' => 'array',   // campaign that brought a website request (App\Support\Attribution::clean)
        'due_at' => 'datetime',
        'sent_at' => 'datetime',
        'paid_at' => 'datetime',
        'delivered_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /** Customers see /account/orders/ARC-1001 */
    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /* ------------------------------------------------------------ Relations */

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->latest('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class)->orderBy('id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(OrderDelivery::class)->latest('id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(OrderFile::class);
    }

    /** Team members added to this conversation (besides the customer). */
    public function chatMembers(): HasMany
    {
        return $this->hasMany(OrderChatMember::class);
    }

    /** Orders a customer takes part in: their own, plus conversations they were added to by the team (several customers on one project). */
    public function scopeForCustomer($query, User $user)
    {
        return $query->where(fn ($q) => $q->where('orders.customer_id', $user->id)
            ->orWhereIn('orders.id', OrderChatMember::where('user_id', $user->id)->select('order_id')));
    }

    /** True for the customer the order belongs to (the one who pays and accepts); other customers in the chat only talk. */
    public function isOwnedBy(User $user): bool
    {
        return (int) $user->id === (int) $this->customer_id;
    }

    public function hasChatMember(User $user): bool
    {
        return $this->chatMembers()->where('user_id', $user->id)->exists();
    }

    /** Orders a person may open: everything for admins and wide-access staff, own orders for customers, joined chats for other staff. */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isAdmin() || ($user->isStaff() && $user->hasAnyPermission('orders.view', 'chat.access_all'))) {
            return $query;
        }
        if ($user->isCustomer()) {
            return $query->forCustomer($user)->where('status', '!=', OrderStatus::Draft->value);
        }
        if ($user->isStaff()) {
            return $query->where('status', '!=', OrderStatus::Draft->value)
                ->whereIn('id', OrderChatMember::where('user_id', $user->id)->select('order_id'));
        }

        return $query->whereRaw('1 = 0');
    }

    public function readStates(): HasMany
    {
        return $this->hasMany(OrderReadState::class);
    }

    /* ------------------------------------------------------------ Scopes */

    public function scopeRunning($query)
    {
        return $query->whereIn('status', [OrderStatus::Active->value, OrderStatus::Delivered->value]);
    }

    /** A direct conversation: the always-open chat room of a customer, with no request, offer or invoice behind it. */
    public function isDirect(): bool
    {
        return $this->source === self::SOURCE_DIRECT;
    }

    /** Everything that is a real order or request: lists, counts and totals ignore the direct chat rooms. */
    public function scopeListed($query)
    {
        return $query->where(fn ($q) => $q->whereNull('orders.source')->orWhere('orders.source', '!=', self::SOURCE_DIRECT));
    }

    /** The customer's direct chat room; created on first use (also safe to call twice at once). */
    public static function directFor(User $customer): self
    {
        $existing = static::where('customer_id', $customer->id)->where('source', self::SOURCE_DIRECT)->first();
        if ($existing) {
            return $existing;
        }

        $order = static::create([
            'customer_id' => $customer->id,
            'title' => 'Direct conversation',
            'status' => OrderStatus::Request,
            'source' => self::SOURCE_DIRECT,
            'currency' => config('portal.currency'),
        ]);
        $order->update(['number' => 'CHAT-' . $customer->id]);

        return $order;
    }

    /* ------------------------------------------------------------ State helpers */

    public function isPayable(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [OrderStatus::Draft, OrderStatus::Request, OrderStatus::Pending], true);
    }

    /** Draft orders are invisible to customers; everything else can be opened by its customer. */
    public function isVisibleToCustomer(): bool
    {
        return $this->status !== OrderStatus::Draft;
    }

    public function isChatOpen(): bool
    {
        return ! in_array($this->status, [OrderStatus::Draft, OrderStatus::Cancelled], true);
    }

    /** Came from a visitor/customer request (website form or portal) rather than an admin-made invoice. */
    public function isRequestOrigin(): bool
    {
        return $this->source !== 'admin';
    }

    public function serviceLabel(): ?string
    {
        return \App\Mail\ContactEnquiry::serviceLabel($this->service);
    }

    public function audienceLabel(): ?string
    {
        return \App\Mail\ContactEnquiry::AUDIENCES[$this->audience] ?? null;
    }

    public function total(): int
    {
        return (int) $this->total_cents;
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null && $this->status === OrderStatus::Active && $this->due_at->isPast();
    }

    /** Where the customer opens this order (sign-in is requested first if needed). */
    public function customerUrl(): string
    {
        return route('customer.orders.show', $this);
    }

    public function adminUrl(): string
    {
        return route('admin.orders.show', $this);
    }
}

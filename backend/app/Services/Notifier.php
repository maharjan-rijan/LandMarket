<?php
namespace App\Services;
use App\Models\{AppNotification, DocumentRequest, Inquiry, Land, SavedLand, Store};

/** Turns model events into notifications, so controllers stay unchanged */
class Notifier
{
    private static function send(mixed $userId, string $title, string $body, string $link): void
    {
        if (!$userId) return;
        AppNotification::create(['user_id' => (string)$userId, 'title' => $title,
            'body' => $body, 'link' => $link, 'read' => false]);
    }

    // a failed notification must never break the real action
    private static function on(string $model, string $event, \Closure $handler): void
    {
        $model::$event(function ($m) use ($handler) {
            if (!app()->runningInConsole()) rescue(fn() => $handler($m));
        });
    }

    public static function register(): void
    {
        $seller = fn(Inquiry $i) => Store::find($i->store_id)?->owner_id;
        $land = fn($id) => Land::find($id)?->title ?? 'a listing';

        self::on(Inquiry::class, 'created', fn($i) => self::send($seller($i), 'New inquiry',
            "{$i->buyer_name} asked about {$land($i->land_id)}", '/seller/inquiries'));

        self::on(Inquiry::class, 'updated', function ($i) use ($seller, $land) {
            $title = $land($i->land_id);
            if ($i->wasChanged('replies')) {
                $last = collect($i->replies)->last();
                ($last['from'] ?? '') === 'seller'
                    ? self::send($i->buyer_id, 'New message from seller', $title, '/buyer/inquiries')
                    : self::send($seller($i), 'New message from buyer', $title, '/seller/inquiries');
            } elseif ($i->wasChanged('status') && $i->status === 'closed') {
                self::send($i->buyer_id, 'Inquiry closed', $title, '/buyer/inquiries');
            }
        });

        self::on(DocumentRequest::class, 'created', fn($r) => self::documentAsked($r, $land));
        self::on(DocumentRequest::class, 'updated', function ($r) use ($land) {
            if (!$r->wasChanged('status')) return;
            if ($r->status === 'pending') { self::documentAsked($r, $land); return; }
            $word = ['approved' => 'allowed', 'rejected' => 'rejected', 'revoked' => 'removed'][$r->status];
            self::send($r->buyer_id, "Document access $word", $land($r->land_id), "/lands/{$r->land_id}");
        });

        self::on(Land::class, 'updated', function ($l) {
            if (!$l->wasChanged('status') || !in_array($l->status, ['sold', 'closed'], true)) return;
            if ($l->status === 'sold') {
                self::send($l->sold_to, 'Purchase recorded', $l->title, '/buyer/purchases');
            }
            foreach (SavedLand::where('land_id', (string)$l->id)->get() as $s) {
                if ((string)$s->user_id !== (string)$l->sold_to) {
                    self::send($s->user_id, "Saved land {$l->status}", $l->title, "/lands/{$l->id}");
                }
            }
        });
    }

    private static function documentAsked(DocumentRequest $r, \Closure $land): void
    {
        self::send(Land::find($r->land_id)?->owner_id, 'Document access request',
            "{$r->buyer_name} wants to view documents of {$land($r->land_id)}",
            "/seller/listings/{$r->land_id}/documents");
    }
}

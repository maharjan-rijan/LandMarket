<?php
namespace App\Services;
use App\Models\{Listing, OwnershipRecord};

class OwnershipLedger
{
    private const GENESIS = 'GENESIS';

    // Keyed hash: someone who can edit the database but lacks the key cannot re-sign records
    private function hash(array $r): string
    {
        $data = [(string)$r['listing_id'], (int)$r['seq'], (string)$r['from_user_id'],
                 (string)$r['to_user_id'], (string)$r['transferred_at'], (string)$r['prev_hash']];
        $key = config('app.ledger_key');
        abort_if(!$key, 500, 'LEDGER_KEY is not set');
        return hash_hmac('sha256', json_encode($data), $key);
    }

    public function transfer(Listing $listing, string $toUserId): OwnershipRecord
    {
        abort_if((string)$listing->owner_id === $toUserId, 422, 'Already the owner');
        abort_unless($this->verify($listing)['valid'], 409, 'History failed verification');
        $seq = (int)($listing->ledger_count ?? 0) + 1;
        $r = [
            'listing_id' => (string)$listing->id, 'seq' => $seq,
            'from_user_id' => (string)$listing->owner_id, 'to_user_id' => $toUserId,
            'transferred_at' => now()->toIso8601String(),
            'prev_hash' => $listing->ledger_head ?? self::GENESIS,
        ];
        $r['hash'] = $this->hash($r);
        $record = OwnershipRecord::create($r);
        $listing->owner_id = $toUserId;
        $listing->ledger_head = $r['hash'];
        $listing->ledger_count = $seq;
        $listing->status = 'sold';
        $listing->save();
        return $record;
    }

    public function verify(Listing $listing): array
    {
        $prev = self::GENESIS; $owner = null; $n = 0;
        $records = OwnershipRecord::where('listing_id', (string)$listing->id)->orderBy('seq')->get();
        foreach ($records as $rec) {
            $r = $rec->getAttributes();
            $n++;
            if ((int)$r['seq'] !== $n || $r['prev_hash'] !== $prev
                || !hash_equals($this->hash($r), (string)$r['hash'])
                || ($owner !== null && $owner !== $r['from_user_id'])) {
                return ['valid' => false, 'broken_at' => $n];
            }
            $prev = $r['hash']; $owner = $r['to_user_id'];
        }
        // catches deleted latest records and a directly edited owner
        $ok = $n === (int)($listing->ledger_count ?? 0)
            && $prev === ($listing->ledger_head ?? self::GENESIS)
            && ($owner === null || $owner === (string)$listing->owner_id);
        return ['valid' => $ok, 'broken_at' => $ok ? null : $n];
    }
}

<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    private function mine(Request $r)
    {
        return AppNotification::where('user_id', (string)$r->user()->id);
    }

    public function index(Request $r)
    {
        return ['unread' => $this->mine($r)->where('read', false)->count(),
                'items' => $this->mine($r)->orderBy('created_at', 'desc')->limit(20)->get()];
    }

    public function read(Request $r, string $id)
    {
        $this->mine($r)->findOrFail($id)->update(['read' => true]);
        return response()->noContent();
    }

    public function readAll(Request $r)
    {
        $this->mine($r)->where('read', false)->update(['read' => true]);
        return response()->noContent();
    }
}

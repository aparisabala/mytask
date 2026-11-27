<?php

namespace App\Http\Controllers\Api\V1\Admin\Site\User;

use App\Http\Controllers\Api\ApiController;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[\Dedoc\Scramble\Attributes\Group('Site')]
class RegisteredUserController extends ApiController
{
    /** Everyone who signed up on the site, newest first. `q` searches name and email; 25 per page. */
    #[\Dedoc\Scramble\Attributes\Endpoint(title: 'List registered site users')]
    #[\Dedoc\Scramble\Attributes\Response(200, description: 'Paginated users', type: 'array{success: bool, data: array{total: int, this_week: int, users: array<string, mixed>}}')]
    #[\Dedoc\Scramble\Attributes\Response(401, description: 'Missing, invalid or expired token', type: 'array{success: bool, message: string}')]
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $users = User::query()
            ->select(['id', 'name', 'email', 'created_at', 'last_login_at'])
            ->selectSub('SELECT COUNT(*) FROM loans WHERE loans.user_id = users.id', 'loans_count')
            ->selectSub('SELECT COUNT(*) FROM entries WHERE entries.user_id = users.id', 'entries_count')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return response()->json(['success' => true, 'data' => [
            'total' => User::count(),
            'this_week' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'users' => $users,
        ]]);
    }
}

<?php

namespace App\Http\Controllers\Admin\Site\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Admin → Registered users: everyone who signed up on the site, newest first, with a search. */
class RegisteredUserController extends Controller
{
    private string $lang;

    public function __construct()
    {
        $this->middleware(['auth:admin', 'HasAdminUserPassword', 'HasAdminUserAuth']);
        $this->lang = 'admin.site.user';
    }

    public function index(Request $request): View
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

        $data = [
            'lang' => $this->lang,
            'q' => $q,
            'users' => $users,
            'total' => User::count(),
            'thisWeek' => User::where('created_at', '>=', now()->subDays(7))->count(),
        ];

        return view('admin.pages.site.user.index', compact('data'));
    }
}

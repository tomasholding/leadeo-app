<?php

namespace App\Http\Controllers\Leadeo;

use App\Http\Controllers\Controller;
use App\Models\Todo;
use App\Models\TodoList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** To-do list personnelle : chaque membre de l'équipe ne voit que la sienne. */
class TodoController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $lists = TodoList::where('user_id', $user->id)->orderBy('name')
            ->withCount(['todos as open_count' => fn ($q) => $q->whereNull('done_at')])->get();
        $current = $request->filled('liste') ? $lists->firstWhere('id', (int) $request->input('liste')) : null;

        $base = Todo::where('user_id', $user->id)->when($current, fn ($q) => $q->where('todo_list_id', $current->id));
        $open = (clone $base)->whereNull('done_at')->with('list')
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderBy('id')->get();
        $done = (clone $base)->whereNotNull('done_at')->with('list')->latest('done_at')->limit(50)->get();
        $allOpen = Todo::where('user_id', $user->id)->whereNull('done_at')->count();

        return view('leadeo.todo', compact('lists', 'current', 'open', 'done', 'allOpen'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:500'],
            'due_date' => ['nullable', 'date'],
            'todo_list_id' => ['nullable', 'integer'],
        ]);
        $listId = $this->ownListId($request, $data['todo_list_id'] ?? null);
        Todo::create(['user_id' => $request->user()->id, 'todo_list_id' => $listId, 'text' => $data['text'], 'due_date' => $data['due_date'] ?? null]);

        return $this->back($request);
    }

    public function update(Request $request, Todo $todo): RedirectResponse
    {
        $this->own($request, $todo);
        $data = $request->validate([
            'text' => ['required', 'string', 'max:500'],
            'due_date' => ['nullable', 'date'],
            'todo_list_id' => ['nullable', 'integer'],
        ]);
        $todo->update(['text' => $data['text'], 'due_date' => $data['due_date'] ?? null,
            'todo_list_id' => $this->ownListId($request, $data['todo_list_id'] ?? null)]);

        return $this->back($request);
    }

    public function toggle(Request $request, Todo $todo): RedirectResponse
    {
        $this->own($request, $todo);
        $todo->update(['done_at' => $todo->done_at ? null : now()]);

        return $this->back($request);
    }

    public function destroy(Request $request, Todo $todo): RedirectResponse
    {
        $this->own($request, $todo);
        $todo->delete();

        return $this->back($request);
    }

    public function clearDone(Request $request): RedirectResponse
    {
        Todo::where('user_id', $request->user()->id)->whereNotNull('done_at')
            ->when($request->filled('liste'), fn ($q) => $q->where('todo_list_id', (int) $request->input('liste')))
            ->delete();

        return $this->back($request);
    }

    public function storeList(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $list = TodoList::create(['user_id' => $request->user()->id, 'name' => $data['name']]);

        return redirect()->route('leadeo.todo.index', ['liste' => $list->id]);
    }

    public function updateList(Request $request, TodoList $list): RedirectResponse
    {
        abort_unless($list->user_id === $request->user()->id, 404);
        $list->update($request->validate(['name' => ['required', 'string', 'max:80']]));

        return redirect()->route('leadeo.todo.index', ['liste' => $list->id]);
    }

    public function destroyList(Request $request, TodoList $list): RedirectResponse
    {
        abort_unless($list->user_id === $request->user()->id, 404);
        $list->delete();

        return redirect()->route('leadeo.todo.index')->with('ok', 'Liste supprimée.');
    }

    private function own(Request $request, Todo $todo): void
    {
        abort_unless($todo->user_id === $request->user()->id, 404);
    }

    private function ownListId(Request $request, $id): ?int
    {
        if (! $id) {
            return null;
        }

        return TodoList::where('user_id', $request->user()->id)->whereKey($id)->value('id');
    }

    private function back(Request $request): RedirectResponse
    {
        return redirect()->route('leadeo.todo.index', array_filter(['liste' => $request->input('liste')]));
    }
}

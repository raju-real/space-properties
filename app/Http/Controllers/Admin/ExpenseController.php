<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::query()->with('creator')
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('description', 'like', "%$term%")->orWhere('reference', 'like', "%$term%")))
            ->when($request->category, fn ($q, $v) => $q->where('category', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('date', '<=', $v));

        $total = (clone $query)->sum('amount');
        $this->applySort($query, ['date', 'amount', 'category'], 'date');

        return view('admin.expenses.index', [
            'expenses' => $query->paginate($this->perPage())->withQueryString(),
            'total' => $total,
            'editing' => $request->edit ? Expense::where('unique_id', (string) $request->edit)->first() : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        Expense::create($data);

        return back()->with('success', __('Expense saved.'));
    }

    public function edit(Expense $expense)
    {
        return redirect()->route('admin.expenses.index', ['edit' => $expense->unique_id]);
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validated($request));

        return redirect()->route('admin.expenses.index')->with('success', __('Expense updated.'));
    }

    public function destroy(Expense $expense)
    {
        $this->ensureCanDelete();
        $expense->delete();

        return back()->with('success', __('Expense moved to the recycle bin.'));
    }

    private function validated(Request $request): array
    {
        return $this->clean($request->validate([
            'date' => 'required|date',
            'category' => ['required', Rule::in(array_keys(config('crm.expense_categories_all', config('crm.expense_categories'))))],
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:255',
            'method' => ['required', Rule::in(array_keys(config('crm.payment_methods')))],
            'reference' => 'nullable|string|max:255',
        ]));
    }
}

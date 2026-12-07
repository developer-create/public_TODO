<?php

namespace App\Http\Controllers;

use App\ExpenseProject;
use Illuminate\Http\Request;

class ExpenseProjectController extends Controller
{
    public function create()
    {
        if (! auth()->user()->can('expense.add')) {
            abort(403, 'Unauthorized action.');
        }

        return view('expense_project.create');
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('expense.add')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $request->validate([
                'name' => 'required|string|max:191',
            ]);

            $business_id = $request->session()->get('user.business_id');
            $name = trim($request->input('name'));

            $existing = ExpenseProject::where('business_id', $business_id)
                ->where('name', $name)
                ->first();

            if ($existing) {
                return [
                    'success' => true,
                    'msg' => __('expense.project_already_exists'),
                    'project' => [
                        'id' => $existing->id,
                        'name' => $existing->name,
                    ],
                ];
            }

            $project = ExpenseProject::create([
                'business_id' => $business_id,
                'name' => $name,
                'created_by' => $request->session()->get('user.id'),
                'is_active' => 1,
            ]);

            return [
                'success' => true,
                'msg' => __('expense.project_added_success'),
                'project' => [
                    'id' => $project->id,
                    'name' => $project->name,
                ],
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }
    }
}

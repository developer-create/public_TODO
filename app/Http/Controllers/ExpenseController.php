<?php

namespace App\Http\Controllers;

use App\Account;
use App\AccountTransaction;
use App\BusinessLocation;
use App\Contact;
use App\ExpenseCategory;
use App\ExpenseProject;
use App\TaxRate;
use App\Transaction;
use App\User;
use App\Utils\CashRegisterUtil;
use App\Utils\ModuleUtil;
use App\Utils\TransactionUtil;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;
use App\Events\ExpenseCreatedOrModified;

class ExpenseController extends Controller
{
    /**
     * Constructor
     *
     * @param  TransactionUtil  $transactionUtil
     * @return void
     */
    public function __construct(TransactionUtil $transactionUtil, ModuleUtil $moduleUtil, CashRegisterUtil $cashRegisterUtil)
    {
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
        $this->dummyPaymentLine = ['method' => '', 'amount' => 0, 'note' => '', 'card_transaction_number' => '', 'card_number' => '', 'card_type' => '', 'card_holder_name' => '', 'card_month' => '', 'card_year' => '', 'card_security' => '', 'cheque_number' => '', 'bank_account_number' => '',
            'is_return' => 0, 'transaction_no' => '', ];
        $this->cashRegisterUtil = $cashRegisterUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (! auth()->user()->can('all_expense.access') && ! auth()->user()->can('view_own_expense')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $expenses = Transaction::leftJoin('expense_categories AS ec', 'transactions.expense_category_id', '=', 'ec.id')
                        ->leftJoin('expense_categories AS esc', 'transactions.expense_sub_category_id', '=', 'esc.id')
                        ->leftJoin('expense_projects AS ep', 'transactions.expense_project_id', '=', 'ep.id')
                        ->join(
                            'business_locations AS bl',
                            'transactions.location_id',
                            '=',
                            'bl.id'
                        )
                        ->leftJoin('tax_rates as tr', 'transactions.tax_id', '=', 'tr.id')
                        ->leftJoin('users AS U', 'transactions.expense_for', '=', 'U.id')
                        ->leftJoin('users AS usr', 'transactions.created_by', '=', 'usr.id')
                        ->leftJoin('contacts AS c', 'transactions.contact_id', '=', 'c.id')
                        ->leftJoin(
                            'transaction_payments AS TP',
                            'transactions.id',
                            '=',
                            'TP.transaction_id'
                        )
                        ->leftJoin('accounts AS ac', 'TP.account_id', '=', 'ac.id')
                        ->where('transactions.business_id', $business_id)
                        ->whereIn('transactions.type', ['expense', 'expense_refund'])
                        ->select(
                            'transactions.id',
                            'transactions.document',
                            'transactions.document_2',
                            'transaction_date',
                            'ref_no',
                            'ec.name as category',
                            'esc.name as sub_category',
                            'ep.name as expense_project_name',
                            'transactions.expense_status',
                            'payment_status',
                            'additional_notes',
                            'final_total',
                            'transactions.is_recurring',
                            'transactions.recur_interval',
                            'transactions.recur_interval_type',
                            'transactions.recur_repetitions',
                            'transactions.subscription_repeat_on',
                            'bl.name as location_name',
                            DB::raw("CONCAT(COALESCE(U.surname, ''),' ',COALESCE(U.first_name, ''),' ',COALESCE(U.last_name,'')) as expense_for"),
                            DB::raw("CONCAT(tr.name ,' (', tr.amount ,' )') as tax"),
                            DB::raw('SUM(TP.amount) as amount_paid'),
                            DB::raw("GROUP_CONCAT(DISTINCT ac.name ORDER BY ac.name SEPARATOR ', ') as payment_account"),
                            DB::raw("CONCAT(COALESCE(usr.surname, ''),' ',COALESCE(usr.first_name, ''),' ',COALESCE(usr.last_name,'')) as added_by"),
                            'transactions.recur_parent_id',
                            'c.name as contact_name',
                            'transactions.type'
                        )
                        ->with(['recurring_parent'])
                        ->groupBy('transactions.id');

            //Add condition for expense for,used in sales representative expense report & list of expense
            if (request()->has('expense_for')) {
                $expense_for = request()->get('expense_for');
                if (! empty($expense_for)) {
                    $expenses->where('transactions.expense_for', $expense_for);
                }
            }

            if (request()->has('contact_id')) {
                $contact_id = request()->get('contact_id');
                if (! empty($contact_id)) {
                    $expenses->where('transactions.contact_id', $contact_id);
                }
            }

            //Add condition for location,used in sales representative expense report & list of expense
            if (request()->has('location_id')) {
                $location_id = request()->get('location_id');
                if (! empty($location_id)) {
                    $expenses->where('transactions.location_id', $location_id);
                }
            }

            //Add condition for expense category, used in list of expense,
            if (request()->has('expense_category_id')) {
                $expense_category_id = request()->get('expense_category_id');
                if (! empty($expense_category_id)) {
                    $expenses->where('transactions.expense_category_id', $expense_category_id);
                }
            }

            //Add condition for expense sub category, used in list of expense,
            if (request()->has('expense_sub_category_id')) {
                $expense_sub_category_id = request()->get('expense_sub_category_id');
                if (! empty($expense_sub_category_id)) {
                    $expenses->where('transactions.expense_sub_category_id', $expense_sub_category_id);
                }
            }

            //Add condition for start and end date filter, uses in sales representative expense report & list of expense
            if (! empty(request()->start_date) && ! empty(request()->end_date)) {
                $start = request()->start_date;
                $end = request()->end_date;
                $expenses->whereDate('transaction_date', '>=', $start)
                        ->whereDate('transaction_date', '<=', $end);
            }

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
        //        $expenses->whereIn('transactions.location_id', $permitted_locations);
            }

            //Add condition for payment status for the list of expense
            if (request()->has('payment_status')) {
                $payment_status = request()->get('payment_status');
                if (! empty($payment_status)) {
                    $expenses->where('transactions.payment_status', $payment_status);
                }
            }

            if (request()->filled('payment_account_id')) {
                $payment_account_id = request()->get('payment_account_id');
                $expenses->whereIn('transactions.id', function ($query) use ($payment_account_id) {
                    $query->select('transaction_id')
                        ->from('transaction_payments')
                        ->where('account_id', $payment_account_id);
                });
            }

            if (request()->filled('expense_status')) {
                $expenses->where('transactions.expense_status', request()->get('expense_status'));
            }

            if (request()->filled('expense_project_id')) {
                $expenses->where('transactions.expense_project_id', request()->get('expense_project_id'));
            }

            $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
            if (! $is_admin) {
                $admin_only_account_ids = Account::where('business_id', $business_id)
                    ->where('is_admin_only', 1)
                    ->pluck('id')
                    ->toArray();
                if (! empty($admin_only_account_ids)) {
                    $expenses->whereNotIn('transactions.id', function ($q) use ($admin_only_account_ids) {
                        $q->select('transaction_id')
                            ->from('transaction_payments')
                            ->whereIn('account_id', $admin_only_account_ids);
                    });
                }
            }
            if (! $is_admin && ! auth()->user()->can('all_expense.access')) {
                // $user_id = auth()->user()->id;
                // $expenses->where(function ($query) use ($user_id) {
                //     $query->where('transactions.created_by', $user_id)
                //         ->orWhere('transactions.expense_for', $user_id);
                // });
            }

            return Datatables::of($expenses)
                ->addColumn('action', function ($row) {
                    $html = '<div class="btn-group">
                        <button type="button" class="btn btn-info dropdown-toggle btn-xs" 
                            data-toggle="dropdown" aria-expanded="false">'.__('messages.actions').'<span class="caret"></span><span class="sr-only">Toggle Dropdown</span>
                        </button>
                    <ul class="dropdown-menu dropdown-menu-left" role="menu">';
                    if (auth()->user()->can('expense.edit')) {
                        $html .= '<li><a href="'.action([\App\Http\Controllers\ExpenseController::class, 'edit'], [$row->id]).'"><i class="glyphicon glyphicon-edit"></i> '.__('messages.edit').'</a></li>';
                    }
                    if (! empty($row->document)) {
                        $html .= '<li><a href="'.url('uploads/documents/'.$row->document).'" download=""><i class="fa fa-download" aria-hidden="true"></i> '.__('purchase.download_document').'</a></li>';
                        if (isFileImage($row->document)) {
                            $html .= '<li><a href="#" data-href="'.url('uploads/documents/'.$row->document).'" class="view_uploaded_document"><i class="fas fa-file-image" aria-hidden="true"></i>'.__('lang_v1.view_document').'</a></li>';
                        }
                    }
                    $html .= $this->expenseDocumentDropdownLinks($row->document_2);
                    if (auth()->user()->can('expense.delete')) {
                        $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\ExpenseController::class, 'destroy'], [$row->id]).'" class="delete_expense"><i class="glyphicon glyphicon-trash"></i> '.__('messages.delete').'</a></li>';
                    }
                    $html .= '<li class="divider"></li>';
                    if ($row->payment_status != 'paid') {
                        $html .= '<li><a href="'.action([\App\Http\Controllers\TransactionPaymentController::class, 'addPayment'], [$row->id]).'" class="add_payment_modal"><i class="fas fa-money-bill-alt" aria-hidden="true"></i> '.__('purchase.add_payment').'</a></li>';
                    }
                    $html .= '<li><a href="'.action([\App\Http\Controllers\TransactionPaymentController::class, 'show'], [$row->id]).'" class="view_payment_modal"><i class="fas fa-money-bill-alt" aria-hidden="true"></i> '.__('purchase.view_payments').'</a></li>';
                    $html .= '</ul></div>';

                    return $html;
                })
                ->removeColumn('id')
                ->editColumn('final_total', function ($row) {
                    $orig = $row->type == 'expense_refund' ? -1 * $row->final_total : $row->final_total;
                    $prefix = $row->type == 'expense_refund' ? ' - ' : '';

                    return '<span class="display_currency final-total" data-currency_symbol="true" data-orig-value="'.$orig.'">'.$prefix.$this->transactionUtil->num_f($row->final_total, true).'</span>';
                })
                ->editColumn('amount_paid', function ($row) {
                    $amount_paid = $row->amount_paid ?? 0;

                    return '<span class="display_currency amount-paid" data-currency_symbol="true" data-orig-value="'.$amount_paid.'">'.$this->transactionUtil->num_f($amount_paid, true).'</span>';
                })
                ->editColumn('payment_account', function ($row) {
                    return ! empty($row->payment_account) ? $row->payment_account : '-';
                })
                ->editColumn('transaction_date', function ($row) {
                    return $this->transactionUtil->format_date($row->transaction_date, true);
                })
                ->editColumn('payment_status', function ($row) {
                    $status_class = $row->payment_status == 'paid' ? 'bg-green' : ($row->payment_status == 'partial' ? 'bg-yellow' : 'bg-red');

                    return '<a href="'.action([\App\Http\Controllers\TransactionPaymentController::class, 'show'], [$row->id]).'" class="view_payment_modal payment-status" data-orig-value="'.$row->payment_status.'" data-status-name="'.__('lang_v1.'.$row->payment_status).'"><span class="label '.$status_class.'">'.__('lang_v1.'.$row->payment_status).'</span></a>';
                })
                ->addColumn('payment_due', function ($row) {
                    $due = $row->final_total - $row->amount_paid;

                    if ($row->type == 'expense_refund') {
                        $due = -1 * $due;
                    }

                    return '<span class="display_currency payment_due" data-currency_symbol="true" data-orig-value="'.$due.'">'.$this->transactionUtil->num_f($due, true).'</span>';
                })
                ->addColumn('recur_details', function ($row) {
                    $details = '<small>';
                    if ($row->is_recurring == 1) {
                        $type = $row->recur_interval == 1 ? Str::singular(__('lang_v1.'.$row->recur_interval_type)) : __('lang_v1.'.$row->recur_interval_type);
                        $recur_interval = $row->recur_interval.$type;

                        $details .= __('lang_v1.recur_interval').': '.$recur_interval;
                        if (! empty($row->recur_repetitions)) {
                            $details .= ', '.__('lang_v1.no_of_repetitions').': '.$row->recur_repetitions;
                        }
                        if ($row->recur_interval_type == 'months' && ! empty($row->subscription_repeat_on)) {
                            $details .= '<br><small class="text-muted">'.
                            __('lang_v1.repeat_on').': '.str_ordinal($row->subscription_repeat_on);
                        }
                    } elseif (! empty($row->recur_parent_id)) {
                        $details .= __('lang_v1.recurred_from').': '.$row->recurring_parent->ref_no;
                    }
                    $details .= '</small>';

                    return $details;
                })
                ->editColumn('location_name', function ($row) {
                    return $row->location_name ?? '-';
                })
                ->editColumn('expense_project_name', function ($row) {
                    return $row->expense_project_name ?? '-';
                })
                ->addColumn('expense_status_label', function ($row) {
                    if ($row->expense_status === 'approved') {
                        return '<span class="label bg-green">'.__('expense.status_approved').'</span>';
                    }
                    if ($row->expense_status === 'requested') {
                        return '<span class="label bg-yellow">'.__('expense.status_requested').'</span>';
                    }

                    return '<span class="label bg-gray">-</span>';
                })
                ->editColumn('ref_no', function ($row) {
                    $ref_no = $row->ref_no;
                    if (! empty($row->is_recurring)) {
                        $ref_no .= ' &nbsp;<small class="label bg-red label-round no-print" title="'.__('lang_v1.recurring_expense').'"><i class="fas fa-recycle"></i></small>';
                    }

                    if (! empty($row->recur_parent_id)) {
                        $ref_no .= ' &nbsp;<small class="label bg-info label-round no-print" title="'.__('lang_v1.generated_recurring_expense').'"><i class="fas fa-recycle"></i></small>';
                    }

                    if ($row->type == 'expense_refund') {
                        $ref_no .= ' &nbsp;<small class="label bg-gray">'.__('lang_v1.refund').'</small>';
                    }

                    return $ref_no;
                })
                ->rawColumns(['final_total', 'amount_paid', 'action', 'payment_status', 'payment_due', 'ref_no', 'recur_details', 'expense_status_label'])
                ->make(true);
        }

        $business_id = request()->session()->get('user.business_id');

        $categories = ExpenseCategory::where('business_id', $business_id)
                            ->whereNull('parent_id')
                            ->pluck('name', 'id');

        $users = User::forDropdown($business_id, false, true, true);

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        $contacts = Contact::contactDropdown($business_id, false, false);

        $sub_categories = ExpenseCategory::where('business_id', $business_id)
                        ->whereNotNull('parent_id')
                        ->pluck('name', 'id')
                        ->toArray();

        $accounts = [];
        if ($this->moduleUtil->isModuleEnabled('account')) {
            $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
            $accounts = Account::forDropdown($business_id, true, false, false, ! $is_admin);
        }

        $expense_projects = ExpenseProject::forDropdown($business_id);
        $expense_statuses = ExpenseProject::expenseStatusDropdown();
        unset($expense_statuses['']);

        return view('expense.index')
            ->with(compact('categories', 'business_locations', 'users', 'contacts', 'sub_categories', 'accounts', 'expense_projects', 'expense_statuses'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (! auth()->user()->can('expense.add')) {
            abort(403, 'Unauthorized action.');
        }

      $business_id = request()->session()->get('user.business_id');

        //Check if subscribed or not
        if (! $this->moduleUtil->isSubscribed($business_id)) {
            return $this->moduleUtil->expiredResponse(action([\App\Http\Controllers\ExpenseController::class, 'index']));
        }

        $business_locations = BusinessLocation::forDropdown($business_id, false, true);

        $bl_attributes = $business_locations['attributes'];
        $business_locations = $business_locations['locations'];

        $expense_categories = ExpenseCategory::where('business_id', $business_id)
                                ->whereNull('parent_id')
                                ->pluck('name', 'id');
        $users = User::forDropdown($business_id, true, true);

        $taxes = TaxRate::forBusinessDropdown($business_id, true, true);

       
        $payment_line = $this->dummyPaymentLine;
        $payment_types = $this->transactionUtil->payment_types(null, false, $business_id);


         $contacts = Contact::contactDropdown($business_id, false, false);

        $expense_projects = ExpenseProject::forDropdown($business_id);
        $expense_statuses = ExpenseProject::expenseStatusDropdown();

        //Accounts
        $accounts = [];
        if ($this->moduleUtil->isModuleEnabled('account')) {
            $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
            $accounts = Account::forDropdown($business_id, true, false, false, ! $is_admin);
        }

        if (request()->ajax()) {
            return view('expense.add_expense_modal')
                ->with(compact('expense_categories', 'business_locations', 'users', 'taxes', 'payment_line', 'payment_types', 'accounts', 'bl_attributes', 'contacts', 'expense_projects', 'expense_statuses'));
        }

        return view('expense.create')
            ->with(compact('expense_categories', 'business_locations', 'users', 'taxes', 'payment_line', 'payment_types', 'accounts', 'bl_attributes', 'contacts', 'expense_projects', 'expense_statuses'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if (! auth()->user()->can('expense.add')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = $request->session()->get('user.business_id');

            //Check if subscribed or not
            if (! $this->moduleUtil->isSubscribed($business_id)) {
                return $this->moduleUtil->expiredResponse(action([\App\Http\Controllers\ExpenseController::class, 'index']));
            }

            //Validate document size
            $request->validate([
                'document' => 'file|max:'.(config('constants.document_size_limit') / 1000),
                'document_2' => 'file|max:'.(config('constants.document_size_limit') / 1000),
            ]);

            $user_id = $request->session()->get('user.id');

            DB::beginTransaction();

            $expense = $this->transactionUtil->createExpense($request, $business_id, $user_id);

            if (request()->ajax()) {
                $payments = ! empty($request->input('payment')) ? $request->input('payment') : [];
                $this->cashRegisterUtil->addSellPayments($expense, $payments);
            }

            $this->transactionUtil->activityLog($expense, 'added');

            event(new ExpenseCreatedOrModified($expense));

            DB::commit();

            $output = ['success' => 1,
                'msg' => __('expense.expense_add_success'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();

            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        if (request()->ajax()) {
            return $output;
        }

        return redirect('expenses')->with('status', $output);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        if (! auth()->user()->can('all_expense.access') && ! auth()->user()->can('view_own_expense')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $expense = Transaction::where('business_id', $business_id)
            ->whereIn('type', ['expense', 'expense_refund'])
            ->with(['contact', 'location', 'payment_lines', 'transaction_for', 'expenseProject'])
            ->findOrFail($id);

        $payment_types = $this->transactionUtil->payment_types($expense->location_id, true);

        return view('expense.show')
            ->with(compact('expense', 'payment_types'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (! auth()->user()->can('expense.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        //Check if subscribed or not
        if (! $this->moduleUtil->isSubscribed($business_id)) {
            return $this->moduleUtil->expiredResponse(action([\App\Http\Controllers\ExpenseController::class, 'index']));
        }

        $business_locations = BusinessLocation::forDropdown($business_id);

        $expense_categories = ExpenseCategory::where('business_id', $business_id)
                                ->whereNull('parent_id')
                                ->pluck('name', 'id');
        $expense = Transaction::where('business_id', $business_id)
                                ->where('id', $id)
                                ->first();

        $users = User::forDropdown($business_id, true, true);

        $taxes = TaxRate::forBusinessDropdown($business_id, true, true);

        $contacts = Contact::contactDropdown($business_id, false, false);

        //Sub-category
        $sub_categories = [];

        if (! empty($expense->expense_category_id)) {
            $sub_categories = ExpenseCategory::where('business_id', $business_id)
                        ->where('parent_id', $expense->expense_category_id)
                        ->pluck('name', 'id')
                        ->toArray();
        }

        $expense_projects = ExpenseProject::forDropdown($business_id);
        $expense_statuses = ExpenseProject::expenseStatusDropdown();

        return view('expense.edit')
            ->with(compact('expense', 'expense_categories', 'business_locations', 'users', 'taxes', 'contacts', 'sub_categories', 'expense_projects', 'expense_statuses'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('expense.edit')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            //Validate document size
            $request->validate([
                'document' => 'file|max:'.(config('constants.document_size_limit') / 1000),
                'document_2' => 'file|max:'.(config('constants.document_size_limit') / 1000),
            ]);

            $business_id = $request->session()->get('user.business_id');

            //Check if subscribed or not
            if (! $this->moduleUtil->isSubscribed($business_id)) {
                return $this->moduleUtil->expiredResponse(action([\App\Http\Controllers\ExpenseController::class, 'index']));
            }

            $expense = $this->transactionUtil->updateExpense($request, $id, $business_id);

            $this->transactionUtil->activityLog($expense, 'edited');

            event(new ExpenseCreatedOrModified($expense));

            $output = ['success' => 1,
                'msg' => __('expense.expense_update_success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect('expenses')->with('status', $output);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (! auth()->user()->can('expense.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');

                $expense = Transaction::where('business_id', $business_id)
                                        ->where(function ($q) {
                                            $q->where('type', 'expense')
                                                ->orWhere('type', 'expense_refund');
                                        })
                                        ->where('id', $id)
                                        ->first();

                //Delete Cash register transactions
                $expense->cash_register_payments()->delete();

                $expense->delete();

                //Delete account transactions
                AccountTransaction::where('transaction_id', $expense->id)->delete();

                event(new ExpenseCreatedOrModified($expense, true));

                $output = ['success' => true,
                    'msg' => __('expense.expense_delete_success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Second expense attachment in list actions (filename label, open like document 1).
     */
    protected function expenseDocumentDropdownLinks($stored_name)
    {
        if (empty($stored_name)) {
            return '';
        }

        $url = url('uploads/documents/'.$stored_name);
        $label = e(basename($stored_name));
        $html = '';

        if (isFileImage($stored_name)) {
            $html .= '<li><a href="#" data-href="'.$url.'" class="view_uploaded_document"><i class="fas fa-file-image" aria-hidden="true"></i> '.$label.'</a></li>';
        } else {
            $html .= '<li><a href="'.$url.'" target="_blank"><i class="fa fa-external-link" aria-hidden="true"></i> '.$label.'</a></li>';
        }

        $html .= '<li><a href="'.$url.'" download=""><i class="fa fa-download" aria-hidden="true"></i> '.$label.'</a></li>';

        return $html;
    }

    /**
     * Display the dedicated expenses dashboard page.
     *
     * @return \Illuminate\Http\Response
     */
    public function dashboard()
    {
        if (! auth()->user()->can('all_expense.access') && ! auth()->user()->can('view_own_expense')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->hasSession() ? request()->session()->get('user.business_id') : (auth()->check() ? auth()->user()->business_id : null);

        $categories = ExpenseCategory::where('business_id', $business_id)
            ->whereNull('parent_id')
            ->pluck('name', 'id');

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        $accounts = [];
        if ($this->moduleUtil->isModuleEnabled('account')) {
            $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
            $accounts = Account::forDropdown($business_id, true, false, false, ! $is_admin);
        }

        return view('expense.dashboard')
            ->with(compact('categories', 'business_locations', 'accounts'));
    }

    /**
     * Get dashboard metrics, chart series, category cards, and recent items.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDashboardData(Request $request)
    {
        if (! auth()->user()->can('all_expense.access') && ! auth()->user()->can('view_own_expense')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->hasSession() ? $request->session()->get('user.business_id') : (auth()->check() ? auth()->user()->business_id : null);

        $applyFilters = function ($query) use ($request, $business_id) {
            $query->where('transactions.business_id', $business_id)
                ->whereIn('transactions.type', ['expense', 'expense_refund']);

            if ($request->filled('location_id')) {
                $query->where('transactions.location_id', $request->location_id);
            }
            if ($request->filled('expense_for')) {
                $query->where('transactions.expense_for', $request->expense_for);
            }
            if ($request->filled('contact_id')) {
                $query->where('transactions.contact_id', $request->contact_id);
            }
            if ($request->filled('expense_category_id')) {
                $cat_id = $request->expense_category_id;
                $sub_ids = ExpenseCategory::where('business_id', $business_id)
                    ->where('parent_id', $cat_id)
                    ->pluck('id')
                    ->toArray();
                if (! empty($sub_ids)) {
                    $cat_ids = array_merge([$cat_id], $sub_ids);
                    $query->whereIn('transactions.expense_category_id', $cat_ids);
                } else {
                    $query->where('transactions.expense_category_id', $cat_id);
                }
            }
            if ($request->filled('expense_sub_category_id')) {
                $query->where('transactions.expense_sub_category_id', $request->expense_sub_category_id);
            }
            if ($request->filled('payment_status')) {
                $query->where('transactions.payment_status', $request->payment_status);
            }
            if ($request->filled('expense_status')) {
                $query->where('transactions.expense_status', $request->expense_status);
            }
            if ($request->filled('expense_project_id')) {
                $query->where('transactions.expense_project_id', $request->expense_project_id);
            }
            if ($request->filled('payment_account_id')) {
                $payment_account_id = $request->payment_account_id;
                $query->whereIn('transactions.id', function ($q) use ($payment_account_id) {
                    $q->select('transaction_id')
                        ->from('transaction_payments')
                        ->where('account_id', $payment_account_id);
                });
            }
            $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
            if (! $is_admin) {
                $admin_only_account_ids = Account::where('business_id', $business_id)
                    ->where('is_admin_only', 1)
                    ->pluck('id')
                    ->toArray();
                if (! empty($admin_only_account_ids)) {
                    $query->whereNotIn('transactions.id', function ($q) use ($admin_only_account_ids) {
                        $q->select('transaction_id')
                            ->from('transaction_payments')
                            ->whereIn('account_id', $admin_only_account_ids);
                    });
                }
            }
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereDate('transactions.transaction_date', '>=', $request->start_date)
                    ->whereDate('transactions.transaction_date', '<=', $request->end_date);
            }
        };

        // 1. KPI Metrics
        $totalExpQuery = Transaction::query();
        $applyFilters($totalExpQuery);
        $total_expenses = (float) $totalExpQuery->sum('final_total');

        $thisMonthStart = Carbon::now()->startOfMonth()->toDateString();
        $thisMonthEnd = Carbon::now()->endOfMonth()->toDateString();
        $thisMonthQuery = Transaction::where('business_id', $business_id)
            ->whereIn('type', ['expense', 'expense_refund'])
            ->whereDate('transaction_date', '>=', $thisMonthStart)
            ->whereDate('transaction_date', '<=', $thisMonthEnd);
        if ($request->filled('location_id')) {
            $thisMonthQuery->where('location_id', $request->location_id);
        }
        $this_month_expenses = (float) $thisMonthQuery->sum('final_total');

        $lastMonthStart = Carbon::now()->subMonth()->startOfMonth()->toDateString();
        $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth()->toDateString();
        $lastMonthQuery = Transaction::where('business_id', $business_id)
            ->whereIn('type', ['expense', 'expense_refund'])
            ->whereDate('transaction_date', '>=', $lastMonthStart)
            ->whereDate('transaction_date', '<=', $lastMonthEnd);
        if ($request->filled('location_id')) {
            $lastMonthQuery->where('location_id', $request->location_id);
        }
        $last_month_expenses = (float) $lastMonthQuery->sum('final_total');

        $this_month_pct_change = 0;
        if ($last_month_expenses > 0) {
            $this_month_pct_change = round((($this_month_expenses - $last_month_expenses) / $last_month_expenses) * 100, 1);
        } elseif ($this_month_expenses > 0) {
            $this_month_pct_change = 100;
        }

        $total_expenses_pct_change = $this_month_pct_change;

        $pendingQuery = Transaction::query();
        $applyFilters($pendingQuery);
        $pending_count = (clone $pendingQuery)->where('transactions.expense_status', 'requested')->count();
        $pending_amount = (float) (clone $pendingQuery)->where('transactions.expense_status', 'requested')->sum('final_total');

        $unpaidQuery = Transaction::query();
        $applyFilters($unpaidQuery);
        $unpaid_bills_count = (clone $unpaidQuery)->whereIn('transactions.payment_status', ['due', 'partial'])->count();
        $unpaid_total = (float) (clone $unpaidQuery)->whereIn('transactions.payment_status', ['due', 'partial'])->sum('final_total');

        $paidOnUnpaid = DB::table('transaction_payments')
            ->join('transactions', 'transaction_payments.transaction_id', '=', 'transactions.id')
            ->where('transactions.business_id', $business_id)
            ->whereIn('transactions.type', ['expense', 'expense_refund'])
            ->whereIn('transactions.payment_status', ['due', 'partial']);
        if ($request->filled('location_id')) {
            $paidOnUnpaid->where('transactions.location_id', $request->location_id);
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $paidOnUnpaid->whereDate('transactions.transaction_date', '>=', $request->start_date)
                ->whereDate('transactions.transaction_date', '<=', $request->end_date);
        }
        $totalPaidOnUnpaid = (float) $paidOnUnpaid->sum('transaction_payments.amount');
        $unpaid_net_amount = max(0, $unpaid_total - $totalPaidOnUnpaid);

        // 2. Monthly Trend Chart Data
        $year = $request->input('year', date('Y'));
        $monthlyQuery = Transaction::where('business_id', $business_id)
            ->whereIn('type', ['expense', 'expense_refund'])
            ->whereYear('transaction_date', $year);
        if ($request->filled('location_id')) {
            $monthlyQuery->where('location_id', $request->location_id);
        }
        if ($request->filled('expense_category_id')) {
            $cat_id = $request->expense_category_id;
            $sub_ids = ExpenseCategory::where('business_id', $business_id)->where('parent_id', $cat_id)->pluck('id')->toArray();
            $cat_ids = ! empty($sub_ids) ? array_merge([$cat_id], $sub_ids) : [$cat_id];
            $monthlyQuery->whereIn('expense_category_id', $cat_ids);
        }
        if ($request->filled('payment_account_id')) {
            $pa_id = $request->payment_account_id;
            $monthlyQuery->whereIn('transactions.id', function ($q) use ($pa_id) {
                $q->select('transaction_id')->from('transaction_payments')->where('account_id', $pa_id);
            });
        }
        if (! $is_admin && ! empty($admin_only_account_ids)) {
            $monthlyQuery->whereNotIn('transactions.id', function ($q) use ($admin_only_account_ids) {
                $q->select('transaction_id')->from('transaction_payments')->whereIn('account_id', $admin_only_account_ids);
            });
        }
        $monthlyExpenses = $monthlyQuery->select(
            DB::raw('MONTH(transaction_date) as month'),
            DB::raw('SUM(final_total) as total')
        )->groupBy(DB::raw('MONTH(transaction_date)'))->pluck('total', 'month')->toArray();

        $monthly_trend = [];
        $months_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        for ($m = 1; $m <= 12; $m++) {
            $monthly_trend[] = [
                'month' => $m,
                'label' => $months_labels[$m - 1],
                'amount' => isset($monthlyExpenses[$m]) ? round((float)$monthlyExpenses[$m], 2) : 0,
            ];
        }

        $years = Transaction::where('business_id', $business_id)
            ->whereIn('type', ['expense', 'expense_refund'])
            ->select(DB::raw('YEAR(transaction_date) as yr'))
            ->groupBy(DB::raw('YEAR(transaction_date)'))
            ->pluck('yr')
            ->toArray();
        $years = array_values(array_filter($years));
        if (! in_array((int)date('Y'), $years)) {
            $years[] = (int)date('Y');
        }
        rsort($years);

        // 3. Expense by Category (Donut Chart)
        $catQuery = Transaction::leftJoin('expense_categories AS ec', 'transactions.expense_category_id', '=', 'ec.id')
            ->where('transactions.business_id', $business_id)
            ->whereIn('transactions.type', ['expense', 'expense_refund']);
        $applyFilters($catQuery);

        $categoryExpenses = $catQuery->select(
            DB::raw("COALESCE(ec.name, 'Uncategorized') as category_name"),
            'ec.id as category_id',
            DB::raw('SUM(transactions.final_total) as total')
        )->groupBy('transactions.expense_category_id', 'ec.name')
         ->orderBy('total', 'desc')
         ->get();

        $catTotalSum = $categoryExpenses->sum('total');
        $palette = [
            '#2563EB', '#F59E0B', '#EC4899', '#6366F1', '#10B981', 
            '#8B5CF6', '#06B6D4', '#F97316', '#14B8A6', '#64748B', '#D97706'
        ];

        $chartCategories = [];
        $otherTotal = 0;
        foreach ($categoryExpenses as $idx => $cat) {
            $amount = (float) $cat->total;
            $pct = $catTotalSum > 0 ? round(($amount / $catTotalSum) * 100, 1) : 0;
            if ($idx < 7) {
                $chartCategories[] = [
                    'id' => $cat->category_id,
                    'name' => $cat->category_name,
                    'amount' => $amount,
                    'percentage' => $pct,
                    'color' => $palette[$idx % count($palette)],
                ];
            } else {
                $otherTotal += $amount;
            }
        }
        if ($otherTotal > 0) {
            $chartCategories[] = [
                'id' => null,
                'name' => 'Others',
                'amount' => $otherTotal,
                'percentage' => $catTotalSum > 0 ? round(($otherTotal / $catTotalSum) * 100, 1) : 0,
                'color' => '#94A3B8',
            ];
        }

        // 4. Payment Status Distribution (Donut Chart)
        $statusQuery = Transaction::query();
        $applyFilters($statusQuery);
        $statusAmounts = $statusQuery->select(
            'transactions.payment_status',
            DB::raw('SUM(final_total) as total'),
            DB::raw('COUNT(*) as count')
        )->groupBy('transactions.payment_status')->get()->keyBy('payment_status');

        $paidAmount = isset($statusAmounts['paid']) ? (float)$statusAmounts['paid']->total : 0;
        $dueAmount = isset($statusAmounts['due']) ? (float)$statusAmounts['due']->total : 0;
        $partialAmount = isset($statusAmounts['partial']) ? (float)$statusAmounts['partial']->total : 0;
        $allStatusTotal = $paidAmount + $dueAmount + $partialAmount;

        $paidPct = $allStatusTotal > 0 ? round(($paidAmount / $allStatusTotal) * 100) : 0;
        $duePct = $allStatusTotal > 0 ? round(($dueAmount / $allStatusTotal) * 100) : 0;
        $partialPct = $allStatusTotal > 0 ? round(($partialAmount / $allStatusTotal) * 100) : 0;

        $payment_status_distribution = [
            'paid' => [
                'label' => __('lang_v1.paid'),
                'amount' => $paidAmount,
                'percentage' => $paidPct,
                'color' => '#10B981',
            ],
            'pending' => [
                'label' => __('lang_v1.due'),
                'amount' => $dueAmount,
                'percentage' => $duePct,
                'color' => '#F59E0B',
            ],
            'overdue' => [
                'label' => __('lang_v1.partial'),
                'amount' => $partialAmount,
                'percentage' => $partialPct,
                'color' => '#EF4444',
            ],
            'paid_percent_main' => $paidPct,
        ];

        // 5. Expense Categories Grid Cards
        $allCategories = ExpenseCategory::where('business_id', $business_id)
            ->whereNull('parent_id')
            ->withCount('sub_categories')
            ->orderBy('name')
            ->get();

        $catAmounts = DB::table('transactions')
            ->leftJoin('expense_categories as ec', 'transactions.expense_category_id', '=', 'ec.id')
            ->leftJoin('expense_categories as esc', 'transactions.expense_sub_category_id', '=', 'esc.id')
            ->where('transactions.business_id', $business_id)
            ->whereIn('transactions.type', ['expense', 'expense_refund'])
            ->select(
                DB::raw('COALESCE(ec.parent_id, esc.parent_id, ec.id) as main_category_id'),
                DB::raw('SUM(transactions.final_total) as total_spent'),
                DB::raw('COUNT(transactions.id) as expense_count')
            );
        if ($request->filled('start_date') && $request->filled('end_date') && $request->start_date != 'all') {
            $catAmounts->whereDate('transactions.transaction_date', '>=', $request->start_date)
                ->whereDate('transactions.transaction_date', '<=', $request->end_date);
        }
        if ($request->filled('location_id')) {
            $catAmounts->where('transactions.location_id', $request->location_id);
        }
        $categorySpends = $catAmounts->groupBy(DB::raw('COALESCE(ec.parent_id, esc.parent_id, ec.id)'))
            ->pluck('total_spent', 'main_category_id')
            ->toArray();

        // Calculate all-time spending per main category
        $allTimeSpends = DB::table('transactions')
            ->leftJoin('expense_categories as ec', 'transactions.expense_category_id', '=', 'ec.id')
            ->leftJoin('expense_categories as esc', 'transactions.expense_sub_category_id', '=', 'esc.id')
            ->where('transactions.business_id', $business_id)
            ->whereIn('transactions.type', ['expense', 'expense_refund'])
            ->select(
                DB::raw('COALESCE(ec.parent_id, esc.parent_id, ec.id) as main_category_id'),
                DB::raw('SUM(transactions.final_total) as all_time_total')
            )
            ->groupBy(DB::raw('COALESCE(ec.parent_id, esc.parent_id, ec.id)'))
            ->pluck('all_time_total', 'main_category_id')
            ->toArray();

        $cardThemes = [
            ['icon' => 'fa fa-users', 'bg' => '#EBF3FE', 'color' => '#2563EB'],
            ['icon' => 'fa fa-home', 'bg' => '#F3E8FF', 'color' => '#9333EA'],
            ['icon' => 'fa fa-bullhorn', 'bg' => '#FCE7F3', 'color' => '#DB2777'],
            ['icon' => 'fa fa-laptop', 'bg' => '#DCFCE7', 'color' => '#16A34A'],
            ['icon' => 'fa fa-phone', 'bg' => '#FFEDD5', 'color' => '#EA580C'],
            ['icon' => 'fa fa-camera', 'bg' => '#FEE2E2', 'color' => '#DC2626'],
            ['icon' => 'fa fa-utensils', 'bg' => '#FEF9C3', 'color' => '#CA8A04'],
            ['icon' => 'fa fa-car', 'bg' => '#E0F2FE', 'color' => '#0284C7'],
            ['icon' => 'fa fa-shopping-cart', 'bg' => '#EDE9FE', 'color' => '#7C3AED'],
            ['icon' => 'fa fa-folder-open', 'bg' => '#CCFBF1', 'color' => '#0D9488'],
            ['icon' => 'fa fa-gavel', 'bg' => '#F5EBE0', 'color' => '#8D5B4C'],
            ['icon' => 'fa fa-university', 'bg' => '#E0F2FE', 'color' => '#0891B2'],
            ['icon' => 'fa fa-ellipsis-h', 'bg' => '#F1F5F9', 'color' => '#64748B'],
        ];

        $categories_grid = [];
        foreach ($allCategories as $idx => $cat) {
            $spent = isset($categorySpends[$cat->id]) ? (float)$categorySpends[$cat->id] : 0;
            $allTimeTotal = isset($allTimeSpends[$cat->id]) ? (float)$allTimeSpends[$cat->id] : 0;
            $theme = $cardThemes[$idx % count($cardThemes)];

            $nameLower = strtolower($cat->name);
            if (str_contains($nameLower, 'salary') || str_contains($nameLower, 'hr') || str_contains($nameLower, 'staff') || str_contains($nameLower, 'employee')) {
                $theme = $cardThemes[0];
            } elseif (str_contains($nameLower, 'office') || str_contains($nameLower, 'admin') || str_contains($nameLower, 'rent')) {
                $theme = $cardThemes[1];
            } elseif (str_contains($nameLower, 'marketing') || str_contains($nameLower, 'ad') || str_contains($nameLower, 'promotion')) {
                $theme = $cardThemes[2];
            } elseif (str_contains($nameLower, 'it') || str_contains($nameLower, 'software') || str_contains($nameLower, 'tech') || str_contains($nameLower, 'web')) {
                $theme = $cardThemes[3];
            } elseif (str_contains($nameLower, 'communication') || str_contains($nameLower, 'phone') || str_contains($nameLower, 'internet') || str_contains($nameLower, 'recharge')) {
                $theme = $cardThemes[4];
            } elseif (str_contains($nameLower, 'media') || str_contains($nameLower, 'camera') || str_contains($nameLower, 'photo') || str_contains($nameLower, 'video')) {
                $theme = $cardThemes[5];
            } elseif (str_contains($nameLower, 'food') || str_contains($nameLower, 'meal') || str_contains($nameLower, 'snack') || str_contains($nameLower, 'tea')) {
                $theme = $cardThemes[6];
            } elseif (str_contains($nameLower, 'travel') || str_contains($nameLower, 'transport') || str_contains($nameLower, 'fuel') || str_contains($nameLower, 'cab')) {
                $theme = $cardThemes[7];
            } elseif (str_contains($nameLower, 'purchase') || str_contains($nameLower, 'asset') || str_contains($nameLower, 'supplies') || str_contains($nameLower, 'chair')) {
                $theme = $cardThemes[8];
            } elseif (str_contains($nameLower, 'project') || str_contains($nameLower, 'work')) {
                $theme = $cardThemes[9];
            } elseif (str_contains($nameLower, 'legal') || str_contains($nameLower, 'tax') || str_contains($nameLower, 'compliance') || str_contains($nameLower, 'gov')) {
                $theme = $cardThemes[10];
            } elseif (str_contains($nameLower, 'bank') || str_contains($nameLower, 'finance') || str_contains($nameLower, 'loan') || str_contains($nameLower, 'interest')) {
                $theme = $cardThemes[11];
            }

            $categories_grid[] = [
                'id' => $cat->id,
                'name' => $cat->name,
                'subcategories_count' => $cat->sub_categories_count,
                'total_amount' => $spent,
                'all_time_amount' => $allTimeTotal,
                'icon' => $theme['icon'],
                'bg' => $theme['bg'],
                'color' => $theme['color'],
            ];
        }

        // 6. Recent Expenses
        $recentQuery = Transaction::leftJoin('expense_categories AS ec', 'transactions.expense_category_id', '=', 'ec.id')
            ->where('transactions.business_id', $business_id)
            ->whereIn('transactions.type', ['expense', 'expense_refund']);
        $applyFilters($recentQuery);

        $recent_expenses = $recentQuery->select(
            'transactions.id',
            'transactions.transaction_date',
            'transactions.additional_notes',
            'transactions.final_total',
            'transactions.payment_status',
            'transactions.ref_no',
            'ec.name as category_name'
        )->orderBy('transactions.transaction_date', 'desc')
         ->limit(6)
         ->get()
         ->map(function ($row) {
             return [
                 'id' => $row->id,
                 'date' => Carbon::parse($row->transaction_date)->format('d M Y'),
                 'category' => $row->category_name ?? 'General',
                 'description' => $row->additional_notes ?: ($row->ref_no ?: '-'),
                 'amount' => (float)$row->final_total,
                 'status' => $row->payment_status ?: 'due',
             ];
         });

        // 7. Expense Approvals (Pending requests)
        $approvalsQuery = Transaction::leftJoin('expense_categories AS ec', 'transactions.expense_category_id', '=', 'ec.id')
            ->leftJoin('users as u', 'transactions.expense_for', '=', 'u.id')
            ->leftJoin('users as cb', 'transactions.created_by', '=', 'cb.id')
            ->where('transactions.business_id', $business_id)
            ->whereIn('transactions.type', ['expense', 'expense_refund'])
            ->where('transactions.expense_status', 'requested');

        if ($request->filled('location_id')) {
            $approvalsQuery->where('transactions.location_id', $request->location_id);
        }

        $pending_expenses = $approvalsQuery->select(
            'transactions.id',
            'transactions.transaction_date',
            'transactions.final_total',
            'ec.name as category_name',
            DB::raw("CONCAT(COALESCE(u.first_name, cb.first_name, ''), ' ', COALESCE(u.last_name, cb.last_name, '')) as requested_by")
        )->orderBy('transactions.transaction_date', 'desc')
         ->limit(6)
         ->get()
         ->map(function ($row) {
             return [
                 'id' => $row->id,
                 'date' => Carbon::parse($row->transaction_date)->format('d M Y'),
                 'requested_by' => trim($row->requested_by) ?: 'Staff',
                 'category' => $row->category_name ?? 'General',
                 'amount' => (float)$row->final_total,
             ];
         });

        $currency_symbol = session('currency')['symbol'] ?? '₹';

        return response()->json([
            'success' => true,
            'currency_symbol' => $currency_symbol,
            'kpis' => [
                'total_expenses' => $total_expenses,
                'total_expenses_pct' => $total_expenses_pct_change,
                'this_month_expenses' => $this_month_expenses,
                'this_month_pct' => $this_month_pct_change,
                'pending_approvals_amount' => $pending_amount,
                'pending_approvals_count' => $pending_count,
                'unpaid_expenses_amount' => $unpaid_net_amount,
                'unpaid_bills_count' => $unpaid_bills_count,
            ],
            'monthly_trend' => $monthly_trend,
            'years' => $years,
            'selected_year' => (int)$year,
            'categories_distribution' => $chartCategories,
            'categories_total' => $catTotalSum,
            'payment_status_distribution' => $payment_status_distribution,
            'categories_grid' => $categories_grid,
            'recent_expenses' => $recent_expenses,
            'pending_expenses' => $pending_expenses,
        ]);
    }

    /**
     * Update expense status (approve / reject).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateExpenseStatus(Request $request, $id)
    {
        if (! auth()->user()->can('expense.edit')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = $request->hasSession() ? $request->session()->get('user.business_id') : (auth()->check() ? auth()->user()->business_id : null);
            $status = $request->input('status');

            if (! in_array($status, ['approved', 'rejected', 'requested'], true)) {
                return response()->json(['success' => false, 'msg' => 'Invalid status'], 400);
            }

            $transaction = Transaction::where('business_id', $business_id)->findOrFail($id);
            $transaction->expense_status = $status;
            $transaction->save();

            return response()->json([
                'success' => true,
                'msg' => __('messages.updated_success') ?: 'Status updated successfully',
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ], 500);
        }
    }
}


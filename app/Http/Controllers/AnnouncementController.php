<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Company;
use App\Models\department;
use App\Models\Employee;
use App\Notifications\AnnouncementPublished;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

class AnnouncementController extends Controller {

	use \App\Http\traits\CompanyBranchScopeTrait;

	public function index()
	{

		$logged_user = auth()->user();
		$companies = Company::accessibleFor($logged_user)->select('id', 'company_name')->get();
		// dd($logged_user);
		if (request()->ajax())
		{
			if ($logged_user->role_users_id == 1)
			{
				$announcements = Announcement::with('company', 'department')->latest();
			}
			elseif ($logged_user->role_users_id == 11 && $logged_user->company_id)
			{
				$announcementsQuery = Announcement::with('company', 'department');
				$this->applyCompanyBranchScope($announcementsQuery, $logged_user, true);
				$announcements = $announcementsQuery->latest();
			}
			else
			{
				$employee = Employee::find($logged_user->id);
				if (!$employee) {
					$announcements = Announcement::with('company', 'department')->whereRaw('1 = 0');
				} else {
					$announcements = Announcement::with('company', 'department')
						->where('company_id', $employee->company_id)
						->where(function ($q) use ($employee) {
							$q->where('department_id', $employee->department_id)
								->orWhereNull('department_id');
						})
						->latest();
				}
			}

			return datatables()->of($announcements)
				->setRowId(function ($announcement)
				{
					return $announcement->id;
				})
				->addColumn('company', function ($row)
				{
					return $row->company->company_name ?? ' ';
				})
				->addColumn('department', function ($row)
				{
					// return empty($row->department->department_name) ? 'All Department' : $row->department->department_name;
					return empty($row->department->department_name) ? __(trans('file.All_Department')) : $row->department->department_name;
				})
				->filterColumn('company', function ($query, $keyword) {
					$query->whereHas('company', function ($q) use ($keyword) {
						$q->where('company_name', 'like', "%{$keyword}%");
					});
				})
				->filterColumn('department', function ($query, $keyword) {
					$query->whereHas('department', function ($q) use ($keyword) {
						$q->where('department_name', 'like', "%{$keyword}%");
					});
				})
				->addColumn('action', function ($data)
				{
					$button = '<button type="button" name="show" id="' . $data->id . '" class="show_new btn btn-success btn-sm"><i class="dripicons-preview"></i></button>';
					if ($data->attachment) {
						$button .= '&nbsp;&nbsp;<a href="' . asset('uploads/announcements/' . $data->attachment) . '" target="_blank" class="btn btn-secondary btn-sm" title="' . __('Download Attachment') . '"><i class="dripicons-download"></i></a>';
					}
					$button .= '&nbsp;&nbsp;';
					$button .= '<button type="button" data-id="' . $data->id . '" class="resend btn btn-info btn-sm" title="' . __('Resend') . '"><i class="dripicons-broadcast"></i></button>';
					$button .= '&nbsp;&nbsp;';
					if (auth()->user()->can('edit-announcement'))
					{
						$button .= '<button type="button" name="edit" id="' . $data->id . '" class="edit btn btn-primary btn-sm"><i class="dripicons-pencil"></i></button>';
						$button .= '&nbsp;&nbsp;';
					}
					if (auth()->user()->can('delete-announcement'))
					{
						$button .= '<button type="button" name="delete" id="' . $data->id . '" class="delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';
					}

					return $button;
				})
				->rawColumns(['action'])
				->make(true);
		}

		return view('organization.announcement.index', compact('companies'));
	}

	/**
	 * Store a newly created resource in storage.
	 *
	 * @param Request $request
	 * @return Response
	 */
	public
	function store(Request $request)
	{
		$logged_user = auth()->user();


		if ($logged_user->can('store-announcement'))
		{
			$validator = Validator::make($request->only('title', 'start_date', 'end_date', 'summary', 'description', 'is_notify', 'company_id', 'department_id', 'is_active'),
				[
					'title' => 'required|unique:announcements,title,',
					'start_date' => 'required',
					'end_date' => 'required',
					'company_id' => 'required',
					'department_id' => 'required',

				]);


			if ($validator->fails())
			{
				return response()->json(['errors' => $validator->errors()->all()]);
			}


			$data = [];

			$data['title'] = $request->title;
			$data['start_date'] = $request->start_date;
			$data['end_date'] = $request->end_date;
			$data['summary'] = $request->summary;
			$data['description'] = $request->description;
			$data['company_id'] = $request->company_id;
			$data['createdById'] = $logged_user->id;
			if($request->department_id != 0)
			{
				$data ['department_id'] = $request->department_id;
			}
			else {
				$data ['department_id'] = null;
			}
			$data['added_by'] = $logged_user->username;
			$data['is_notify'] = $request->is_notify;

			if ($request->hasFile('attachment')) {
				$request->validate(['attachment' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx']);
				$file = $request->file('attachment');
				$fileName = time() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
				$file->move(public_path('uploads/announcements'), $fileName);
				$data['attachment'] = $fileName;
			}

			$announcement = Announcement::create($data);

			if ($data['department_id'] == null)
			{
				$targetCompanyIds = [$data['company_id']];
				if ($logged_user->userType === 'company' && (int) $data['company_id'] === (int) $logged_user->company_id) {
					$targetCompanyIds = array_unique(array_merge($targetCompanyIds, Company::accessibleIds($logged_user)));
				}
				$employee_id = Employee::whereIn('company_id', $targetCompanyIds)->where('is_active', 1)->pluck('id');
				$notifiable = User::whereIntegerInRaw('id', $employee_id)->get();
			}
			else
			{
				$employee_id = Employee::where('department_id', $data['department_id'])->where('is_active', 1)->pluck('id');
				$notifiable = User::whereIntegerInRaw('id', $employee_id)->get();
			}

			if ($notifiable->isNotEmpty()) {
				Notification::send($notifiable, new AnnouncementPublished($announcement));
				app(\App\Services\FcmPushService::class)->sendToUsers(
					$notifiable,
					$announcement->title,
					$announcement->summary ?: __('New announcement published'),
					['type' => 'announcement', 'announcement_id' => $announcement->id]
				);
			}

			return response()->json(['success' => __('Data Added successfully.')]);
		}

		return response()->json(['success' => __('You are not authorized')]);

	}

	public function resend($id)
	{
		$announcement = Announcement::findOrFail($id);

		if ($announcement->department_id) {
			$employeeIds = Employee::where('department_id', $announcement->department_id)
				->where('is_active', 1)
				->pluck('id');
		} else {
			$targetCompanyIds = array_filter([$announcement->company_id]);
			$companyUser = User::where('company_id', $announcement->company_id)->where('userType', 'company')->first();
			if ($companyUser) {
				$targetCompanyIds = array_unique(array_merge($targetCompanyIds, Company::accessibleIds($companyUser)));
			}
			$employeeIds = Employee::whereIn('company_id', $targetCompanyIds)
				->where('is_active', 1)
				->pluck('id');
		}

		$notifiable = User::whereIntegerInRaw('id', $employeeIds)->get();
		if ($notifiable->isNotEmpty()) {
			Notification::send($notifiable, new AnnouncementPublished($announcement));
			app(\App\Services\FcmPushService::class)->sendToUsers(
				$notifiable,
				$announcement->title,
				$announcement->summary ?: __('New announcement published'),
				['type' => 'announcement', 'announcement_id' => $announcement->id]
			);
		}

		return response()->json([
			'success' => __('Announcement resent to :count employee(s).', ['count' => $notifiable->count()]),
		]);
	}


	/**
	 * Display the specified resource.
	 *
	 * @param int $id
	 * @return Response
	 */
	public
	function show($id)
	{
		if (request()->ajax())
		{
			$data = Announcement::findOrFail($id);
			$company_name = $data->company->company_name ?? '';
			$department_name = $data->department->department_name ?? '';

			return response()->json(['data' => $data, 'department_name' => $department_name, 'company_name' => $company_name]);
		}
	}

	/**
	 * Show the form for editing the specified resource.
	 *
	 * @param int $id
	 * @return Response
	 */
	public
	function edit($id)
	{

		if (request()->ajax())
		{
			$data = Announcement::findOrFail($id);

			$departments = Department::select('id', 'department_name')->where('company_id', $data->company_id)->get();

			return response()->json(['data' => $data, 'departments' => $departments]);
		}
	}

	/**
	 * Update the specified resource in storage.
	 *
	 * @param Request $request
	 * @param int $id
	 * @return Response
	 */
	public
	function update(Request $request)
	{
		$logged_user = auth()->user();

		if ($logged_user->can('edit-announcement'))
		{
			$id = $request->hidden_id;

			$validator = Validator::make($request->only('title', 'start_date', 'end_date', 'summary', 'description', 'is_notify', 'company_id', 'department_id', 'is_active'),
				[
					'title' => 'required|unique:announcements,title,' . $id,
					'start_date' => 'required',
					'end_date' => 'required',
					'company_id' => 'required',
				]);


			if ($validator->fails())
			{
				return response()->json(['errors' => $validator->errors()->all()]);
			}


			$data = [];

			$data['title'] = $request->title;
			$data['start_date'] = $request->start_date;
			$data['end_date'] = $request->end_date;
			$data['summary'] = $request->summary;
			$data['description'] = $request->description;
			$data['company_id'] = $request->company_id;

			if($request->department_id)
			{
				$data ['department_id'] = $request->department_id;
			}
			else {
				$data ['department_id'] = null;
			}
			$data['added_by'] = $logged_user->username;
			$data['is_notify'] = $request->is_notify;

			if ($request->hasFile('attachment')) {
				$request->validate(['attachment' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx']);
				$file = $request->file('attachment');
				$fileName = time() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
				$file->move(public_path('uploads/announcements'), $fileName);
				$data['attachment'] = $fileName;
			}

			Announcement::find($id)->update($data);

			if ($data['department_id'] == null)
			{
				$employee_id = Employee::where('company_id',$data ['company_id'])->where('is_active',1)->pluck('id');
				$notifiable = User::whereIntegerInRaw('id',$employee_id)->get();
			}
			else
			{
				$employee_id = Employee::where('department_id',$data ['department_id'])->where('is_active',1)->pluck('id');
				$notifiable = User::whereIntegerInRaw('id',$employee_id)->get();
			}

			Notification::send($notifiable,new AnnouncementPublished());


			return response()->json(['success' => __('Data is successfully updated')]);
		} else
		{

			return response()->json(['success' => __('You are not authorized')]);
		}
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param int $id
	 * @return Response
	 */
	public function destroy($id)
	{
		if(!env('USER_VERIFIED'))
		{
			return response()->json(['success' => 'This feature is disabled for demo!']);
		}
		$logged_user = auth()->user();

		if ($logged_user->can('delete-announcement'))
		{
			Announcement::whereId($id)->delete();

			return response()->json(['success' => __('Data is successfully deleted')]);

		}

		return response()->json(['success' => __('You are not authorized')]);
	}

	public function delete_by_selection(Request $request)
	{
		if(!env('USER_VERIFIED')){
			return response()->json(['error' => 'This feature is disabled for demo!']);
		}
		$logged_user = auth()->user();

		if ($logged_user->can('delete-announcement'))
		{

			$announcement_id = $request['announcementIdArray'];
			$announcement = Announcement::whereIntegerInRaw('id', $announcement_id);
			if ($announcement->delete())
			{
				return response()->json(['success' => __('Multi Delete', ['key' => trans('file.Announcement')])]);
			} else
			{
				return response()->json(['error' => 'Error,selected announcements can not be deleted']);
			}
		}

		return response()->json(['success' => __('You are not authorized')]);
	}
}

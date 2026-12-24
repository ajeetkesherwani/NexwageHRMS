<?php


namespace App\Http\traits;


use App\Models\Company;
use App\Models\Event;
use App\Models\Holiday;
use App\Models\leave;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\Task;
use App\Models\TrainingList;
use App\Models\Travel;

Trait CalendarableModelTrait {

	protected function accessibleCalendarCompanyIds(): ?array
	{
		$user = auth()->user();
		if (!$user) {
			return [];
		}
		if ((int) $user->role_users_id === 1 && !$user->company_id) {
			return null;
		}
		$ids = array_map('intval', Company::accessibleIds($user));
		if ($user->userType === 'company' && $user->company_id) {
			$ids[] = (int) $user->company_id;
		}
		return array_values(array_unique(array_filter($ids)));
	}

	protected function scopeByCalendarCompany($query)
	{
		$companyIds = $this->accessibleCalendarCompanyIds();
		if ($companyIds === null) {
			return $query;
		}
		return !empty($companyIds)
			? $query->whereIn('company_id', $companyIds)
			: $query->whereRaw('1 = 0');
	}

	protected function getHolidays(){
		return $this->scopeByCalendarCompany(Holiday::where('is_publish', 1))->get();
	}


	protected function getLeaves(){
		return $this->scopeByCalendarCompany(
			leave::with('LeaveType:id,leave_type','employee:id,first_name,last_name')
				->where('status','approved')
		)->get();
	}

	protected function getTravels(){
		return $this->scopeByCalendarCompany(
			Travel::with('TravelType:id,arrangement_type')->whereStatus('approved')
		)->get();
	}

	protected function getTrainings(){
		return $this->scopeByCalendarCompany(
			TrainingList::with('TrainingType:id,type','employees:id,first_name,last_name',
				'trainer:id,first_name,last_name')
		)->get();
	}

	protected function getProjects(){
		return $this->scopeByCalendarCompany(
			Project::select('id','title','start_date','end_date')
		)->get();
	}

	protected function getTasks(){
		return $this->scopeByCalendarCompany(
			Task::select('id','task_name','start_date','end_date')
		)->get();
	}


	protected function getEvents(){
		return $this->scopeByCalendarCompany(
			Event::where('status','approved')
		)->get();
	}

	protected function getMeetings(){
		return $this->scopeByCalendarCompany(
			Meeting::select('id','meeting_title','meeting_date','meeting_time')
				->where('status','=','ongoing')
		)->get();
	}

//	protected function getBirthdays(){
//		$birthdays = Employee::select('id','first_name','last_name','date_of_birth')->get();
//		return $birthdays;
//	}



}
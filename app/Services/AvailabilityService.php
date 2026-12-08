<?php
namespace App\Services;
use App\Models\Doctor;use App\Models\Appointment;use Carbon\Carbon;use Carbon\CarbonPeriod;
class AvailabilityService {
 public function slots(Doctor $doctor,string $date):array{$day=Carbon::parse($date);if($day->isPast()&&!$day->isToday())return [];$schedule=$doctor->schedules()->where('day_of_week',$day->dayOfWeek)->where('is_working',true)->first();if(!$schedule||!$doctor->is_active)return [];$start=Carbon::parse($date.' '.$schedule->start_time);$end=Carbon::parse($date.' '.$schedule->end_time);$duration=$doctor->consultation_duration;$booked=$doctor->appointments()->whereIn('status',Appointment::ACTIVE)->where('starts_at','<',$end)->where('ends_at','>',$start)->get(['starts_at','ends_at']);$slots=[];for($cursor=$start->copy();$cursor->copy()->addMinutes($duration)->lte($end);$cursor->addMinutes($duration)){$slotEnd=$cursor->copy()->addMinutes($duration);if($cursor->lte(now()))continue;$conflict=$booked->contains(fn($a)=>$cursor->lt($a->ends_at)&&$slotEnd->gt($a->starts_at));if(!$conflict)$slots[]=['starts_at'=>$cursor->format('Y-m-d H:i:s'),'ends_at'=>$slotEnd->format('Y-m-d H:i:s')];}return $slots;}
}

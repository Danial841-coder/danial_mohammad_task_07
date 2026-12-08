<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DoctorWeeklySchedule extends Model { protected $fillable=['doctor_id','day_of_week','start_time','end_time','is_working']; protected function casts():array{return ['day_of_week'=>'integer','is_working'=>'boolean'];} public function doctor(){return $this->belongsTo(Doctor::class);} }

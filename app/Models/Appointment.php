<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Appointment extends Model {
 public const PENDING='pending', CONFIRMED='confirmed', CHECKED_IN='checked_in', COMPLETED='completed', CANCELLED='cancelled', NO_SHOW='no_show';
 public const ACTIVE=[self::PENDING,self::CONFIRMED,self::CHECKED_IN];
 protected $fillable=['patient_id','doctor_id','starts_at','ends_at','status','created_by'];
 protected function casts():array{return ['starts_at'=>'datetime','ends_at'=>'datetime'];}
 public function patient(){return $this->belongsTo(User::class,'patient_id');} public function doctor(){return $this->belongsTo(Doctor::class);} public function creator(){return $this->belongsTo(User::class,'created_by');} public function medicalRecord(){return $this->hasOne(MedicalRecord::class);}
}

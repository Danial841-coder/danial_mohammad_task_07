<?php
namespace App\Policies;
use App\Models\Appointment;use App\Models\User;
class AppointmentPolicy {public function view(User $u,Appointment $a):bool{if($u->hasRole('super-admin'))return true;if($u->hasRole('patient'))return $a->patient_id===$u->id;if($u->hasRole('doctor'))return $a->doctor?->user_id===$u->id;return $u->can('appointments.view-all');}public function viewMedicalRecord(User $u,Appointment $a):bool{return $u->hasRole('super-admin')||($u->hasRole('doctor')&&$a->doctor?->user_id===$u->id)||($u->hasRole('patient')&&$a->patient_id===$u->id&&$a->status===Appointment::COMPLETED);}public function writeMedicalRecord(User $u,Appointment $a):bool{return $u->hasRole('doctor') && $a->doctor?->user_id === $u->id;}}

# Dental Clinic Management System — Requirements Analysis

## 1. Client problem and proposed solution
The clinic group needs one secure API to coordinate multiple dental specialties, doctors, weekly working hours, patient appointments and medical records. The legacy system relied on hiding mobile buttons, which allowed unauthorized medical-record changes and simultaneous double bookings. The API enforces authorization, ownership, scheduling and concurrency rules on the server and returns a consistent JSON contract for every API response.

## 2. Roles and permission matrix
Legend: **Allowed** = permitted; **Denied** = not permitted; **Conditional** = only under the stated condition. The manager is the `super-admin`; role checks are not used as the sole route protection mechanism—routes are protected by named permissions and record ownership is checked by policies.

| Operation | Manager | Reception | Doctor | Patient |
|---|---|---|---|---|
| Register patient account | Allowed | Allowed | Denied | Self-registration |
| Login/logout/current profile | Allowed | Allowed | Allowed | Allowed |
| Browse specialties/doctors/available slots | Allowed | Allowed | Allowed | Allowed |
| Manage specialties, doctors, doctor-specialty links and weekly schedules | Allowed | Denied | Denied | Denied |
| View all patients | Allowed | Allowed | Denied | Denied |
| Book for self | Allowed | Allowed | Denied | Allowed, unless restricted |
| Book for another patient | Allowed | Allowed | Denied | Denied |
| View own patient appointments | Allowed | Allowed | Denied | Allowed |
| View clinic-wide appointment details | Allowed | Allowed | Denied | Denied |
| View own doctor schedule | Allowed | Denied | Allowed, own doctor only | Denied |
| Cancel any appointment at any time | Allowed | Allowed | Denied | Denied |
| Cancel own appointment | Allowed | N/A | N/A | Conditional: at least 6 hours before start |
| Check-in / mark no-show | Allowed | Allowed | Denied | Denied |
| View medical record | Allowed | Denied | Conditional: own appointment | Conditional: own completed appointment |
| Create/update medical record | Denied | Denied | Conditional: own appointment only | Denied |
| Restriction removal | Allowed | Denied | Denied | Denied |
| Create/manage roles and permissions; assign roles | Allowed | Denied | Denied | Denied |

## 3. Entities and relationships

- **User**: identity, login credentials, phone, active flag, no-show count and restriction expiry. One user may be a patient, receptionist, administrator, or doctor account.
- **Doctor**: one-to-one profile linked to a user; stores consultation duration and active status.
- **Specialty**: named clinic specialty. Doctor and specialty have a many-to-many relationship through `doctor_specialty` because one doctor may have several specialties and one specialty may have several doctors.
- **DoctorWeeklySchedule**: one row per doctor and weekday, storing working flag and start/end times. It models a repeating weekly schedule without creating a row for every calendar date.
- **Appointment**: belongs to one patient and one doctor; stores start/end timestamps and lifecycle status. This is separate from the medical record because a booking exists before treatment and may be cancelled or missed.
- **MedicalRecord**: one-to-one with an appointment and references the doctor who authored it. Diagnosis, prescription, procedures and notes are stored here, not in the appointment row, to isolate protected clinical data.
- **Role/Permission**: Spatie RBAC tables; roles are assigned to users and permissions are assigned to roles (and can also be granted directly by the package).

### Relationship overview
```text
User 1 ─── 0..1 Doctor
Doctor * ─── * Specialty
Doctor 1 ─── * DoctorWeeklySchedule
Doctor 1 ─── * Appointment * ─── 1 User (patient)
Appointment 1 ─── 0..1 MedicalRecord
User * ─── * Role * ─── * Permission
```

## 4. Non-negotiable business rules

| Rule | When checked | HTTP response if violated |
|---|---|---|
| A patient can only access their own patient appointments and records | Every read/write policy check | 403, `This action is unauthorized.` |
| A doctor can only access their own schedule and author records for their own appointments | Every doctor-specific query and medical-record policy | 403 |
| Reception cannot read or modify clinical records | Every medical-record endpoint | 403 |
| Patient cannot self-book during active restriction | Booking transaction | 403 |
| Patient cannot self-cancel less than 6 hours before start | Cancellation transaction | 422 |
| Appointment must be in the future | Booking transaction | 422 |
| Appointment must fit entirely inside a working interval | Booking transaction | 422 |
| Appointment start must align with the doctor's slot grid | Booking transaction | 422 |
| Doctor cannot have overlapping active appointments | Booking transaction under doctor row lock | 409 |
| Patient cannot have overlapping active appointments | Booking transaction under patient row lock | 409 |
| Two simultaneous requests cannot reserve the same slot | Transaction + `lockForUpdate` on doctor row + overlap recheck | Second request receives 409 |
| Only eligible appointment states may be cancelled or checked in | State-transition endpoint | 409 |
| Two no-shows in the rolling 60-day window restrict self-booking for 14 days | Mark-no-show transaction | Restriction is applied automatically |
| Only manager can remove restriction | Permission-protected endpoint | 403 |
| Primary administrator role cannot be edited or deleted | Role management endpoints | 403 |
| Weekly schedule cannot be changed to exclude already-booked active appointments | Schedule update transaction | 409 |
| Consultation duration cannot change while future active appointments exist | Doctor update transaction | 409 |

All API responses use: `success`, `message`, `data`, and `errors`. Validation errors return 422; unauthenticated requests return 401; forbidden requests return 403; missing resources return 404; conflicts return 409.

## 5. Appointment states and allowed transitions

| Current state | Next state | Who may cause it |
|---|---|---|
| New booking | Confirmed | Patient, reception, manager (booking permission) |
| Pending | Confirmed | Reception/manager |
| Pending | Cancelled | Patient under 6-hour rule; reception/manager anytime |
| Confirmed | Cancelled | Patient under 6-hour rule; reception/manager anytime |
| Confirmed | Checked-in | Reception/manager |
| Checked-in | Cancelled | Reception/manager anytime |
| Pending or Confirmed | No-show | Reception/manager |
| Checked-in | Completed | Treating doctor when saving the medical record |
| Completed, Cancelled, No-show | No further transition in this API | — |

The `pending` state is supported for workflow compatibility; the current booking endpoint confirms appointments immediately. A cancelled slot becomes available again because availability ignores cancelled appointments.

## 6. Questions for the client and implementation assumptions

1. **Should a newly booked appointment require staff confirmation?** Assumption: booking immediately creates `confirmed`; `pending` remains a supported state for later workflow changes.
2. **Can one doctor have split shifts on the same weekday?** Assumption: one continuous working interval per weekday, as the brief describes one start/end pair.
3. **What should happen if a weekly schedule is edited while future appointments exist outside the new interval?** Assumption: reject the schedule update with 409; staff must resolve affected appointments first.
4. **Should patients see clinical records before the appointment is completed?** Assumption: patients can read their own record only after completion; the treating doctor and manager can read it under their policy.
5. **How should a patient without an email address be registered by reception?** Assumption: email is optional for patient accounts because the brief explicitly names phone and basic information. The API creates a unique local placeholder email when omitted; reception receives a temporary password once for secure handover. Login accepts phone or email.
6. **Does a no-show count reset after the 14-day restriction?** Assumption: no-show history remains auditable; restriction expiry permits self-booking again, and the manager can manually clear the restriction and counter.
7. **Can a doctor have multiple working intervals on one weekday?** Assumption: no, one interval per weekday in this version; schema can be extended to multiple rows per weekday if confirmed.
8. **Which timezone should the clinic use?** Assumption: `Asia/Damascus` by default; `APP_TIMEZONE` is configurable for another clinic location.

## 7. Scope notes
The supplied task specifies the API and business rules but does not specify payment processing, notifications, file attachments, appointment rescheduling, password-reset delivery, or multi-branch clinic support. Those are not silently added to this implementation.

## 8. Analysis change log
- **Initial analysis:** documented actors, permissions, entities, constraints, state transitions and unresolved client questions before implementation.
- **Implementation refinement:** separated medical records from appointments; added transactional locking and overlap checks; documented the policy for schedule edits with existing bookings; confirmed that cancelled appointments release their time slot.

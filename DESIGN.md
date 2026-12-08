# Software Design Notes

## Findings made during implementation
- The medical record is a separate one-to-one entity, not columns on appointments, because a record is created only after the clinical encounter and requires stricter access control.
- Changing consultation duration is blocked while future active appointments exist; otherwise existing appointment end-times could disagree with newly generated slots.
- Weekly availability is stored as weekday intervals. Slot generation uses the doctor's configured consultation duration and excludes active overlapping appointments.
- A cancelled appointment must not reserve its former time. Therefore the database does not impose a permanent unique key on `(doctor_id, starts_at)`; the booking transaction locks the doctor row and rechecks interval overlap before insert.
- Patient rows are also locked during booking so two concurrent bookings for the same patient cannot create overlapping appointments with different doctors.

## Design decisions
1. **Permission-based route authorization plus ownership policies.** Routes use named Spatie permissions rather than hard-coded role names. Policies then enforce resource ownership (patient owns appointment; doctor owns appointment) so a valid role cannot access another user's protected data.
2. **Separate medical-record table and policy.** Clinical data is separated from appointment scheduling data. Reception has appointment permissions but no medical-record permissions; policy checks additionally restrict doctors to their own appointments and patients to their own completed appointments.

## Booking and availability logic placement
- `AvailabilityService` generates read-only available slots from weekly schedules and active bookings.
- `AppointmentService` owns booking and cancellation business rules. It runs the critical booking path in a database transaction, locks the doctor and patient rows, validates future date/work interval/slot alignment, and checks doctor and patient overlaps immediately before inserting.
- `AppointmentPolicy` owns resource-level authorization. Form Requests validate request shape; controllers orchestrate and return the common JSON response structure.

## Schedule change strategy
A weekly schedule update is rejected with HTTP 409 if any future active appointment on an affected weekday would fall outside the proposed interval. The implementation does not silently move or cancel patient bookings.

## Known scope boundaries
This project implements the stated API requirements. It does not include payment, notifications, external SMS/email delivery, password reset delivery, multi-branch support, or rescheduling because the task does not define those workflows.

## Protected administrator identity
- The seeded `super-admin` role and primary administrator account are protected from role deletion, role editing, and role reassignment. The role-assignment endpoint also rejects assigning `super-admin` to a different account.
- Medical-record writes are restricted to the doctor assigned to the appointment; administrative permissions do not override this ownership rule.

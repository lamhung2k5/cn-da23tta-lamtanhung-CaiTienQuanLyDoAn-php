# Student detail link verification

See `../../bao_cao/mvc/student-detail-link.md` for behavior and test counts. Result JSON and screenshots in this directory record the completed run.

Mutation fixtures and failure injection require the isolated `qldt_student_detail_test` database and guarded test host. Do not run fixture preparation against the application database. `read-hashes.php` is a read-only CLI helper. Browser scripts use the task's isolated CDP browser and private session files under workspace `.recovery`; these sessions are invalidated after the run.

# Teacher book access and private PDF storage

Teacher book routes are protected by the `role:teacher` middleware. Queries and mutations are additionally scoped to the authenticated teacher and their current `teacher_grade_subject` assignments.

New PDF uploads are stored on Laravel's private `local` disk. Admins and the owning teacher can open a PDF through authenticated routes; teachers cannot open another teacher's files. The download controller never falls back to the public disk, so legacy files must be migrated before they can be downloaded through the application.

## One-time migration for existing PDFs

Older book PDFs may already exist under `storage/app/public/books/files` and be reachable through the public storage symlink. After deploying this change, back up the files and database, then run:

```powershell
php artisan books:secure-files
```

The command streams each PDF to the private local disk, verifies the SHA-256 checksum, and removes the public copy only after verification. If both disks contain different copies, it preserves both and exits with failure for manual review. If a database record has no file on either disk, it also exits with failure. Resolve every reported error and rerun the command; already-migrated private files are left untouched.

Do not treat the migration as complete until the command exits successfully and no book PDF remains publicly accessible. Book cover images remain public by design.

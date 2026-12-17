# Teacher book access and private PDF storage

Teacher book routes are protected by the `role:teacher` middleware. Queries and mutations are additionally scoped to the authenticated teacher and their current `teacher_grade_subject` assignments.

New PDF uploads are stored on Laravel's private `local` disk. Admins and the owning teacher can open a PDF through authenticated routes; teachers cannot open another teacher's files.

## One-time migration for existing PDFs

Older book PDFs may already exist under `storage/app/public/books/files` and be reachable through the public storage symlink. After deploying this change and before considering existing PDFs private, run:

```powershell
php artisan books:secure-files
```

The command moves each existing `book_files.file_path` from the public disk to the private local disk, keeps the relative path unchanged, and deletes the public copy only after confirming the private copy exists. It is safe to run again. Review any `Missing file` warnings and restore those files before treating the migration as complete.

Book cover images remain public by design; PDF content is served only through authenticated controller routes.

# Academic Document Library

[![Laravel tests](https://github.com/vietduy16072004/QuanLyTaiLieu/actions/workflows/tests.yml/badge.svg)](https://github.com/vietduy16072004/QuanLyTaiLieu/actions/workflows/tests.yml)

A Laravel 8 and Blade application for sharing course materials. Students can search, preview and bookmark resources. Lecturers can publish documents and manage their own uploads. The interface is in Vietnamese.

![Document library dashboard](./Screenshot_1.png)

## Find a document

| Location | Search options |
| --- | --- |
| Catalog | Enter an exact document code or combine a title or description keyword with a department, subject and document category. |
| My documents | Search your uploads by part of a title or an exact document code. |
| Favorites | Search saved documents using the same title and code options. |

All three lists support PDF, Word, PowerPoint, image and archive filters. Sort by title, newest or oldest. Dates refer to the time a document was saved in Favorites and the upload date elsewhere. The result count reflects all matches. Each page shows up to 20 items and retains the filters in the URL.

Use the eye icon to preview PDFs and images. Download other formats to open them locally. The heart button adds or removes a favorite.

Set either date field or both to narrow the results. The range includes the entire end date. If the dates are reversed, the earlier one is used as the start. Favorites use the date you saved the document.

On a document detail page, copy its permanent link or a citation containing the uploader, date, title and URL. If clipboard access is unavailable, copy the highlighted text manually.

Document details suggest up to five other materials, prioritizing the same subject and then the same category. Unclassified documents do not produce unrelated suggestions.

After running the migrations, sign in, apply a catalog search, then expand Saved filters to name it. Reusing a name updates that search. Open a saved search on any device with the same account, or remove it with the adjacent button.

Create a private collection from the navigation menu. Add a document from its detail page. Rename a collection, remove individual entries or delete the collection without deleting the original documents.

Track documents independently of favorites as unread, reading or finished. Filter the reading list by status and remove entries without changing the original file.

Write a private note on the document page. Edit or delete it there or open Notes to review your own entries. Notes are not part of shared collections.

Reading history is off by default. Opt in from the history page to keep the last 30 distinct documents. Clear the list at any time. Turning history off also erases the list.

Lecturers can assign up to ten comma-separated topic tags to their own documents. Administrators can edit any set. Select a tag on a detail page or enter its exact normalized text in the catalog to filter results.

Follow subjects on the course feed page to see their published documents, newest first. Unfollowing removes those entries from your feed without affecting favorites.

Share a collection only when you want anyone with the link to see its name and published document titles. The read-only page excludes notes and draft or deleted documents. Revoke the link from Collections to stop future access. Previously copied material cannot be recalled.

Select Export CSV in the catalog to download all matching pages in the selected order. The UTF-8 file includes document code, title, publication date and file extension. It excludes personal data fields and prefixes formula-like cell content for spreadsheet use.

Open the read-only link for a collection and use Print to format the list for A4. Materials are grouped by subject and include the publication date. Print styles expand links to full addresses and keep entries together where space permits.

## Local setup

Use PHP 8.2, Composer 2 and MySQL. Enable `mbstring`, `fileinfo`, `pdo_mysql` and `pdo_sqlite`. The test suite uses SQLite.

1. Run `composer install` in the repository root.
2. For a new installation, copy `.env.example` to `.env` and create an empty MySQL database.
3. Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env`. Keep that file local.
4. Run these commands. Generate an application key only on a fresh installation.

```sh
php artisan key:generate
php artisan migrate
php artisan serve
```

Open [the catalog](http://127.0.0.1:8000). Registration requires at least one department. For a blank development database, run this optional command in another terminal.

```sh
php artisan db:seed --class=DemoDepartmentSeeder
```

The seeder creates department `DEMO` only if it is missing. It preserves existing names and creates no accounts. [Register a student](http://127.0.0.1:8000/register) to try favorites.

The [Dockerfile](Dockerfile) and [Compose configuration](docker-compose.yml) provide an alternative environment. The steps above assume local PHP and MySQL.

## Uploads

Lecturers and administrators can upload PDF, DOC, DOCX, PPT, PPTX, ZIP, RAR, JPG, JPEG and PNG files up to 10 MiB. Leave the file field blank when editing metadata to retain the existing file. If uploads fail, check PHP's `upload_max_filesize`, `post_max_size` and write permissions on `public/uploads`.

**Files in `public/uploads` are publicly accessible.** Only upload materials intended for public distribution.

Choose a file on the upload or edit form to see its name and size. Supported images and PDFs preview locally. Files larger than 10 MiB are blocked both in the form and by the server.

Administrators can filter users by partial ID or name, department and role. Each page contains up to 20 accounts and excludes the current administrator.

Save a draft from the upload form. Reopen it from the same page and review the code, title and description before publishing. Draft files stay on the private local disk under storage/app/drafts. Keep this path outside the web root. Only published files are copied into public/uploads.

Replacing an existing file archives the previous bytes on the private local disk. Owners and administrators can download earlier versions from the edit page. Metadata-only edits do not create copies. Back up both public uploads and private storage.

Deleted documents move to Trash under My documents. Restore an item to reuse its original document code and library links. File copies stay on the private local disk until restored. A legacy file referenced by another published document stays public. There is no automatic purge.

Direct uploads and replacements compute a SHA-256 fingerprint. After saving, a warning links to a matching indexed file owned by the uploader. Both copies are kept. Older files and drafts published without a direct upload are not indexed until replaced.

Administrators can preview a UTF-8 CSV on the subjects page. Use the header `ma_mon,ten_mon`, up to 500 rows and 512 KiB. Subject codes accept letters A–Z, digits, underscores and hyphens. Invalid or duplicate rows block the whole import. Confirm the preview to insert all subjects in one transaction.

Report a problem from a document detail page. Reports are limited to one per reader and document. The Reports page shows the reader their submissions and any resolutions. Administrators can review all reports and record a response.

Request material for a specific subject. Lecturers and administrators can respond with an existing document code for that subject. The requester can review the link and close the request.

The private inbox lists new uploads for followed subjects, responses to material requests and resolutions of document reports. Open the linked page or mark messages as read. No email is sent.

Compare upload counts on the dashboard by choosing two inclusive dates. The comparison period immediately precedes the selected interval and spans the same number of days. Counts cover currently published documents. The year chart stays independent.

The dashboard shows daily counts of accepted full-file GET requests to the document download route since this feature was enabled. Missing files, range requests, HEAD, direct public URLs and version downloads are excluded. Counts do not indicate completed transfers or unique readers.

Run `php artisan library:usage` to measure current, archived, draft and trashed files by department. The command reads the filesystem on demand and counts each path once. Cross-department paths appear under shared. Unmeasured files are counted separately from known bytes.

Run `php artisan library:audit` locally to inspect missing references and unreferenced files in the managed upload, draft, version and trash directories. This read-only command checks the top level of each directory, skips symlinks, and returns exit code 1 for findings. Review paths privately before taking action.

Run `php artisan migrate` before enabling document history. Owners can filter their document events by ID and administrators can inspect all events. Model creates, updates, deletions and restores record IDs, operation and time only. Earlier changes and direct SQL writes are not reconstructed.

Administrators can preview affected documents (including trash) and drafts before merging duplicate types. Confirmation verifies the preview, updates references and removes the source type in one transaction. Reopen the preview if the affected set changes.

The metadata report shows missing subjects, types and descriptions with a department filter and direct edit links. Lecturers see only their own active documents. Administrators see the full active catalog. Refresh after corrections to recheck the report.

Select up to 25 documents on a metadata report page to change subject, type or both. Review the old and new codes before confirming. The server checks edit access and rejects stale previews. Each modified document gets a history entry in the same transaction.

Collections offers two JSON downloads. The full archive includes private notes. Choose **Tải JSON không kèm ghi chú** to download **study-data-without-notes.json** with an empty notes list. This leaves saved notes untouched. Both files contain your collection names, document IDs and reading states. Keep both private. The endpoint uses the signed-in account, excludes share tokens and file contents, and requests no caching.

## Tests

Run `php vendor/bin/phpunit`. The [test bootstrap](tests/CreatesApplication.php) uses an in-memory SQLite database. Tests cover sign-in, department setup, search and pagination, file filters, ordering, favorites, Unicode filenames and recovery after a failed replacement.

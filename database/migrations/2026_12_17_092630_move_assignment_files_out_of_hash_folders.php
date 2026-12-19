<?php

use App\Models\AssignmentSubmission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $disk = Storage::disk('public');

        // "section-#12" folders break file URLs: the browser treats everything after # as a fragment
        AssignmentSubmission::withoutTimestamps(fn () => AssignmentSubmission::where('assignment_file', 'like', '%section-#%')
            ->each(function (AssignmentSubmission $submission) use ($disk) {
                $old = $submission->assignment_file;
                $new = str_replace('section-#', 'section-', $old);

                if ($disk->exists($old) && ! $disk->exists($new)) {
                    $disk->move($old, $new);
                }

                $submission->update(['assignment_file' => $new]);
            }));

        // Remove the "section-#" folders the moves left empty
        foreach ($disk->directories('assignments') as $course) {
            foreach ($disk->directories($course) as $section) {
                if (str_contains($section, 'section-#') && ! $disk->allFiles($section)) {
                    $disk->deleteDirectory($section);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Nothing to undo: the old paths were the bug
    }
};
